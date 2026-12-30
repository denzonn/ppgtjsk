@extends('layouts.admin')

@section('title', 'Galeri Kegiatan')

@section('content')
    @php $perKegiatan = $gallery->groupBy('kegiatan_id'); @endphp

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <section class="relative overflow-hidden rounded-2xl bg-ink-800 text-white">
            <div class="h-3 bg-[repeating-linear-gradient(90deg,transparent_0_10px,#ffffff1a_10px_20px)]"></div>
            <span class="material-symbols-outlined pointer-events-none absolute -right-6 top-0 text-[180px]! text-white/5" aria-hidden="true">photo_library</span>
            <div class="relative flex flex-wrap items-start justify-between gap-6 p-6 md:p-8">
                <div class="flex items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-ink-500"><span class="material-symbols-outlined text-[24px]!">photo_library</span></span>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Dokumentasi · {{ $tahun ? 'Tahun ' . $tahun : 'Semua tahun' }}</p>
                        <h1 class="text-2xl font-bold tracking-tight md:text-3xl">Galeri Kegiatan</h1>
                        <p class="mt-1 max-w-md text-[13px] text-slate-400">Foto dikelompokkan per kegiatan. 5 foto terbaru tampil di slider beranda; klik foto untuk memperbesar.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('program-kerja.index', ['tahun' => $tahun ?? 'semua']) }}" class="inline-flex items-center gap-2 rounded-[10px] bg-ink-700 px-4 py-2.5 text-[13px] font-semibold transition-colors hover:bg-ink-600">
                        <span class="material-symbols-outlined text-[18px]! text-ink-300">checklist</span>Program Kerja
                    </a>
                    <a href="{{ route('gallery-kegiatan.create', ['tahun' => $tahun]) }}" class="inline-flex items-center gap-2 rounded-[10px] bg-white px-4 py-2.5 text-[13px] font-semibold text-ink-800 transition-colors hover:bg-ink-50">
                        <span class="material-symbols-outlined text-[18px]!">add_photo_alternate</span>Tambah Foto
                    </a>
                </div>
            </div>
            <dl class="relative grid grid-cols-2 border-t border-ink-700">
                @foreach ([['image', $gallery->count(), 'Foto'], ['event', $perKegiatan->count(), 'Kegiatan terdokumentasi']] as [$ikon, $n, $l])
                    <div class="flex items-center gap-3 px-6 py-4 md:px-8 not-first:border-l not-first:border-ink-700">
                        <span class="material-symbols-outlined text-[20px]! text-slate-400">{{ $ikon }}</span>
                        <div><dd class="text-xl font-bold tabular-nums">{{ $n }}</dd><dt class="text-xs text-slate-400">{{ $l }}</dt></div>
                    </div>
                @endforeach
            </dl>
            <div class="h-3 bg-[repeating-linear-gradient(90deg,transparent_0_10px,#ffffff1a_10px_20px)]"></div>
        </section>

        @include('pages.admin.partials.tab-tahun', ['route' => 'gallery-kegiatan.index', 'satuan' => 'foto'])

        @forelse ($perKegiatan as $fotos)
            @php $k = $fotos->first()->kegiatan; @endphp
            <section class="overflow-hidden rounded-2xl border border-admin-border bg-white">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-admin-border bg-slate-50 px-6 py-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-admin-heading">{{ $k->name ?? 'Kegiatan terhapus' }}</h2>
                            @if ($k?->tahun)<span class="rounded-md bg-white px-2 py-0.5 font-mono text-xs text-slate-600 ring-1 ring-admin-border">{{ $k->tahun }}</span>@endif
                        </div>
                        <p class="text-[13px] text-slate-500">{{ $k?->program?->name ?? '—' }} · {{ $fotos->count() }} foto</p>
                    </div>
                    @if ($k)
                        <a href="{{ route('gallery-kegiatan.create', ['kegiatan' => $k->id]) }}"
                            class="inline-flex items-center gap-1.5 rounded-[10px] border border-admin-border bg-white px-3 py-2 text-xs font-semibold text-admin-heading hover:bg-ink-50 hover:text-ink-600">
                            <span class="material-symbols-outlined text-[16px]!">add_photo_alternate</span>Tambah foto
                        </a>
                    @endif
                </header>
                <div class="lightgallery grid grid-cols-2 gap-3 p-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($fotos as $item)
                        <figure class="group relative aspect-[4/3] overflow-hidden rounded-xl bg-slate-100">
                            <a href="{{ $item->photo }}" data-sub-html="{{ $k->name ?? '' }}" class="block size-full">
                                <span class="material-symbols-outlined absolute inset-0 m-auto text-[32px]! text-slate-300">image</span>
                                <img src="{{ $item->photo }}" alt="" loading="lazy" onerror="this.hidden=true" class="relative size-full object-cover transition-transform duration-500 group-hover:scale-105">
                            </a>
                            <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 flex items-end justify-between gap-2 bg-linear-to-t from-black/70 to-transparent p-2.5 pt-8 text-white opacity-0 transition-opacity group-hover:opacity-100 max-md:opacity-100">
                                <span class="font-mono text-[11px]">{{ $item->created_at?->locale('id')->isoFormat('D MMM YYYY') }}</span>
                                <form action="{{ route('gallery-kegiatan.destroy', $item->id) }}" method="POST" class="pointer-events-auto">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Hapus" data-konfirmasi-judul="Hapus foto ini?" data-konfirmasi="Foto yang dihapus tidak bisa dikembalikan."
                                        class="grid size-8 place-items-center rounded-lg bg-white/15 backdrop-blur transition-colors hover:bg-danger-500">
                                        <span class="material-symbols-outlined text-[16px]!">delete</span></button>
                                </form>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-admin-border bg-white px-6 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-ink-50 text-ink-500"><span class="material-symbols-outlined text-[28px]!">photo_library</span></span>
                <p class="font-semibold text-admin-heading">Belum ada foto {{ $tahun ? 'tahun ' . $tahun : '' }}</p>
                <p class="text-sm text-slate-500">Unggah dokumentasi kegiatan supaya tampil di galeri dan beranda.</p>
                <a href="{{ route('gallery-kegiatan.create', ['tahun' => $tahun]) }}" class="btn-simpan mt-2"><span class="material-symbols-outlined text-[18px]!">add_photo_alternate</span>Tambah Foto</a>
            </div>
        @endforelse
    </div>
@endsection

@push('addon-script')
    <script>
        $(document).ready(function() {
            $('.lightgallery').each(function() {
                $(this).lightGallery({ selector: 'figure > a', download: false });
            });
        });
    </script>
@endpush
