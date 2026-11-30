@extends('layouts.admin')

@section('title', 'Program Kerja')

@section('content')
    @php
        $perBidang = $program->groupBy(fn ($p) => $p->bidang->nama_bidang ?? 'Tanpa Bidang');
        $denganKegiatan = $program->where('kegiatan_count', '>', 0)->count();
        $warna = ['bg-ink-500', 'bg-bronze-500', 'bg-success-500', 'bg-danger-400', 'bg-ink-300', 'bg-bronze-300'];
    @endphp

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <section class="relative overflow-hidden rounded-2xl bg-ink-800 text-white">
            <span class="material-symbols-outlined pointer-events-none absolute -right-6 -top-8 text-[180px]! text-white/5" aria-hidden="true">checklist</span>
            <div class="relative flex flex-wrap items-start justify-between gap-6 p-6 md:p-8">
                <div class="flex items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-ink-500"><span class="material-symbols-outlined text-[24px]!">checklist</span></span>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Papan Kerja · {{ $tahun ? 'Tahun ' . $tahun : 'Semua tahun' }}</p>
                        <h1 class="text-2xl font-bold tracking-tight md:text-3xl">Program Kerja</h1>
                        <p class="mt-1 max-w-md text-[13px] text-slate-400">Rencana kerja tiap bidang per tahun. Kegiatan yang dilaksanakan dicatat di bawah program kerjanya.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('kegiatan.index', ['tahun' => $tahun ?? 'semua']) }}" class="inline-flex items-center gap-2 rounded-[10px] bg-ink-700 px-4 py-2.5 text-[13px] font-semibold transition-colors hover:bg-ink-600">
                        <span class="material-symbols-outlined text-[18px]! text-ink-300">event</span>Lihat Kegiatan
                    </a>
                    <a href="{{ route('program-kerja.create', ['tahun' => $tahun]) }}" class="inline-flex items-center gap-2 rounded-[10px] bg-white px-4 py-2.5 text-[13px] font-semibold text-ink-800 transition-colors hover:bg-ink-50">
                        <span class="material-symbols-outlined text-[18px]!">add_task</span>Tambah Program
                    </a>
                </div>
            </div>
            <dl class="relative grid grid-cols-3 border-t border-ink-700">
                @foreach ([['checklist', $program->count(), 'Program kerja'], ['layers', $perBidang->count(), 'Bidang terlibat'], ['event_available', $denganKegiatan, 'Sudah ada kegiatan']] as [$ikon, $n, $l])
                    <div class="flex items-center gap-3 px-6 py-4 md:px-8 not-first:border-l not-first:border-ink-700">
                        <span class="material-symbols-outlined text-[20px]! text-slate-400">{{ $ikon }}</span>
                        <div><dd class="text-xl font-bold tabular-nums">{{ $n }}</dd><dt class="text-xs text-slate-400">{{ $l }}</dt></div>
                    </div>
                @endforeach
            </dl>
        </section>

        @include('pages.admin.partials.tab-tahun', ['route' => 'program-kerja.index', 'satuan' => 'program kerja'])

        @if ($program->isEmpty())
            <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-admin-border bg-white px-6 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-ink-50 text-ink-500"><span class="material-symbols-outlined text-[28px]!">checklist</span></span>
                <p class="font-semibold text-admin-heading">Belum ada program kerja {{ $tahun ? 'tahun ' . $tahun : '' }}</p>
                <p class="text-sm text-slate-500">Tambahkan rencana kerja tiap bidang untuk tahun ini.</p>
                <a href="{{ route('program-kerja.create', ['tahun' => $tahun]) }}" class="btn-simpan mt-2"><span class="material-symbols-outlined text-[18px]!">add_task</span>Tambah Program</a>
            </div>
        @else
            <label class="relative w-full sm:max-w-sm">
                <span class="material-symbols-outlined pointer-events-none absolute left-3 top-2.5 text-[18px]! text-slate-400">search</span>
                <input type="search" data-filter="#papan" placeholder="Cari program kerja…" class="f-input bg-white py-2 pl-9">
            </label>

            <div id="papan" class="grid grid-cols-1 items-start gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($perBidang as $bidang => $items)
                    @php $w = $warna[$loop->index % count($warna)]; @endphp
                    <section class="flex flex-col overflow-hidden rounded-2xl border border-admin-border bg-white">
                        <header class="flex items-center gap-3 border-b border-admin-border px-5 py-4">
                            <span class="h-8 w-1.5 shrink-0 rounded-full {{ $w }}"></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Bidang</p>
                                <h2 class="truncate text-sm font-semibold text-admin-heading" title="{{ $bidang }}">{{ $bidang }}</h2>
                            </div>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-xs text-slate-600">{{ $items->count() }}</span>
                        </header>
                        <ul class="flex flex-col divide-y divide-admin-border">
                            @foreach ($items as $item)
                                <li data-item class="group flex flex-col gap-2 px-5 py-4 transition-colors hover:bg-slate-50">
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="text-sm font-semibold text-admin-heading">{{ $item->name }}</h3>
                                        <div class="flex shrink-0 gap-0.5 opacity-0 transition-opacity group-hover:opacity-100 focus-within:opacity-100 max-md:opacity-100">
                                            <a href="{{ route('program-kerja.edit', $item->id) }}" title="Ubah"
                                                class="grid size-7 place-items-center rounded-lg text-slate-500 hover:bg-white hover:text-ink-600"><span class="material-symbols-outlined text-[16px]!">edit</span></a>
                                            <form action="{{ route('program-kerja.destroy', $item->id) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus" data-konfirmasi-judul="Hapus {{ $item->name }}?" data-konfirmasi="Data yang dihapus tidak bisa dikembalikan."
                                                    class="grid size-7 place-items-center rounded-lg text-slate-500 hover:bg-danger-50 hover:text-danger-600"><span class="material-symbols-outlined text-[16px]!">delete</span></button>
                                            </form>
                                        </div>
                                    </div>
                                    @if (filled(strip_tags($item->description)))
                                        <p class="line-clamp-2 text-[13px] text-slate-500">{{ strip_tags($item->description) }}</p>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if (! $tahun)
                                            <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-600">{{ $item->tahun }}</span>
                                        @endif
                                        @if ($item->kegiatan_count)
                                            <a href="{{ route('kegiatan.index', ['tahun' => $item->tahun]) }}" class="inline-flex items-center gap-1 rounded-md bg-success-50 px-2 py-0.5 text-[11px] font-medium text-success-700 hover:bg-success-100">
                                                <span class="material-symbols-outlined text-[13px]!">event_available</span>{{ $item->kegiatan_count }} kegiatan
                                            </a>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-md bg-bronze-50 px-2 py-0.5 text-[11px] font-medium text-bronze-700">
                                                <span class="material-symbols-outlined text-[13px]!">schedule</span>Belum ada kegiatan
                                            </span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('program-kerja.create', ['tahun' => $tahun, 'bidang' => $items->first()->bidang_id]) }}"
                            class="mt-auto flex items-center justify-center gap-1.5 border-t border-dashed border-admin-border py-3 text-xs font-semibold text-slate-500 transition-colors hover:bg-ink-50 hover:text-ink-600">
                            <span class="material-symbols-outlined text-[16px]!">add</span>Tambah di bidang ini
                        </a>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
@endsection
