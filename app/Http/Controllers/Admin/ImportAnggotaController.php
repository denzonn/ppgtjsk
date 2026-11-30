<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DataAnggota;
use App\Models\Kelompok;
use App\Models\Periode;
use App\Support\ImportAnggota;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * Import anggota dua langkah: baca (unggah → pratinjau, hasil disimpan di cache) lalu simpan per potongan
 * supaya browser bisa menampilkan progress bar. Data di cache, bukan dikirim balik dari browser.
 */
class ImportAnggotaController extends Controller
{
    const POTONGAN = 50;

    public function index()
    {
        return view('pages.admin.anggota.import', ['kelompok' => Kelompok::pilihan()->pluck('nama')]);
    }

    public function baca(Request $request)
    {
        $request->validate(['file' => 'required|file|max:10240|mimes:xlsx,csv,txt'], [
            'file.mimes' => 'File harus .xlsx atau .csv.', 'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);
        $file = $request->file('file');

        try {
            $hasil = ImportAnggota::olah(Spreadsheet::baca($file->getRealPath(), $file->getClientOriginalExtension()));
        } catch (Throwable $e) {
            return response()->json(['message' => $e instanceof \RuntimeException ? $e->getMessage() : 'File tidak bisa dibaca.'], 422);
        }
        if (! $hasil['baris']) {
            return response()->json(['message' => 'Tidak ada baris anggota yang bisa dibaca dari file ini.'], 422);
        }

        $cocok = ImportAnggota::cocokkan($hasil['baris']);
        $kelompok = Kelompok::pilihan()->pluck('nama');
        $token = Str::random(32);
        Cache::put("import-anggota:{$request->user()->id}:$token", ['baris' => $hasil['baris'], 'file' => $file->getClientOriginalName()], now()->addHour());

        $status = fn ($c) => $c === false ? 'ganda' : ($c ? 'lengkapi' : 'baru');
        $pratinjau = collect($hasil['baris'])->map(fn ($b, $i) => [
            'baris' => $b[0], 'status' => $status($cocok[$i]), 'nama' => $b[1]['nama'],
            'lahir' => trim(($b[1]['tempat_lahir'] ?? '').', '.($b[1]['tanggal_lahir'] ?? ''), ', '),
            'jk' => $b[1]['jenis_kelamin'] ?? null, 'kelompok' => $b[1]['wilayah'] ?? null,
            'pendidikan' => $b[1]['pendidikan'] ?? null, 'pelatihan' => collect($b[2])->pluck(0)->implode(', '),
        ]);

        return response()->json([
            'token' => $token,
            'total' => count($hasil['baris']),
            'ringkas' => $pratinjau->countBy('status'),
            'dikenali' => $hasil['dikenali'],
            'diabaikan' => $hasil['diabaikan'],
            'kelompokBaru' => $pratinjau->pluck('kelompok')->filter()->unique()->diff($kelompok)->values(),
            'baris' => $pratinjau->take(300)->values(),
        ]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'mulai' => 'required|integer|min:0']);
        $kunci = "import-anggota:{$request->user()->id}:{$data['token']}";
        $sesi = Cache::get($kunci) ?? abort(response()->json(['message' => 'Sesi import kedaluwarsa, unggah ulang filenya.'], 410));

        $potong = array_slice($sesi['baris'], $data['mulai'], self::POTONGAN);
        $hitung = ImportAnggota::simpan($potong);
        $selesai = $data['mulai'] + count($potong) >= count($sesi['baris']);

        // Ringkasan dijumlahkan di cache; log aktivitas dicatat sekali saat potongan terakhir.
        $sesi['hitung'] = collect($hitung)->map(fn ($n, $k) => $n + ($sesi['hitung'][$k] ?? 0))->all();
        if ($selesai) {
            Cache::forget($kunci);
            ActivityLog::create([
                'user_id' => $request->user()->id, 'periode_id' => Periode::aktif()?->id, 'per_periode' => false,
                'aksi' => 'tambah', 'model' => DataAnggota::class, 'model_id' => 0,
                'sesudah' => ['import' => $sesi['file']] + $sesi['hitung'],
            ]);
        } else {
            Cache::put($kunci, $sesi, now()->addHour());
        }

        return response()->json(['diproses' => count($potong), 'hitung' => $hitung, 'selesai' => $selesai]);
    }
}
