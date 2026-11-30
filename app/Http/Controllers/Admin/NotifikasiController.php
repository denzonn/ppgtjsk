<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataAnggota;
use App\Models\PenerimaNotifikasi;
use App\Support\Notifikasi;
use App\Support\UlangTahun;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $hariIni = now('Asia/Makassar')->startOfDay();
        $anggota = DataAnggota::where('status_active', true)->get(['nama', 'tanggal_lahir', 'wilayah', 'no_hp']);
        // Penerima yang baru menekan Start di bot langsung tampil "Terhubung".
        if ($baru = PenerimaNotifikasi::sambungDariTelegram()) {
            session()->now('success', "{$baru} penerima baru tersambung ke Telegram");
        }

        return view('pages.admin.notifikasi.index', [
            'penerima' => PenerimaNotifikasi::orderBy('nama')->get(), // global scope: periode aktif
            'ubah' => $request->query('ubah') ? PenerimaNotifikasi::find($request->query('ubah')) : null,
            // Pratinjau 7 hari ke depan: [tanggal, daftar anggota]
            'mendatang' => collect(range(0, 7))->map(fn ($n) => [$t = $hariIni->copy()->addDays($n), UlangTahun::pada($anggota, $t)])
                ->filter(fn ($x) => $x[1])->values(),
            'siap' => ['telegram' => Notifikasi::siap('telegram'), 'whatsapp' => Notifikasi::siap('whatsapp')],
        ]);
    }

    public function store(Request $request)
    {
        PenerimaNotifikasi::create($this->valid($request));

        return redirect()->route('notifikasi.index')->with('success', 'Penerima notifikasi ditambahkan');
    }

    public function update(Request $request, PenerimaNotifikasi $notifikasi)
    {
        $notifikasi->update($this->valid($request));

        return redirect()->route('notifikasi.index')->with('success', 'Penerima notifikasi diperbarui');
    }

    public function destroy(PenerimaNotifikasi $notifikasi)
    {
        $notifikasi->delete();

        return redirect()->route('notifikasi.index')->with('success', 'Penerima notifikasi dihapus');
    }

    /** Kirim pesan contoh (ulang tahun terdekat dalam 7 hari) supaya pengurus tahu nomor/chat ID-nya benar. */
    public function tes(PenerimaNotifikasi $notifikasi)
    {
        if (! $notifikasi->terhubung()) {
            return back()->with('error', "{$notifikasi->nama} belum terhubung. Minta dia membuka tautan sambung lalu menekan Start.");
        }
        $hariIni = now('Asia/Makassar')->startOfDay();
        $anggota = DataAnggota::where('status_active', true)->get(['nama', 'tanggal_lahir', 'wilayah', 'no_hp']);
        foreach (range(0, 7) as $n) {
            if ($ultah = UlangTahun::pada($anggota, $t = $hariIni->copy()->addDays($n))) {
                break;
            }
        }
        $pesan = $ultah
            ? "[TES]\n" . UlangTahun::pesan($ultah, $t, $n, $notifikasi->saluran === 'telegram')
            : "[TES] Notifikasi ulang tahun PPGT Jemaat Satria Kasih sudah tersambung. Tidak ada anggota yang berulang tahun 7 hari ke depan.";

        [$ok, $ket] = Notifikasi::kirim($notifikasi->saluran, $notifikasi->tujuan, $pesan);

        return back()->with($ok ? 'success' : 'error', $ok ? "Pesan tes terkirim ke {$notifikasi->nama}" : $ket);
    }

    private function valid(Request $request): array
    {
        // WhatsApp baru bisa dipilih kalau FONNTE_TOKEN sudah diisi.
        $saluran = array_keys(array_filter(['telegram' => true, 'whatsapp' => Notifikasi::siap('whatsapp')]));
        $tg = $request->input('saluran') === 'telegram';
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'saluran' => ['required', Rule::in($saluran)],
            // Telegram: chat ID boleh kosong — terisi otomatis lewat tautan sambung.
            'tujuan' => [$tg ? 'nullable' : 'required', 'string', 'max:50', $tg ? 'regex:/^-?\d{5,20}$/' : 'regex:/^[0-9+\-\s]{9,20}$/'],
            'hari' => 'required|integer|min:0|max:7',
        ], [
            'tujuan.regex' => $request->input('saluran') === 'telegram'
                ? 'Chat ID Telegram berupa angka (mis. 123456789), bukan @username.'
                : 'Nomor WhatsApp hanya angka, mis. 081234567890.',
        ], ['tujuan' => 'tujuan', 'hari' => 'hari pengingat']);

        if ($data['saluran'] === 'whatsapp') {
            $data['tujuan'] = preg_replace('/\D/', '', $data['tujuan']);
        }
        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }
}
