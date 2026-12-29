<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

// OAI-PMH route is in the ahg-oai package

// Locale switcher — accepts a `culture` field via POST and persists it to
// session('locale'). The SetLocale middleware applies it on the next request.
// Validates against ahg_settings.i18n_languages, falling back to filenames in
// /lang/*.json if the setting table is empty.
Route::post('/set-locale', function (\Illuminate\Http\Request $request) {
    $culture = (string) $request->input('culture', '');
    if (! preg_match('/^[a-z]{2,3}(_[A-Z]{2})?$/', $culture)) {
        return back();
    }
    $enabled = [];
    if (\Illuminate\Support\Facades\Schema::hasTable('setting')) {
        $enabled = \Illuminate\Support\Facades\DB::table('setting')
            ->where('scope', 'i18n_languages')
            ->where('editable', 1)
            ->pluck('name')
            ->toArray();
    }
    if (empty($enabled)) {
        $files = glob(base_path('lang/*.json')) ?: [];
        $enabled = array_map(fn ($f) => pathinfo($f, PATHINFO_FILENAME), $files);
    }
    if (empty($enabled) || in_array($culture, $enabled, true)) {
        session(['locale' => $culture]);
        \Illuminate\Support\Facades\App::setLocale($culture);
    }
    $redirectTo = (string) $request->input('redirect_to', '/');
    $response = (! preg_match('#^https?://#i', $redirectTo) || str_starts_with($redirectTo, $request->getSchemeAndHttpHost()))
        ? redirect($redirectTo)
        : redirect('/');

    // Year-long cookie so the locale survives logout / new sessions
    // (mirrors AtoM's atom_culture cookie). Cleared by sending culture=en.
    return $response->cookie('locale', $culture, 60 * 24 * 365, '/', null, true, false, false, 'lax');
})->name('set-locale');

// heratio#1211 - public accessibility-preference persistence (the a11y cousin of
// /set-locale and /reading-language). A no-auth POST that records the visitor's
// reading-comfort preferences (high-contrast / larger-text / reduced-motion) to
// the session + a 1-year cookie; the AccessibilityPreferences middleware applies
// them as <body> classes on every subsequent page. Validated against a fixed
// supported set, CSRF-protected, progressive (works as a plain form post without
// JS). No DB writes. Single safe public path; never collides with the /{slug}
// archival-record catch-all (that route matches a single segment only).
Route::post('/accessibility-preferences', [\AhgCore\Controllers\AccessibilityPreferenceController::class, 'set'])
    ->name('accessibility.preferences.set');

// heratio#1543: "Stay signed in" from the session-timeout warning. Any
// authenticated request renews the session; this one does nothing else.
Route::post('/session/keepalive', fn () => response()->noContent())
    ->middleware('auth')->name('session.keepalive');

// Authentication routes
// #47: POST /login is throttled via the 'login' RateLimiter::for closure
// in AppServiceProvider (5/min per IP + 5/min per username). GET stays
// unthrottled so a victim of the throttle can still see the form and
// understand what's happening.
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
// heratio#1531: single sign-on through OpenID Connect (404 unless switched on).
Route::get('/oidc/redirect', [\App\Http\Controllers\Auth\OidcController::class, 'redirect'])->middleware('throttle:20,1')->name('oidc.redirect');
Route::get('/oidc/callback', [\App\Http\Controllers\Auth\OidcController::class, 'callback'])->middleware('throttle:20,1')->name('oidc.callback');
// heratio#1531: single sign-on through SAML 2.0 (404 unless switched on; /saml/acs is CSRF-exempt, the signed response is its proof).
Route::get('/saml/login', [\App\Http\Controllers\Auth\SamlController::class, 'redirect'])->middleware('throttle:20,1')->name('saml.login');
Route::post('/saml/acs', [\App\Http\Controllers\Auth\SamlController::class, 'acs'])->middleware('throttle:20,1')->name('saml.acs');
Route::get('/saml/metadata', [\App\Http\Controllers\Auth\SamlController::class, 'metadata'])->middleware('throttle:60,1')->name('saml.metadata');

// Registration
// #47: POST /user/register also throttled via the same 'login' bucket
// (registration is the second-most-common credential-bruteforce target -
// account-creation flooding to fill the user table).
Route::get('/user/register', [LoginController::class, 'showRegister'])->name('register');
Route::post('/user/register', [LoginController::class, 'register'])->middleware('throttle:login');
Route::get('/research/register', [LoginController::class, 'showResearcherRegister'])->name('researcher.register');
Route::post('/research/register', [LoginController::class, 'researcherRegister'])->name('research.register.store')->middleware('throttle:login');
Route::get('/research/registration-complete', [LoginController::class, 'registrationComplete'])->name('researcher.register.complete');

// Password reset (public)
// #47: throttle the two POST surfaces via the 'passwordReset' bucket
// (3/min per IP - tighter than login because each request triggers a
// transactional email that costs real money on providers like AWS SES).
Route::get('/user/password-reset', [LoginController::class, 'showPasswordReset'])->name('password.reset');
Route::post('/user/password-reset', [LoginController::class, 'submitPasswordReset'])->middleware('throttle:passwordReset');
Route::get('/user/password-reset/{token}', [LoginController::class, 'showPasswordResetConfirm'])->name('password.reset.confirm');
Route::post('/user/password-reset/{token}', [LoginController::class, 'submitPasswordResetConfirm'])->middleware('throttle:passwordReset');

// User profile and password change (auth required)
Route::middleware('auth.required')->group(function () {
    Route::get('/user/profile', [LoginController::class, 'showProfile'])->name('user.profile');
    Route::get('/user/profile/edit', [LoginController::class, 'showProfileEdit'])->name('user.profile.edit');
    Route::put('/user/profile', [LoginController::class, 'updateProfile'])->name('user.profile.update')->middleware('shared.account:self');
    Route::get('/user/password', [LoginController::class, 'showPasswordEdit'])->name('user.password.edit');
    Route::put('/user/password', [LoginController::class, 'updatePassword'])->name('user.password.update')->middleware('shared.account:self');
});

// Legacy AtoM URL redirects
Route::get('/admin/ahgSettings', fn () => redirect('/admin/settings'));
Route::get('/admin/ahgSetting', fn () => redirect('/admin/settings'));
Route::get('/settings', fn () => redirect('/admin/settings'));
Route::get('/index.php/settings', fn () => redirect('/admin/settings'));
Route::get('/settings/{page}', fn (string $page) => redirect('/admin/settings/'.\Illuminate\Support\Str::kebab($page)));
Route::get('/display/browse', fn (\Illuminate\Http\Request $r) => redirect('/glam/browse?'.$r->getQueryString()));
Route::get('/index.php/settings/{page}', fn (string $page) => redirect('/admin/settings/'.\Illuminate\Support\Str::kebab($page)));
Route::get('/admin/description-updates', fn () => redirect('/search/descriptionUpdates'));
Route::get('/admin/global-replace', fn () => redirect('/search/globalReplace'));
Route::get('/home', fn () => redirect('/'));
Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'show'])->name('contact.show');
Route::post('/contact', [\App\Http\Controllers\ContactController::class, 'submit'])->name('contact.submit');
Route::get('/favorites/browse', fn () => redirect('/favorites'));
Route::get('/cart/browse', fn () => redirect('/cart'));
Route::get('/menu/list', fn () => redirect('/admin/menu/browse', 301));

// Records (information object) aliases
Route::get('/records/browse', fn () => redirect('/informationobject/browse'));
Route::get('/records/add', fn () => redirect('/informationobject/add'));
Route::get('/records/autocomplete', fn () => redirect('/informationobject/autocomplete'));
// Feedback routes are in ahg-feedback package

// Public version endpoint — single source of truth for "what is deployed?"
// Reads version.json (the same file the footer + ./bin/release write).
// Returns JSON: { name, version, release_date, description, git_commit }.
// Cache headers prevent CDN caching so a deploy is reflected immediately.
Route::get('/version', function () {
    $data = ['name' => 'Heratio', 'version' => null, 'release_date' => null, 'description' => null, 'git_commit' => null];
    $file = base_path('version.json');
    if (is_file($file)) {
        $data = array_merge($data, json_decode((string) file_get_contents($file), true) ?: []);
    }
    $head = base_path('.git/HEAD');
    if (is_file($head)) {
        $ref = trim((string) file_get_contents($head));
        if (str_starts_with($ref, 'ref: ')) {
            $refFile = base_path('.git/'.substr($ref, 5));
            if (is_file($refFile)) {
                $data['git_commit'] = substr(trim((string) file_get_contents($refFile)), 0, 12);
            }
        } elseif (preg_match('/^[a-f0-9]{40}$/', $ref)) {
            $data['git_commit'] = substr($ref, 0, 12);
        }
    }

    return response()->json($data)->header('Cache-Control', 'no-store, max-age=0');
})->name('version');

// #674 Phase 2 - mail provider bounce webhook (HMAC-validated, no auth/session)
Route::post('/webhooks/email/bounce', [\App\Http\Controllers\EmailBounceController::class, 'receive'])
    ->name('webhooks.email.bounce');

// #674 Phase 2 - per-tenant email branding admin UI
Route::middleware(['auth.required', 'admin'])->group(function () {
    Route::get('/admin/email/branding', [\App\Http\Controllers\EmailBrandingController::class, 'index'])->name('admin.email.branding');
    Route::post('/admin/email/branding', [\App\Http\Controllers\EmailBrandingController::class, 'save'])->name('admin.email.branding.save');
});

// H03 buyer pages: one per kind of institution, plus migration from AtoM.
Route::get('/solutions', [App\Http\Controllers\SolutionsController::class, 'index'])->name('solutions.index');
// H09 acquisition tracking: beacon (demo site only, throttled) and the weekly dashboard.
Route::post('/acq/event', [App\Http\Controllers\AcquisitionController::class, 'event'])->name('acquisition.event')->middleware('throttle:60,1');
Route::get('/admin/acquisition', [App\Http\Controllers\AcquisitionController::class, 'dashboard'])->name('acquisition.dashboard')->middleware('admin');
Route::get('/solutions/tour', [App\Http\Controllers\SolutionsController::class, 'tour'])->name('solutions.tour');
Route::get('/solutions/capabilities', [App\Http\Controllers\SolutionsController::class, 'capabilities'])->name('solutions.capabilities');
Route::get('/solutions/documentation', [App\Http\Controllers\SolutionsController::class, 'documentation'])->name('solutions.documentation');
Route::get('/solutions/{page}', [App\Http\Controllers\SolutionsController::class, 'show'])->name('solutions.show')
    ->where('page', '[a-z][a-z-]*');

// Homepage
Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::get('/homepage', [App\Http\Controllers\HomeController::class, 'index'])->name('homepage'); // AtoM alias

// Catch every unmatched path so the 404 renders inside the `web` group.
// Without this, only single-segment misses (which hit the {slug} catch-all)
// had a session; anything deeper — /foo/bar, /{actor}/linkDigitalObject —
// threw NotFoundHttpException before session/auth booted, so the error page
// rendered a logged-out header at a signed-in user. Laravel always gives
// fallback the lowest priority, so no real route is shadowed.
Route::fallback(function () {
    if (request()->expectsJson()) {
        return response()->json(['message' => 'Not Found'], 404);
    }

    return response()->view('errors.404', [], 404);
});
