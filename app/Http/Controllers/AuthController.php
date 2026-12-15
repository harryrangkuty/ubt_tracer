<?php

namespace App\Http\Controllers;

use App\Http\Middleware\Sso;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
    }

    public function user()
    {
        return request()->user();
    }

    /**
     * Tidak ada halaman login: langsung diarahkan ke SSO SI-DARA.
     * Setelah login, SI-DARA mengembalikan ke "/" dan middleware check-access memasukkan pengguna otomatis.
     */
    public function login()
    {
        return redirect()->away(Sso::getLoginLink());
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $logoutLink = config('services.sidara.url') . '/sso/logout?redirect_uri=' . urlencode(url('/'));

        return redirect()->away($logoutLink);
    }
}
