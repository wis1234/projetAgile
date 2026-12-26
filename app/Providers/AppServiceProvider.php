<?php

namespace App\Providers;

use App\Models\TaskComment;
use App\Observers\TaskCommentObserver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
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
        Vite::prefetch(concurrency: 3);

        TaskComment::observe(TaskCommentObserver::class);

        // Filet de sécurité : la Gate admin-only existe toujours (AuthServiceProvider peut la redéfinir).
        if (!Gate::has('admin-only')) {
            Gate::define('admin-only', fn ($user) => $user && $user->hasAdminAccess());
        }

        // Gates du module Recrutement CKDev (définies ici car AuthServiceProvider n'est pas chargé dans bootstrap/providers.php).
        // Restriction de rôle retirée à la demande : tout utilisateur ProJA authentifié y a accès.
        if (!Gate::has('manage-recruitment')) {
            Gate::define('manage-recruitment', fn ($user) => (bool) $user);
        }

        if (!Gate::has('admin-recruitment')) {
            Gate::define('admin-recruitment', fn ($user) => (bool) $user);
        }
    }
}
