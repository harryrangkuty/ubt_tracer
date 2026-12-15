<?php

namespace App\Http\Middleware;

use App\Models\ApplicationMenu;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Cek akses berdasarkan menu aplikasi.
 * Nama route modul = url menu (mis. 'alumni', 'alumni.read', 'alumni.write' -> menu 'alumni').
 * Akses diberikan bila user punya salah satu permission yang terhubung ke menu.
 */
class CheckMenuPermission
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $routeName = (string) Route::currentRouteName();
        $base = explode('.', $routeName)[0];

        $menu = ApplicationMenu::with('permissions:id,name')->where('url', $base)->first();

        if (! $menu || ($user && $user->hasRole('superadmin'))) {
            return $next($request);
        }

        $required = $menu->permissions->pluck('name');
        if ($menu->permission) {
            $required->push($menu->permission);
        }

        if ($required->isNotEmpty()) {
            $allowed = $user && $required->contains(fn ($p) => $user->can($p));
            if (! $allowed) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['message' => 'Anda tidak memiliki akses ke menu ini.'], 403);
                }
                abort(403, 'Anda tidak memiliki akses ke menu ini.');
            }
        }

        return $next($request);
    }
}
