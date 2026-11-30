{{-- Form tambah/ubah kegiatan mingguan. $kegiatanMingguan = null saat tambah; $kegiatan = daftar pilihan. --}}
@php($km = $kegiatanMingguan)
<x-admin.form :kembali="route('kegiatan-mingguan.index')" :label="$km ? 'Ubah Jadwal Mingguan' : 'Agenda Mingguan PPGT'"
    :judul="$km ? 'Edit Kegiatan Mingguan' : 'Tambah Kegiatan Mingguan'">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $km ? route('kegiatan-mingguan.update', $km->id) : route('kegiatan-mingguan.store') }}" method="POST" class="f-kartu lg:col-span-7">
            @csrf
            @if ($km) @method('put') @endif
            <label class="f-label">
                <span>Kegiatan <span class="f-wajib">*</span></span>
                <select name="kegiatan_id" class="f-input" data-pratinjau="nama" data-cari="— Cari kegiatan —" required>
                    @foreach ($kegiatan as $item)
                        <option value="{{ $item->id }}" @selected(old('kegiatan_id', $km?->kegiatan_id) == $item->id)>{{ $item->name }}</option>
                    @endforeach
                </select>
            </label>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="f-label">
                    <span>Tanggal <span class="f-wajib">*</span></span>
                    <input type="date" name="tanggal" id="tanggal" class="f-input f-mono" value="{{ old('tanggal', $km?->tanggal) }}" data-pratinjau="tanggal" required>
                </label>
                <label class="f-label">
                    <span>Waktu <span class="f-wajib">*</span></span>
                    <input type="time" name="waktu" id="waktu" class="f-input f-mono" value="{{ old('waktu', $km?->waktu ? substr($km->waktu, 0, 5) : '17:00') }}" data-pratinjau="waktu" required>
                </label>
            </div>
            <div class="flex flex-col gap-1.5">
                <span class="f-eyebrow">Jam Rutin</span>
                <div class="flex flex-wrap gap-2">
                    @foreach (['16:00', '17:00', '19:00'] as $jam)
                        <button type="button" class="f-chip font-mono" data-isi="#waktu" data-nilai="{{ $jam }}">{{ $jam }} WITA</button>
                    @endforeach
                </div>
            </div>
            <div class="f-label">
                <span>Tempat <span class="f-wajib">*</span></span>
                <textarea name="tempat" id="tempat" rows="3" class="f-input" data-pratinjau="tempat">{!! old('tempat', $km?->tempat) !!}</textarea>
            </div>
            <label class="f-label">
                <span>Link Google Maps (opsional)</span>
                <input type="text" name="maps" id="maps" class="f-input f-mono" placeholder="https://maps.google.com/..." value="{{ old('maps', $km?->maps) }}">
            </label>
            <div class="f-aksi">
                <a href="{{ route('kegiatan-mingguan.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">event_available</span>{{ $km ? 'Simpan Perubahan' : 'Simpan Agenda' }}</button>
            </div>
        </form>

        <aside class="f-kartu-sm lg:col-span-5">
            <span class="f-eyebrow text-ink-500!">Pratinjau Timeline Mingguan</span>
            <div class="flex items-start gap-3 rounded-2xl border border-admin-border bg-slate-50 p-4">
                <span class="grid h-14 w-16 shrink-0 place-items-center rounded-[10px] bg-ink-800 px-1 text-center text-[11px] font-semibold leading-tight text-white"
                    data-pratinjau-isi="tanggal" data-format="tanggal" data-kosong="—"></span>
                <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                    <span class="w-fit rounded-full bg-bronze-100 px-2 py-0.5 font-mono text-xs text-bronze-700"><span data-pratinjau-isi="waktu"></span> WITA</span>
                    <h2 class="text-sm font-semibold text-admin-heading" data-pratinjau-isi="nama" data-kosong="Nama Kegiatan Mingguan"></h2>
                    <p class="flex items-start gap-1.5 text-[13px] text-slate-500"><span class="material-symbols-outlined text-[15px]!">location_on</span>
                        <span data-pratinjau-isi="tempat" data-kosong="Lokasi kegiatan belum diisi"></span></p>
                </div>
            </div>
            <div class="f-info"><span class="material-symbols-outlined text-[18px]! text-ink-500">info</span>Agenda otomatis muncul di strip kalender mingguan sesuai tanggal yang dipilih.</div>
        </aside>
    </div>
</x-admin.form>

@push('addon-script')
    <script>
        ClassicEditor.create(document.querySelector('#tempat')).then((editor) => {
            const el = editor.sourceElement;
            editor.model.document.on('change:data', () => { el.value = editor.getData(); el.dispatchEvent(new Event('input')); });
        }).catch(console.error);
    </script>
@endpush
