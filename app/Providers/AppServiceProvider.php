<?php

namespace App\Providers;

use App\Contracts\OtpSender;
use App\Services\HttpOtpSender;
use App\Services\LogOtpSender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(OtpSender::class, function (): OtpSender {
            return match (config('services.otp.driver')) {
                'http' => new HttpOtpSender,
                'log' => app()->environment(['local', 'testing'])
                    ? new LogOtpSender
                    : throw new LogicException('OTP log driver is only available in local and testing environments.'),
                default => throw new LogicException('Configure OTP_DRIVER as "http" or "log".'),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        View::composer(['landing', 'layouts.auth', 'layouts.planner', 'planner.pages.dashboard'], function ($view): void {
            $settings = DB::table('app_settings')
                ->whereIn('key', [
                    'ad_tracking_enabled',
                    'meta_pixel_id',
                    'tiktok_pixel_id',
                    'google_ads_conversion_id',
                    'google_ads_conversion_label',
                    'adsense_enabled',
                    'adsense_publisher_id',
                    'adsense_landing_slot_id',
                    'adsense_dashboard_slot_id',
                    'ai_assistant_enabled',
                ])
                ->pluck('value', 'key');

            $aiAssistantEnabled = $settings->has('ai_assistant_enabled')
                ? $settings->get('ai_assistant_enabled') === '1'
                : true;

            $view->with('aiAssistantEnabled', $aiAssistantEnabled);

            $view->with('adTracking', [
                'enabled' => $settings->get('ad_tracking_enabled') === '1',
                'meta_pixel_id' => $settings->get('meta_pixel_id', ''),
                'tiktok_pixel_id' => $settings->get('tiktok_pixel_id', ''),
                'google_ads_conversion_id' => $settings->get('google_ads_conversion_id', ''),
                'google_ads_conversion_label' => $settings->get('google_ads_conversion_label', ''),
            ]);
            $view->with('adSense', [
                'enabled' => $settings->get('adsense_enabled') === '1',
                'publisher_id' => $settings->get('adsense_publisher_id', ''),
                'landing_slot_id' => $settings->get('adsense_landing_slot_id', ''),
                'dashboard_slot_id' => $settings->get('adsense_dashboard_slot_id', ''),
            ]);
        });
    }
}
