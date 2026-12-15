<?php

namespace App\Http\Middleware;

use App\Models\MasterData\Alumni;
use Closure;
use Illuminate\Http\Request;

/**
 * Sesi portal alumni (terpisah dari user admin).
 * Alumni masuk lewat akun SSO SI-DARA (otomatis bila token ada) atau tautan undangan survei.
 */
class AlumniPortal
{
    public function handle(Request $request, Closure $next)
    {
        $id = session('alumni_id');
        $alumni = $id ? Alumni::with('studyProgram.faculty')->find($id) : null;

        // belum ada sesi portal: coba masuk otomatis dari token SSO SI-DARA
        if (! $alumni && ($login = Sso::setLogin())) {
            $alumni = Sso::findAlumni($login->payload);
            if ($alumni) {
                Sso::loginAlumni($alumni);
                $alumni->load('studyProgram.faculty');
            } elseif (! $request->expectsJson()) {
                return redirect('/')->with('error', 'Akun SI-DARA Anda tidak terdaftar sebagai alumni. Hubungi admin tracer study bila ini keliru.');
            }
        }

        if (! $alumni) {
            session()->forget('alumni_id');
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan masuk kembali ke portal alumni.'], 401);
            }

            // belum login SSO: langsung ke halaman login SI-DARA
            return redirect()->away(Sso::getLoginLink());
        }

        $request->attributes->set('alumni', $alumni);
        view()->share('portalAlumni', $alumni);

        return $next($request);
    }
}
