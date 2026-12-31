<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Announcement;
use App\Models\ComplaintTicket;
use App\Models\User;
use App\Policies\AnnouncementPolicy;
use App\Policies\ComplaintTicketPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Announcement::class, AnnouncementPolicy::class);
        Gate::policy(ComplaintTicket::class, ComplaintTicketPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        RateLimiter::for('create-ticket', function (Request $request) {
            return Limit::perMinutes(5, 5)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('register-student', function (Request $request) {
            return Limit::perMinutes(10, 5)->by((string) $request->ip());
        });
    }
}
