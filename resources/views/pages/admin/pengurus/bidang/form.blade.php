{{-- Form tambah/ubah bidang. $bidang = null saat tambah. --}}
<x-admin.form :kembali="route('bidang.index')" :label="$bidang ? 'Ubah Data Bidang' : 'Bidang Pelayanan'"
    :judul="$bidang ? 'Edit Bidang Pengurus' : 'Tambahkan Bidang'">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $bidang ? route('bidang.update', $bidang->id) : route('bidang.store') }}" method="POST" enctype="multipart/form-data" class="f-kartu lg:col-span-7">
            @csrf
            @if ($bidang) @method('put') @endif
            <label class="f-label">
                <span>Nama Bidang <span class="f-wajib">*</span></span>
                <input type="text" name="nama_bidang" id="nama_bidang" class="f-input" placeholder="Masukkan Nama Bidang"
                    value="{{ old('nama_bidang', $bidang?->nama_bidang) }}" data-pratinjau="nama" required>
            </label>
            <label class="f-label">
                <span>Maksimal Orang</span>
                <input type="number" min="1" name="maksimal_orang" id="maksimal_orang" class="f-input f-mono" placeholder="Kosongkan kalau tanpa batas"
                    value="{{ old('maksimal_orang', $bidang?->maksimal_orang) }}" data-pratinjau="maks">
            </label>
            @include('pages.admin.partials.photo-picker', [
                'name' => 'foto_bidang', 'label' => 'Foto Bidang', 'required' => !$bidang, 'shape' => 'wide', 'kelas' => '', 'pratinjau' => 'foto',
                'current' => $bidang?->foto_bidang,
                'hint' => $bidang ? 'Foto kegiatan bidang (landscape), maks 5 MB. Biarkan jika tidak ingin mengganti.' : 'Foto kegiatan bidang (landscape), maks 5 MB.',
            ])
            <div class="f-aksi">
                <a href="{{ route('bidang.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">layers</span>{{ $bidang ? 'Simpan Perubahan' : 'Simpan Bidang' }}</button>
            </div>
        </form>

        <aside class="overflow-hidden rounded-2xl border border-admin-border bg-white lg:col-span-5">
            <div class="relative grid h-44 place-items-center border-b border-admin-border bg-slate-100">
                <img data-pratinjau-gambar="foto" @if ($bidang?->foto_bidang) src="{{ $bidang->foto_bidang }}" @endif alt=""
                    class="absolute inset-0 size-full object-cover {{ $bidang?->foto_bidang ? '' : 'hidden' }}">
                <span data-pratinjau-kosong class="flex flex-col items-center gap-2 text-slate-400 {{ $bidang?->foto_bidang ? 'hidden' : '' }}">
                    <span class="material-symbols-outlined text-[40px]!">photo_library</span>
                    <span class="text-[13px] text-slate-500">Pratinjau foto bidang</span>
                </span>
                <span class="absolute right-3 top-3 rounded-full border border-admin-border bg-white px-2.5 py-0.5 text-xs font-medium text-slate-600">
                    <span data-pratinjau-isi="maks" data-format="orang" data-kosong="Tanpa batas"></span>
                </span>
            </div>
            <div class="flex items-center justify-between gap-2 p-4">
                <h2 class="truncate text-sm font-semibold text-admin-heading" data-pratinjau-isi="nama" data-kosong="Nama Bidang Baru"></h2>
                <span class="flex gap-2 text-slate-400"><span class="material-symbols-outlined text-[18px]!">edit</span><span class="material-symbols-outlined text-[18px]!">delete</span></span>
            </div>
        </aside>
    </div>
</x-admin.form>
