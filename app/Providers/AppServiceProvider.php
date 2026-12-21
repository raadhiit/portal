<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\AnnouncementAttachment;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\DocumentVersion;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\PortalApp;
use App\Models\SiteSetting;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Policies\RolePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // superadmin has every permission; everyone else falls through to policies.
        Gate::before(fn (User $user) => $user->is_active && $user->hasRole('superadmin') ? true : null);

        // Policies for App\Models are auto-discovered; Spatie's Role lives elsewhere.
        Gate::policy(Role::class, RolePolicy::class);

        foreach ([
            User::class, Role::class, PortalApp::class, Entity::class, SiteSetting::class,
            Employee::class, Announcement::class, AnnouncementAttachment::class,
            Document::class, DocumentCategory::class, DocumentVersion::class,
        ] as $model) {
            $model::observe(AuditObserver::class);
        }

        // Layout and error pages (incl. 404) always need $site.
        View::composer(['layouts.app', 'errors::*', 'errors.*'], function ($view) {
            if (! array_key_exists('site', $view->getData())) {
                $view->with('site', SiteSetting::view());
            }
        });
    }
}
