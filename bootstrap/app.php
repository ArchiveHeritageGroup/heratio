<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ThrottleRequestsException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Outside the web group on purpose: no session or cookie encryption, because nginx
        // reads the cookies it sets (App\Http\Controllers\BotCheckController).
        then: function () {
            \Illuminate\Support\Facades\Route::get('/_hb/verify', [\App\Http\Controllers\BotCheckController::class, 'verify'])->name('botcheck.verify');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // SessionTimeout has to run *before* StartSession so the
        // session.lifetime override (sourced from
        // ahg_settings.security_session_timeout_minutes) takes effect on
        // cookie issuance. prepend() puts it at the top of the web stack,
        // ahead of Laravel's built-ins. Closes audit issue #90.
        $middleware->web(prepend: [
            // Phase 2 of #677 — must run FIRST so every downstream log line
            // in this request has the request_id. Generates UUID per
            // request, binds to container, echoes as X-Request-Id header.
            \App\Http\Middleware\RequestIdMiddleware::class,
            \App\Http\Middleware\SessionTimeout::class,
        ]);

        // Phase 3 of #677 - Prometheus instrumentation. Registered as a GLOBAL
        // middleware (the package's documented intent) rather than web-group:
        //   - counts ALL requests (web + api + anonymous/401), and
        //   - global terminable middleware are reliably terminated, so the
        //     terminate()-deferred counters fire (web-group terminate() does
        //     not run in every kernel/test path). Runs before auth so blocked
        //     requests are still counted.
        $middleware->append([
            \AhgObservability\Http\Middleware\PrometheusHttpMiddleware::class,
        ]);

        $middleware->web(append: [
            // The CSRF-exempt routes below that act for a session refuse
            // writes another site sent (Origin / Sec-Fetch-Site).
            \App\Http\Middleware\RefuseCrossSiteWrites::class,
            \App\Http\Middleware\SetLocale::class,
            // H05: canonical and robots hints for browse, search, print and export addresses.
            \App\Http\Middleware\SearchIndexHints::class,
            // Issue #690 — enforces post-login MFA verify when the session
            // carries the `pending_mfa` flag. No-op for users without MFA
            // and for users who have already verified this session.
            \App\Http\Middleware\RequireMfaCompletion::class,
            // heratio#1776 - repository-scoped accounts: default deny outside
            // public pages and their own records. No-op for everyone else.
            \App\Http\Middleware\ScopedAccountGuard::class,
            // Issue #723 - per-tenant MFA enforcement policy. Runs AFTER
            // RequireMfaCompletion so a user who is mid-challenge for an
            // already-enrolled factor is not bounced to the enrolment
            // page. No-op when the tenant policy is 'off' or 'optional',
            // or when the user already has a verified factor.
            \AhgSecurityClearance\Http\Middleware\EnforceMfaPolicy::class,
            \App\Http\Middleware\AuditLog::class,
            \App\Http\Middleware\SecurityHeaders::class,
            \Spatie\Csp\AddCspHeaders::class,
            // Must run after AddCspHeaders so the nonce is bound in the
            // container by the time we post-process the response body.
            \App\Http\Middleware\InjectCspNonces::class,
            // Resolves the active tenant (host -> session -> primary ->
            // default) and binds it as app('tenant.current'). No-op when
            // ahg_settings.tenant_enabled is false, so single-tenant
            // installs are unchanged.
            \AhgMultiTenant\Http\Middleware\ResolveTenantMiddleware::class,
            // Injects a "Version history (N)" banner into IO / actor /
            // sector show pages. Silent no-op when the entity has no
            // captured versions or the response isn't HTML.
            \AhgVersionControl\Http\Middleware\VersionLinkInjector::class,
            // Injects a "Share record" button + Bootstrap modal into IO
            // show pages. Silent no-op when the user is anonymous, lacks
            // share_link.create ACL, or the response isn't HTML.
            \AhgShareLink\Http\Middleware\ShareLinkInjector::class,
            // Phase 1 of #670 SEO: injects Schema.org JSON-LD into the
            // <head> of info-object / actor / repository show pages so
            // Google + Bing can discover archival records via structured
            // data. Silent no-op on non-HTML responses or unknown slugs.
            \AhgInformationObjectManage\Http\Middleware\SchemaJsonLdInjector::class,
            // heratio#1211 - universal access. Resolves the anonymous visitor's
            // accessibility preferences (high-contrast / larger-text / reduced-
            // motion) from session+cookie, shares them to views as a body-class
            // string, and injects a tiny applier <script> so the classes land on
            // <body> on EVERY page (including locked layouts we never edit).
            // Silent no-op when no prefs are set or the response isn't HTML.
            \App\Http\Middleware\AccessibilityPreferences::class,
        ]);

        $middleware->alias([
            'auth.required' => \App\Http\Middleware\RequireAuth::class,
            'auth.forbid' => \App\Http\Middleware\RequireAuthForbid::class,
            'admin' => \App\Http\Middleware\RequireAdmin::class,
            // Administrators, editors and contributors (staff working pages).
            'staff' => \App\Http\Middleware\RequireStaff::class,
            'acl' => \App\Http\Middleware\CheckAcl::class,
            // heratio#1760: declared records are read-only.
            'record.unlocked' => \AhgCore\Http\Middleware\DeclaredRecordLock::class,
            'shared.account' => \App\Http\Middleware\ProtectSharedAccounts::class,
            // Issue #40 c5 — gate plugin URLs by per-user grant
            'plugin' => \AhgCore\Http\Middleware\PluginAccessMiddleware::class,
            // Issue #72 — gate /admin/privacy/* on the dp_enabled master toggle.
            // Registered here (not in AhgPrivacyServiceProvider via
            // Route::aliasMiddleware) because in Laravel 11/12 the alias map is
            // snapshotted at app-boot before service providers boot, so a
            // provider-level alias registration arrives too late for routes
            // that resolve middleware on the first request.
            'dp.enabled' => \AhgPrivacy\Middleware\EnsureDataProtectionEnabled::class,
        ]);

        // Payment gateway webhooks — server-to-server, no CSRF token available
        $middleware->validateCsrfTokens(except: [
            // heratio#1531: the SAML identity provider posts the signed response from its own site.
            'saml/acs',
            'cart/payment/notify',
            'marketplace/payfast/notify',
            // IIIF Web Annotations REST API (#100). Called by the
            // mirador-annotations plugin from within the embedded viewer;
            // the plugin's fetch shape doesn't know about Laravel CSRF.
            // Signing in does not stop forgery (a forged request carries the
            // session), so RefuseCrossSiteWrites refuses writes another site
            // sent to these paths, the uploads and publish-request below.
            'api/annotations',
            'api/annotations/*',
            // OAI-PMH 2.0 spec mandates POST verb support (#655 Phase 2).
            // Harvesters are server-to-server clients that have no CSRF
            // token; the endpoint enforces its own auth via optional
            // X-API-Key when ahg_settings.oai_authentication_enabled='1'.
            'oai',
            // #674 Phase 2 - upstream mail provider webhook. HMAC-validated
            // against ahg_settings.email_bounce_webhook_secret; no session.
            'webhooks/email/bounce',
            // #745 - public publish-request submission endpoint. Anonymous
            // researchers POST from the IO show page; no session/CSRF token.
            // Token receipt URL + best-effort email confirmation cover replay.
            'publish-request',
            // Digital-object AJAX uploads. The AtoM-migrated multiFileUpload
            // widget (and the single-file uploader) POST files via XHR without a
            // Laravel CSRF token, so they 419'd ("upload failed"). Both endpoints
            // are session-auth + acl:create gated; cross-site writes are refused
            // by RefuseCrossSiteWrites. The * also matches
            // informationobject/{slug}/findingaid/upload. multiFileUpload fix.
            'informationobject/*/upload',
            'informationobject/*/multiFileUpload/store',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Log all exceptions to ahg_error_log table
        $exceptions->report(function (\Throwable $e) {
            // Never record PsySH / `artisan tinker` REPL errors (e.g. a parse
            // error from a pasted snippet). They occur in an interactive console
            // session, but request() falls back to a synthetic "GET <app.url>"
            // web context, so they land in the operator error log as bogus 500s.
            // Real web + queue-job errors are unaffected.
            if (str_starts_with(get_class($e), 'Psy\\')) {
                return;
            }
            try {
                $request = request();
                $statusCode = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
                $level = $statusCode >= 500 ? 'error' : ($statusCode >= 400 ? 'warning' : 'error');

                $message = mb_substr($e->getMessage() ?: get_class($e), 0, 65535);

                // Collapse a REPEATING fault into one row with a count, instead of a
                // fresh row per occurrence. A persistent condition - the AI gateway
                // key exhausting its quota on 2026-08-20, say - otherwise wrote the
                // identical "Scheduled command [ahg:cron-run] failed" row every five
                // minutes: 13 an hour, on two instances, for 11 hours. Clearing the
                // log refilled it within minutes because nothing about the condition
                // had changed, and the repetition buried the one-off errors that
                // actually needed reading.
                //
                // The fingerprint is the identity of the FAULT, not of the request:
                // class + message + file + line. Same fault -> bump occurrences and
                // last_seen_at, leaving created_at as the first sighting. Different
                // fault, or one already resolved by an operator, -> a new row.
                $fingerprint = sha1(get_class($e).'|'.$message.'|'.$e->getFile().'|'.$e->getLine());

                // Guarded: the columns arrive in a migration, and code is deployed
                // before migrations run, so a deploy must not fatal in that window.
                static $hasDedupe = null;
                if ($hasDedupe === null) {
                    $hasDedupe = \Illuminate\Support\Facades\Schema::hasColumn('ahg_error_log', 'fingerprint');
                }

                if ($hasDedupe) {
                    $existing = DB::table('ahg_error_log')
                        ->where('fingerprint', $fingerprint)
                        ->whereNull('resolved_at')
                        ->orderByDesc('id')
                        ->first();

                    if ($existing) {
                        DB::table('ahg_error_log')->where('id', $existing->id)->update([
                            'occurrences' => DB::raw('occurrences + 1'),
                            'last_seen_at' => now(),
                            'is_read' => 0,   // a recurrence is unread again
                        ]);

                        return false;
                    }
                }

                DB::table('ahg_error_log')->insert([
                    'level' => $level,
                    'status_code' => $statusCode,
                    'message' => $message,
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'exception_class' => get_class($e),
                    'request_id' => $request?->header('X-Request-ID'),
                    'url' => mb_substr(\AhgCore\Support\LogRedactor::url($request?->fullUrl() ?? ''), 0, 2000), // #1395(E) redact ?api= etc.
                    'http_method' => $request?->method(),
                    'client_ip' => $request?->ip(),
                    'user_agent' => mb_substr($request?->userAgent() ?? '', 0, 500),
                    'user_id' => Auth::id(),
                    'hostname' => gethostname(),
                    'trace' => mb_substr($e->getTraceAsString(), 0, 65535),
                    'is_read' => 0,
                    'created_at' => now(),
                ] + ($hasDedupe ? ['fingerprint' => $fingerprint, 'occurrences' => 1, 'last_seen_at' => now()] : []));
            } catch (\Throwable $logException) {
                // Don't let logging failure break the app
            }

            return false; // Continue to default Laravel logging as well
        });

        // heratio — a stale CSRF token (the session expired past the configured
        // security_session_timeout, or a login form was left open too long)
        // throws TokenMismatchException, which Laravel renders as a dead-end
        // "419 Page Expired" screen. Instead of stranding the user there, send
        // them somewhere useful: if their session is still alive (token stale
        // only) bounce them back to the form they were on; otherwise the session
        // itself expired, so return them to a fresh login page. Either path
        // re-issues a valid CSRF token so they can simply try again. API/XHR
        // callers still get a JSON 419.
        // NOTE: Laravel's Handler::prepareException() converts the original
        // TokenMismatchException into a 419 HttpException *before* render
        // callbacks run, so we match on the 419 status (the CSRF exception is
        // preserved as the HttpException's previous) rather than the original type.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null; // not a CSRF/session-expiry 419 — let other handlers run
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'error' => 'Page Expired',
                    'message' => 'Your session expired. Please refresh and try again.',
                ], 419);
            }

            // The MVA claims app runs on its own auth guards (claimant / legal /
            // officer) and its own hostname (mva.theahg.co.za), where Heratio's
            // `/login` does not exist and just 404s. Keep 419 recovery inside MVA:
            // if any MVA guard is still authenticated, bounce back to the form;
            // otherwise send them to the matching MVA login, never Heratio's.
            if ($request->is('mva') || $request->is('mva/*')) {
                if (Auth::guard('claimant')->check()
                    || Auth::guard('legal')->check()
                    || Auth::guard('web')->check()) {
                    return redirect()->back()
                        ->withInput($request->except(['_token', 'password', 'password_confirmation']))
                        ->with('warning', __('Your session was refreshed for security. Please try again.'));
                }

                $mvaLogin = $request->is('mva/officer', 'mva/officer/*') ? 'mva.officer.login'
                          : ($request->is('mva/legal', 'mva/legal/*') ? 'mva.legal.login'
                          : 'mva.login');

                return redirect()->route($mvaLogin)
                    ->with('warning', __('Your session expired for security reasons. Please sign in again.'));
            }

            if (Auth::check()) {
                return redirect()->back()
                    ->withInput($request->except(['_token', 'password', 'password_confirmation']))
                    ->with('warning', __('Your session was refreshed for security. Please try again.'));
            }

            $target = \Illuminate\Support\Facades\Route::has('login') ? route('login') : '/login';

            return redirect()->to($target)
                ->withInput($request->except(['_token', 'password', 'password_confirmation']))
                ->with('warning', __('Your session expired for security reasons. Please sign in again.'));
        });

        // Return JSON error responses for API routes
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => 'Not Found',
                    'message' => 'The requested resource was not found.',
                ], 404);
            }
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => 'Too Many Requests',
                    'message' => 'Rate limit exceeded. Please try again later.',
                ], 429);
            }
        });

        $exceptions->render(function (\Throwable $e, Request $request) {
            // Only mask genuinely unexpected (5xx) errors. Exceptions that
            // already carry a correct client status must fall through to
            // Laravel's default renderer, otherwise API clients get a generic
            // 500 instead of the real 422/401/404/403/429 whenever APP_DEBUG is
            // off (i.e. in CI and production). ValidationException -> 422,
            // AuthenticationException -> 401, any HttpException -> its status.
            if ($e instanceof ValidationException
                || $e instanceof AuthenticationException
                || $e instanceof HttpExceptionInterface) {
                return null;
            }

            if ($request->is('api/*') && ! app()->hasDebugModeEnabled()) {
                return response()->json([
                    'error' => 'Internal Server Error',
                    'message' => 'An unexpected error occurred.',
                ], 500);
            }
        });
    })->create();
