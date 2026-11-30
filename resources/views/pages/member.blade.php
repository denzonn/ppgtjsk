@extends('layouts.app')

@section('title')
    Iuran Anggota — PPGT Jemaat Satria Kasih
@endsection

@php
    $th = 'px-6 py-3.5 text-xs font-semibold tracking-[0.3px] text-pub-muted';
    $td = 'px-6 py-3.5';
    $warna = fn ($k) => $daftarKelompok->search($k) % 2 ? 'bg-pub-accent-soft text-pub-tertiary' : 'bg-pub-soft text-pub-on-soft';
    $tautan = fn ($kel) => route('iuran', array_filter(['tahun' => $tahun, 'kelompok' => $kel, 'cari' => $cari]));
    $halaman = 'rounded-lg bg-white px-3 py-1.5 text-pub-ink shadow-[0_1px_2px_rgba(16,24,40,0.06)] hover:text-pub';
@endphp

@section('content')
    <div class="font-beranda text-pub-ink antialiased">
        <section class="bg-pub-bg pt-16">
            <div class="mx-auto flex max-w-7xl flex-wrap items-end justify-between gap-6 px-4 py-8 sm:px-6 lg:py-12">
                <div class="flex max-w-2xl flex-col gap-1">
                    <h1 class="pub-h1">Iuran Anggota</h1>
                    <p class="pub-desk">Rekap transparansi iuran bulanan anggota PPGT Jemaat Satria Kasih tahun {{ $tahun }}.</p>
                </div>
                <div class="pub-kartu flex items-center gap-4 px-6 py-3">
                    <span class="material-symbols-outlined text-[22px]! text-pub" aria-hidden="true">groups</span>
                    <div>
                        <span class="block text-xs font-semibold text-pub-muted">Total Anggota Terdata</span>
                        <span class="text-lg font-semibold tabular-nums">{{ number_format($jumlahAnggota, 0, ',', '.') }} Anggota</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-8 sm:px-6 lg:py-12">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <nav class="flex flex-wrap items-center gap-2" aria-label="Filter kelompok">
                    {{-- Tahun: rekap per tahun, bawaan tahun berjalan --}}
                    <form action="{{ route('iuran') }}" method="GET">
                        <select name="tahun" onchange="this.form.submit()" aria-label="Tahun" class="pub-input w-auto rounded-full py-2 pr-8 text-[13px] font-semibold">
                            @foreach ($daftarTahun as $t)
                                <option value="{{ $t }}" @selected($t === $tahun)>Tahun {{ $t }}</option>
                            @endforeach
                        </select>
                        <noscript><button class="pub-pill">Tampilkan</button></noscript>
                    </form>
                    <a href="{{ $tautan(null) }}" class="pub-pill {{ $kelompok ? '' : 'pub-pill-aktif' }}">Semua Kelompok</a>
                    @foreach ($daftarKelompok as $item)
                        <a href="{{ $tautan($item) }}" class="pub-pill {{ $kelompok === $item ? 'pub-pill-aktif' : '' }}">{{ $item }}</a>
                    @endforeach
                </nav>

                <form action="{{ route('iuran') }}" method="GET" class="relative flex w-full items-center sm:w-72">
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    @if ($kelompok)
                        <input type="hidden" name="kelompok" value="{{ $kelompok }}">
                    @endif
                    <span class="material-symbols-outlined pointer-events-none absolute left-3 text-[18px]! text-[#747683]" aria-hidden="true">search</span>
                    <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama anggota..." class="pub-input py-2 pl-9">
                </form>
            </div>

            <div class="pub-kartu overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="bg-pub-bg/70">
                            <th class="{{ $th }} w-16">No</th>
                            <th class="{{ $th }}">Nama Anggota</th>
                            <th class="{{ $th }}">Kelompok</th>
                            <th class="{{ $th }}">Keterangan Iuran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-pub-line/40 text-sm">
                        @forelse ($iuran as $item)
                            <tr class="hover:bg-pub-bg/60">
                                <td class="{{ $td }} font-angka text-xs font-medium text-pub-muted tabular-nums">{{ $iuran->firstItem() + $loop->index }}</td>
                                <td class="{{ $td }} font-medium">{{ $item->nama }}</td>
                                <td class="{{ $td }}">
                                    @if ($item->kelompok)
                                        <span class="whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold tracking-[0.3px] {{ $warna($item->kelompok) }}">{{ $item->kelompok }}</span>
                                    @endif
                                </td>
                                <td class="{{ $td }} text-pub-muted">{{ $item->keterangan }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="{{ $td }} py-10 text-center text-pub-muted">
                                    @if ($kelompok || $cari)
                                        Data iuran tidak ditemukan untuk pencarian ini di tahun {{ $tahun }}.
                                    @else
                                        Belum ada data iuran tahun {{ $tahun }}.
                                        @if ($tahunAdaData)
                                            <a href="{{ route('iuran', ['tahun' => $tahunAdaData]) }}" class="font-semibold text-pub hover:underline">Lihat data tahun {{ $tahunAdaData }}</a>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($iuran->total())
                <div class="flex flex-wrap items-center justify-between gap-2 text-[13px] text-pub-muted">
                    <span class="tabular-nums">Menampilkan {{ $iuran->firstItem() }} sampai {{ $iuran->lastItem() }} dari {{ $iuran->total() }} data</span>
                    @if ($iuran->hasPages())
                        <div class="flex items-center gap-1">
                            @if (! $iuran->onFirstPage())
                                <a href="{{ $iuran->previousPageUrl() }}" class="{{ $halaman }}">Sebelumnya</a>
                            @endif
                            @foreach ($iuran->getUrlRange(max(1, $iuran->currentPage() - 2), min($iuran->lastPage(), $iuran->currentPage() + 2)) as $nomor => $url)
                                <a href="{{ $url }}" class="{{ $nomor === $iuran->currentPage() ? 'rounded-lg bg-pub px-3 py-1.5 font-medium text-white' : $halaman }} tabular-nums">{{ $nomor }}</a>
                            @endforeach
                            @if ($iuran->hasMorePages())
                                <a href="{{ $iuran->nextPageUrl() }}" class="{{ $halaman }}">Berikutnya</a>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection
