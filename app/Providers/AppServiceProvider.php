<?php

namespace App\Providers;

use App\Models\Comment;
use App\Models\Discussion;
use App\Policies\CommentPolicy;
use App\Policies\DiscussionPolicy;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Discussion::class => DiscussionPolicy::class,
        Comment::class => CommentPolicy::class,
    ];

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
        // Force HTTPS in production
        // Check if we're behind a proxy (like Render) that uses HTTPS
        if (config('app.env') === 'production') {
            // Force HTTPS if:
            // 1. APP_URL is set to HTTPS, OR
            // 2. We're behind a proxy that indicates HTTPS (common on Render)
            $shouldForceHttps = str_starts_with(config('app.url', ''), 'https://') ||
                request()->header('X-Forwarded-Proto') === 'https' ||
                request()->secure();

            if ($shouldForceHttps) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        }
    }
}
