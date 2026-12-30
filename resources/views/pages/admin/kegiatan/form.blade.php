{{-- Form tambah/ubah kegiatan. $kegiatan = null saat tambah; $program = daftar program kerja; $linkDrive = array link. --}}
<x-admin.form :kembali="route('program-kerja.index', $kegiatan ? ['tahun' => $kegiatan->tahun, 'program' => $kegiatan->program_id] : [])" :label="$kegiatan ? 'Ubah Agenda & Dokumentasi' : 'Agenda & Dokumentasi'"
    :judul="$kegiatan ? 'Edit Kegiatan PPGT' : 'Tambah Kegiatan PPGT'" lebar="6xl">
    <x-slot:aksi>
        <button type="submit" form="formKegiatan" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">event_available</span>Simpan Kegiatan</button>
    </x-slot:aksi>
    <form id="formKegiatan" action="{{ $kegiatan ? route('kegiatan.update', $kegiatan->id) : route('kegiatan.store') }}" method="POST" enctype="multipart/form-data"
        class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        @csrf
        @if ($kegiatan) @method('put') @endif
        <section class="f-kartu lg:col-span-8">
            @php
                $daftarTahun = $periode?->daftarTahun() ?? [now()->year];
                $programLama = $program->firstWhere('id', old('program_id', $kegiatan?->program_id ?? request('program'))); // ?program= dari tombol Catat kegiatan
                $tahunAwal = (int) ($programLama?->tahun ?? (in_array((int) request('tahun'), $daftarTahun, true) ? request('tahun') : $periode?->tahunBawaan()));
            @endphp
            {{-- Tahun hanya untuk menyaring program; tahun kegiatan otomatis = tahun program kerjanya. --}}
            <div class="f-label" data-pilih-tahun>
                <span>Tahun Kegiatan <span class="f-wajib">*</span></span>
                <div class="flex flex-wrap gap-2">
                    @foreach ($daftarTahun as $t)
                        <label class="cursor-pointer">
                            <input type="radio" name="_tahun" value="{{ $t }}" class="peer sr-only" @checked($tahunAwal === $t) data-pratinjau="tahun">
                            <span class="inline-flex items-center gap-1.5 rounded-[10px] border border-admin-border bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-600 transition-colors hover:bg-ink-50 peer-checked:border-ink-500 peer-checked:bg-ink-50 peer-checked:text-ink-700">
                                {{ $t }}
                                <span class="rounded-full bg-white px-1.5 font-mono text-[10px] text-slate-500 ring-1 ring-admin-border">{{ $program->where('tahun', $t)->count() }} program</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <span class="font-normal text-slate-500">Bawaan tahun berjalan; bisa pilih tahun lain dalam masa periode {{ $periode?->label() }}.</span>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="f-label">
                    <span>Nama Kegiatan <span class="f-wajib">*</span></span>
                    <input type="text" name="name" id="nama" class="f-input" placeholder="mis. Ibadah Pemuda Awal Tahun"
                        value="{{ old('name', $kegiatan?->name) }}" data-pratinjau="nama" required>
                </label>
                <label class="f-label">
                    <span>Program Kerja <span class="f-wajib">*</span></span>
                    <select name="program_id" id="program_id" class="f-input" data-pratinjau="program" required>
                        <option value="">— Pilih program kerja —</option>
                        @foreach ($program as $item)
                            <option value="{{ $item->id }}" data-tahun="{{ $item->tahun }}" @selected($programLama?->id === $item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                    <span class="hidden font-normal text-bronze-700" data-program-kosong>
                        Belum ada program kerja di tahun ini. <a href="{{ route('program-kerja.create') }}" class="font-semibold underline" data-tautan-program>Tambah program kerja dulu</a>.
                    </span>
                </label>
            </div>
            <div class="f-label">
                <span>Deskripsi Kegiatan <span class="f-wajib">*</span></span>
                <textarea name="description" id="description" rows="5" class="f-input" data-pratinjau="desk">{{ old('description', $kegiatan?->description) }}</textarea>
            </div>
            <div class="f-label">
                <span>Tautan Google Drive</span>
                <div id="link-inputs" class="flex flex-col gap-2">
                    @foreach (array_values((array) old('link_drive', $linkDrive)) ?: [''] as $i => $link)
                        <div class="link-row flex gap-2">
                            <input type="text" name="link_drive[]" class="f-input f-mono flex-1" placeholder="https://drive.google.com/..." value="{{ $link }}">
                            @if ($i === 0)
                                <button type="button" class="add-link shrink-0 rounded-[10px] border border-dashed border-ink-500 px-4 text-xs font-semibold text-ink-500 hover:bg-ink-50">+ Tambah Link</button>
                            @else
                                <button type="button" class="remove-link shrink-0 rounded-[10px] border border-admin-border px-4 text-xs font-semibold text-danger-500 hover:bg-danger-50">Hapus</button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <aside class="flex flex-col gap-4 lg:col-span-4">
            <div class="f-kartu-sm">
                @include('pages.admin.partials.photo-picker', [
                    'name' => 'photo', 'label' => 'Foto Utama (Landscape)', 'required' => !$kegiatan, 'shape' => 'wide', 'kelas' => '',
                    'pratinjau' => 'foto', 'current' => $kegiatan?->photo,
                    'hint' => $kegiatan ? 'Maks 3 MB. Biarkan jika tidak ingin mengganti.' : 'Maks 3 MB (PNG/JPG).',
                ])
            </div>
            <div class="f-kartu-sm">
                <span class="f-eyebrow">Pratinjau di Daftar</span>
                <div class="flex items-start gap-3 rounded-[10px] border border-admin-border bg-slate-50 p-3">
                    <span class="relative grid h-10 w-12 shrink-0 place-items-center overflow-hidden rounded-md bg-ink-800 text-white">
                        <img data-pratinjau-gambar="foto" @if ($kegiatan?->photo) src="{{ $kegiatan->photo }}" @endif alt="" class="absolute inset-0 size-full object-cover {{ $kegiatan?->photo ? '' : 'hidden' }}">
                        <span data-pratinjau-kosong class="material-symbols-outlined text-[18px]! {{ $kegiatan?->photo ? 'hidden' : '' }}">photo</span>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-admin-heading" data-pratinjau-isi="nama" data-kosong="Nama Kegiatan Baru"></p>
                        <span class="mt-0.5 inline-block max-w-full truncate rounded-full border border-admin-border bg-white px-2 py-0.5 text-xs text-slate-500" data-pratinjau-isi="program" data-kosong="Belum pilih program"></span>
                        <p class="mt-1 line-clamp-2 text-[13px] text-slate-500" data-pratinjau-isi="desk" data-format="potong" data-kosong="Ringkasan kegiatan akan tampil di sini…"></p>
                    </div>
                </div>
            </div>
        </aside>
    </form>
</x-admin.form>

@push('addon-script')
    <script>
        ClassicEditor.create(document.querySelector('#description')).then((editor) => {
            const el = editor.sourceElement;
            editor.model.document.on('change:data', () => { el.value = editor.getData(); el.dispatchEvent(new Event('input')); });
        }).catch(console.error);

        // Saring program kerja sesuai tahun yang dipilih.
        (() => {
            const pilih = document.getElementById('program_id');
            const saring = () => {
                const t = document.querySelector('input[name="_tahun"]:checked')?.value;
                let ada = 0;
                [...pilih.options].forEach((o) => {
                    if (!o.value) return;
                    o.hidden = o.disabled = o.dataset.tahun !== t;
                    ada += !o.hidden;
                });
                if (pilih.selectedOptions[0]?.disabled) {
                    pilih.value = '';
                    pilih.dispatchEvent(new Event('change'));
                }
                document.querySelector('[data-program-kosong]').classList.toggle('hidden', ada > 0);
                document.querySelector('[data-tautan-program]').href = `{{ route('program-kerja.create') }}?tahun=${t}`;
            };
            document.querySelectorAll('input[name="_tahun"]').forEach((r) => r.addEventListener('change', saring));
            saring();
        })();

        document.querySelector('.add-link').addEventListener('click', () => {
            const baris = document.querySelector('#link-inputs .link-row').cloneNode(true);
            baris.querySelector('input').value = '';
            const tombol = baris.querySelector('button');
            tombol.className = 'remove-link shrink-0 rounded-[10px] border border-admin-border px-4 text-xs font-semibold text-danger-500 hover:bg-danger-50';
            tombol.textContent = 'Hapus';
            document.getElementById('link-inputs').appendChild(baris);
        });
        document.getElementById('link-inputs').addEventListener('click', (e) => e.target.closest('.remove-link')?.closest('.link-row').remove());
    </script>
@endpush
