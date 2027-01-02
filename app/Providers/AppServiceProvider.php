<?php

namespace App\Providers;

use App\Auth\AtomUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // heratio#1474 / #1531: LDAP sign-in talks to the directory through this seam.
        $this->app->bind(\App\Auth\Ldap\LdapClient::class, \App\Auth\Ldap\NativeLdapClient::class);

        // Two-form plural strings in languages with more plural forms (App\Support\PluralSelector).
        $this->app->extend('translator', function ($translator) {
            $translator->setSelector(new \App\Support\PluralSelector());

            return $translator;
        });

        // The locked information-object slug catch-all `/{slug}` (in
        // ahg-information-object-manage) intercepts any top-level word not
        // in its exclusion regex. Routes whose package sorts alphabetically
        // AFTER `ahg-information-object-manage` therefore lose to the
        // catch-all even when they are literal. Pre-register those routes
        // here in register() so they win on registration order.
        $this->callAfterResolving('router', function ($router) {
            $router->get('/sru', [\AhgZ3950\Controllers\SruController::class, 'handle'])
                ->name('sru.handle');
            // #1379: the z3950 dashboard lists configured remote-target host/port/db -
            // staff-only, was anon-public. Gate under web+auth (was bare).
            $router->get('/z3950', [\AhgZ3950\Controllers\Z3950Controller::class, 'index'])
                ->middleware(['web', 'auth'])->name('z3950.index');
            // /metrics (ahg-observability Prometheus scrape) - bare, NO 'web'
            // middleware (controller auths via bearer token / allow-listed IP).
            // Pre-registered here so it beats the slug catch-all, which would
            // otherwise eat /metrics and 404 it (#1137). Unnamed to avoid a
            // route-name collision with the package's own 'observability.metrics'.
            $router->get('/metrics', [\AhgObservability\Http\Controllers\MetricsController::class, 'show']);
            // Open-source credits / licenses page - the AGPL "Appropriate Legal
            // Notices" surface (sec 5d) crediting AtoM / Artefactual, the ICA,
            // and the libraries Heratio builds on, plus the network-use source
            // offer (sec 13). Single top-level segment, so pre-registered here
            // to beat the slug catch-all. Public (web middleware for the view).
            $router->get('/credits', [\App\Http\Controllers\CreditsController::class, 'show'])
                ->middleware('web')->name('credits');
            $router->middleware(['web', 'auth'])->group(function () use ($router) {
                $router->get('/z3950/search', [\AhgZ3950\Controllers\Z3950Controller::class, 'search'])->name('z3950.search');
                $router->get('/z3950/result/{resultSet}', [\AhgZ3950\Controllers\Z3950Controller::class, 'result'])->name('z3950.result');
                // #1379: remote search execution, MARC import, target CRUD + the admin
                // dashboard are admin operations (help claims admin-only; was any authed
                // user). Add 'admin' (RequireAdmin) on top of the group's web+auth.
                $router->post('/z3950/search', [\AhgZ3950\Controllers\Z3950Controller::class, 'searchRun'])->middleware('admin')->name('z3950.search-run');
                $router->get('/z3950/import/{resultSet}/{recordNumber}', [\AhgZ3950\Controllers\Z3950Controller::class, 'import'])->middleware('admin')->name('z3950.import');
                $router->post('/z3950/import', [\AhgZ3950\Controllers\Z3950Controller::class, 'importBatch'])->middleware('admin')->name('z3950.import-batch');
                $router->get('/z3950/admin', [\AhgZ3950\Controllers\Z3950Controller::class, 'admin'])->middleware('admin')->name('z3950.admin');
                $router->get('/z3950/target/create', [\AhgZ3950\Controllers\Z3950Controller::class, 'createTarget'])->middleware('admin')->name('z3950.target.create');
                $router->post('/z3950/target', [\AhgZ3950\Controllers\Z3950Controller::class, 'storeTarget'])->middleware('admin')->name('z3950.target.store');
                $router->delete('/z3950/target/{id}', [\AhgZ3950\Controllers\Z3950Controller::class, 'deleteTarget'])->middleware('admin')->name('z3950.target.delete');
            });

            // Articles / news routes moved to packages/ahg-articles
            // (AhgArticlesServiceProvider), which registers them via the same
            // callAfterResolving('router') mechanism for /{slug} catch-all precedence.
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Apply the operator's DB SMTP settings (email_setting) to the mail config
        // in EVERY context - web requests AND the queue worker / scheduler.
        // Previously this ran only per-web-request in LoginController, so QUEUED
        // mail (password reset, researcher/booking notifications, error alerts)
        // was sent by the worker using the .env default (log / 127.0.0.1:2525) and
        // silently failed - password-reset emails never arrived. (#mail)
        $this->configureMailFromDatabase();

        // Bootstrap-5 pagination markup for Laravel paginator ->links()
        // (the blog/articles index uses it; nothing else in the app does).
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        // Behind a port-mapped container (Docker test stack: host :8088 -> nginx
        // :80) Laravel builds absolute URLs/redirects from the *internal* port,
        // dropping :8088 and breaking redirects. When FORCE_ROOT_URL is set we
        // pin URL generation to APP_URL. Inert everywhere the flag is unset
        // (metal installs / production never set it), so this is Docker-only.
        if (filter_var((config('ahg-env.force_root_url') ?? false), FILTER_VALIDATE_BOOLEAN) && config('app.url')) {
            \Illuminate\Support\Facades\URL::forceRootUrl(config('app.url'));
            if (str_starts_with((string) config('app.url'), 'https://')) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        }

        // Register custom Heratio authentication provider
        Auth::provider('atom', function ($app, array $config) {
            return new AtomUserProvider;
        });

        // #47 login brute-force rate-limit. Per-IP throttle: 5 attempts in
        // any 60-second window, then 429 for the rest of the minute. The
        // limit is identity-keyed by remote IP so a single attacker can't
        // burn through guesses; legitimate users at the same IP (e.g.
        // shared NAT) collectively share the budget but 5/min is generous
        // for human typing speed.
        // Defence-in-depth: nginx limit_req_zone is the recommended host-
        // side companion (per the issue body) - this provides the
        // application-layer throttle that survives nginx-bypass and works
        // across multi-frontend deployments. Both layers honour different
        // identity keys (nginx by source IP, Laravel by IP+username here)
        // so an attacker who rotates IPs still hits the username throttle.
        RateLimiter::for('login', function (Request $request) {
            $ip = (string) $request->ip();
            // #1395(E) - the login form posts 'email' (LoginController reads
            // input('email')); the previous input('username') was always empty,
            // collapsing the per-account limiter into one shared bucket.
            $username = (string) $request->input('email', '');

            return [
                Limit::perMinute(5)->by('login-ip:'.$ip),
                Limit::perMinute(5)->by('login-user:'.strtolower($username)),
            ];
        });
        RateLimiter::for('passwordReset', function (Request $request) {
            // Same shape but tighter - password reset emails cost real
            // money on transactional providers + reset tokens are a
            // credential-stuffing target.
            return Limit::perMinute(3)->by('pwreset:'.$request->ip());
        });
        // The browse print view and CSV export are the most expensive public pages.
        // A crawler spread over thousands of IPs (2 Dec 2026) sent one or two each,
        // so a per-IP limit alone never trips: visitors also share one site-wide
        // budget per page. Signed-in users get their own, larger budget.
        // ponytail: fixed numbers; move to ahg_settings if a site needs others.
        RateLimiter::for('glamHeavy', function (Request $request) {
            $page = 'glam-heavy:'.$request->path().':';
            if ($request->user()) {
                return Limit::perMinute(30)->by($page.'user:'.$request->user()->getAuthIdentifier());
            }

            return [
                Limit::perMinute(10)->by($page.'guests'),
                Limit::perMinute(3)->by($page.'ip:'.$request->ip()),
            ];
        });

        // Schedule the security housekeeping commands (closes audit issue #90).
        // auth:gc-attempts trims login_attempt rows older than the configured
        // retention; auth:warn-password-expiry emails users whose password is
        // about to expire. Both honour their respective ahg_settings keys
        // and short-circuit when disabled.
        if ($this->app->runningInConsole()) {
            $this->commands([
                \App\Console\Commands\AuthGcAttemptsCommand::class,
                \App\Console\Commands\AuthWarnPasswordExpiryCommand::class,
            ]);

            $this->app->afterResolving(\Illuminate\Console\Scheduling\Schedule::class, function (\Illuminate\Console\Scheduling\Schedule $schedule) {
                $schedule->command('auth:gc-attempts')->hourly()->withoutOverlapping();
                $schedule->command('auth:warn-password-expiry')->dailyAt('06:00')->withoutOverlapping();
            });
        }
    }

    /**
     * Apply the operator-editable SMTP settings from the email_setting table to
     * the runtime mail config, so mail works identically in web requests and the
     * queue worker. Cached briefly so the anon-heavy request path doesn't take a
     * DB hit every request; falls back to the .env config on any error. (#mail)
     */
    protected function configureMailFromDatabase(): void
    {
        try {
            $s = \Illuminate\Support\Facades\Cache::remember('ahg_mail_db_config', 300, function () {
                $rows = \Illuminate\Support\Facades\DB::table('email_setting')
                    ->pluck('setting_value', 'setting_key')->toArray();

                return empty($rows['smtp_enabled'] ?? null) ? [] : $rows;
            });
        } catch (\Throwable $e) {
            return; // no email_setting table / DB not ready -> keep .env config
        }

        if (empty($s['smtp_enabled'] ?? null)) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $s['smtp_host'] ?? config('mail.mailers.smtp.host'),
            'mail.mailers.smtp.port' => (int) ($s['smtp_port'] ?? config('mail.mailers.smtp.port')),
            'mail.mailers.smtp.encryption' => $s['smtp_encryption'] ?? config('mail.mailers.smtp.encryption'),
            'mail.mailers.smtp.username' => $s['smtp_username'] ?? config('mail.mailers.smtp.username'),
            'mail.mailers.smtp.password' => $s['smtp_password'] ?? config('mail.mailers.smtp.password'),
            'mail.from.address' => $s['smtp_from_email'] ?? config('mail.from.address'),
            'mail.from.name' => $s['smtp_from_name'] ?? config('mail.from.name'),
        ]);
    }
}
