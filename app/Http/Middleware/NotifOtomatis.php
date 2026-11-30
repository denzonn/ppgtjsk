<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Simpan/ubah/hapus di admin yang berakhir redirect tanpa pesan → beri pesan sukses bawaan (tampil sebagai toast).
 * Pesan dari controller (->with('success'|'error'|...)) dan error validasi tetap diutamakan.
 */
class NotifOtomatis
{
    public function handle(Request $request, Closure $next)
    {
        $res = $next($request);

        if ($request->isMethodSafe() || $request->expectsJson() || ! $res->isRedirection() || ! $request->hasSession()) {
            return $res;
        }
        $sesi = $request->session();
        foreach (['success', 'error', 'warning', 'info', 'errors'] as $k) {
            if ($sesi->has($k)) {
                return $res;
            }
        }

        $sesi->flash('success', match ($request->method()) {
            'DELETE' => 'Data berhasil dihapus.',
            'PUT', 'PATCH' => 'Perubahan berhasil disimpan.',
            default => 'Data berhasil disimpan.',
        });

        return $res;
    }
}
