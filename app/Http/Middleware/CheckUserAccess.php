<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman depan (pola SIA/SIAKAD): bila token SSO SI-DARA ada dan belum masuk, langsung masuk otomatis.
 * Pengguna yang sudah masuk tetap bisa membuka halaman depan (menu Beranda).
 * - Akun terdaftar di aplikasi (pengelola)  -> dashboard
 * - Akun alumni                             -> portal alumni
 * - Selain itu                              -> tetap di halaman depan + pesan tidak punya akses
 */
class CheckUserAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        // sudah masuk (pengelola atau alumni): halaman depan tetap bisa dibuka lewat menu Beranda
        if (auth()->check() || session('alumni_id')) {
            return $next($request);
        }

        if ($authenticated = Sso::setLogin()) {
            $user = User::where('sso_id', $authenticated->payload->id)->first();

            if ($user && $user->canAccessPanel()) {
                auth()->login($user);

                return redirect(RouteServiceProvider::HOME);
            }

            if ($alumni = Sso::findAlumni($authenticated->payload)) {
                Sso::loginAlumni($alumni);

                return redirect()->route('portal.home');
            }

            session()->now('error', 'Akun SI-DARA Anda tidak memiliki akses ke Tracer Study. Portal ini untuk alumni; akun pengelola harus didaftarkan oleh admin.');
        }

        return $next($request);
    }
}
