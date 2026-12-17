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
                $user->loadMissing(['roles', 'studyProgram:id,name,level', 'faculty:id,code,name']);

                $view->with('authUser', [
                    'id' => $user->id,
                    'identifier' => $user->identifier,
                    'name' => $user->name,
                    'email' => $user->email,
                    'photo' => $user->photo,
                    'scope' => $user->studyProgram?->full_name ?? $user->faculty?->code,
                    'roles' => $user->roles->pluck('name'),
                    'role_label' => $user->roles->map(fn ($r) => \Illuminate\Support\Str::headline($r->name))->implode(', '),
                    'permissions' => $user->hasRole('superadmin') ? \Spatie\Permission\Models\Permission::pluck('name') : $user->getAllPermissions()->pluck('name'),
                ]);
            } else {
                $view->with('authUser', null);
            }
        });
    }
}
