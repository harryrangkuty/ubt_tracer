<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\View;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        View::composer('*', function ($view) {
            $user = auth()->user();

            if ($user) {
                $user->loadMissing(['roles', 'activeRole', 'studyProgram:id,name,level', 'faculty:id,code,name']);

                $view->with('authUser', [
                    'id' => $user->id,
                    'identifier' => $user->identifier,
                    'name' => $user->name,
                    'email' => $user->email,
                    'photo' => $user->photo,
                    'active_role_id' => $user->active_role_id,
                    'active_role' => $user->activeRole ? ['id' => $user->activeRole->id, 'name' => $user->activeRole->name, 'display_name' => \Illuminate\Support\Str::headline($user->activeRole->name)] : null,
                    'role_list' => $user->roles->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'display_name' => \Illuminate\Support\Str::headline($r->name)]),
                    'scope' => $user->studyProgram?->full_name ?? $user->faculty?->code,
                    'roles' => $user->roles->pluck('name'),
                    'permissions' => $user->hasRole('superadmin') ? \Spatie\Permission\Models\Permission::pluck('name') : $user->getAllPermissions()->pluck('name'),
                ]);
            } else {
                $view->with('authUser', null);
            }
        });
    }
}
