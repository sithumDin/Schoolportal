<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\SetLocale;
use App\Models\SchoolClass;
use App\Policies\SchoolClassPolicy;
use App\Services\NullOtpVerifier;
use App\Services\OtpVerifier;
use App\Services\SchoolSettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SchoolSettings::class);
        $this->app->bind(OtpVerifier::class, NullOtpVerifier::class);
    }

    public function boot(): void
    {
        Gate::policy(SchoolClass::class, SchoolClassPolicy::class);
        Password::defaults(fn () => Password::min(8));
        Model::preventLazyLoading(! $this->app->isProduction());
        Paginator::useTailwind();
        // Account setup: slow down guessing of NIC + teacher number pairs.
        RateLimiter::for('setup', fn (Request $request) => [
            Limit::perMinute(5)->by('m:'.$request->ip()),
            Limit::perHour(30)->by('h:'.$request->ip()),
        ]);
        Blade::anonymousComponentPath(resource_path('views/layouts'), 'layouts');

        // Re-checked on every Livewire request, not only on first page load.
        Livewire::addPersistentMiddleware([
            SetLocale::class, EnsureAccountIsActive::class, EnsurePasswordChanged::class, EnsureAdmin::class,
        ]);
    }
}
