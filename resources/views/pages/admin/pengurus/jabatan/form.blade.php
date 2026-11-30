{{-- Form tambah/ubah jabatan. $jabatan = null saat tambah. --}}
<x-admin.form :kembali="route('jabatan.index')" :label="$jabatan ? 'Ubah Data Jabatan' : 'Peran Kepengurusan'"
    :judul="$jabatan ? 'Edit Jabatan Pengurus' : 'Tambahkan Jabatan'" warna="bronze">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $jabatan ? route('jabatan.update', $jabatan->id) : route('jabatan.store') }}" method="POST" class="f-kartu lg:col-span-7">
            @csrf
            @if ($jabatan) @method('put') @endif
            <label class="f-label">
                <span>Nama Jabatan <span class="f-wajib">*</span></span>
                <input type="text" name="nama_jabatan" id="nama_jabatan" class="f-input" placeholder="Masukkan Nama Jabatan"
                    value="{{ old('nama_jabatan', $jabatan?->nama_jabatan) }}" data-pratinjau="jabatan" required>
            </label>
            <div class="flex flex-col gap-1.5">
                <span class="text-xs font-medium text-slate-500">Saran Cepat</span>
                <div class="flex flex-wrap gap-1.5">
                    @foreach (['Ketua', 'Sekretaris', 'Bendahara', 'Ketua Bidang', 'Anggota Bidang', 'Koordinator Kelompok'] as $saran)
                        <button type="button" class="f-chip hover:bg-bronze-50! hover:text-bronze-700!" data-isi="#nama_jabatan" data-nilai="{{ $saran }}">{{ $saran }}</button>
                    @endforeach
                </div>
            </div>
            <div class="f-aksi">
                <a href="{{ route('jabatan.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">check</span>{{ $jabatan ? 'Simpan Perubahan' : 'Simpan Jabatan' }}</button>
            </div>
        </form>

        <aside class="f-kartu-sm border-bronze-300 lg:col-span-5">
            <div class="flex items-start justify-between">
                <span class="grid size-10 place-items-center rounded-xl bg-bronze-500 text-white"><span class="material-symbols-outlined text-[20px]!">military_tech</span></span>
                <span class="rounded-full bg-success-50 px-2.5 py-0.5 text-xs font-medium text-success-700">Jabatan</span>
            </div>
            <div>
                <p class="f-eyebrow">Pratinjau Kartu Jabatan</p>
                <h2 class="mt-1 text-xl font-bold text-admin-heading" data-pratinjau-isi="jabatan" data-kosong="Nama Jabatan Baru"></h2>
            </div>
            <p class="border-t border-admin-border pt-3 text-[13px] text-slate-500">Jabatan ini bisa dipilih saat menambahkan pengurus di setiap bidang.</p>
        </aside>
    </div>
</x-admin.form>
