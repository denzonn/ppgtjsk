<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataAnggota;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AkunController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $akun = User::with(['periode', 'pembuat'])->where('role', 'ADMIN')->whereNotNull('periode_id')
            ->when(! $user->isAdminUtama(), fn ($q) => $q->where('periode_id', $user->periode_id))
            ->orderBy('name')->get()->groupBy('periode_id')
            ->sortByDesc(fn ($g) => $g->first()->periode?->tahun_mulai);
        $periode = Periode::orderByDesc('tahun_mulai')->get()->keyBy('id');

        return view('pages.admin.akun.index', compact('akun', 'periode'));
    }

    public function create()
    {
        $user = auth()->user();
        $periode = Periode::orderByDesc('tahun_mulai')->get()->filter(fn ($p) => $user->bolehBuatAkunDi($p));

        $anggota = $this->anggotaBisaDipilih()->orderBy('nama')->get(['id', 'nama', 'email']);

        $bolehDiberi = $user->modulDiizinkan();

        return view('pages.admin.akun.create', compact('periode', 'anggota', 'bolehDiberi'));
    }

    public function edit(User $akun)
    {
        abort_unless($this->bolehAturAkses($akun), 403);

        return view('pages.admin.akun.akses', ['akun' => $akun, 'bolehDiberi' => auth()->user()->modulDiizinkan()]);
    }

    /** Ubah menu yang boleh diakses akun ini. */
    public function update(Request $request, User $akun)
    {
        abort_unless($this->bolehAturAkses($akun), 403);
        $akun->update($this->akses($request, $akun));

        return redirect()->route('akun.index')->with('success', 'Akses menu '.$akun->name.' diperbarui.');
    }

    private function bolehAturAkses(User $akun): bool
    {
        return $akun->id !== auth()->id() && $akun->role === 'ADMIN' && $akun->periode_id !== null && auth()->user()->bolehKelolaAkun($akun);
    }

    /**
     * Menu web & mobile yang dicentang, dibatasi ke menu milik pembuat. Akun boleh khusus mobile (tanpa menu web).
     * Semua menu web tercentang → null (= semua menu, termasuk menu baru nanti).
     */
    private function akses(Request $request, ?User $akun = null): array
    {
        $saya = auth()->user();
        // Menu yang tidak dimiliki pengubah tampil terkunci di form: biarkan seperti semula, jangan ikut tercabut.
        $pilih = fn (string $kolom, array $boleh, array $lama) => array_values(array_unique(array_merge(
            array_intersect($boleh, (array) $request->input($kolom, [])), array_diff($lama, $boleh))));
        $web = $pilih('akses', $saya->modulDiizinkan(), $akun?->modulDiizinkan() ?? []);
        $mobile = $pilih('akses_mobile', $saya->modulMobile(), $akun?->modulMobile() ?? []);
        if (! $web && ! $mobile) {
            throw ValidationException::withMessages(['akses' => 'Pilih minimal satu menu yang boleh diakses.']);
        }

        return ['akses' => count($web) === count(\App\Support\Menu::semua()) ? null : $web, 'akses_mobile' => $mobile];
    }

    /**
     * Anggota yang sudah di-ACC, punya email (dipakai untuk login), dan belum punya akun —
     * baik lewat data_anggota_id maupun email yang sama dengan akun lama.
     */
    private function anggotaBisaDipilih()
    {
        return DataAnggota::where('status_active', true)
            ->whereNotNull('email')->where('email', '!=', '')
            ->whereNotIn('id', User::whereNotNull('data_anggota_id')->select('data_anggota_id'))
            ->whereNotIn('email', User::whereNotNull('email')->select('email'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'data_anggota_id' => 'required|integer',
            'password' => 'required|string|min:8|confirmed',
            'periode_id' => 'required|exists:periodes,id',
        ]);
        $anggota = $this->anggotaBisaDipilih()->find($data['data_anggota_id']);
        if (! $anggota) {
            throw ValidationException::withMessages(['data_anggota_id' => 'Anggota belum di-ACC, belum punya email, atau sudah punya akun.']);
        }
        $user = auth()->user();
        $periode = Periode::findOrFail($data['periode_id']);
        if (! $user->bolehBuatAkunDi($periode)) {
            abort_unless($periode->tahun_mulai === $user->periode?->tahun_selesai, 403);
            throw ValidationException::withMessages(['periode_id' => 'Akun serah terima untuk periode ini sudah dibuat.']);
        }
        $baru = new User(['name' => $anggota->nama, 'email' => $anggota->email, 'data_anggota_id' => $anggota->id,
            'password' => Hash::make($data['password']), 'periode_id' => $periode->id, 'dibuat_oleh' => $user->id]
            + $this->akses($request));
        $baru->role = 'ADMIN';
        $baru->save();

        return redirect()->route('akun.index')->with('success', 'Akun berhasil ditambahkan.');
    }

    public function destroy(User $akun)
    {
        if ($akun->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa menghapus akun sendiri.');
        }
        abort_unless($akun->role === 'ADMIN' && $akun->periode_id !== null && auth()->user()->bolehKelolaAkun($akun), 403);
        $akun->delete();

        return back()->with('success', 'Akun berhasil dihapus.');
    }
}
