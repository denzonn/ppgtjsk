@extends('layouts.admin')

@section('title', 'Saran')

@section('content')
    @php
        $saran = $saran->sortByDesc('created_at')->values();
        $asli = $saran->reject->iseng; // saran ditandai iseng tidak dihitung
        $minggu = $asli->filter(fn ($s) => $s->created_at?->gte(now()->subDays(7)))->count();
        $hari = $asli->filter(fn ($s) => $s->created_at?->isToday())->count();
        $dicek = $asli->where('perlu_dicek', true)->count();
        $jmlIseng = $saran->where('iseng', true)->count();
        $warna = ['bg-ink-50 text-ink-600', 'bg-bronze-50 text-bronze-700', 'bg-ink-800 text-white', 'bg-success-50 text-success-700'];
    @endphp

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-ink-800 p-6 text-white">
            <div class="flex items-center gap-4">
                <span class="grid size-11 place-items-center rounded-xl bg-ink-700"><span class="material-symbols-outlined text-[22px]!">forum</span></span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Kotak Saran</h1>
                    <p class="text-[13px] text-slate-400">Masukan langsung dari pengunjung situs web PPGT Satria Kasih.</p>
                </div>
            </div>
            <div class="flex items-center gap-6">
                @foreach ([['Total', $asli->count()], ['Minggu ini', $minggu], ['Hari ini', $hari]] as [$l, $n])
                    @unless ($loop->first)<span class="h-8 w-px bg-ink-700"></span>@endunless
                    <div><p class="text-xl font-bold tabular-nums">{{ $n }}</p><p class="text-[13px] text-slate-400">{{ $l }}</p></div>
                @endforeach
            </div>
        </section>

        @if ($saran->isEmpty())
            <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-admin-border bg-white px-6 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-ink-50 text-ink-500"><span class="material-symbols-outlined text-[28px]!">mark_email_unread</span></span>
                <p class="font-semibold text-admin-heading">Belum ada saran masuk</p>
                <p class="text-sm text-slate-500">Saran dari pengunjung situs akan muncul di sini.</p>
            </div>
        @else
            <section class="flex flex-wrap items-center justify-between gap-4" data-saran-alat>
                <div class="flex items-center gap-1">
                    @foreach ([['semua', 'Semua', $asli->count()], ['minggu', 'Minggu Ini', $minggu], ['hari', 'Hari Ini', $hari], ['dicek', 'Perlu Dicek', $dicek], ['iseng', 'Iseng', $jmlIseng]] as [$k, $l, $n])
                        <button type="button" data-saran-filter="{{ $k }}" @if ($loop->first) data-aktif @endif
                            class="rounded-full border border-admin-border bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-ink-50 data-aktif:border-ink-500 data-aktif:bg-ink-500 data-aktif:text-white">{{ $l }} ({{ $n }})</button>
                    @endforeach
                </div>
                <label class="relative w-full sm:w-72">
                    <span class="material-symbols-outlined pointer-events-none absolute left-3 top-2.5 text-[18px]! text-slate-400">search</span>
                    <input type="search" data-saran-cari placeholder="Cari pengirim atau isi saran…" class="f-input bg-white py-2 pl-9">
                </label>
            </section>

            <section id="kotak-saran" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($saran as $item)
                    @php $baru = $item->created_at?->gte(now()->subDays(7)); @endphp
                    <article data-item data-minggu="{{ $baru ? 1 : 0 }}" data-hari="{{ $item->created_at?->isToday() ? 1 : 0 }}" data-dicek="{{ $item->perlu_dicek ? 1 : 0 }}" data-iseng="{{ $item->iseng ? 1 : 0 }}" @if ($item->iseng) hidden @endif
                        @class(['flex flex-col gap-3 rounded-2xl border bg-white p-6', 'border-admin-border' => ! $item->perlu_dicek, 'border-bronze-300 ring-2 ring-bronze-100' => $item->perlu_dicek])>
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-full text-xs font-semibold {{ $item->nama ? $warna[crc32($item->nama) % count($warna)] : 'bg-slate-100 text-slate-500' }}">
                                    @if ($item->nama)
                                        {{ mb_strtoupper(mb_substr($item->nama, 0, 1)) }}
                                    @else
                                        <span class="material-symbols-outlined text-[18px]!">person</span>
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="truncate text-sm font-semibold text-admin-heading">{{ $item->nama ?: 'Anonim' }}</p>
                                        @if ($baru)<span class="rounded-full bg-success-50 px-2 py-0.5 text-xs font-medium text-success-700">Baru</span>@endif
                                    </div>
                                    <p class="font-mono text-xs text-slate-500" title="{{ $item->created_at?->locale('id')->isoFormat('dddd, D MMMM YYYY HH:mm') }}">
                                        {{ $item->created_at?->locale('id')->isoFormat('D MMM YYYY') }} • {{ $item->created_at?->locale('id')->diffForHumans() }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-0.5">
                            @if ($item->perlu_dicek)
                                <form action="{{ route('saran.setujui', $item->id) }}" method="POST">@csrf @method('PATCH')
                                    <button type="submit" title="Setujui (saran layak)" class="p-1 text-slate-400 transition-colors hover:text-success-600"><span class="material-symbols-outlined text-[18px]!">check_circle</span></button>
                                </form>
                            @endif
                            <form action="{{ route('saran.iseng', $item->id) }}" method="POST">@csrf @method('PATCH')
                                <button type="submit" title="{{ $item->iseng ? 'Batalkan tanda iseng' : 'Tandai iseng (sembunyikan & awasi pengirimnya)' }}" class="p-1 text-slate-400 transition-colors hover:text-bronze-600"><span class="material-symbols-outlined text-[18px]!">{{ $item->iseng ? 'undo' : 'block' }}</span></button>
                            </form>
                            <form action="{{ route('saran.destroy', $item->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Hapus saran" data-konfirmasi-judul="Hapus saran ini?" data-konfirmasi="Saran dari {{ $item->nama ?: 'Anonim' }} akan dihapus permanen."
                                    class="p-1 text-slate-400 transition-colors hover:text-danger-500"><span class="material-symbols-outlined text-[18px]!">delete</span></button>
                            </form>
                            </div>
                        </div>
                        @if ($item->perlu_dicek)
                            <p class="flex items-center gap-1.5 rounded-lg bg-bronze-50 px-3 py-2 text-xs font-medium text-bronze-700">
                                <span class="material-symbols-outlined text-[16px]!">flag</span>Perlu dicek: {{ $item->alasan_cek }}</p>
                        @elseif ($item->iseng)
                            <p class="flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-2 text-xs font-medium text-slate-600">
                                <span class="material-symbols-outlined text-[16px]!">block</span>Ditandai iseng — saran berikutnya dari pengirim ini otomatis masuk "Perlu dicek".</p>
                        @endif
                        <p class="whitespace-pre-line break-words text-sm text-admin-heading">{{ $item->saran }}</p>
                    </article>
                @endforeach
            </section>
            <p class="hidden rounded-2xl border border-dashed border-admin-border bg-white p-8 text-center text-sm text-slate-500" data-saran-kosong>Tidak ada saran yang cocok.</p>
        @endif
    </div>
@endsection

@push('addon-script')
    <script>
        (() => {
            const alat = document.querySelector('[data-saran-alat]');
            if (!alat) return;
            const kartu = document.querySelectorAll('#kotak-saran [data-item]');
            const cari = alat.querySelector('[data-saran-cari]');
            let filter = 'semua';
            const terapkan = () => {
                const q = cari.value.trim().toLowerCase();
                let tampil = 0;
                kartu.forEach((el) => {
                    const iseng = el.dataset.iseng === '1';
                    const cocok = filter === 'iseng' ? iseng : !iseng && (filter === 'semua' || el.dataset[filter] === '1');
                    el.hidden = !cocok || !el.textContent.toLowerCase().includes(q);
                    tampil += !el.hidden;
                });
                document.querySelector('[data-saran-kosong]').classList.toggle('hidden', tampil > 0);
            };
            alat.querySelectorAll('[data-saran-filter]').forEach((b) => b.addEventListener('click', () => {
                alat.querySelectorAll('[data-saran-filter]').forEach((x) => x.toggleAttribute('data-aktif', x === b));
                filter = b.dataset.saranFilter;
                terapkan();
            }));
            cari.addEventListener('input', terapkan);
        })();
    </script>
@endpush
