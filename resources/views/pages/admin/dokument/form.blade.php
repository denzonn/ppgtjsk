{{-- Form unggah/ubah dokumen. $document = null saat tambah. --}}
<x-admin.form :kembali="route('document.index')" :label="$document ? 'Ubah Data Dokumen' : 'Arsip Dokumen Resmi'"
    :judul="$document ? 'Edit Dokumen PPGT' : 'Unggah Dokumen PPGT'">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $document ? route('document.update', $document->id) : route('document.store') }}" method="POST" enctype="multipart/form-data" class="f-kartu lg:col-span-7">
            @csrf
            @if ($document) @method('put') @endif
            <label class="f-label">
                <span>Judul Dokumen <span class="f-wajib">*</span></span>
                <input type="text" name="judul" id="judul" class="f-input" placeholder="mis. Hasil Keputusan Rapat Kerja PPGT JSK"
                    value="{{ old('judul', $document?->judul) }}" data-pratinjau="judul" required>
            </label>
            @include('pages.admin.partials.file-picker', [
                'name' => 'file', 'label' => $document ? 'Ganti Berkas (opsional)' : 'File Dokumen', 'required' => !$document,
                'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt', 'ikon' => 'picture_as_pdf', 'warna' => 'bg-danger-50 text-danger-500',
                'current' => $document?->getRawOriginal('file'),
                'hint' => $document ? 'Biarkan kosong jika tidak ingin mengganti berkas.' : 'PDF/DOC/XLS/PPT, maksimal 4 MB. Tampil di halaman Document publik.',
            ])
            <div class="f-aksi">
                <a href="{{ route('document.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">cloud_upload</span>{{ $document ? 'Simpan Dokumen' : 'Unggah Dokumen' }}</button>
            </div>
        </form>

        <aside class="flex flex-col items-center gap-4 rounded-2xl border border-admin-border bg-white p-8 text-center lg:col-span-5">
            <span class="f-eyebrow">Pratinjau di Arsip Dokumen</span>
            <span class="flex h-24 w-20 flex-col items-center justify-center gap-1 rounded-xl border border-admin-border bg-danger-50">
                <span class="material-symbols-outlined text-[32px]! text-danger-500">picture_as_pdf</span>
                <span class="font-mono text-xs font-semibold text-danger-700">DOC</span>
            </span>
            <p class="max-w-xs text-sm font-semibold text-admin-heading" data-pratinjau-isi="judul" data-kosong="Judul Dokumen Baru"></p>
            <p class="text-[13px] text-slate-500">Dapat diunduh langsung oleh pengunjung situs.</p>
        </aside>
    </div>
</x-admin.form>
