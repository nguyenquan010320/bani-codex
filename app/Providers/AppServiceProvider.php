<?php

namespace App\Providers;

use App\Support\SiteProfile;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SiteProfile::class);
    }

    public function boot(): void
    {
        RateLimiter::for('inquiries', fn (Request $request) => Limit::perMinute(20)->by($request->ip())
            ->response(fn (Request $request, array $headers) => response(
                'Bạn đã gửi quá nhiều yêu cầu. Vui lòng thử lại sau.',
                429,
                $headers
            )));
        RateLimiter::for('staff-login', function (Request $request): array {
            $email = $request->input('email');
            $account = is_string($email) ? mb_strtolower($email) : '';

            return [
                Limit::perMinute(25)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('account:'.hash('sha256', $account.'|'.$request->ip())),
            ];
        });
    }
}
