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

            // Force PostgreSQL in production (Render uses PostgreSQL, not MySQL)
            // This prevents accidental MySQL connection when DB_CONNECTION is misconfigured
            if (config('database.default') === 'mysql' && env('DB_CONNECTION') === 'mysql') {
                // Override to PostgreSQL if we detect we're on Render (has render.com in host)
                $host = request()->getHost();
                if (str_contains($host, 'render.com') || str_contains($host, 'onrender.com')) {
                    config(['database.default' => 'pgsql']);
                }
            }
        }
    }
}
