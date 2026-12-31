<?php

use App\Http\Controllers\Account\DeviceSessionController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Api\BudgetScenarioController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\WeddingController;
use App\Http\Controllers\Api\WeddingResourceController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BannerTrackingController;
use App\Http\Controllers\LandingEventController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PartnerInvitationController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\PlannerResourceController;
use App\Http\Controllers\PlaylistSearchController;
use App\Http\Controllers\ProController;
use App\Http\Controllers\ProOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WeddingAgentController;
use App\Http\Controllers\WeddingOrganizerInquiryController;
use App\Http\Middleware\TrackDailyVisitors;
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
    $adSenseSettings = DB::table('app_settings')
        ->whereIn('key', ['adsense_enabled', 'adsense_publisher_id', 'adsense_landing_slot_id'])
        ->pluck('value', 'key');

    // Bukti sosial dari data asli (bukan angka karangan): jumlah pasangan,
    // vendor katalog yang sudah terbit, dan kota jangkauannya. Selama fase
    // launching (pengguna & vendor masih sedikit) landing menonjolkan metrik
    // yang sudah tersedia sejak hari pertama: kota pilihan & kategori vendor.
    $publishedVendors = DB::table('vendor_catalog')->where('status', 'published');
    $coupleCount = DB::table('weddings')->count();
    $vendorCount = (clone $publishedVendors)->count();
    $vendorCityCount = (clone $publishedVendors)->whereNotNull('city_id')->distinct()->count('city_id');
    $featuredVendors = (clone $publishedVendors)
        ->leftJoin('cities', 'cities.id', '=', 'vendor_catalog.city_id')
        ->leftJoin('vendor_categories', 'vendor_categories.id', '=', 'vendor_catalog.vendor_category_id')
        ->orderByDesc('vendor_catalog.is_featured')
        ->orderBy('vendor_catalog.name')
        ->limit(6)
        ->get(['vendor_catalog.name', 'cities.name as city_name', 'vendor_categories.name as category_name']);

    return Inertia::render('Landing/Index', [
        'urls' => [
            'home' => route('home'),
            'login' => route('login'),
            'register' => route('register'),
            'trackEvent' => route('landing-events.store'),
            'organizerInquiry' => route('wedding-organizer.inquiries.store'),
        ],
        'adSense' => [
            'enabled' => $adSenseSettings->get('adsense_enabled') === '1',
            'publisherId' => (string) $adSenseSettings->get('adsense_publisher_id', ''),
            'landingSlotId' => (string) $adSenseSettings->get('adsense_landing_slot_id', ''),
        ],
        'socialProof' => [
            'launching' => $coupleCount < 10 && $vendorCount < 10,
            'couples' => $coupleCount,
            'vendors' => $vendorCount,
            'cities' => $vendorCityCount > 0
                ? $vendorCityCount
                : DB::table('weddings')->whereNotNull('venue_city_id')->distinct()->count('venue_city_id'),
            'citiesAvailable' => DB::table('cities')->count(),
            'vendorCategoryCount' => DB::table('vendor_categories')->count(),
            'vendorCategories' => DB::table('vendor_categories')->orderBy('sort_order')->orderBy('name')->pluck('name')->take(8)->all(),
            'featuredVendors' => $featuredVendors->map(fn ($vendor) => [
                'name' => $vendor->name,
                'category' => $vendor->category_name,
                'city' => $vendor->city_name,
            ])->all(),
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
})->middleware(TrackDailyVisitors::class)->name('home');

Route::post('/events/track', [LandingEventController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('landing-events.store');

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
    $baseUrl = rtrim(config('app.url'), '/');
    $homeUrl = $baseUrl.'/';
    $termsUrl = route('legal.terms');
    $privacyUrl = route('legal.privacy');

    return response()->view('sitemap', compact('homeUrl', 'termsUrl', 'privacyUrl'), 200, [
        'Content-Type' => 'application/xml; charset=UTF-8',
    ]);
})->name('sitemap');

Route::get('/robots.txt', function () {
    $sitemapUrl = rtrim(config('app.url'), '/').'/sitemap.xml';

    return response("User-agent: *\nAllow: /\nSitemap: {$sitemapUrl}\n")
        ->header('Content-Type', 'text/plain; charset=UTF-8');
})->name('robots');

Route::post('/payments/midtrans/notification', [MidtransNotificationController::class, 'handle'])
    ->name('payments.midtrans.notification');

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

Route::get('/invite/{token}', [PartnerInvitationController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('invite.show');
Route::post('/invite/{token}/accept', [PartnerInvitationController::class, 'accept'])
    ->middleware(['auth', 'absolute.session', 'verified.contact', 'throttle:20,1'])
    ->name('invite.accept');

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

    return redirect()->intended(route('onboarding'));
})->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();

    return back()->with('status', 'Tautan verifikasi telah dikirim.');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware(['auth', 'absolute.session'])
    ->name('logout');

Route::get('/firebase-messaging-sw.js', function () {
    $config = \App\Support\FirebaseConfig::webConfig();
    abort_if($config === null, 404);

    return response()
        ->view('firebase-messaging-sw', ['configJson' => json_encode($config)])
        ->header('Content-Type', 'application/javascript');
})->name('firebase-messaging-sw');

Route::middleware(['auth', 'absolute.session', 'verified.contact'])->group(function (): void {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/firebase-token', [NotificationController::class, 'registerFirebaseToken'])->name('notifications.firebase-token');
    Route::post('/notifications/{notificationId}/read', [NotificationController::class, 'markRead'])->whereUuid('notificationId')->name('notifications.read');
    Route::post('/banners/{banner}/impression', [BannerTrackingController::class, 'impression'])->whereUuid('banner')->middleware('throttle:120,1')->name('banners.impression');
    Route::post('/banners/{banner}/click', [BannerTrackingController::class, 'click'])->whereUuid('banner')->middleware('throttle:120,1')->name('banners.click');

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
        Route::get('/account/partner', [PartnerInvitationController::class, 'index'])->name('partner.index');
        Route::post('/account/partner/invitations', [PartnerInvitationController::class, 'store'])->name('partner.invitations.store');
        Route::delete('/account/partner/invitations/{invitation}', [PartnerInvitationController::class, 'destroy'])
            ->whereUuid('invitation')
            ->name('partner.invitations.destroy');
        Route::delete('/account/partner/member', [PartnerInvitationController::class, 'removePartner'])
            ->name('partner.member.destroy');
    });

    Route::middleware('password.change')->group(function (): void {
        Route::get('/report', [ReportController::class, 'index'])->name('planner.report');
        Route::get('/paket-berbayar', [ProController::class, 'index'])->name('planner.pro');
    });

    Route::middleware(['password.change', 'wedding'])->group(function (): void {
        Route::post('/planner/pro/orders', [ProOrderController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('planner.pro.orders.store');
        Route::post('/planner/pro/orders/check', [ProOrderController::class, 'checkStatus'])
            ->middleware('throttle:10,1')
            ->name('planner.pro.orders.check');
        Route::post('/planner/pro/orders/cancel', [ProOrderController::class, 'cancel'])
            ->middleware('throttle:10,1')
            ->name('planner.pro.orders.cancel');
        Route::get('/planner/report/pdf', [ReportController::class, 'pdf'])
            ->middleware('throttle:10,1')
            ->name('planner.report.pdf');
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
        Route::post('/planner/budget-scenarios/custom', [BudgetScenarioController::class, 'applyCustom'])
            ->middleware('throttle:10,1')
            ->name('planner.scenarios.apply-custom');
        Route::post('/planner/budget-scenarios/{scenario}', [BudgetScenarioController::class, 'apply'])->whereUuid('scenario')->name('planner.scenarios.apply');
        Route::post('/planner/guests/import', [WeddingResourceController::class, 'importGuests'])->name('planner.guests.import');
        Route::patch('/planner/wedding', [PlannerResourceController::class, 'updateWedding'])->name('planner.wedding.update');
    });

    Route::prefix('admin')->name('admin.')->middleware(['password.change', 'admin'])->group(function (): void {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/monitoring', [AdminController::class, 'monitoring'])->name('monitoring.index');
        Route::get('/user-monitoring', [AdminController::class, 'userMonitoring'])->name('user-monitoring.index');
        Route::get('/notifications', [AdminController::class, 'notifications'])->name('notifications.index');
        Route::post('/notifications/send', [AdminController::class, 'sendNotification'])->name('notifications.send');
        Route::get('/master-data/{section}', [AdminController::class, 'masterData'])->name('master-data.index');
        Route::post('/master-data/{section}', [AdminController::class, 'storeMasterData'])->name('master-data.store');
        Route::put('/master-data/{section}/{id}', [AdminController::class, 'updateMasterData'])->whereUuid('id')->name('master-data.update');
        Route::delete('/master-data/{section}/{id}', [AdminController::class, 'destroyMasterData'])->whereUuid('id')->name('master-data.destroy');
        Route::get('/wedding-organizer-inquiries', [AdminController::class, 'weddingOrganizerInquiries'])->name('wedding-organizer-inquiries.index');
        Route::get('/banners', [AdminController::class, 'banners'])->name('banners.index');
        Route::post('/banners', [AdminController::class, 'storeBanner'])->name('banners.store');
        Route::put('/banners/{banner}', [AdminController::class, 'updateBanner'])->whereUuid('banner')->name('banners.update');
        Route::delete('/banners/{banner}', [AdminController::class, 'destroyBanner'])->whereUuid('banner')->name('banners.destroy');
        Route::get('/users', [AdminController::class, 'users'])->name('users.index');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');
        Route::get('/weddings', [AdminController::class, 'weddings'])->name('weddings.index');
        Route::put('/weddings/{wedding}/pro', [AdminController::class, 'activateWeddingPro'])->whereUuid('wedding')->name('weddings.pro.activate');
        Route::delete('/weddings/{wedding}/pro', [AdminController::class, 'revokeWeddingPro'])->whereUuid('wedding')->name('weddings.pro.revoke');
        Route::get('/pro-orders', [AdminController::class, 'proOrders'])->name('pro-orders.index');
        Route::post('/pro-orders/{order}/recheck', [AdminController::class, 'recheckProOrder'])->whereUuid('order')->name('pro-orders.recheck');
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
        Route::put('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
        Route::put('/settings/donation-prompt', [AdminController::class, 'updateDonationPromptSettings'])->name('settings.donation-prompt.update');
        Route::put('/settings/promotion', [AdminController::class, 'updatePromotionSettings'])->name('settings.promotion.update');
        Route::put('/settings/pro-report', [AdminController::class, 'updateProReportSettings'])->name('settings.pro-report.update');
        Route::put('/settings/midtrans', [AdminController::class, 'updateMidtransSettings'])->name('settings.midtrans.update');
        Route::put('/settings/wedding-organizer', [AdminController::class, 'updateWeddingOrganizerSettings'])->name('settings.wedding-organizer.update');
        Route::put('/settings/ad-tracking', [AdminController::class, 'updateAdTrackingSettings'])->name('settings.ad-tracking.update');
        Route::put('/settings/adsense', [AdminController::class, 'updateAdSenseSettings'])->name('settings.adsense.update');
        Route::put('/settings/ai-assistant', [AdminController::class, 'updateAiAssistantSettings'])->name('settings.ai-assistant.update');
        Route::put('/settings/app-theme', [AdminController::class, 'updateAppThemeSettings'])->name('settings.app-theme.update');
        Route::put('/settings/firebase', [AdminController::class, 'updateFirebaseSettings'])->name('settings.firebase.update');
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
