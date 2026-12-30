{{-- Form tambah/ubah anggota. $anggota = null saat tambah; $pelatihan = jenis kaderisasi; $kaderisasi = kaderisasi milik anggota. --}}
@php
    $a = $anggota;
    $nilai = fn ($kolom, $bawaan = null) => old($kolom, $a?->$kolom ?? $bawaan);
    $pilihan = [
        'jenis_kelamin' => ['Laki-laki', 'Perempuan'],
        'golongan_darah' => ['A', 'B', 'AB', 'O', 'Tidak Tahu'],
        'rhesus' => ['+', '-', 'Tidak Tahu'],
        'bersedia' => ['Ya', 'Tidak'],
        'status' => ['Menikah', 'Belum Menikah'],
        'keanggotaan' => ['SIDI', 'BAPTIS', 'BAPTIS DEWASA', 'BELUM'],
        'pendidikan' => ['SD / Sederajat', 'SMP / Sederajat', 'SMA / Sederajat', 'D3 (Diploma)', 'S1 (Sarjana)', 'S2 (Magister)', 'S3 (Doktor)'],
        'pekerjaan' => ['Pelajar', 'Mahasiswa', 'PNS', 'Wiraswasta', 'Wirausaha', 'Lainnya'],
        'domisili' => \App\Models\DataAnggota::DOMISILI,
        'keterangan_tinggal' => ['Bersama Orang Tua', 'Rumah Keluarga', 'Kos-kosan', 'Asrama'],
        'keterangan_anggota' => ['Aktif', 'Tidak Aktif'],
    ];
    $kelompok = \App\Models\Kelompok::pilihan();
    $kelompokNama = $kelompok->pluck('nama');
    if ($a?->wilayah && !$kelompokNama->contains($a->wilayah)) $kelompokNama->prepend($a->wilayah);
    $label = [
        'jenis_kelamin' => 'Jenis Kelamin', 'golongan_darah' => 'Gol. Darah', 'rhesus' => 'Rhesus', 'bersedia' => 'Bersedia Donor Darah?',
        'status' => 'Status Pernikahan', 'keanggotaan' => 'Keanggotaan', 'pendidikan' => 'Pendidikan Terakhir', 'pekerjaan' => 'Pekerjaan',
        'domisili' => 'Keterangan Domisili', 'keterangan_tinggal' => 'Keterangan Tinggal', 'keterangan_anggota' => 'Status Keanggotaan',
    ];
    $pilih = function ($kolom, $attr = '') use ($pilihan, $label, $nilai, $a) {
        $opsi = $pilihan[$kolom];
        $v = $nilai($kolom);
        if ($v && !in_array($v, $opsi, true)) array_unshift($opsi, $v); // nilai lama yang tidak ada di daftar tetap tampil
        $html = '<label class="f-label"><span>' . e($label[$kolom]) . ' <span class="f-wajib">*</span></span><select name="' . $kolom . '" id="' . $kolom . '" class="f-input" ' . $attr . '>';
        // Data lama yang kosong (hasil import) tidak boleh diam-diam terisi pilihan pertama saat disimpan.
        if ($a && blank($v) && $kolom !== 'keterangan_anggota') $html .= '<option value="" selected>— Belum diisi —</option>';
        foreach ($opsi as $o) $html .= '<option value="' . e($o) . '"' . ($v === $o ? ' selected' : '') . '>' . e($o) . '</option>';
        return $html . '</select></label>';
    };
    $bagian = fn ($no, $judul) => '<div class="flex items-center gap-2 border-b border-admin-border pb-2"><span class="grid size-6 place-items-center rounded-full bg-ink-50 font-mono text-xs text-ink-500">' . $no . '</span><h2 class="text-sm font-semibold text-admin-heading">' . e($judul) . '</h2></div>';
@endphp
<x-admin.form :kembali="route('data-anggota.index')" :label="$a ? 'Ubah Data Anggota' : 'Pendaftaran Anggota PPGT'"
    :judul="$a ? 'Edit Profil Anggota' : 'Tambahkan Anggota'" lebar="6xl">
    <x-slot:aksi>
        <button type="submit" form="formAnggota" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">{{ $a ? 'save' : 'person_add' }}</span>{{ $a ? 'Simpan Perubahan' : 'Simpan Anggota' }}</button>
    </x-slot:aksi>
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form id="formAnggota" action="{{ $a ? route('data-anggota.update', $a->id) : route('data-anggota.store') }}" method="POST" class="flex flex-col gap-4 lg:col-span-8">
            @csrf
            @if ($a) @method('put') @endif

            <section class="f-kartu-sm">
                {!! $bagian(1, 'Identitas Pribadi') !!}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="f-label sm:col-span-2">
                        <span>NIK <span class="f-wajib">*</span></span>
                        <input type="text" name="nik" id="nik" class="f-input f-mono" placeholder="16 digit NIK" value="{{ $nilai('nik') }}">
                    </label>
                    <label class="f-label">
                        <span>Nama Lengkap <span class="f-wajib">*</span></span>
                        <input type="text" name="nama" id="nama" class="f-input" placeholder="Masukkan nama lengkap" value="{{ $nilai('nama') }}" data-pratinjau="nama">
                    </label>
                    <label class="f-label">
                        <span>Email <span class="f-wajib">*</span></span>
                        <input type="email" name="email" id="email" class="f-input" placeholder="nama@email.com" value="{{ $nilai('email') }}">
                    </label>
                    <label class="f-label">
                        <span>No HP <span class="f-wajib">*</span></span>
                        <input type="number" name="no_hp" id="no_hp" class="f-input f-mono" placeholder="08xx-xxxx-xxxx" value="{{ $nilai('no_hp') }}" data-pratinjau="hp">
                    </label>
                    <label class="f-label">
                        <span>Tempat Lahir <span class="f-wajib">*</span></span>
                        <input type="text" name="tempat_lahir" id="tempat_lahir" class="f-input" placeholder="Masukkan tempat lahir" value="{{ $nilai('tempat_lahir') }}">
                    </label>
                    <label class="f-label">
                        <span>Tanggal Lahir <span class="f-wajib">*</span></span>
                        <input type="date" name="tanggal_lahir" id="tanggal_lahir" class="f-input f-mono" value="{{ $nilai('tanggal_lahir') }}">
                    </label>
                    {!! $pilih('jenis_kelamin', 'data-pratinjau="jk"') !!}
                    <label class="f-label sm:col-span-2">
                        <span>Alamat <span class="f-wajib">*</span></span>
                        <textarea name="alamat" id="alamat" rows="2" class="f-input" placeholder="Alamat lengkap domisili saat ini">{{ $nilai('alamat') }}</textarea>
                    </label>
                </div>
            </section>

            <section class="f-kartu-sm">
                {!! $bagian(2, 'Kesehatan, Pendidikan & Domisili') !!}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    {!! $pilih('golongan_darah', 'data-pratinjau="goldar"') !!}
                    {!! $pilih('rhesus', 'data-pratinjau="rhesus"') !!}
                    {!! $pilih('bersedia') !!}
                    {!! $pilih('status') !!}
                    {!! $pilih('keanggotaan', 'data-pratinjau="keanggotaan"') !!}
                    {!! $pilih('pendidikan') !!}
                    {!! $pilih('pekerjaan') !!}
                    {!! $pilih('domisili') !!}
                    {!! $pilih('keterangan_tinggal') !!}
                </div>
            </section>

            <section class="f-kartu-sm">
                {!! $bagian(3, 'Keluarga, Kelompok & Kaderisasi') !!}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="f-label">
                        <span>Nama Ayah <span class="f-wajib">*</span></span>
                        <input type="text" name="nama_ayah" id="nama_ayah" class="f-input" placeholder="Nama ayah kandung" value="{{ $nilai('nama_ayah') }}">
                    </label>
                    <label class="f-label">
                        <span>Nama Ibu <span class="f-wajib">*</span></span>
                        <input type="text" name="nama_ibu" id="nama_ibu" class="f-input" placeholder="Nama ibu kandung" value="{{ $nilai('nama_ibu') }}">
                    </label>
                    <label class="f-label">
                        <span>Wilayah Kelompok <span class="f-wajib">*</span></span>
                        <select name="wilayah" id="wilayah" class="f-input" data-pratinjau="kelompok">
                            @if ($a && blank($nilai('wilayah')))
                                <option value="" selected>— Belum diisi —</option>
                            @endif
                            @foreach ($kelompokNama as $nama)
                                <option value="{{ $nama }}" @selected($nilai('wilayah') == $nama)>{{ $nama }}</option>
                            @endforeach
                        </select>
                        @if ($kelompok->whereNotNull('keterangan')->isNotEmpty())
                            <span class="font-normal text-slate-500">
                                @foreach ($kelompok as $k)
                                    {{ $k->nama }}{{ $k->keterangan ? ': ' . $k->keterangan : '' }}@unless ($loop->last) · @endunless
                                @endforeach
                            </span>
                        @endif
                    </label>
                    @if ($a)
                        {!! $pilih('keterangan_anggota', 'data-pratinjau="status"') !!}
                    @else
                        <input type="hidden" name="keterangan_anggota" value="Aktif">
                    @endif
                    <div class="f-label sm:col-span-2">
                        <span>Kaderisasi <span class="f-wajib">*</span></span>
                        <div id="checkbox-error" class="font-normal text-danger-500" style="display: none">Minimal pilih satu kaderisasi</div>
                        <div class="flex flex-wrap gap-2" data-kaderisasi>
                            @foreach ($pelatihan as $item)
                                @php
                                    $punya = $kaderisasi->contains('pelatihan_id', $item->id);
                                    $centang = in_array($item->id, (array) old('kaderisasi', $a ? $kaderisasi->pluck('pelatihan_id')->all() : [$pelatihan->first()->id]));
                                    $tahun = old('tahun.' . $item->id, $punya ? $kaderisasi->where('pelatihan_id', $item->id)->first()->tahun : null);
                                    $tahun = $tahun === '0' ? null : $tahun; // "0" = tahun belum diisi
                                @endphp
                                <div class="group/kader flex flex-col gap-1.5 rounded-[10px] border border-admin-border bg-slate-50 px-3 py-2 has-checked:border-ink-300 has-checked:bg-ink-50" data-kaderisasi-item>
                                    <label class="inline-flex cursor-pointer items-center gap-2 font-semibold">
                                        <input type="checkbox" name="kaderisasi[]" id="{{ $item->id }}" value="{{ $item->id }}" data-kode="{{ strtoupper($item->nama_pelatihan) }}" @checked($centang) class="size-4 accent-[var(--color-ink-500)]">
                                        {{ $item->nama_pelatihan }}
                                        <span class="material-symbols-outlined hidden text-[15px]! text-ink-500 group-data-terkunci/kader:inline-block" title="Wajib karena jenjang di atasnya dicentang">lock</span>
                                    </label>
                                    <input type="number" name="tahun[{{ $item->id }}]" id="tahun_{{ $item->id }}" data-tahun-untuk="{{ $item->id }}" class="f-input f-mono w-36 py-1.5!"
                                        placeholder="Tahun {{ $item->nama_pelatihan }}" value="{{ $tahun }}"
                                        style="display: {{ $punya && $item->id != 1 ? 'block' : 'none' }}">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        </form>

        <aside class="flex flex-col gap-4 rounded-2xl bg-ink-800 p-6 text-white lg:sticky lg:top-24 lg:col-span-4">
            <span class="text-xs font-medium uppercase tracking-wider text-slate-400">Ringkasan Profil</span>
            <div class="flex items-center gap-3">
                <span class="grid size-12 shrink-0 place-items-center rounded-full bg-ink-500 text-base font-bold" data-pratinjau-isi="nama" data-format="inisial" data-kosong="A"></span>
                <div class="min-w-0">
                    <p class="truncate text-base font-semibold" data-pratinjau-isi="nama" data-kosong="Anggota Baru"></p>
                    <p class="font-mono text-xs text-slate-400" data-pratinjau-isi="hp" data-kosong="—"></p>
                </div>
            </div>
            <div class="flex flex-col gap-2 border-t border-ink-700 pt-3 text-[13px]">
                <div class="flex justify-between"><span class="text-slate-400">Jenis Kelamin</span><span class="font-semibold" data-pratinjau-isi="jk"></span></div>
                <div class="flex justify-between"><span class="text-slate-400">Gol. Darah</span><span class="font-semibold"><span data-pratinjau-isi="goldar"></span> <span data-pratinjau-isi="rhesus"></span></span></div>
                <div class="flex justify-between"><span class="text-slate-400">Kelompok</span><span class="font-semibold" data-pratinjau-isi="kelompok"></span></div>
                <div class="flex justify-between"><span class="text-slate-400">Status</span><span class="font-semibold"><span data-pratinjau-isi="keanggotaan"></span> • <span data-pratinjau-isi="status" data-kosong="Aktif"></span></span></div>
            </div>
            @if ($a)
                <p class="text-[13px] text-slate-400">Perubahan langsung tersinkron dengan daftar anggota dan rekap iuran.</p>
            @endif
        </aside>
    </div>
</x-admin.form>

@push('addon-script')
    @include('pages.admin.anggota.partials.kaderisasi-js')
@endpush
