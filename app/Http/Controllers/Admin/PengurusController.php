<?php

namespace App\Http\Controllers\Admin;

use App\Casts\PublicUrl;
use App\Http\Controllers\Controller;
use App\Models\AnggotaBidang;
use App\Models\Bidang;
use App\Models\DataAnggota;
use App\Models\JabatanBidang;
use App\Models\Kelompok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pengurus bidang & pengurus kelompok (satu tabel anggota_bidangs).
 * Aturan:
 *  - Nama pengurus selalu dipilih dari data keanggotaan.
 *  - Dalam BATAS_UBAH_HARI (2 hari) setelah dibuat: bebas diubah / dihapus (koreksi salah input).
 *  - Lewat itu: orang & posisi terkunci; ganti orang = PAW, pindah posisi = reshuffle, "hapus" = akhiri masa tugas.
 *    Data lama tidak pernah dihapus, jadi riwayat kepengurusan tetap ada.
 */
class PengurusController extends Controller
{
    public function index()
    {
        $pengurus = AnggotaBidang::aktif()->diBidang()->with(['bidang', 'jabatan', 'sebelumnya.jabatan', 'anggota'])->get();
        $riwayat = AnggotaBidang::whereNotNull('selesai')
            ->with(['bidang', 'jabatan', 'kelompok', 'penerus.bidang', 'penerus.jabatan', 'penerus.kelompok'])
            ->orderByDesc('selesai')->orderByDesc('id')->get();

        return view('pages.admin.pengurus.index', [
            'pengurus' => $pengurus,
            'riwayat' => $riwayat,
            // Pengurus kelompok (Koordinator & Wakil) tampil sebagai grup tersendiri.
            'kelompok' => Kelompok::with(['pengurus.anggota', 'pengurus.sebelumnya'])->orderBy('nama')->get(),
        ]);
    }

    /** Tambah pengurus bidang, atau pengurus kelompok bila datang dengan ?kelompok=ID&peran=koordinator|wakil. */
    public function create(Request $request)
    {
        return view('pages.admin.pengurus.pengurus.create', $this->pilihan() + [
            'tujuanKelompok' => $request->query('kelompok') ? Kelompok::find($request->query('kelompok')) : null,
            'tujuanPeran' => $request->query('peran'),
        ]);
    }

    public function store(Request $request)
    {
        $diKelompok = $request->input('posisi') === 'kelompok';
        $data = $request->validate([
            'posisi' => 'required|in:bidang,kelompok',
            'data_anggota_id' => 'required|integer|exists:data_anggotas,id',
            'bidangs_id' => [$diKelompok ? 'nullable' : 'required', 'nullable', 'integer'],
            'jabatans_id' => [$diKelompok ? 'nullable' : 'required', 'nullable', 'integer'],
            'kelompok_id' => [$diKelompok ? 'required' : 'nullable', 'nullable', 'integer'],
            'peran_kelompok' => [$diKelompok ? 'required' : 'nullable', 'nullable', Rule::in(array_keys(AnggotaBidang::PERAN_KELOMPOK))],
            'foto' => ($diKelompok ? 'nullable' : 'required') . '|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], ['data_anggota_id.required' => 'Pilih pengurus dari data keanggotaan.'], [
            'data_anggota_id' => 'nama pengurus', 'bidangs_id' => 'bidang', 'jabatans_id' => 'jabatan',
            'kelompok_id' => 'kelompok', 'peran_kelompok' => 'peran di kelompok',
        ]);

        $baru = ['data_anggota_id' => $data['data_anggota_id'], 'nama_anggota' => DataAnggota::find($data['data_anggota_id'])->nama];
        if ($diKelompok) {
            $this->pastikanKelompokKosong($data['kelompok_id'], $data['peran_kelompok']);
            $baru += ['kelompok_id' => $data['kelompok_id'], 'peran_kelompok' => $data['peran_kelompok']];
        } else {
            Bidang::pastikanMuat($data['bidangs_id']);
            JabatanBidang::pastikanAda($data['jabatans_id'], 'jabatans_id', 'Jabatan tidak ditemukan di periode ini.');
            $baru += ['bidangs_id' => $data['bidangs_id'], 'jabatans_id' => $data['jabatans_id']];
        }
        if ($request->hasFile('foto')) {
            $baru['foto'] = $request->file('foto')->store('assets/foto-pengurus', 'public');
        }
        AnggotaBidang::create($baru);

        return redirect()->route('pengurus.index')->with('success', "{$baru['nama_anggota']} ditambahkan sebagai pengurus.");
    }

    public function edit($id)
    {
        return view('pages.admin.pengurus.pengurus.edit', $this->pilihan() + [
            'pengurus' => AnggotaBidang::aktif()->with(['kelompok', 'bidang', 'jabatan'])->findOrFail($id),
        ]);
    }

    /**
     * Masa koreksi (≤ 2 hari): orang, bidang/jabatan/kelompok & foto boleh diubah.
     * Lewat masa koreksi: hanya foto; ganti orang/posisi lewat Pergantian (PAW / reshuffle).
     */
    public function update(Request $request, $id)
    {
        $pengurus = AnggotaBidang::aktif()->findOrFail($id);
        $bebas = $pengurus->bolehDiubah();
        $kelompok = $pengurus->diKelompok();

        $data = $request->validate([
            'data_anggota_id' => [$bebas ? 'required' : 'nullable', 'nullable', 'integer', 'exists:data_anggotas,id'],
            'bidangs_id' => [$bebas && ! $kelompok ? 'required' : 'nullable', 'nullable', 'integer'],
            'jabatans_id' => [$bebas && ! $kelompok ? 'required' : 'nullable', 'nullable', 'integer'],
            'peran_kelompok' => [$bebas && $kelompok ? 'required' : 'nullable', 'nullable', Rule::in(array_keys(AnggotaBidang::PERAN_KELOMPOK))],
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [], ['data_anggota_id' => 'nama pengurus', 'bidangs_id' => 'bidang', 'jabatans_id' => 'jabatan', 'peran_kelompok' => 'peran di kelompok']);

        $ubah = [];
        if ($bebas) {
            $ubah = ['data_anggota_id' => $data['data_anggota_id'], 'nama_anggota' => DataAnggota::find($data['data_anggota_id'])->nama];
            if ($kelompok) {
                if ($data['peran_kelompok'] !== $pengurus->peran_kelompok) {
                    $this->pastikanKelompokKosong($pengurus->kelompok_id, $data['peran_kelompok']);
                }
                $ubah['peran_kelompok'] = $data['peran_kelompok'];
            } else {
                Bidang::pastikanMuat($data['bidangs_id'], $pengurus->id);
                JabatanBidang::pastikanAda($data['jabatans_id'], 'jabatans_id', 'Jabatan tidak ditemukan di periode ini.');
                $ubah += ['bidangs_id' => $data['bidangs_id'], 'jabatans_id' => $data['jabatans_id']];
            }
        }
        if ($request->hasFile('foto')) {
            $this->hapusFoto($pengurus);
            $ubah['foto'] = $request->file('foto')->store('assets/foto-pengurus', 'public');
        }
        $pengurus->update($ubah);

        return redirect()->route('pengurus.index')->with('success', $bebas ? 'Data pengurus diperbarui.' : 'Foto pengurus diperbarui.');
    }

    /** Hapus permanen hanya dalam masa koreksi; lewat itu diarahkan ke PAW / akhiri supaya riwayat tetap ada. */
    public function destroy($id)
    {
        $pengurus = AnggotaBidang::aktif()->findOrFail($id);
        if (! $pengurus->bolehDiubah()) {
            return redirect()->route('pengurus.perubahan', $pengurus->id)->with('warning',
                "{$pengurus->nama_anggota} sudah lebih dari " . AnggotaBidang::BATAS_UBAH_HARI . ' hari menjabat, jadi tidak dihapus permanen. Pilih PAW (ada pengganti) atau Akhiri masa tugas — riwayatnya tetap tersimpan.');
        }
        $this->hapusFoto($pengurus);
        $pengurus->delete();

        return redirect()->route('pengurus.index')->with('success', "{$pengurus->nama_anggota} dihapus (masih dalam masa koreksi).");
    }

    /** Form pergantian: PAW, reshuffle (pengurus bidang), atau akhiri masa tugas. */
    public function perubahan($id)
    {
        return view('pages.admin.pengurus.pengurus.perubahan', $this->pilihan() + [
            'pengurus' => AnggotaBidang::aktif()->with(['bidang', 'jabatan', 'kelompok'])->findOrFail($id),
        ]);
    }

    /**
     * Simpan pergantian. Baris lama TIDAK dihapus: ditutup (selesai + alasan) dan baris baru dibuat
     * dengan sebelumnya_id → riwayat kepengurusan tetap utuh.
     *   paw       : anggota lain menggantikan di posisi yang sama
     *   reshuffle : orang yang sama pindah ke bidang/jabatan lain (khusus pengurus bidang)
     *   akhiri    : masa tugas selesai tanpa pengganti (posisi kosong)
     */
    public function simpanPerubahan(Request $request, $id)
    {
        $lama = AnggotaBidang::aktif()->findOrFail($id);
        $jenis = $request->input('jenis');
        // Tanpa tanggal mulai = sejak awal periode (atau sejak datanya dibuat, bila periodenya belum berjalan).
        $mulai = $lama->mulai ?? now()->setDate($lama->periode?->tahun_mulai ?? now()->year, 1, 1)->min($lama->created_at ?? now());
        $data = $request->validate([
            'jenis' => ['required', Rule::in($lama->diKelompok() ? ['paw', 'akhiri'] : ['paw', 'reshuffle', 'akhiri'])],
            'tanggal' => ['required', 'date', 'before_or_equal:' . now()->addDays(30)->toDateString(),
                'after_or_equal:' . $mulai->toDateString()],
            'alasan' => [$jenis === 'reshuffle' ? 'nullable' : 'required', 'nullable', Rule::in(AnggotaBidang::ALASAN)],
            'catatan' => 'nullable|string|max:500',
            'pengganti_anggota' => [$jenis === 'paw' ? 'required' : 'nullable', 'nullable', 'integer', 'exists:data_anggotas,id',
                Rule::notIn(array_filter([$lama->data_anggota_id]))],
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'bidangs_id' => [$jenis === 'reshuffle' ? 'required' : 'nullable', 'nullable', 'integer'],
            'jabatans_id' => [$jenis === 'reshuffle' ? 'required' : 'nullable', 'nullable', 'integer'],
        ], [
            'tanggal.after_or_equal' => 'Tanggal pergantian tidak boleh sebelum tanggal mulai menjabat (:date).',
            'pengganti_anggota.required' => 'Pilih pengganti dari data keanggotaan.',
            'pengganti_anggota.not_in' => 'Pengganti harus orang yang berbeda.',
            'alasan.required' => 'Pilih alasan berakhirnya masa tugas.',
        ], [
            'tanggal' => 'tanggal pergantian', 'pengganti_anggota' => 'pengganti',
            'bidangs_id' => 'bidang tujuan', 'jabatans_id' => 'jabatan tujuan',
        ]);

        if ($jenis === 'reshuffle') {
            if ((int) $data['bidangs_id'] === $lama->bidangs_id && (int) $data['jabatans_id'] === $lama->jabatans_id) {
                throw ValidationException::withMessages(['bidangs_id' => 'Reshuffle harus ke bidang atau jabatan yang berbeda dari posisi sekarang.']);
            }
            JabatanBidang::pastikanAda($data['jabatans_id'], 'jabatans_id', 'Jabatan tidak ditemukan di periode ini.');
            Bidang::pastikanMuat($data['bidangs_id'], $lama->id); // posisi lama orang ini ikut ditutup
        }

        $pesan = DB::transaction(function () use ($lama, $data, $jenis, $request) {
            $lama->update([
                'selesai' => $data['tanggal'],
                'alasan_selesai' => $jenis === 'reshuffle' ? 'Reshuffle' : $data['alasan'],
                'catatan' => $data['catatan'] ?? null,
            ]);

            if ($jenis === 'akhiri') {
                return "Masa tugas {$lama->nama_anggota} diakhiri.";
            }

            // Posisi baru: bidang/jabatan atau kelompok/peran ikut posisi lama (PAW) atau tujuan reshuffle.
            $baru = ['periode_id' => $lama->periode_id, 'mulai' => $data['tanggal'], 'jenis' => $jenis, 'sebelumnya_id' => $lama->id,
                'bidangs_id' => $lama->bidangs_id, 'jabatans_id' => $lama->jabatans_id,
                'kelompok_id' => $lama->kelompok_id, 'peran_kelompok' => $lama->peran_kelompok];

            if ($jenis === 'paw') {
                $a = DataAnggota::find($data['pengganti_anggota']);
                $foto = $request->hasFile('foto') ? $request->file('foto')->store('assets/foto-pengurus', 'public') : null;
                AnggotaBidang::create($baru + ['data_anggota_id' => $a->id, 'nama_anggota' => $a->nama, 'foto' => $foto]);

                return "PAW tersimpan: {$a->nama} menggantikan {$lama->nama_anggota}.";
            }

            AnggotaBidang::create(array_merge($baru, ['data_anggota_id' => $lama->data_anggota_id, 'nama_anggota' => $lama->nama_anggota,
                'foto' => $lama->getRawOriginal('foto'), 'bidangs_id' => $data['bidangs_id'], 'jabatans_id' => $data['jabatans_id']]));

            return "Reshuffle tersimpan: {$lama->nama_anggota} pindah posisi.";
        });

        return redirect()->route('pengurus.index')->with('success', $pesan);
    }

    /** Hapus file foto, kecuali masih dipakai baris lain (reshuffle memakai foto yang sama dengan posisi lama). */
    private function hapusFoto(AnggotaBidang $pengurus): void
    {
        $foto = $pengurus->getRawOriginal('foto');
        if ($foto && ! AnggotaBidang::withoutGlobalScope('periode')->where('foto', $foto)->whereKeyNot($pengurus->id)->exists()) {
            Storage::disk('public')->delete(PublicUrl::toPath($foto));
        }
    }

    /** Daftar pilihan untuk form tambah/ubah/pergantian. */
    private function pilihan(): array
    {
        return [
            'jabatan' => JabatanBidang::all(),
            'bidang' => Bidang::orderBy('id')->get(),
            'kelompok' => Kelompok::orderBy('nama')->get(),
            'anggota' => DataAnggota::where('status_active', 1)->orderBy('nama')->get(['id', 'nama', 'wilayah']),
        ];
    }

    /** Satu kelompok hanya punya satu Koordinator & satu Wakil yang aktif. */
    private function pastikanKelompokKosong($kelompokId, string $peran): void
    {
        Kelompok::pastikanAda($kelompokId, 'kelompok_id', 'Kelompok tidak ditemukan di periode ini.');
        if (AnggotaBidang::aktif()->where('kelompok_id', $kelompokId)->where('peran_kelompok', $peran)->exists()) {
            throw ValidationException::withMessages(['peran_kelompok' => 'Kelompok ini sudah punya ' . AnggotaBidang::PERAN_KELOMPOK[$peran]
                . '. Untuk mengganti orangnya, gunakan Pergantian (PAW) pada kartunya.']);
        }
    }
}
