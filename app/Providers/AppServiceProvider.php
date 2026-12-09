<?php

namespace App\Providers;

use App\Http\Responses\Auth\LoginResponse;
use App\Http\Responses\Auth\LogoutResponse;
use App\Policies\RolePolicy;
use Filament\Http\Responses\Auth\Contracts\LoginResponse as LoginResponseContract;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LoginResponseContract::class, LoginResponse::class);
        $this->app->bind(LogoutResponseContract::class, LogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Spatie's Role model lives outside App\Models, so its policy is registered by hand.
        Gate::policy(Role::class, RolePolicy::class);

        // N+1 guard: outside production a relation read without eager loading throws, so tests catch it.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Pages that show MCQs, chapters or facts: far more than a student reads in a minute,
        // but it stops a script from copying the bank page by page. One count per student.
        RateLimiter::for('content', fn (Request $request): Limit => Limit::perMinute(90)->by('content:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }
}
