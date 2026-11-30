{{--
    Buku kas bersama untuk Pemasukan / Pengeluaran / Piutang.
    Parameter: $jenis ('pemasukan'|'pengeluaran'|'piutang'), $data (Collection)
--}}
@php
    $c = [
        'pemasukan' => ['Pemasukan', 'Semua dana yang masuk ke kas PPGT.', 'trending_up', '+', 'Catat pemasukan',
            'from-success-700 to-success-600', 'text-success-700', 'bg-success-50 text-success-700', 'bg-success-600 hover:bg-success-700', 'Belum ada pemasukan.'],
        'pengeluaran' => ['Pengeluaran', 'Setiap uang yang keluar dari kas PPGT beserta buktinya.', 'trending_down', '−', 'Catat pengeluaran',
            'from-danger-700 to-danger-600', 'text-danger-600', 'bg-danger-50 text-danger-700', 'bg-danger-600 hover:bg-danger-700', 'Belum ada pengeluaran.'],
        'piutang' => ['Piutang', 'Pinjaman dan tagihan yang perlu dipantau sampai lunas.', 'schedule', '', 'Catat piutang',
            'from-bronze-700 to-bronze-500', 'text-bronze-700', 'bg-bronze-50 text-bronze-700', 'bg-bronze-500 hover:bg-bronze-600', 'Belum ada piutang.'],
    ][$jenis];
    [$judul, $deskripsi, $ikon, $tanda, $tombol, $hero, $teksJumlah, $chip, $btn, $kosong] = $c;
    $piutang = $jenis === 'piutang';
    $tgl = fn ($i) => \Carbon\Carbon::parse($i->tanggal ?? $i->created_at)->locale('id');
    $data = $data->sortByDesc(fn ($i) => $tgl($i)->timestamp)->values();
    $bulanIni = $data->filter(fn ($i) => $tgl($i)->isSameMonth(now()));

    if ($piutang) {
        [$lunas, $belum] = $data->partition(fn ($p) => $p->status === 'Lunas');
        $persen = $data->sum(fn ($i) => nominal($i->jumlah)) ? round($lunas->sum(fn ($i) => nominal($i->jumlah)) / $data->sum(fn ($i) => nominal($i->jumlah)) * 100) : 0;
        $statistik = [['Masih ditagih', rupiah($belum->sum(fn ($i) => nominal($i->jumlah))), $belum->count() . ' piutang'],
            ['Sudah lunas', rupiah($lunas->sum(fn ($i) => nominal($i->jumlah))), $lunas->count() . ' piutang'],
            ['Pelunasan', $persen . '%', 'dari total nominal']];
    } else {
        $statistik = [['Total ' . strtolower($judul), rupiah($data->sum(fn ($i) => nominal($i->jumlah))), $data->count() . ' transaksi'],
            ['Bulan ini', rupiah($bulanIni->sum(fn ($i) => nominal($i->jumlah))), $bulanIni->count() . ' transaksi · ' . now()->locale('id')->isoFormat('MMMM')],
            ['Rata-rata', rupiah($data->count() ? $data->avg(fn ($i) => nominal($i->jumlah)) : 0), 'per transaksi']];
    }
@endphp

<div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
    <header class="overflow-hidden rounded-2xl bg-linear-to-br {{ $hero }} text-white">
        <div class="flex flex-wrap items-center justify-between gap-4 p-6">
            <div class="flex items-center gap-4">
                <a href="{{ route('keuangan') }}" title="Kembali ke Keuangan"
                    class="grid size-9 place-items-center rounded-lg bg-white/15 text-white/80 hover:bg-white/25 hover:text-white">
                    <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_back</span>
                </a>
                <span class="grid size-12 place-items-center rounded-xl bg-white/15">
                    <span class="material-symbols-outlined text-[26px]!" aria-hidden="true">{{ $ikon }}</span>
                </span>
                <div>
                    <h1 class="text-xl font-bold tracking-tight">{{ $judul }}</h1>
                    <p class="text-sm text-white/75">{{ $deskripsi }}</p>
                </div>
            </div>
            <a href="{{ route($jenis . '.create') }}"
                class="inline-flex items-center gap-1.5 rounded-lg bg-white px-4 py-2 text-sm font-semibold text-admin-ink shadow-sm hover:bg-white/90">
                <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">add</span> {{ $tombol }}
            </a>
        </div>
        <dl class="grid grid-cols-1 border-t border-white/15 sm:grid-cols-3">
            @foreach ($statistik as [$label, $nilai, $sub])
                <div class="px-6 py-4 sm:[&:not(:first-child)]:border-l sm:[&:not(:first-child)]:border-white/15">
                    <dt class="text-xs font-medium uppercase tracking-wider text-white/70">{{ $label }}</dt>
                    <dd class="mt-1 text-2xl font-bold tabular-nums">{{ $nilai }}</dd>
                    <dd class="text-xs text-white/70">{{ $sub }}</dd>
                </div>
            @endforeach
        </dl>
        @if ($piutang)
            <div class="h-1.5 bg-white/15"><div class="h-full bg-white" style="width: {{ $persen }}%"></div></div>
        @endif
    </header>

    @if ($data->isEmpty())
        <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-admin-border bg-white px-6 py-14 text-center">
            <span class="grid size-14 place-items-center rounded-full {{ $chip }}">
                <span class="material-symbols-outlined text-[28px]!" aria-hidden="true">{{ $ikon }}</span>
            </span>
            <p class="font-semibold text-admin-heading">{{ $kosong }}</p>
            <a href="{{ route($jenis . '.create') }}" class="rounded-lg px-4 py-2 text-sm font-semibold text-white {{ $btn }}">{{ $tombol }}</a>
        </div>
    @else
        <label class="flex items-center gap-2 rounded-xl border border-admin-border bg-white px-4 py-2.5 focus-within:border-admin focus-within:ring-4 focus-within:ring-admin/10">
            <span class="material-symbols-outlined text-[18px]! text-admin-text" aria-hidden="true">search</span>
            <input type="search" data-filter="#buku-{{ $jenis }}" placeholder="Cari keterangan atau catatan…" class="w-full bg-transparent text-sm outline-none">
        </label>

        <div id="buku-{{ $jenis }}" class="flex flex-col gap-5">
            @foreach ($data->groupBy(fn ($i) => $tgl($i)->format('Y-m')) as $bulan => $isi)
                <section class="overflow-hidden rounded-2xl border border-admin-border bg-white" data-item>
                    <div class="flex items-center justify-between border-b border-admin-border bg-admin-body/60 px-5 py-2.5 text-sm">
                        <h2 class="font-bold capitalize">{{ $tgl($isi->first())->isoFormat('MMMM YYYY') }}</h2>
                        <span class="font-semibold tabular-nums {{ $teksJumlah }}">{{ $tanda }}{{ rupiah($isi->sum(fn ($i) => nominal($i->jumlah))) }}</span>
                    </div>
                    <ul class="divide-y divide-admin-border">
                        @foreach ($isi as $item)
                            @php $lunasItem = $piutang && $item->status === 'Lunas'; @endphp
                            <li class="flex flex-wrap items-center gap-4 px-5 py-3.5 transition-colors hover:bg-admin-body/40 sm:flex-nowrap" data-item>
                                <span class="flex w-12 shrink-0 flex-col items-center rounded-xl py-1.5 {{ $chip }}">
                                    <span class="text-lg font-bold leading-none tabular-nums">{{ $tgl($item)->format('d') }}</span>
                                    <span class="text-[10px] font-semibold uppercase">{{ $tgl($item)->isoFormat('MMM') }}</span>
                                </span>
                                <a href="{{ $item->photo ?: '#' }}" target="_blank" rel="noopener" title="Lihat bukti"
                                    class="size-12 shrink-0 overflow-hidden rounded-lg ring-1 ring-admin-border {{ $item->photo ? '' : 'pointer-events-none' }}">
                                    <img src="{{ $item->photo }}" alt="Bukti" loading="lazy" class="size-full object-cover">
                                </a>
                                <div class="min-w-0 flex-1">
                                    <p class="flex flex-wrap items-center gap-2 font-semibold text-admin-heading">
                                        {{ $item->keterangan }}
                                        @if ($piutang)
                                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $lunasItem ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' }}">
                                                {{ $lunasItem ? 'Lunas' : 'Belum lunas' }}
                                            </span>
                                        @endif
                                    </p>
                                    @if ($catatan = trim(strip_tags($item->catatan ?? '')))
                                        <p class="line-clamp-1 text-xs text-admin-text">{{ html_entity_decode($catatan) }}</p>
                                    @endif
                                </div>
                                <span class="ml-auto whitespace-nowrap text-right text-base font-bold tabular-nums {{ $lunasItem ? 'text-emerald-600 line-through decoration-2' : $teksJumlah }}">
                                    {{ $tanda }}{{ rupiah($item->jumlah) }}
                                </span>
                                <span class="flex shrink-0 gap-1">
                                    <a href="{{ route($jenis . '.edit', $item->id) }}" title="{{ $piutang && ! $lunasItem ? 'Perbarui status' : 'Ubah' }}"
                                        class="grid size-8 place-items-center rounded-lg text-admin-text hover:bg-admin-light hover:text-admin">
                                        <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">edit</span>
                                    </a>
                                    <form action="{{ route($jenis . '.destroy', $item->id) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus" data-konfirmasi-judul="Hapus {{ strtolower($judul) }} ini?"
                                            data-konfirmasi="{{ $item->keterangan }} ({{ rupiah($item->jumlah) }}) akan dihapus dari buku kas."
                                            class="grid size-8 place-items-center rounded-lg text-admin-text hover:bg-danger-50 hover:text-danger-600">
                                            <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">delete</span>
                                        </button>
                                    </form>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
</div>
