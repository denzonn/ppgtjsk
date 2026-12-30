{{-- Form tulis/ubah artikel. $data = null saat tambah; $tagsArray = tag yang sudah ada. --}}
<x-admin.form :kembali="route('artikel.index')" :label="$data ? 'Ubah Data Artikel' : 'Redaksi PPGT JSK'"
    :judul="$data ? 'Edit Artikel PPGT' : 'Tulis Artikel Baru'" warna="bronze" lebar="6xl">
    <x-slot:aksi>
        <button type="submit" form="artikel-form" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">{{ $data ? 'save' : 'publish' }}</span>{{ $data ? 'Simpan Perubahan' : 'Terbitkan Artikel' }}</button>
    </x-slot:aksi>
    <form action="{{ $data ? route('artikel.update', $data->id) : route('artikel.store') }}" method="POST" enctype="multipart/form-data" id="artikel-form"
        class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        @csrf
        @if ($data) @method('PUT') @endif
        <section class="f-kartu lg:col-span-8">
            <label class="f-label">
                <span class="f-eyebrow">Judul Artikel <span class="f-wajib">*</span></span>
                <input type="text" name="judul" id="judul" placeholder="Tulis judul artikel yang menarik…" value="{{ old('judul', $data?->judul) }}" required data-pratinjau="judul"
                    class="w-full border-0 border-b border-admin-border bg-transparent px-0 py-2 text-2xl font-bold text-admin-heading outline-none placeholder:text-slate-300 focus:border-ink-500">
            </label>
            <div class="f-label">
                <span>Isi Artikel <span class="f-wajib">*</span></span>
                <textarea name="isi" id="isi" rows="14" class="f-input" data-pratinjau="isi">{{ old('isi', $data?->isi) }}</textarea>
            </div>
        </section>

        <aside class="flex flex-col gap-4 lg:col-span-4">
            <section class="f-kartu-sm">
                <h2 class="text-sm font-semibold text-admin-heading">Detail Publikasi</h2>
                <label class="f-label">
                    <span>Tanggal Artikel <span class="f-wajib">*</span></span>
                    <input type="date" name="tanggal" id="tanggal" class="f-input f-mono" value="{{ old('tanggal', $data?->tanggal ?? now()->format('Y-m-d')) }}" data-pratinjau="tanggal" required>
                </label>
                <div class="f-label">
                    <span>Tags <span class="f-wajib">*</span></span>
                    <div id="tags-container" class="flex min-h-11 flex-wrap items-center gap-1.5 rounded-[10px] border border-admin-border bg-slate-50 p-2 focus-within:border-ink-500 focus-within:bg-white">
                        <div id="tagOutput" class="flex flex-wrap gap-1.5"></div>
                        <input type="hidden" name="tags" id="tags-hidden" required>
                        <input type="text" id="tags-input" placeholder="Ketik tag lalu Spasi…" class="min-w-28 flex-1 border-0 bg-transparent p-1 text-sm font-normal outline-none">
                    </div>
                    <span class="font-normal text-slate-500">Tekan <kbd class="rounded border border-admin-border bg-white px-1 font-mono">Spasi</kbd> untuk menambahkan tag.</span>
                </div>
                @include('pages.admin.partials.photo-picker', [
                    'name' => 'photo', 'label' => 'Foto Sampul', 'required' => !$data, 'shape' => 'wide', 'kelas' => '', 'pratinjau' => 'foto', 'current' => $data?->photo,
                    'hint' => $data ? 'Biarkan jika tidak ingin mengganti.' : 'Gambar sampul landscape (PNG/JPG).',
                ])
            </section>

            <article class="overflow-hidden rounded-2xl border border-admin-border bg-white">
                <div class="relative grid h-28 place-items-center bg-ink-800">
                    <img data-pratinjau-gambar="foto" @if ($data?->photo) src="{{ $data->photo }}" @endif alt="" class="absolute inset-0 size-full object-cover {{ $data?->photo ? '' : 'hidden' }}">
                    <span data-pratinjau-kosong class="material-symbols-outlined text-[32px]! text-slate-400 {{ $data?->photo ? 'hidden' : '' }}">image</span>
                    <span class="absolute left-2.5 top-2.5 rounded-full bg-ink-500 px-2 py-0.5 text-xs font-medium text-white">Pratinjau</span>
                </div>
                <div class="flex flex-col gap-1.5 p-4">
                    <span class="font-mono text-xs text-slate-500" data-pratinjau-isi="tanggal" data-format="tanggal"></span>
                    <h3 class="line-clamp-2 text-sm font-semibold text-admin-heading" data-pratinjau-isi="judul" data-kosong="Judul artikel akan tampil di sini"></h3>
                    <p class="line-clamp-2 text-[13px] text-slate-500" data-pratinjau-isi="isi" data-format="potong"></p>
                </div>
            </article>
        </aside>
    </form>
</x-admin.form>

@push('addon-script')
    @include('pages.admin.partials.editor', ['pilih' => '#isi'])
    <script>
        // Tag: ketik lalu Spasi; disimpan dipisah koma.
        const tagOutput = document.getElementById('tagOutput');
        const tagTeks = () => [...tagOutput.querySelectorAll('.badge')].map((el) => el.firstChild.textContent.trim());
        function addTag(tagText) {
            const tag = document.createElement('span');
            tag.textContent = tagText;
            tag.className = 'badge inline-flex items-center rounded-full bg-ink-500 py-1 pl-2.5 pr-1 text-xs font-semibold text-white';
            const hapus = document.createElement('button');
            hapus.innerHTML = '<span class="material-symbols-outlined text-[14px]!" aria-hidden="true">close</span>';
            hapus.title = 'Hapus tag';
            hapus.type = 'button';
            hapus.className = 'ml-1.5 grid size-4 place-items-center rounded-full bg-white/20 hover:bg-white/40';
            hapus.onclick = () => tag.remove();
            tag.appendChild(hapus);
            tagOutput.appendChild(tag);
        }
        document.getElementById('tags-input').addEventListener('keypress', (event) => {
            if (event.key !== ' ') return;
            event.preventDefault();
            const teks = event.target.value.trim();
            if (teks) addTag(teks);
            event.target.value = '';
        });
        document.getElementById('artikel-form').addEventListener('submit', (event) => {
            const sisa = document.getElementById('tags-input').value.trim();
            if (sisa) addTag(sisa), (document.getElementById('tags-input').value = '');
            const tags = tagTeks();
            document.getElementById('tags-hidden').value = tags.join(',');
            if (!tags.length) {
                event.preventDefault();
                notif('peringatan', 'Tambahkan minimal satu tag untuk artikel ini.', 'Tag masih kosong');
            }
        });
        @php $tagAwal = old('tags') !== null ? array_values(array_filter(explode(',', old('tags')))) : ($tagsArray ?? []); @endphp
        @json($tagAwal).forEach(addTag);
    </script>
@endpush
