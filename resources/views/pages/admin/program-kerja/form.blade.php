{{-- Form tambah/ubah program kerja. $program = null saat tambah; $bidang = daftar pilihan. --}}
<x-admin.form :kembali="route('program-kerja.index')" :label="$program ? 'Ubah Rencana Kerja' : 'Papan Kerja PPGT'"
    :judul="$program ? 'Edit Program Kerja' : 'Tambah Program Kerja'">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $program ? route('program-kerja.update', $program->id) : route('program-kerja.store') }}" method="POST" class="f-kartu lg:col-span-7">
            @csrf
            @if ($program) @method('put') @endif
            <label class="f-label">
                <span>Nama Program Kerja <span class="f-wajib">*</span></span>
                <input type="text" name="name" id="name" class="f-input" placeholder="mis. Rapat Kerja Tahunan"
                    value="{{ old('name', $program?->name) }}" data-pratinjau="nama" required>
            </label>
            @php
                $daftarTahun = $periode?->daftarTahun() ?? [now()->year];
                $tahunTerpilih = (int) old('tahun', $program?->tahun ?? (in_array((int) request('tahun'), $daftarTahun, true) ? request('tahun') : $periode?->tahunBawaan()));
            @endphp
            <div class="f-label">
                <span>Tahun Pelaksanaan <span class="f-wajib">*</span></span>
                <div class="flex flex-wrap gap-2">
                    @foreach ($daftarTahun as $t)
                        <label class="cursor-pointer">
                            <input type="radio" name="tahun" value="{{ $t }}" class="peer sr-only" @checked($tahunTerpilih === $t) data-pratinjau="tahun" required>
                            <span class="inline-flex items-center gap-1.5 rounded-[10px] border border-admin-border bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-600 transition-colors hover:bg-ink-50 peer-checked:border-ink-500 peer-checked:bg-ink-50 peer-checked:text-ink-700 peer-focus-visible:ring-2 peer-focus-visible:ring-ink-200">
                                {{ $t }}
                                @if ($t === now()->year)<span class="rounded-full bg-success-50 px-1.5 text-[10px] font-bold uppercase text-success-700">Berjalan</span>@endif
                            </span>
                        </label>
                    @endforeach
                </div>
                <span class="font-normal text-slate-500">Hanya tahun dalam masa periode {{ $periode?->label() }}. Kegiatan di bawah program ini ikut tahun yang dipilih.</span>
            </div>
            <label class="f-label">
                <span>Bidang Penanggung Jawab <span class="f-wajib">*</span></span>
                <select name="bidang_id" class="f-input" data-pratinjau="bidang">
                    @foreach ($bidang as $item)
                        <option value="{{ $item->id }}" @selected(old('bidang_id', $program?->bidang_id ?? request('bidang')) == $item->id)>{{ $item->nama_bidang }}</option>
                    @endforeach
                </select>
            </label>
            <div class="f-label">
                <span>Deskripsi Kegiatan <span class="f-wajib">*</span></span>
                <textarea name="description" id="description" rows="5" class="f-input" data-pratinjau="desk">{!! old('description', $program?->description) !!}</textarea>
            </div>
            <div class="f-aksi">
                <a href="{{ route('program-kerja.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">playlist_add_check</span>{{ $program ? 'Simpan Perubahan' : 'Simpan Program' }}</button>
            </div>
        </form>

        <aside class="flex flex-col gap-2 rounded-2xl border border-admin-border bg-slate-100 p-4 lg:col-span-5">
            <div class="flex items-center justify-between px-1">
                <span class="flex min-w-0 items-center gap-2"><span class="size-2.5 shrink-0 rounded-full bg-ink-500"></span>
                    <span class="truncate text-sm font-semibold text-admin-heading" data-pratinjau-isi="bidang"></span></span>
                <span class="rounded-full border border-admin-border bg-white px-2 py-0.5 font-mono text-xs text-slate-500">Tahun <span data-pratinjau-isi="tahun"></span></span>
            </div>
            <div class="flex flex-col gap-1 rounded-xl border border-ink-500 bg-white p-4">
                <h3 class="text-sm font-semibold text-admin-heading" data-pratinjau-isi="nama" data-kosong="Nama Program Baru"></h3>
                <p class="text-[13px] text-slate-500" data-pratinjau-isi="desk" data-format="potong" data-kosong="Deskripsi singkat program kerja tampil di kartu papan kerja ini."></p>
            </div>
        </aside>
    </div>
</x-admin.form>

@push('addon-script')
    <script>
        ClassicEditor.create(document.querySelector('#description')).then((editor) => {
            const el = editor.sourceElement;
            editor.model.document.on('change:data', () => { el.value = editor.getData(); el.dispatchEvent(new Event('input')); });
        }).catch(console.error);
    </script>
@endpush
