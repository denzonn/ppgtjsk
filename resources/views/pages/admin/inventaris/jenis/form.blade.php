{{-- Form tambah/ubah jenis inventaris. $jenis = null saat tambah. --}}
<x-admin.form :kembali="route('jenis-inventaris.index')" :label="$jenis ? 'Ubah Kategori Aset' : 'Kategori Gudang'"
    :judul="$jenis ? 'Edit Jenis Inventaris' : 'Tambah Jenis Inventaris'" warna="bronze">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $jenis ? route('jenis-inventaris.update', $jenis->id) : route('jenis-inventaris.store') }}" method="POST" class="f-kartu lg:col-span-7">
            @csrf
            @if ($jenis) @method('put') @endif
            <label class="f-label">
                <span>Nama Kategori <span class="f-wajib">*</span></span>
                <input type="text" name="nama" id="nama" class="f-input focus:border-bronze-400! focus:ring-bronze-100!" placeholder="Masukkan Jenis Inventaris"
                    value="{{ old('nama', $jenis?->nama) }}" data-pratinjau="jenis" required>
            </label>
            <div class="flex flex-col gap-1.5">
                <span class="text-xs font-medium text-slate-500">Saran Kategori</span>
                <div class="flex flex-wrap gap-1.5">
                    @foreach (['Barang Elektronik', 'Alat Musik', 'Peralatan Ibadah', 'Perabot & Meja', 'Buku-Buku'] as $saran)
                        <button type="button" class="f-chip hover:bg-bronze-50! hover:text-bronze-700!" data-isi="#nama" data-nilai="{{ $saran }}">{{ $saran }}</button>
                    @endforeach
                </div>
            </div>
            <div class="f-aksi">
                <a href="{{ route('jenis-inventaris.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan bg-bronze-500 hover:bg-bronze-700"><span class="material-symbols-outlined text-[18px]!">check</span>Simpan Jenis</button>
            </div>
        </form>

        <aside class="f-kartu-sm lg:col-span-5">
            <div class="flex items-start justify-between">
                <span class="grid size-10 place-items-center rounded-xl bg-bronze-50 text-bronze-500"><span class="material-symbols-outlined text-[20px]!">category</span></span>
            </div>
            <div>
                <p class="f-eyebrow">Pratinjau Kategori</p>
                <h2 class="mt-1 text-base font-semibold text-admin-heading" data-pratinjau-isi="jenis" data-kosong="Jenis Inventaris Baru"></h2>
            </div>
            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full w-1/6 rounded-full bg-bronze-500"></div></div>
        </aside>
    </div>
</x-admin.form>
