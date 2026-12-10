<?php

use App\Http\Controllers\Account\DeviceSessionController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\InvitationModerationController;
use App\Http\Controllers\Api\BudgetScenarioController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\WeddingController;
use App\Http\Controllers\Api\WeddingResourceController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\InvitationAssetController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\InvitationDashboardController;
use App\Http\Controllers\InvitationPreviewController;
use App\Http\Controllers\InvitationPublishController;
use App\Http\Controllers\InvitationShareController;
use App\Http\Controllers\InvitationWizardController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\PlannerResourceController;
use App\Http\Controllers\PlaylistSearchController;
use App\Http\Controllers\PublicCalendarController;
use App\Http\Controllers\PublicInvitationController;
use App\Http\Controllers\PublicRsvpController;
use App\Http\Controllers\PublicWishController;
use App\Http\Controllers\WeddingAgentController;
use App\Http\Controllers\WeddingOrganizerInquiryController;
use App\Support\WeddingOrganizerContact;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

if (app()->environment('local')) {
    Route::get('/inertia-test', fn () => Inertia::render('Test', [
        'pesan' => 'Halo',
    ]))->name('inertia.test');
}

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    $promotionEndValue = DB::table('app_settings')
        ->where('key', 'promotion_ends_at')
        ->value('value');
    $promotionEndsAt = filled($promotionEndValue)
        ? Carbon::parse($promotionEndValue)->setTimezone(config('app.timezone'))
        : null;
    $organizerContact = WeddingOrganizerContact::current();

    return Inertia::render('Landing/Index', [
        'urls' => [
            'home' => route('home'),
            'login' => route('login'),
            'register' => route('register'),
            'organizerInquiry' => route('wedding-organizer.inquiries.store'),
        ],
        'minWeddingDate' => now()->toDateString(),
        'promotionEndsAt' => $promotionEndsAt?->toIso8601String(),
        'promotionTimezone' => config('app.timezone'),
        'organizerContact' => [
            'ready' => $organizerContact['ready'],
            'email' => $organizerContact['email'],
            'whatsappUrl' => $organizerContact['whatsappUrl'],
        ],
        'recaptcha' => [
            'enabled' => filled(config('services.recaptcha.site_key')) && filled(config('services.recaptcha.secret_key')),
            'siteKey' => config('services.recaptcha.site_key'),
        ],
    ]);
})->name('home');

Route::prefix('u/{slug}')
    ->where(['slug' => '[a-z0-9-]+'])
    ->name('public.invitation.')
    ->group(function (): void {
        Route::get('/', [PublicInvitationController::class, 'show'])->name('show');
        Route::get('/og.jpg', [PublicInvitationController::class, 'og'])->name('og');
        Route::post('/rsvp', [PublicRsvpController::class, 'store'])->middleware('throttle:10,1')->name('rsvp');
        Route::get('/wishes', [PublicWishController::class, 'index'])->middleware('throttle:40,1')->name('wishes.index');
        Route::post('/wishes', [PublicWishController::class, 'store'])->middleware('throttle:5,1')->name('wishes.store');
        Route::get('/calendar/{eventKey}.ics', [PublicCalendarController::class, 'event'])
            ->where('eventKey', '[a-z0-9-]+')
            ->name('calendar');
        Route::post('/report', [PublicInvitationController::class, 'report'])->middleware('throttle:3,1')->name('report');
        Route::get('/{token}', [PublicInvitationController::class, 'personal'])->name('personal');
    });

Route::post('/wedding-organizer/inquiries', [WeddingOrganizerInquiryController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('wedding-organizer.inquiries.store');
Route::get('/wedding-organizer/thank-you', [WeddingOrganizerInquiryController::class, 'success'])
    ->name('wedding-organizer.success');
Route::get('/terms-and-conditions', fn () => Inertia::render('Legal/Terms'))
    ->name('legal.terms');
Route::get('/privacy-policy', fn () => Inertia::render('Legal/Privacy'))
    ->name('legal.privacy');

Route::get('/sitemap.xml', function () {
    $homeUrl = rtrim(config('app.url'), '/').'/';

    return response()->view('sitemap', compact('homeUrl'), 200, [
        'Content-Type' => 'application/xml; charset=UTF-8',
    ]);
})->name('sitemap');

Route::get('/robots.txt', function () {
    $sitemapUrl = rtrim(config('app.url'), '/').'/sitemap.xml';

    return response("User-agent: *\nAllow: /\nSitemap: {$sitemapUrl}\n")
        ->header('Content-Type', 'text/plain; charset=UTF-8');
})->name('robots');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', fn () => Inertia::render('Auth/Login', [
        'email' => old('email', ''),
        'urls' => [
            'home' => route('home'),
            'loginStore' => route('login.store'),
            'google' => route('google.redirect'),
            'forgotPassword' => route('password.request'),
            'register' => route('register'),
            'terms' => route('legal.terms'),
            'privacy' => route('legal.privacy'),
        ],
    ]))->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendPasswordResetOtp'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password', [AuthController::class, 'showPasswordReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
    Route::get('/register', function (Request $request) {
        if ($request->filled('wedding_date')) {
            $request->session()->put('registration_wedding_date', $request->query('wedding_date'));
        }

        return Inertia::render('Auth/Register', [
            'name' => old('name', ''),
            'email' => old('email', $request->query('email', '')),
            'urls' => [
                'home' => route('home'),
                'registerStore' => route('register.store'),
                'google' => route('google.redirect'),
                'login' => route('login'),
                'terms' => route('legal.terms'),
                'privacy' => route('legal.privacy'),
            ],
        ]);
    })->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::post('/auth/phone/request-otp', [AuthController::class, 'requestOtp'])->middleware('throttle:15,1')->name('otp.request');
    Route::post('/auth/phone/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:15,1')->name('otp.verify');
    Route::get('/auth/google/redirect', [AuthController::class, 'googleRedirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [AuthController::class, 'googleCallback'])->name('google.callback');
});

Route::get('/email/verify', fn () => Inertia::render('Auth/VerifyEmail', [
    'urls' => [
        'home' => route('home'),
        'logout' => route('logout'),
        'verificationSend' => route('verification.send'),
    ],
]))
    ->middleware('auth')
    ->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    return redirect()->route('onboarding');
})->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();

    return back()->with('status', 'Tautan verifikasi telah dikirim.');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware(['auth', 'absolute.session'])
    ->name('logout');

Route::middleware(['auth', 'absolute.session', 'verified.contact'])->group(function (): void {
    Route::middleware('password.change')->group(function (): void {
        Route::get('/onboarding', [AdminController::class, 'onboarding'])->name('onboarding');
        Route::post('/onboarding', [WeddingController::class, 'store'])->name('onboarding.store');
        Route::get('/dashboard', [PlannerController::class, 'show'])->defaults('page', 'dashboard')->name('dashboard');
    });
    foreach (['timeline', 'scenarios', 'budget', 'savings', 'gifts', 'documents', 'vendors', 'guests', 'rundown', 'playlist'] as $page) {
        Route::middleware('password.change')->group(function () use ($page): void {
            Route::get("/{$page}", [PlannerController::class, 'show'])
                ->defaults('page', $page)
                ->name("planner.{$page}");
        });
    }
    Route::get('/account/devices', [DeviceSessionController::class, 'index'])->name('devices.index');
    Route::delete('/account/devices/{sessionId}', [DeviceSessionController::class, 'destroy'])->name('devices.destroy');
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('account.password.update');

    Route::middleware(['password.change', 'wedding'])->group(function (): void {
        Route::get('/guests/invitation', [InvitationController::class, 'index'])->name('planner.invitation.index');
        Route::get('/guests/invitation/stats', [InvitationController::class, 'stats'])->name('planner.invitation.stats');
        Route::get('/guests/invitation/share', [InvitationShareController::class, 'index'])->name('planner.invitation.share');
        Route::post('/guests/invitation', [InvitationController::class, 'store'])->name('planner.invitation.store');
        Route::post('/guests/invitation/template', [InvitationDashboardController::class, 'updateTemplate'])->name('planner.invitation.template');
        Route::patch('/guests/invitation/slug', [InvitationDashboardController::class, 'updateSlug'])->name('planner.invitation.slug');
        Route::patch('/guests/invitation/wishes/{wish}', [InvitationDashboardController::class, 'updateWish'])->whereUuid('wish')->name('planner.invitation.wishes.update');
        Route::delete('/guests/invitation/wishes/{wish}', [InvitationDashboardController::class, 'destroyWish'])->whereUuid('wish')->name('planner.invitation.wishes.destroy');
        Route::post('/guests/{guest}/invitation/mark-sent', [InvitationShareController::class, 'markSent'])->name('planner.invitation.mark-sent');
        Route::get('/guests/invitation/templates/{template}/demo', [InvitationController::class, 'demo'])->name('planner.invitation.demo');
        Route::get('/guests/invitation/templates/{template}/render', [InvitationController::class, 'demoRender'])->name('planner.invitation.demo.render');
        Route::get('/guests/invitation/preview', [InvitationPreviewController::class, 'show'])->name('planner.invitation.preview');
        Route::get('/guests/invitation/edit/{step?}', [InvitationWizardController::class, 'edit'])->name('planner.invitation.edit');
        Route::patch('/guests/invitation/content', [InvitationWizardController::class, 'saveContent'])->name('planner.invitation.content');
        Route::patch('/guests/invitation/theme', [InvitationWizardController::class, 'saveTheme'])->name('planner.invitation.theme');
        Route::patch('/guests/invitation/music', [InvitationWizardController::class, 'saveMusic'])->name('planner.invitation.music');
        Route::post('/guests/invitation/music', [InvitationWizardController::class, 'uploadMusic'])->name('planner.invitation.music.upload');
        Route::post('/guests/invitation/publish', [InvitationPublishController::class, 'publish'])->name('planner.invitation.publish');
        Route::post('/guests/invitation/unpublish', [InvitationPublishController::class, 'unpublish'])->name('planner.invitation.unpublish');
        Route::post('/guests/invitation/assets', [InvitationAssetController::class, 'store'])->name('planner.invitation.assets.store');
        Route::patch('/guests/invitation/assets/{asset}', [InvitationAssetController::class, 'update'])->whereUuid('asset')->name('planner.invitation.assets.update');
        Route::delete('/guests/invitation/assets/{asset}', [InvitationAssetController::class, 'destroy'])->whereUuid('asset')->name('planner.invitation.assets.destroy');
        Route::post('/planner/agent/preview', [WeddingAgentController::class, 'preview'])->name('planner.agent.preview');
        Route::post('/planner/agent/execute', [WeddingAgentController::class, 'execute'])->name('planner.agent.execute');
        Route::get('/planner/agent/execute', fn (Request $request) => redirect()->back()->with('status', 'Konfirmasi AI harus dikirim melalui tombol konfirmasi.'));
        Route::get('/planner/playlist/search', PlaylistSearchController::class)
            ->middleware('throttle:30,1')
            ->name('planner.playlist.search');
        Route::post('/planner/timeline/reschedule', [PlannerResourceController::class, 'rescheduleTimeline'])->name('planner.timeline.reschedule');
        Route::post('/planner/vendor-recommendations/{vendorCatalogId}', [PlannerResourceController::class, 'addRecommendedVendor'])->whereUuid('vendorCatalogId')->name('planner.vendor-recommendations.store');
        Route::post('/planner/{resource}', [PlannerResourceController::class, 'store'])->name('planner.resources.store');
        Route::patch('/planner/{resource}/{id}', [PlannerResourceController::class, 'update'])->whereUuid('id')->name('planner.resources.update');
        Route::delete('/planner/{resource}/{id}', [PlannerResourceController::class, 'destroy'])->whereUuid('id')->name('planner.resources.destroy');
        Route::post('/planner/budget-items/{id}/payments', [PlannerResourceController::class, 'addPayment'])->whereUuid('id')->name('planner.payments.store');
        Route::post('/planner/budget-scenarios/{scenario}', [BudgetScenarioController::class, 'apply'])->whereUuid('scenario')->name('planner.scenarios.apply');
        Route::post('/planner/guests/import', [WeddingResourceController::class, 'importGuests'])->name('planner.guests.import');
        Route::patch('/planner/wedding', [PlannerResourceController::class, 'updateWedding'])->name('planner.wedding.update');
    });

    Route::prefix('admin')->name('admin.')->middleware(['password.change', 'admin'])->group(function (): void {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/master-data/{section}', [AdminController::class, 'masterData'])->name('master-data.index');
        Route::post('/master-data/{section}', [AdminController::class, 'storeMasterData'])->name('master-data.store');
        Route::put('/master-data/{section}/{id}', [AdminController::class, 'updateMasterData'])->whereUuid('id')->name('master-data.update');
        Route::delete('/master-data/{section}/{id}', [AdminController::class, 'destroyMasterData'])->whereUuid('id')->name('master-data.destroy');
        Route::get('/wedding-organizer-inquiries', [AdminController::class, 'weddingOrganizerInquiries'])->name('wedding-organizer-inquiries.index');
        Route::post('/invitations/{invitation}/suspend', [InvitationModerationController::class, 'suspend'])->whereUuid('invitation')->name('invitations.suspend');
        Route::post('/invitations/{invitation}/restore', [InvitationModerationController::class, 'restore'])->whereUuid('invitation')->name('invitations.restore');
        Route::get('/users', [AdminController::class, 'users'])->name('users.index');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
        Route::put('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
        Route::put('/settings/donation-prompt', [AdminController::class, 'updateDonationPromptSettings'])->name('settings.donation-prompt.update');
        Route::put('/settings/promotion', [AdminController::class, 'updatePromotionSettings'])->name('settings.promotion.update');
        Route::put('/settings/wedding-organizer', [AdminController::class, 'updateWeddingOrganizerSettings'])->name('settings.wedding-organizer.update');
        Route::put('/settings/ad-tracking', [AdminController::class, 'updateAdTrackingSettings'])->name('settings.ad-tracking.update');
        Route::put('/settings/adsense', [AdminController::class, 'updateAdSenseSettings'])->name('settings.adsense.update');
        Route::put('/settings/ai-assistant', [AdminController::class, 'updateAiAssistantSettings'])->name('settings.ai-assistant.update');
    });
});

Route::prefix('api/v1/auth')->middleware('guest')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/phone/request-otp', [AuthController::class, 'requestOtp'])->middleware('throttle:15,1');
    Route::post('/phone/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:15,1');
    Route::get('/google/redirect', [AuthController::class, 'googleRedirect']);
    Route::get('/google/callback', [AuthController::class, 'googleCallback']);
});

Route::prefix('api/v1/auth')->middleware(['auth', 'absolute.session'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::prefix('api/v1')->middleware(['auth', 'absolute.session', 'verified.contact'])->group(function (): void {
    Route::get('/cities', CityController::class);
    Route::get('/wedding', [WeddingController::class, 'show']);
    Route::post('/wedding', [WeddingController::class, 'store']);
    Route::patch('/wedding', [WeddingController::class, 'update'])->middleware('wedding');
    Route::get('/dashboard/summary', DashboardController::class)->middleware('wedding');

    Route::get('/budget-scenarios', [BudgetScenarioController::class, 'index']);
    Route::get('/budget-scenarios/{scenario}', [BudgetScenarioController::class, 'show']);
    Route::post('/budget-scenarios/{scenario}/apply', [BudgetScenarioController::class, 'apply'])->middleware('wedding');

    Route::get('/devices', [DeviceSessionController::class, 'index']);
    Route::delete('/devices/{sessionId}', [DeviceSessionController::class, 'destroy']);

    Route::middleware('wedding')->group(function (): void {
        Route::post('/agent/preview', [WeddingAgentController::class, 'preview']);
        Route::post('/agent/execute', [WeddingAgentController::class, 'execute']);
        $resources = [
            'timeline-tasks',
            'budget-items',
            'savings-entries',
            'gift-items',
            'admin-documents',
            'vendors',
            'guests',
            'rundown-items',
            'playlist-songs',
        ];

        foreach ($resources as $resource) {
            Route::get("/{$resource}", [WeddingResourceController::class, 'index'])->defaults('resource', $resource);
            Route::post("/{$resource}", [WeddingResourceController::class, 'store'])->defaults('resource', $resource);
            Route::get("/{$resource}/{id}", [WeddingResourceController::class, 'show'])->whereUuid('id')->defaults('resource', $resource);
            Route::patch("/{$resource}/{id}", [WeddingResourceController::class, 'update'])->whereUuid('id')->defaults('resource', $resource);
            Route::delete("/{$resource}/{id}", [WeddingResourceController::class, 'destroy'])->whereUuid('id')->defaults('resource', $resource);
        }

        Route::post('/budget-items/{id}/payments', [WeddingResourceController::class, 'addPayment'])->whereUuid('id');
        Route::post('/guests/import', [WeddingResourceController::class, 'importGuests']);
        Route::get('/guests/export', [WeddingResourceController::class, 'exportGuests']);
        Route::post('/{resource}/reorder', [WeddingResourceController::class, 'reorder'])
            ->whereIn('resource', ['rundown-items', 'playlist-songs']);
    });
});
