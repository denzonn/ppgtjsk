<?php

namespace App\Http\Middleware;

use App\Models\Bidang;
use App\Models\JabatanBidang;
use App\Models\Kelompok;
use Closure;
use Illuminate\Http\Request;

/**
 * Admin periode wajib menyiapkan data dasar periodenya berurutan: Kelompok → Bidang → Jabatan.
 * Langkah berikutnya (dan menu lain) baru bisa dibuka setelah langkah sebelumnya punya data.
 * Admin utama (hanya melihat) tidak terkena aturan ini.
 */
class PersiapanPeriode
{
    /** urutan langkah: kunci route => [model, label] */
    const LANGKAH = [
        'kelompok' => [Kelompok::class, 'Kelompok'],
        'bidang' => [Bidang::class, 'Bidang'],
        'jabatan' => [JabatanBidang::class, 'Jabatan'],
    ];

    /** Route yang selalu bisa dibuka walau persiapan belum lengkap. */
    const BEBAS = ['dashboard', 'periode', 'akun', 'log', 'panduan', 'ckeditor'];

    /** [kunci => sudah ada data?] untuk periode admin yang sedang aktif (sekali per request). */
    public static function status(): array
    {
        // Disimpan di request (bukan static) supaya tidak terbawa ke request berikutnya.
        return request()->attributes->get('persiapan_periode')
            ?? tap(array_map(fn ($l) => $l[0]::exists(), self::LANGKAH), fn ($s) => request()->attributes->set('persiapan_periode', $s)); // global scope: periode aktif
    }

    /** Kunci langkah pertama yang belum lengkap, atau null bila semua sudah ada. */
    public static function berikutnya(): ?string
    {
        return array_search(false, self::status(), true) ?: null;
    }

    public static function berlaku(?\App\Models\User $user): bool
    {
        return $user?->role === 'ADMIN' && ! $user->isAdminUtama() && $user->periode_id;
    }

    public function handle(Request $request, Closure $next)
    {
        $route = (string) $request->route()?->getName();
        $awalan = strtok($route, '.');
        if (! self::berlaku($request->user()) || in_array($awalan, self::BEBAS, true) || ! ($kurang = self::berikutnya())) {
            return $next($request);
        }

        // Halaman langkah ini sendiri (atau langkah yang sudah lewat) boleh dibuka.
        $urutan = array_keys(self::LANGKAH);
        $posisiRoute = array_search($awalan, $urutan, true);
        $posisiKurang = array_search($kurang, $urutan, true);
        if ($posisiRoute !== false && $posisiRoute <= $posisiKurang) {
            return $next($request);
        }

        $label = self::LANGKAH[$kurang][1];
        $pesan = "Lengkapi dulu data {$label} periode ini (langkah " . ($posisiKurang + 1) . ' dari 3: Kelompok → Bidang → Jabatan) sebelum membuka menu ini.';

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $pesan], 423);
        }

        // Akun tanpa akses ke menu langkah ini akan ditolak lagi di sana; tahan di dashboard supaya pesannya tetap terbaca.
        return redirect()->route($request->user()->bolehAkses("{$kurang}.index") ? "{$kurang}.index" : 'dashboard')->with('warning', $pesan);
    }
}
