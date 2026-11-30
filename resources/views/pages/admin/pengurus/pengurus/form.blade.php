{{-- Form tambah/ubah pengurus. $pengurus = null saat tambah; $jabatan & $bidang = daftar pilihan. --}}
<x-admin.form :kembali="route('pengurus.index')" :label="$pengurus ? 'Ubah Data Pengurus' : 'Struktur Organisasi'"
    :judul="$pengurus ? 'Edit Pengurus' : 'Tambahkan Pengurus'">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $pengurus ? route('pengurus.update', $pengurus->id) : route('pengurus.store') }}" method="POST" enctype="multipart/form-data" class="f-kartu lg:col-span-7">
            @csrf
            @if ($pengurus) @method('put') @endif
            <label class="f-label">
                <span>Nama Pengurus <span class="f-wajib">*</span></span>
                <input type="text" name="nama_anggota" id="nama_anggota" class="f-input" placeholder="Masukkan Nama Pengurus"
                    value="{{ old('nama_anggota', $pengurus?->nama_anggota) }}" data-pratinjau="nama" required>
            </label>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="f-label">
                    <span>Jabatan <span class="f-wajib">*</span></span>
                    <select name="jabatans_id" class="f-input" data-pratinjau="jabatan">
                        @foreach ($jabatan as $item)
                            <option value="{{ $item->id }}" @selected(old('jabatans_id', $pengurus?->jabatans_id) == $item->id)>{{ $item->nama_jabatan }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="f-label">
                    <span>Bidang <span class="f-wajib">*</span></span>
                    <select name="bidangs_id" class="f-input" data-pratinjau="bidang">
                        @foreach ($bidang as $item)
                            <option value="{{ $item->id }}" @selected(old('bidangs_id', $pengurus?->bidangs_id) == $item->id)>{{ $item->nama_bidang }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            @include('pages.admin.partials.photo-picker', [
                'name' => 'foto', 'label' => 'Foto Wajah', 'required' => !$pengurus, 'shape' => 'circle', 'kelas' => '', 'pratinjau' => 'foto',
                'current' => $pengurus?->foto,
                'hint' => $pengurus ? 'Foto wajah pengurus, maks 5 MB. Biarkan jika tidak ingin mengganti.' : 'Foto wajah pengurus (PNG/JPG/SVG), maks 5 MB.',
            ])
            <div class="f-aksi">
                <a href="{{ route('pengurus.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">person_add</span>{{ $pengurus ? 'Simpan Perubahan' : 'Simpan Pengurus' }}</button>
            </div>
        </form>

        <aside class="flex flex-col gap-4 rounded-2xl bg-ink-800 p-6 text-white lg:col-span-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-400">Pratinjau di Struktur</span>
                <span class="truncate rounded-full bg-ink-500 px-2.5 py-0.5 text-xs font-medium" data-pratinjau-isi="bidang"></span>
            </div>
            <div class="flex items-center justify-between gap-4 rounded-xl border border-admin-border bg-white p-4 text-admin-heading">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="relative grid size-12 shrink-0 place-items-center overflow-hidden rounded-full bg-ink-50 font-bold text-ink-500">
                        <img data-pratinjau-gambar="foto" @if ($pengurus?->foto) src="{{ $pengurus->foto }}" @endif data-default="orang" alt=""
                            class="absolute inset-0 size-full object-cover {{ $pengurus?->foto ? '' : 'hidden' }}">
                        <span data-pratinjau-kosong data-pratinjau-isi="nama" data-format="inisial" data-kosong="NP"></span>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold" data-pratinjau-isi="nama" data-kosong="Nama Pengurus"></p>
                        <p class="truncate text-[13px] text-slate-500" data-pratinjau-isi="jabatan"></p>
                    </div>
                </div>
                <span class="flex flex-col gap-1 text-slate-400"><span class="material-symbols-outlined text-[16px]!">edit</span><span class="material-symbols-outlined text-[16px]!">delete</span></span>
            </div>
            <p class="text-[13px] text-slate-400">Kartu ini langsung muncul di kelompok bidang yang dipilih pada halaman Struktur Pengurus.</p>
        </aside>
    </div>
</x-admin.form>
