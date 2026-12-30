{{--
    Form tambah/ubah pengurus (bidang atau kelompok). $pengurus = null saat tambah.
    Nama selalu dipilih dari data keanggotaan. Lewat masa koreksi (2 hari) hanya foto yang bisa diubah;
    ganti orang/posisi lewat Pergantian (PAW / reshuffle) supaya riwayat tetap ada.
--}}
@php
    $p = $pengurus;
    $kunci = $p && ! $p->bolehDiubah();
    $posisi = old('posisi', $p ? ($p->diKelompok() ? 'kelompok' : 'bidang') : (($tujuanKelompok ?? null) ? 'kelompok' : 'bidang'));
    $batas = \App\Models\AnggotaBidang::BATAS_UBAH_HARI;
@endphp
<x-admin.form :kembali="route('pengurus.index')" :label="$p ? 'Ubah Data Pengurus' : 'Struktur Organisasi'"
    :judul="$p ? 'Edit Pengurus' : 'Tambahkan Pengurus'">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $p ? route('pengurus.update', $p->id) : route('pengurus.store') }}" method="POST" enctype="multipart/form-data" class="f-kartu lg:col-span-7">
            @csrf
            @if ($p) @method('put') @endif

            @if ($kunci)
                {{-- Lewat masa koreksi: orang & posisi terkunci --}}
                <div class="flex items-start gap-3 rounded-xl bg-bronze-50 p-4 text-[13px] text-bronze-700 ring-1 ring-bronze-200">
                    <span class="material-symbols-outlined text-[20px]!">lock</span>
                    <div>
                        <p class="font-semibold">Sudah lewat masa koreksi {{ $batas }} hari</p>
                        <p class="mt-0.5">Orang dan posisinya tidak bisa diubah langsung lagi. Untuk mengganti orang gunakan <b>PAW</b>,
                            untuk pindah posisi gunakan <b>Reshuffle</b>, atau <b>Akhiri</b> masa tugasnya — riwayatnya tetap tersimpan. Di sini hanya foto yang bisa diganti.</p>
                        <a href="{{ route('pengurus.perubahan', $p->id) }}" class="mt-2 inline-flex items-center gap-1 rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-bronze-700 ring-1 ring-bronze-200 hover:bg-bronze-100">
                            <span class="material-symbols-outlined text-[16px]!">swap_horiz</span>Buka Pergantian</a>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                    <div><p class="text-xs text-slate-500">Nama</p><p class="font-semibold text-admin-heading" data-pratinjau-isi="nama">{{ $p->nama_anggota }}</p></div>
                    <div><p class="text-xs text-slate-500">Posisi</p><p class="font-semibold text-admin-heading">{{ $p->namaJabatan() }} · {{ $p->namaTempat() }}</p></div>
                </div>
            @else
                @if ($p && $p->bolehDiubah())
                    <div class="f-info"><span class="material-symbols-outlined text-[18px]! text-ink-500">schedule</span>
                        Masih masa koreksi sampai {{ $p->created_at?->addDays($batas)->locale('id')->isoFormat('D MMMM YYYY, HH:mm') }} — orang & posisi masih bisa diperbaiki. Setelah itu penggantian lewat PAW.</div>
                @endif

                <div class="f-label">
                    <label for="data_anggota_id">Nama Pengurus <span class="f-wajib">*</span></label>
                    <select name="data_anggota_id" id="data_anggota_id" data-cari="— Cari dari data keanggotaan —" data-pratinjau="nama" required>
                        <option value=""></option>
                        @foreach ($anggota as $a)
                            <option value="{{ $a->id }}" data-sub="{{ $a->wilayah }}" @selected((int) old('data_anggota_id', $p?->data_anggota_id) === $a->id)>{{ $a->nama }}</option>
                        @endforeach
                    </select>
                    <span class="font-normal text-slate-500">Nama diambil dari data Keanggotaan. Belum terdaftar? Tambahkan dulu di menu Keanggotaan.</span>
                    @if ($p && ! $p->data_anggota_id)
                        <span class="font-normal text-bronze-600">Data lama "{{ $p->nama_anggota }}" belum tertaut ke keanggotaan — pilih orangnya di atas.</span>
                    @endif
                </div>

                {{-- Posisi: bidang (bidang + jabatan) atau kelompok (kelompok + peran). Saat ubah, jenis posisi tetap. --}}
                @if (! $p)
                    <fieldset class="flex flex-col gap-1.5">
                        <legend class="mb-1.5 text-xs font-semibold text-admin-heading">Posisi <span class="f-wajib">*</span></legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['bidang' => ['layers', 'Pengurus Bidang'], 'kelompok' => ['diversity_3', 'Pengurus Kelompok']] as $k => [$ikon, $label])
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-[10px] border border-admin-border bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-admin-heading transition-colors has-checked:border-ink-500 has-checked:bg-ink-50 has-checked:text-ink-600">
                                    <input type="radio" name="posisi" value="{{ $k }}" @checked($posisi === $k) class="peer sr-only" data-posisi>
                                    <span class="material-symbols-outlined text-[20px]!">{{ $ikon }}</span>{{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2" data-untuk-posisi="bidang" @if ($posisi !== 'bidang') hidden @endif>
                    <label class="f-label">
                        <span>Jabatan <span class="f-wajib">*</span></span>
                        <select name="jabatans_id" class="f-input" data-pratinjau="jabatan">
                            @foreach ($jabatan as $item)
                                <option value="{{ $item->id }}" @selected(old('jabatans_id', $p?->jabatans_id) == $item->id)>{{ $item->nama_jabatan }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="f-label">
                        <span>Bidang <span class="f-wajib">*</span></span>
                        <select name="bidangs_id" class="f-input" data-pratinjau="bidang">
                            @foreach ($bidang as $item)
                                <option value="{{ $item->id }}" @selected(old('bidangs_id', $p?->bidangs_id) == $item->id)>{{ $item->nama_bidang }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2" data-untuk-posisi="kelompok" @if ($posisi !== 'kelompok') hidden @endif>
                    <label class="f-label">
                        <span>Peran <span class="f-wajib">*</span></span>
                        <select name="peran_kelompok" class="f-input" data-pratinjau="jabatan">
                            @foreach (\App\Models\AnggotaBidang::PERAN_KELOMPOK as $k => $label)
                                <option value="{{ $k }}" @selected(old('peran_kelompok', $p?->peran_kelompok ?? ($tujuanPeran ?? null)) === $k)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="f-label">
                        <span>Kelompok <span class="f-wajib">*</span></span>
                        @if ($p)
                            <input type="text" value="{{ $p->kelompok->nama ?? '-' }}" class="f-input" disabled>
                        @else
                            <select name="kelompok_id" class="f-input" data-pratinjau="bidang">
                                @foreach ($kelompok as $item)
                                    <option value="{{ $item->id }}" @selected((int) old('kelompok_id', ($tujuanKelompok ?? null)?->id) === $item->id)>{{ $item->nama }}</option>
                                @endforeach
                            </select>
                        @endif
                    </label>
                </div>
            @endif

            @include('pages.admin.partials.photo-picker', [
                'name' => 'foto', 'label' => 'Foto Wajah', 'required' => ! $p && $posisi === 'bidang', 'shape' => 'circle', 'kelas' => '', 'pratinjau' => 'foto',
                'current' => $p?->foto,
                'hint' => $p ? 'Foto wajah pengurus, maks 5 MB. Biarkan jika tidak ingin mengganti.' : 'Foto wajah pengurus (PNG/JPG), maks 5 MB. Wajib untuk pengurus bidang, opsional untuk pengurus kelompok.',
            ])
            <div class="f-aksi">
                <a href="{{ route('pengurus.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">{{ $kunci ? 'photo_camera' : 'person_add' }}</span>{{ $kunci ? 'Simpan Foto' : ($p ? 'Simpan Perubahan' : 'Simpan Pengurus') }}</button>
            </div>
        </form>

        <aside class="flex flex-col gap-4 rounded-2xl bg-ink-800 p-6 text-white lg:col-span-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-400">Pratinjau di Struktur</span>
                <span class="truncate rounded-full bg-ink-500 px-2.5 py-0.5 text-xs font-medium" data-pratinjau-isi="bidang">{{ $p?->namaTempat() }}</span>
            </div>
            <div class="flex items-center justify-between gap-4 rounded-xl border border-admin-border bg-white p-4 text-admin-heading">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="relative grid size-12 shrink-0 place-items-center overflow-hidden rounded-full bg-ink-50 font-bold text-ink-500">
                        <img data-pratinjau-gambar="foto" @if ($p?->foto) src="{{ $p->foto }}" @endif data-default="orang" alt=""
                            class="absolute inset-0 size-full object-cover {{ $p?->foto ? '' : 'hidden' }}">
                        <span data-pratinjau-kosong data-pratinjau-isi="nama" data-format="inisial" data-kosong="NP"></span>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold" data-pratinjau-isi="nama" data-kosong="Nama Pengurus">{{ $p?->nama_anggota }}</p>
                        <p class="truncate text-[13px] text-slate-500" data-pratinjau-isi="jabatan">{{ $p?->namaJabatan() }}</p>
                    </div>
                </div>
            </div>
            <ul class="flex flex-col gap-2 text-[13px] text-slate-300">
                <li class="flex gap-2"><span class="material-symbols-outlined text-[18px]!">badge</span>Nama diambil dari data Keanggotaan.</li>
                <li class="flex gap-2"><span class="material-symbols-outlined text-[18px]!">schedule</span>{{ $batas }} hari pertama: bebas diubah / dihapus bila salah input.</li>
                <li class="flex gap-2"><span class="material-symbols-outlined text-[18px]!">swap_horiz</span>Setelah itu ganti orang lewat PAW — riwayat tetap tercatat.</li>
            </ul>
        </aside>
    </div>
</x-admin.form>

@push('addon-script')
    <script>
        // Tampilkan isian sesuai posisi (bidang / kelompok); isian posisi lain dinonaktifkan supaya tidak ikut terkirim.
        (() => {
            const atur = () => {
                const v = document.querySelector('[data-posisi]:checked')?.value;
                if (!v) return; // form ubah: posisi tetap
                document.querySelector('input[name="foto"]').required = v === 'bidang'; // opsional untuk pengurus kelompok
                document.querySelectorAll('[data-untuk-posisi]').forEach((el) => {
                    el.hidden = el.dataset.untukPosisi !== v;
                    el.querySelectorAll('select, input').forEach((i) => (i.disabled = el.hidden));
                });
            };
            document.querySelectorAll('[data-posisi]').forEach((r) => r.addEventListener('change', atur));
            atur();
        })();
    </script>
@endpush
