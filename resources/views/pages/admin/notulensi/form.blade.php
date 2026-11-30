{{-- Form tulis/ubah notulensi rapat. $notulen = null saat tambah. --}}
<x-admin.form :kembali="route('notulensi-rapat.index')" :label="$notulen ? 'Ubah Arsip Rapat' : 'Arsip Rapat Pengurus'"
    :judul="$notulen ? 'Edit Notulensi Rapat' : 'Tulis Notulensi Rapat'" lebar="6xl">
    <x-slot:aksi>
        <button type="submit" form="formNotulensi" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">save</span>Simpan Notulensi</button>
    </x-slot:aksi>
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form id="formNotulensi" action="{{ $notulen ? route('notulensi-rapat.update', $notulen->id) : route('notulensi-rapat.store') }}" method="POST" enctype="multipart/form-data" class="f-kartu lg:col-span-8">
            @csrf
            @if ($notulen) @method('put') @endif
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <label class="f-label sm:col-span-2">
                    <span>Judul Rapat <span class="f-wajib">*</span></span>
                    <input type="text" name="judul" id="judul" class="f-input" placeholder="mis. Rapat Koordinasi Bakti Sosial"
                        value="{{ old('judul', $notulen?->judul) }}" data-pratinjau="judul" required>
                </label>
                <label class="f-label">
                    <span>Tanggal Rapat <span class="f-wajib">*</span></span>
                    <input type="date" name="tanggal" id="tanggal" class="f-input f-mono" data-pratinjau="tanggal" required
                        value="{{ old('tanggal', $notulen?->tanggal ? \Illuminate\Support\Carbon::parse($notulen->tanggal)->format('Y-m-d') : now()->format('Y-m-d')) }}">
                </label>
            </div>
            <div class="f-label">
                <span>Isi &amp; Keputusan Rapat <span class="f-wajib">*</span></span>
                <textarea name="isi" id="isi" rows="6" class="f-input" data-pratinjau="isi">{!! old('isi', $notulen?->isi) !!}</textarea>
            </div>
            @include('pages.admin.partials.file-picker', [
                'name' => 'file', 'label' => $notulen ? 'Ganti Lampiran (opsional)' : 'Lampiran Berkas', 'required' => !$notulen,
                'accept' => '.pdf,.doc,.docx', 'ikon' => 'attach_file', 'current' => $notulen?->getRawOriginal('file'),
                'hint' => $notulen ? 'Biarkan kosong jika tidak ingin mengganti berkas.' : 'Daftar hadir atau berkas rapat (PDF/DOCX).',
            ])
        </form>

        <aside class="flex flex-col gap-4 lg:col-span-4">
            <div class="flex flex-col gap-2 rounded-2xl bg-ink-800 p-6 text-white">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-400">Pratinjau di Daftar</span>
                <p class="text-[13px] text-slate-400">Notulensi tampil berurutan dari rapat terbaru.</p>
            </div>
            <article class="flex flex-col gap-1 rounded-2xl border border-admin-border bg-white p-4">
                <span class="font-mono text-xs text-ink-500" data-pratinjau-isi="tanggal" data-format="tanggal"></span>
                <h3 class="text-sm font-semibold text-admin-heading" data-pratinjau-isi="judul" data-kosong="Judul Rapat Baru"></h3>
                <p class="line-clamp-3 text-[13px] text-slate-500" data-pratinjau-isi="isi" data-format="potong" data-kosong="Ringkasan keputusan rapat akan tampil di sini…"></p>
                <span class="mt-1 inline-flex w-fit items-center gap-1 rounded-full bg-ink-50 px-2.5 py-0.5 text-xs font-medium text-ink-600">
                    <span class="material-symbols-outlined text-[13px]!">attach_file</span>Lampiran
                </span>
            </article>
        </aside>
    </div>
</x-admin.form>

@push('addon-script')
    <script>
        ClassicEditor.create(document.querySelector('#isi')).then((editor) => {
            const el = editor.sourceElement;
            editor.model.document.on('change:data', () => { el.value = editor.getData(); el.dispatchEvent(new Event('input')); });
        }).catch(console.error);
    </script>
@endpush
