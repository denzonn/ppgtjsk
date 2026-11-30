@extends('layouts.admin')

@section('title', 'Admin Gallery Kegiatan')

@section('content')
    @php
        $daftarTahun = $periode?->daftarTahun() ?? [now()->year];
        $dipilih = $kegiatan->firstWhere('id', (int) old('kegiatan_id', request('kegiatan')));
        $tahunAwal = (int) ($dipilih?->tahun ?? (in_array((int) request('tahun'), $daftarTahun, true) ? request('tahun') : $periode?->tahunBawaan()));
    @endphp
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        <form action="{{ route('gallery-kegiatan.store') }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-6">
            @csrf
            <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-ink-800 p-6 text-white">
                <div class="flex items-center gap-4">
                    <a href="{{ route('gallery-kegiatan.index', ['tahun' => $tahunAwal]) }}" aria-label="Kembali"
                        class="grid size-9 place-items-center rounded-[10px] bg-ink-700 transition-colors hover:bg-ink-500">
                        <span class="material-symbols-outlined text-[18px]!">arrow_back</span>
                    </a>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Unggah Massal</p>
                        <h1 class="text-2xl font-bold tracking-tight">Tambah Foto Galeri Kegiatan</h1>
                    </div>
                </div>
                <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">cloud_upload</span>Unggah ke Galeri</button>
            </section>

            @if ($errors->any())
                <div class="rounded-xl bg-danger-50 p-4 text-sm text-danger-700 ring-1 ring-danger-200 [&_ul]:list-disc [&_ul]:pl-5">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <section class="f-kartu lg:col-span-8">
                    <div class="f-label">
                        <span>Tahun Kegiatan</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($daftarTahun as $t)
                                <label class="cursor-pointer">
                                    <input type="radio" name="_tahun" value="{{ $t }}" class="peer sr-only" @checked($tahunAwal === $t)>
                                    <span class="inline-flex items-center gap-1.5 rounded-[10px] border border-admin-border bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-600 transition-colors hover:bg-ink-50 peer-checked:border-ink-500 peer-checked:bg-ink-50 peer-checked:text-ink-700">
                                        {{ $t }}
                                        <span class="rounded-full bg-white px-1.5 font-mono text-[10px] text-slate-500 ring-1 ring-admin-border">{{ $kegiatan->where('tahun', $t)->count() }} kegiatan</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <label class="f-label">
                        <span>Pilih Kegiatan <span class="f-wajib">*</span></span>
                        <select name="kegiatan_id" id="kegiatan_id" class="f-input" data-pratinjau="kegiatan" data-cari="— Cari kegiatan —" required>
                            <option value="">— Pilih kegiatan —</option>
                            @foreach ($kegiatan as $item)
                                <option value="{{ $item->id }}" data-tahun="{{ $item->tahun }}" data-foto="{{ $item->galeri_count }}" @selected($dipilih?->id === $item->id)>{{ $item->name }}</option>
                            @endforeach
                        </select>
                        <span class="hidden font-normal text-bronze-700" data-kegiatan-kosong>
                            Belum ada kegiatan di tahun ini. <a href="{{ route('kegiatan.create') }}" class="font-semibold underline" data-tautan-kegiatan>Tambah kegiatan dulu</a>.
                        </span>
                    </label>
                    @include('pages.admin.partials.photo-picker', [
                        'name' => 'photo[]', 'label' => 'Foto Kegiatan', 'required' => true, 'multiple' => true, 'kelas' => '',
                        'hint' => 'Pilih banyak foto sekaligus (masing-masing maks 5 MB). 5 foto terbaru otomatis tampil di slider beranda.',
                    ])
                </section>

                <aside class="flex flex-col gap-3 rounded-2xl bg-ink-800 p-6 text-white lg:col-span-4">
                    <span class="text-xs font-medium uppercase tracking-wider text-slate-400">Akan masuk ke</span>
                    <p class="text-base font-semibold" data-pratinjau-isi="kegiatan" data-kosong="Belum memilih kegiatan"></p>
                    <div class="flex flex-col gap-2 border-t border-ink-700 pt-3 text-[13px]">
                        <div class="flex justify-between"><span class="text-slate-400">Tahun</span><span class="font-semibold" data-info-tahun>—</span></div>
                        <div class="flex justify-between"><span class="text-slate-400">Foto yang sudah ada</span><span class="font-semibold" data-info-foto>—</span></div>
                    </div>
                </aside>
            </div>
        </form>
    </div>
@endsection

@push('addon-script')
    <script>
        (() => {
            const pilih = document.getElementById('kegiatan_id');
            const info = () => {
                const o = pilih.selectedOptions[0];
                document.querySelector('[data-info-tahun]').textContent = o?.value ? o.dataset.tahun : '—';
                document.querySelector('[data-info-foto]').textContent = o?.value ? `${o.dataset.foto} foto` : '—';
            };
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
                document.querySelector('[data-kegiatan-kosong]').classList.toggle('hidden', ada > 0);
                document.querySelector('[data-tautan-kegiatan]').href = `{{ route('kegiatan.create') }}?tahun=${t}`;
            };
            document.querySelectorAll('input[name="_tahun"]').forEach((r) => r.addEventListener('change', saring));
            pilih.addEventListener('change', info);
            saring();
            info();
        })();
    </script>
@endpush
