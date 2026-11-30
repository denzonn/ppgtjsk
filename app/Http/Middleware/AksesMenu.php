<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Tolak route admin di luar menu yang diizinkan untuk akun ini (users.akses, diatur di menu Akun). */
class AksesMenu
{
    const PESAN = 'Akun Anda tidak punya akses ke menu ini.';

    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->bolehAkses($request->route()?->getName()) !== false) {
            return $next($request);
        }
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => self::PESAN], 403);
        }

        return redirect()->route('dashboard')->with('error', self::PESAN);
    }
}
