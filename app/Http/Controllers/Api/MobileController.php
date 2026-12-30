<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\SimpanBerkas;
use App\Models\DataAnggota;
use App\Models\Iuran;
use App\Models\Kaderisasi;
use App\Models\Kegiatan;
use App\Models\KegiatanMingguan;
use App\Models\Kelompok;
use App\Models\KontakSitus;
use App\Models\Pelatihan;
use App\Support\Menu;
use App\Support\UlangTahun;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Endpoint aplikasi mobile (/api/mobile). Kontraknya ada di docs/mobile/CLAUDE.md — ubah keduanya bersamaan. */
class MobileController extends BaseController
{
    use SimpanBerkas;

    public function saya(Request $request)
    {
        $u = $request->user();

        return $this->sendResponse([
            'id' => $u->id,
            'nama' => $u->name,
            'email' => $u->email,
            'periode' => $u->periode?->label(),
            'hanya_lihat' => $u->isAdminUtama(),
            'menu' => array_map(fn ($m) => ['kunci' => $m, 'label' => Menu::info($m)[0]], $u->modulMobile()),
        ], 'Berhasil');
    }

    public function logout(Request $request)
    {
        $request->user()->token()?->revoke();

        return $this->sendResponse(null, 'Berhasil keluar');
    }

    // ---- Iuran ----

    public function iuran(Request $request)
    {
        $f = $request->validate($this->aturanDaftar() + [
            'tahun' => 'nullable|integer|between:2000,2100',
            'status' => 'nullable|in:lunas,tunggak,belum',
        ]);
        $tahun = (int) ($f['tahun'] ?? now()->year);
        $daftar = Iuran::daftar($tahun);
        $baris = $daftar['baris']
            ->when($f['status'] ?? null, fn ($c, $s) => $c->where('status', $s))
            ->when($f['kelompok'] ?? null, fn ($c, $k) => $c->where('kelompok', $k))
            ->when($f['cari'] ?? null, fn ($c, $q) => $c->filter(fn ($b) => mb_stripos((string) $b->nama, $q) !== false))
            ->values();
        $per = (int) ($f['per_halaman'] ?? 25);
        $hal = LengthAwarePaginator::resolveCurrentPage();

        return $this->halaman(new LengthAwarePaginator($baris->forPage($hal, $per), $baris->count(), $per, $hal), fn ($b) => [
            'anggota_id' => $b->anggota?->id ?? $b->iuran?->data_anggota_id,
            'nama' => $b->nama,
            'kelompok' => $b->kelompok,
            'status' => $b->status,
            'tunggakan' => $b->tunggakan,
        ] + $this->isiIuran($b->iuran), ['tahun' => $tahun, 'bulan_acuan' => $daftar['acuan'], 'tarif' => Iuran::TARIF]);
    }

    /** Catat pembayaran: `bulan` = bulan yang dibayar SEKARANG, ditambahkan ke yang sudah ada di tahun itu. */
    public function bayarIuran(Request $request)
    {
        $data = $request->validate([
            'anggota_id' => 'required|integer|exists:data_anggotas,id',
            'tahun' => 'required|integer|between:2000,2100',
            'bulan' => 'required|array|min:1',
            'bulan.*' => 'integer|between:1,12|distinct',
            'jumlah' => 'nullable|integer|between:1,99999999',
            'catatan' => 'nullable|string|max:255',
            'bukti' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], ['bukti.required' => 'Foto bukti pembayaran wajib diunggah.']);

        $iuran = DB::transaction(function () use ($data, $request) {
            // Kunci baris anggota: tombol yang tertekan dua kali tidak mencatat pembayaran ganda.
            $a = DataAnggota::lockForUpdate()->findOrFail($data['anggota_id']);
            $iuran = Iuran::firstOrNew(['data_anggota_id' => $a->id, 'tahun' => (int) $data['tahun']]);
            $bulan = array_map('intval', $data['bulan']);
            if ($sudah = array_intersect($bulan, $iuran->bulan ?? [])) {
                throw ValidationException::withMessages(['bulan' => 'Sudah dibayar: '.Iuran::ringkas(array_values($sudah)).'.']);
            }
            $iuran->fill([
                'nama' => $a->nama,
                'kelompok' => $a->wilayah ?? '-',
                'bulan' => [...($iuran->bulan ?? []), ...$bulan],
                'jumlah' => nominal($iuran->jumlah) + (int) ($data['jumlah'] ?? count($bulan) * Iuran::TARIF),
                'catatan' => $data['catatan'] ?? $iuran->catatan,
                'bukti' => [...($iuran->bukti ?? []), $this->simpanBerkas($request->file('bukti'), 'assets/keuangan/iuran', 'bukti-iuran', (string) $data['tahun'])],
            ])->save();

            return $iuran;
        });

        return $this->sendResponse(['anggota_id' => $iuran->data_anggota_id, 'nama' => $iuran->nama, 'tahun' => $iuran->tahun]
            + $this->isiIuran($iuran), "Iuran {$iuran->nama} disimpan: {$iuran->keterangan}.");
    }

    private function isiIuran(?Iuran $i): array
    {
        return [
            'iuran_id' => $i?->id,
            'bulan' => $i->bulan ?? [],
            'keterangan' => $i->keterangan ?? 'Belum bayar',
            'jumlah' => nominal($i?->jumlah),
            'catatan' => $i?->catatan,
            'bukti' => array_values($i?->daftarBukti() ?? []),
        ];
    }

    // ---- Data anggota ----

    public function anggota(Request $request)
    {
        $f = $request->validate($this->aturanDaftar());

        return $this->halaman(DataAnggota::where('status_active', true)
            ->when($f['kelompok'] ?? null, fn ($q, $k) => $q->where('wilayah', $k))
            ->when($f['cari'] ?? null, fn ($q, $c) => $q->where('nama', 'like', "%{$c}%"))
            ->orderBy('nama')->orderBy('id')->paginate($f['per_halaman'] ?? 25), fn ($a) => [
                'id' => $a->id,
                'nama' => $a->nama,
                'kelompok' => $a->wilayah,
                'jenis_kelamin' => $a->jenis_kelamin,
                'no_hp' => $a->no_hp,
                'domisili' => $a->domisili,
            ]);
    }

    public function detailAnggota(int $id)
    {
        $a = DataAnggota::where('status_active', true)->findOrFail($id);

        return $this->sendResponse($a->makeHidden(['status_active', 'created_at', 'updated_at'])->toArray() + [
            'kaderisasi' => Kaderisasi::with('pelatihan')->where('anggota_id', $id)->orderBy('pelatihan_id')->get()->map(fn ($k) => [
                'pelatihan_id' => (int) $k->pelatihan_id,
                'nama' => $k->pelatihan?->nama_pelatihan,
                'tahun' => (int) $k->tahun ?: null,
            ]),
        ], 'Berhasil');
    }

    public function pilihanAnggota()
    {
        return $this->sendResponse(DataAnggota::OPSI + [
            'wilayah' => Kelompok::pilihan()->pluck('nama'),
            'kaderisasi' => Pelatihan::orderBy('id')->get(['id', 'nama_pelatihan as nama']),
        ], 'Berhasil');
    }

    /** Anggota yang berulang tahun: `hari` ke depan dari hari ini (bawaan 7), atau sepanjang `bulan` di tahun ini. */
    public function ulangTahun(Request $request)
    {
        $f = $request->validate(['hari' => 'nullable|integer|between:0,31', 'bulan' => 'nullable|integer|between:1,12']);
        $hariIni = today();
        $mulai = isset($f['bulan']) ? $hariIni->copy()->setDate($hariIni->year, (int) $f['bulan'], 1) : $hariIni;
        $sampai = isset($f['bulan']) ? $mulai->daysInMonth - 1 : (int) ($f['hari'] ?? 7);
        $anggota = DataAnggota::where('status_active', true)->whereNotNull('tanggal_lahir')->get(['id', 'nama', 'wilayah', 'no_hp', 'tanggal_lahir']);

        $items = collect(range(0, $sampai))->flatMap(function ($n) use ($anggota, $mulai, $hariIni) {
            $tgl = $mulai->copy()->addDays($n);

            return array_map(fn ($a) => [
                'id' => $a->id,
                'nama' => $a->nama,
                'kelompok' => $a->wilayah,
                'tanggal' => $tgl->toDateString(),
                'hari_lagi' => (int) $hariIni->diffInDays($tgl),
                'umur' => $tgl->year - (int) substr($a->tanggal_lahir, 0, 4),
                'no_hp' => $a->no_hp,
                'whatsapp' => strlen($wa = KontakSitus::nomorWa($a->no_hp)) >= 10 ? $wa : null,
            ], UlangTahun::pada($anggota, $tgl));
        })->values();

        return $this->sendResponse(['items' => $items, 'total' => $items->count()], 'Berhasil');
    }

    /** Aturan & penyimpanan sama dengan API anggota yang sudah ada. */
    public function tambahAnggota(Request $request)
    {
        $request->mergeIfMissing(['keterangan_anggota' => 'Aktif']);

        return app(DataAnggotaController::class)->store($request);
    }

    // ---- Kegiatan mingguan ----

    public function agenda(Request $request)
    {
        $f = $request->validate([
            'dari' => 'nullable|date_format:Y-m-d',
            'sampai' => 'nullable|date_format:Y-m-d',
            'per_halaman' => 'nullable|integer|between:1,100',
        ]);

        return $this->halaman(KegiatanMingguan::with('kegiatan')
            ->when($f['dari'] ?? null, fn ($q, $t) => $q->where('tanggal', '>=', $t))
            ->when($f['sampai'] ?? null, fn ($q, $t) => $q->where('tanggal', '<=', $t))
            ->orderByDesc('tanggal')->orderByDesc('waktu')->orderByDesc('id')->paginate($f['per_halaman'] ?? 25), $this->isiAgenda(...));
    }

    public function pilihanKegiatan()
    {
        return $this->sendResponse(Kegiatan::orderBy('name')->get(['id', 'name as nama']), 'Berhasil');
    }

    public function tambahAgenda(Request $request)
    {
        $data = $request->validate([
            'kegiatan_id' => 'required|integer',
            'tanggal' => 'required|date_format:Y-m-d',
            'waktu' => 'required|date_format:H:i',
            'tempat' => 'required|string|max:255',
            'maps' => 'nullable|url:http,https|max:500',
        ]);
        Kegiatan::pastikanAda($data['kegiatan_id'], 'kegiatan_id', 'Kegiatan tidak ditemukan di periode ini.');

        return $this->sendResponse($this->isiAgenda(KegiatanMingguan::create($data)), 'Kegiatan mingguan disimpan');
    }

    private function isiAgenda(KegiatanMingguan $k): array
    {
        return [
            'id' => $k->id,
            'kegiatan_id' => $k->kegiatan_id,
            'kegiatan' => $k->kegiatan?->name,
            'tanggal' => substr((string) $k->tanggal, 0, 10),
            'waktu' => substr((string) $k->waktu, 0, 5),
            'tempat' => trim(html_entity_decode(strip_tags((string) $k->tempat))), // web menyimpannya sebagai HTML
            'maps' => $k->maps,
        ];
    }

    // ---- Bersama ----

    private function aturanDaftar(): array
    {
        return ['cari' => 'nullable|string|max:100', 'kelompok' => 'nullable|string|max:100', 'per_halaman' => 'nullable|integer|between:1,100'];
    }

    /** Bentuk seragam semua daftar: data.items + info halaman. */
    private function halaman(LengthAwarePaginator $p, callable $bentuk, array $tambahan = [])
    {
        return $this->sendResponse($tambahan + [
            'items' => array_map($bentuk, array_values($p->items())),
            'halaman' => $p->currentPage(),
            'halaman_terakhir' => $p->lastPage(),
            'total' => $p->total(),
        ], 'Berhasil');
    }
}
