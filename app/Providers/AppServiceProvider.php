<?php

namespace App\Providers;

use App\Models\User;
use App\Models\VillageProfile;
use App\SiteContent;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            if (str_contains($ability, '.')) {
                return $user->hasPermission($ability) ? true : null;
            }

            return null;
        });

        view()->composer(['layouts.app', 'components.site-header', 'layouts.workspace-shell'], function (View $view): void {
            $view->with('siteSettings', SiteContent::settings());
            if ($view->name() === 'layouts.workspace-shell') {
                return;
            }

            $view->with('footerProfile', $view->getData()['profile'] ?? VillageProfile::query()->first());
        });
    }
}
