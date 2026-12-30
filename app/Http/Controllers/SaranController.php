<?php

namespace App\Http\Controllers;

use App\Models\Saran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class SaranController extends Controller
{
    /**
     * Kotak saran beranda, dengan penyaring berlapis:
     * 1. Batas kirim per pengirim (3 per 10 menit, 10 per hari).
     * 2. Jebakan bot: kolom tersembunyi "website" & waktu isi minimal 3 detik → dibuang diam-diam.
     * 3. Isi: tolak link, teks asal-ketik, saran kembar 24 jam; kata kasar / pengirim pernah iseng → "Perlu dicek".
     */
    public function store(Request $request)
    {
        $kembali = fn () => redirect()->to(route('home') . '#saran');
        $pengirim = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));

        // 2. Bot: pura-pura berhasil supaya bot tidak tahu ditolak.
        $dibuka = rescue(fn () => (int) decrypt((string) $request->input('_mulai')), 0, false);
        if (filled($request->input('website')) || ! $dibuka || now()->timestamp - $dibuka < 3) {
            return $kembali()->with('success', 'Terima kasih! Saranmu sudah diterima oleh pengurus.');
        }

        // 1. Batas kirim.
        foreach (['saran-10m:' . $pengirim => [3, 600], 'saran-hari:' . $pengirim => [10, 86400]] as $kunci => [$maks, $detik]) {
            if (RateLimiter::tooManyAttempts($kunci, $maks)) {
                $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);
                throw ValidationException::withMessages(['saran' => "Terlalu banyak saran dari perangkat ini. Coba lagi {$menit} menit lagi."])->redirectTo(route('home') . '#saran');
            }
        }

        $data = $request->validate([
            'nama' => 'nullable|string|max:100',
            'saran' => 'required|string|min:10|max:2000',
        ], [
            'saran.required' => 'Saran belum diisi.',
            'saran.max' => 'Saran terlalu panjang, maksimal 2000 karakter.',
            'saran.min' => 'Saran terlalu pendek, tulis minimal 10 karakter.',
        ]);
        // Buang tag HTML saja; strip_tags() ikut memotong teks biasa seperti "umur <17 tahun".
        $data = array_map(fn ($v) => is_string($v) ? trim(preg_replace('~</?[a-z][^>]*>~i', '', $v)) : $v, $data);
        $teks = $data['saran'];
        $semua = $teks . ' ' . ($data['nama'] ?? '');

        // 3. Isi yang langsung ditolak.
        $tolak = match (true) {
            (bool) preg_match('~(https?://|www\.|\b[a-z0-9-]+\.(com|net|xyz|io|id|co|me|top|site|online|link)\b)~i', $semua) => 'Saran tidak boleh berisi link.',
            str_word_count(preg_replace('/[^\p{L}\s]/u', ' ', $teks)) < 2 => 'Tulis saran minimal 2 kata ya.',
            Saran::asalKetik($teks) => 'Saran tidak terbaca. Tolong tulis saran yang jelas ya.',
            Saran::where('created_at', '>=', now()->subDay())->whereRaw('LOWER(TRIM(saran)) = ?', [mb_strtolower($teks)])->exists() => 'Saran yang sama sudah dikirim sebelumnya, terima kasih.',
            default => null,
        };
        if ($tolak) {
            throw ValidationException::withMessages(['saran' => $tolak])->redirectTo(route('home') . '#saran');
        }

        foreach (['saran-10m:' . $pengirim => 600, 'saran-hari:' . $pengirim => 86400] as $kunci => $detik) {
            RateLimiter::hit($kunci, $detik);
        }

        // 3b. Tetap disimpan tapi ditahan untuk dicek admin.
        $alasan = match (true) {
            ($k = Saran::kataKasar($semua)) !== null => 'Mengandung kata kasar ("' . $k . '")',
            Saran::where('pengirim', $pengirim)->where('iseng', true)->exists() => 'Pengirim pernah ditandai iseng',
            default => null,
        };

        Saran::create($data + ['pengirim' => $pengirim, 'perlu_dicek' => $alasan !== null, 'alasan_cek' => $alasan]);

        return $kembali()->with('success', 'Terima kasih! Saranmu sudah diterima oleh pengurus.');
    }
}
