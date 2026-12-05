<?php

namespace App\Providers;

use App\Contracts\OtpSender;
use App\Services\HttpOtpSender;
use App\Services\LogOtpSender;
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
        //
    }
}
