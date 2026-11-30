{{-- Form tambah/ubah barang inventaris. $inventaris = null saat tambah; $jenisInventaris = daftar pilihan. --}}
<x-admin.form :kembali="route('inventaris.index')" :label="$inventaris ? 'Ubah Data Aset' : 'Gudang Inventaris'"
    :judul="$inventaris ? 'Edit Inventaris PPGT' : 'Tambah Barang Inventaris'">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $inventaris ? route('inventaris.update', $inventaris->id) : route('inventaris.store') }}" method="POST" enctype="multipart/form-data" class="f-kartu lg:col-span-8">
            @csrf
            @if ($inventaris) @method('put') @endif
            <label class="f-label">
                <span>Nama Barang <span class="f-wajib">*</span></span>
                <input type="text" name="nama" id="nama" class="f-input" placeholder="mis. Sound System Portable"
                    value="{{ old('nama', $inventaris?->nama) }}" data-pratinjau="nama" required>
            </label>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="f-label">
                    <span>Kode Aset <span class="f-wajib">*</span></span>
                    <input type="text" name="kode" id="kode" class="f-input f-mono" placeholder="INV-001" value="{{ old('kode', $inventaris?->kode) }}" data-pratinjau="kode" required>
                </label>
                <label class="f-label">
                    <span>Jenis Inventaris <span class="f-wajib">*</span></span>
                    <select name="jenis_id" class="f-input" data-pratinjau="jenis">
                        @foreach ($jenisInventaris as $item)
                            <option value="{{ $item->id }}" @selected(old('jenis_id', $inventaris?->jenis_id) == $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="f-label">
                    <span>Jumlah Unit <span class="f-wajib">*</span></span>
                    <input type="number" min="1" name="jumlah" id="jumlah" class="f-input f-mono" value="{{ old('jumlah', $inventaris?->jumlah ?? 1) }}" data-pratinjau="jumlah" required>
                </label>
                <label class="f-label">
                    <span>Kondisi <span class="f-wajib">*</span></span>
                    <select name="keterangan" class="f-input" data-pratinjau="kondisi">
                        @foreach (['Baik', 'Rusak', 'Hilang'] as $item)
                            <option value="{{ $item }}" @selected(old('keterangan', $inventaris?->keterangan) == $item)>{{ $item }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            @include('pages.admin.partials.photo-picker', [
                'name' => 'photo', 'label' => $inventaris ? 'Ganti Foto (opsional)' : 'Foto Barang', 'required' => !$inventaris, 'shape' => 'wide', 'kelas' => '',
                'pratinjau' => 'foto', 'current' => $inventaris?->photo,
                'hint' => $inventaris ? 'Biarkan kosong untuk tetap memakai foto saat ini.' : 'PNG/JPG maksimal 5 MB.',
            ])
            <div class="f-aksi">
                <a href="{{ route('inventaris.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan bg-ink-800 hover:bg-ink-500"><span class="material-symbols-outlined text-[18px]!">{{ $inventaris ? 'save' : 'inventory' }}</span>{{ $inventaris ? 'Simpan Perubahan' : 'Simpan Barang' }}</button>
            </div>
        </form>

        <aside class="overflow-hidden rounded-2xl border border-admin-border bg-white lg:col-span-4">
            <div class="relative grid h-44 place-items-center bg-ink-800">
                <img data-pratinjau-gambar="foto" @if ($inventaris?->photo) src="{{ $inventaris->photo }}" @endif alt=""
                    class="absolute inset-0 size-full object-cover {{ $inventaris?->photo ? '' : 'hidden' }}">
                <span data-pratinjau-kosong class="material-symbols-outlined text-[40px]! text-slate-400 {{ $inventaris?->photo ? 'hidden' : '' }}">inventory_2</span>
                <span class="absolute left-3 top-3 rounded-md bg-ink-700 px-2 py-0.5 font-mono text-xs text-white" data-pratinjau-isi="kode" data-kosong="INV-000"></span>
                <span class="absolute bottom-3 right-3 rounded-[10px] bg-white px-2.5 py-1 text-center">
                    <span class="block text-sm font-bold leading-none tabular-nums text-admin-heading" data-pratinjau-isi="jumlah" data-kosong="1"></span>
                    <span class="text-[11px] font-medium text-slate-500">UNIT</span>
                </span>
            </div>
            <div class="flex flex-col gap-1 p-4">
                <span class="text-xs font-medium uppercase text-slate-500" data-pratinjau-isi="jenis"></span>
                <h2 class="text-sm font-semibold text-admin-heading" data-pratinjau-isi="nama" data-kosong="Nama Barang Baru"></h2>
                <p class="text-[13px] text-success-600" data-pratinjau-isi="kondisi"></p>
            </div>
        </aside>
    </div>
</x-admin.form>
