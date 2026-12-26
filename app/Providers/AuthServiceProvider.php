<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use App\Models\Project;
use App\Policies\ProjectPolicy;
use App\Models\Task;
use App\Policies\TaskPolicy;
use App\Models\Sprint;
use App\Policies\SprintPolicy;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Models\School;
use App\Policies\SchoolPolicy;
use App\Models\File;
use App\Policies\FilePolicy;
use App\Models\Recruitment;
use App\Policies\RecruitmentPolicy;

class AuthServiceProvider extends \Illuminate\Auth\AuthServiceProvider
{
    /**
     * The application's policies.
     *
     * @var array
     */
    protected $policies = [
        Project::class => ProjectPolicy::class,
        Task::class => TaskPolicy::class,
        Sprint::class => SprintPolicy::class,
        User::class => UserPolicy::class,
        School::class => SchoolPolicy::class,
        File::class => FilePolicy::class,
        Message::class => MessagePolicy::class,
        AuditLog::class => AuditLogPolicy::class,
        Recruitment::class => RecruitmentPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        Gate::define('admin-only', function ($user) {
            if ($user->email === 'ronaldoagbohou@gmail.com') {
                return true;
            }

            // Source unique : User::hasAdminAccess() normalise la casse/les espaces et gère
            // admin, superadmin, super_admin, administrator, ainsi que les rôles Spatie.
            if (method_exists($user, 'hasAdminAccess')) {
                return $user->hasAdminAccess();
            }

            return strtolower(trim((string) $user->role)) === 'admin'
                || (method_exists($user, 'hasRole') && $user->hasRole('admin'));
        });

        // Définition des capacités spécifiques pour les écoles
        Gate::define('manage-school-hosts', function (User $user, School $school) {
            return $user->can('manageHosts', $school);
        });

        // Accès au module de gestion du recrutement (CKDev Gender Norms)
        Gate::define('manage-recruitment', function (User $user) {
            if ($user->isQuizCandidateOnly()) {
                return false;
            }

            if ($user->email === 'ronaldoagbohou@gmail.com' || $user->hasAdminAccess()) {
                return true;
            }

            if ($user->hasRole('manager') || strtolower(trim((string) $user->role)) === 'manager') {
                return true;
            }

            try {
                return $user->hasAnyPermission([
                    'view recruitment_applications',
                    'edit recruitment_applications',
                    'manage recruitment_management',
                ]);
            } catch (\Throwable) {
                return false;
            }
        });

        Gate::define('admin-recruitment', function (User $user) {
            if ($user->isQuizCandidateOnly()) {
                return false;
            }

            if ($user->email === 'ronaldoagbohou@gmail.com' || $user->hasAdminAccess()) {
                return true;
            }

            try {
                return $user->hasPermissionTo('manage recruitment_settings');
            } catch (\Throwable) {
                return false;
            }
        });
    }
}