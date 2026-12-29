<?php

namespace App\Providers;

use App\Models\Media;
use App\Policies\MediaPolicy;
use App\Services\JwtService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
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
        // Guard `api` memakai driver jwt yang membaca Bearer token dari request.
        Auth::viaRequest('jwt', fn ($request) => app(JwtService::class)->authenticate($request));

        Gate::policy(Media::class, MediaPolicy::class);
    }
}
