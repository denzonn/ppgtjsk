@extends('layouts.admin')

@section('title', 'Kegiatan')

@section('content')
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <section class="relative overflow-hidden rounded-2xl bg-ink-800 text-white">
            <span class="material-symbols-outlined pointer-events-none absolute -right-6 -top-8 text-[180px]! text-white/5" aria-hidden="true">event</span>
            <div class="relative flex flex-wrap items-start justify-between gap-6 p-6 md:p-8">
                <div class="flex items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-ink-500"><span class="material-symbols-outlined text-[24px]!">event</span></span>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Agenda & Dokumentasi · {{ $tahun ? 'Tahun ' . $tahun : 'Semua tahun' }}</p>
                        <h1 class="text-2xl font-bold tracking-tight md:text-3xl">Kegiatan PPGT</h1>
                        <p class="mt-1 max-w-md text-[13px] text-slate-400">Tandai <span class="material-symbols-outlined align-[-3px] text-[15px]! text-bronze-300 [font-variation-settings:'FILL'_1]">star</span> maksimal 6 kegiatan unggulan untuk beranda, lalu simpan.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('gallery-kegiatan.index', ['tahun' => $tahun ?? 'semua']) }}" class="inline-flex items-center gap-2 rounded-[10px] bg-ink-700 px-4 py-2.5 text-[13px] font-semibold transition-colors hover:bg-ink-600">
                        <span class="material-symbols-outlined text-[18px]! text-ink-300">photo_library</span>Galeri
                    </a>
                    <a href="{{ route('kegiatan.create', ['tahun' => $tahun]) }}" class="inline-flex items-center gap-2 rounded-[10px] bg-white px-4 py-2.5 text-[13px] font-semibold text-ink-800 transition-colors hover:bg-ink-50">
                        <span class="material-symbols-outlined text-[18px]!">add</span>Tambah Kegiatan
                    </a>
                </div>
            </div>
            <dl class="relative grid grid-cols-3 border-t border-ink-700">
                @foreach ([['event', $kegiatan->count(), 'Kegiatan'], ['photo_library', $kegiatan->sum('galeri_count'), 'Foto galeri'], ['star', $unggulan . '/6', 'Unggulan beranda']] as [$ikon, $n, $l])
                    <div class="flex items-center gap-3 px-6 py-4 md:px-8 not-first:border-l not-first:border-ink-700">
                        <span class="material-symbols-outlined text-[20px]! text-slate-400">{{ $ikon }}</span>
                        <div><dd class="text-xl font-bold tabular-nums">{{ $n }}</dd><dt class="text-xs text-slate-400">{{ $l }}</dt></div>
                    </div>
                @endforeach
            </dl>
        </section>

        @include('pages.admin.partials.tab-tahun', ['route' => 'kegiatan.index', 'satuan' => 'kegiatan'])

        @if ($kegiatan->isEmpty())
            <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-admin-border bg-white px-6 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-ink-50 text-ink-500"><span class="material-symbols-outlined text-[28px]!">event</span></span>
                <p class="font-semibold text-admin-heading">Belum ada kegiatan {{ $tahun ? 'tahun ' . $tahun : '' }}</p>
                <p class="text-sm text-slate-500">Kegiatan dicatat di bawah program kerja pada tahun yang sama.</p>
                <a href="{{ route('kegiatan.create', ['tahun' => $tahun]) }}" class="btn-simpan mt-2"><span class="material-symbols-outlined text-[18px]!">add</span>Tambah Kegiatan</a>
            </div>
        @else
            <label class="relative w-full sm:max-w-sm">
                <span class="material-symbols-outlined pointer-events-none absolute left-3 top-2.5 text-[18px]! text-slate-400">search</span>
                <input type="search" data-filter="#kegiatan" placeholder="Cari kegiatan atau program…" class="f-input bg-white py-2 pl-9">
            </label>

            <div id="kegiatan" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($kegiatan as $item)
                    <article data-item class="group flex flex-col overflow-hidden rounded-2xl border border-admin-border bg-white transition-colors hover:border-ink-200 has-[.checkbox:checked]:border-bronze-300">
                        <div class="relative aspect-video bg-ink-800">
                            <span class="material-symbols-outlined absolute inset-0 m-auto text-[36px]! text-slate-500">event</span>
                            <img src="{{ $item->photo }}" alt="" loading="lazy" onerror="this.hidden=true" class="relative size-full object-cover">
                            <span class="absolute left-3 top-3 rounded-md bg-ink-800/80 px-2 py-0.5 font-mono text-xs text-white backdrop-blur">{{ $item->tahun }}</span>
                            {{-- Sakelar unggulan beranda --}}
                            <label title="Unggulan beranda"
                                class="absolute right-3 top-3 grid size-9 cursor-pointer place-items-center rounded-full bg-white/90 text-slate-400 shadow-sm backdrop-blur transition-colors hover:text-bronze-500 has-[:checked]:bg-bronze-500 has-[:checked]:text-white">
                                <input type="checkbox" name="selectedIds[]" value="{{ $item->id }}" class="checkbox peer sr-only" @checked($item->checked)>
                                <span class="material-symbols-outlined text-[20px]! peer-checked:[font-variation-settings:'FILL'_1]">star</span>
                            </label>
                        </div>
                        <div class="flex flex-1 flex-col gap-2 p-5">
                            <span class="w-fit max-w-full truncate rounded-full bg-ink-50 px-2.5 py-0.5 text-[11px] font-medium text-ink-700">{{ $item->program->name ?? 'Tanpa program' }}</span>
                            <h2 class="text-sm font-semibold text-admin-heading">{{ $item->name }}</h2>
                            <p class="line-clamp-2 text-[13px] text-slate-500">{{ strip_tags($item->description) }}</p>
                            <div class="mt-auto flex items-center justify-between gap-2 border-t border-admin-border pt-3">
                                <a href="{{ route('gallery-kegiatan.create', ['kegiatan' => $item->id]) }}" class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-ink-600">
                                    <span class="material-symbols-outlined text-[16px]!">photo_library</span>{{ $item->galeri_count }} foto
                                </a>
                                <div class="flex gap-0.5">
                                    <a href="{{ route('kegiatan.edit', $item->id) }}" title="Ubah"
                                        class="grid size-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-ink-600"><span class="material-symbols-outlined text-[17px]!">edit</span></a>
                                    <form action="{{ route('kegiatan.destroy', $item->id) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus" data-konfirmasi-judul="Hapus {{ $item->name }}?" data-konfirmasi="Data yang dihapus tidak bisa dikembalikan."
                                            class="grid size-8 place-items-center rounded-lg text-slate-500 hover:bg-danger-50 hover:text-danger-600"><span class="material-symbols-outlined text-[17px]!">delete</span></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Bilah simpan unggulan --}}
            <div class="sticky bottom-6 z-20 mx-auto flex w-fit items-center gap-3 rounded-full bg-ink-800 py-1.5 pl-5 pr-1.5 text-white shadow-lg shadow-black/20">
                <span class="flex items-center gap-1 text-xs"><span class="material-symbols-outlined text-[15px]! text-bronze-300 [font-variation-settings:'FILL'_1]">star</span>
                    Unggulan beranda: <b data-checked-count class="font-mono">0</b><span class="text-slate-400">/6</span></span>
                <button type="button" id="checkedActivity"
                    class="rounded-full bg-white px-4 py-1.5 text-xs font-semibold text-ink-800 transition-colors hover:bg-ink-50">Simpan pilihan</button>
            </div>
        @endif
    </div>

    <form action="{{ route('checked-activity') }}" method="POST" id="formUnggulan" class="hidden">
        @csrf
        @method('DELETE')
        <input type="hidden" name="selectedIdsToDelete">
    </form>
@endsection

@push('addon-script')
    <script>
        (() => {
            const tombol = document.getElementById('checkedActivity');
            if (!tombol) return;
            const lain = @json($unggulanLain);
            const kotak = () => [...document.querySelectorAll('input.checkbox')];
            const hitung = () => (document.querySelector('[data-checked-count]').textContent = kotak().filter((k) => k.checked).length + lain.length);
            kotak().forEach((k) => k.addEventListener('change', hitung));
            hitung();

            tombol.addEventListener('click', async () => {
                const ids = [...kotak().filter((k) => k.checked).map((k) => k.value), ...lain];
                if (ids.length > 6) return notif('peringatan', 'Maksimal 6 kegiatan unggulan untuk beranda.', 'Terlalu banyak dipilih');
                const ok = await konfirmasi({
                    judul: 'Simpan kegiatan unggulan?',
                    pesan: ids.length ? `${ids.length} kegiatan akan tampil di beranda.` : 'Tidak ada kegiatan unggulan yang tampil di beranda.',
                    ya: 'Ya, simpan',
                });
                if (!ok) return;
                document.querySelector('#formUnggulan [name="selectedIdsToDelete"]').value = ids.join(',');
                memuat(tombol, true, 'Menyimpan…');
                document.getElementById('formUnggulan').requestSubmit();
            });
        })();
    </script>
@endpush
