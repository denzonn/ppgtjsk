@extends('layouts.app')

@section('title')
    Kegiatan — PPGT Jemaat Satria Kasih
@endsection

@php
    $ringkas = fn ($k, $n) => \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags($k->description))), $n);
    $kartu = 'rounded-2xl bg-white shadow-[0_1px_3px_rgba(16,24,40,0.06)]';
    $chip = 'inline-flex self-start rounded-full px-2.5 py-0.5 text-xs font-semibold tracking-[0.3px]';
    // Warna chip selang-seling per bidang supaya mudah dibedakan.
    $warna = fn ($k) => $k->bidang_id % 2 ? 'bg-pub-soft text-pub-on-soft' : 'bg-pub-accent-soft text-pub-tertiary';
    $pill = 'rounded-full px-4 py-2 text-[13px] font-medium transition-colors duration-150';
    $utama = $kegiatan->first();
@endphp

@section('content')
    <div class="font-beranda text-pub-ink antialiased">
        <!-- Judul + filter bidang -->
        <section class="bg-pub-bg pt-16">
            <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-8 sm:px-6 lg:py-12">
                <div class="flex max-w-2xl flex-col gap-1">
                    <h1 class="font-display text-[28px] leading-[34px] font-bold tracking-[-0.25px] lg:text-4xl lg:leading-[42px] lg:tracking-[-0.5px]">
                        Kegiatan PPGT JSK</h1>
                    <p class="text-sm text-pretty text-pub-muted lg:text-base lg:leading-[26px]">
                        Dokumentasi program kerja, rapat pengurus, dan kegiatan persekutuan pemuda PPGT Jemaat Satria Kasih.</p>
                </div>

                @if ($bidang->isNotEmpty())
                    <nav class="flex flex-wrap items-center gap-2" aria-label="Filter bidang kegiatan">
                        <a href="{{ route('kegiatan') }}" class="{{ $pill }} {{ $pilih ? 'bg-white text-pub-muted hover:text-pub' : 'bg-pub text-white' }}">Semua Bidang</a>
                        @foreach ($bidang as $item)
                            <a href="{{ route('kegiatan', ['bidang' => $item->id]) }}"
                                class="{{ $pill }} {{ $pilih?->id === $item->id ? 'bg-pub text-white' : 'bg-white text-pub-muted hover:text-pub' }}">{{ $item->nama_bidang }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>
        </section>

        <section class="mx-auto flex max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 lg:py-12">
            @if ($utama)
                <!-- Kegiatan utama -->
                <article class="{{ $kartu }} grid grid-cols-1 overflow-hidden lg:grid-cols-12">
                    <a href="{{ route('kegiatan-detail', $utama->slug) }}" class="lg:col-span-5">
                        <img src="{{ $utama->photo }}" alt="{{ $utama->name }}" class="h-64 w-full object-cover lg:h-full lg:min-h-80">
                    </a>
                    <div class="flex flex-col justify-between gap-4 p-6 lg:col-span-7 lg:p-8">
                        <div class="flex flex-col gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($utama->bidang)
                                    <span class="{{ $chip }} px-3 py-1 {{ $warna($utama) }}">{{ $utama->bidang->nama_bidang }}</span>
                                @endif
                                @if ($utama->program)
                                    <span class="font-angka text-xs font-medium text-pub-muted">{{ $utama->program->name }}</span>
                                @endif
                            </div>
                            <h2 class="font-display text-2xl leading-[30px] font-semibold tracking-[-0.15px] text-balance">
                                <a href="{{ route('kegiatan-detail', $utama->slug) }}" class="hover:text-pub">{{ $utama->name }}</a></h2>
                            <p class="text-sm leading-[22px] text-pretty text-pub-muted">{{ $ringkas($utama, 320) }}</p>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                            <span class="text-[13px] text-pub-muted">{{ $utama->galeri_count ? $utama->galeri_count . ' foto dokumentasi' : ($utama->tahun ? 'Tahun ' . $utama->tahun : '') }}</span>
                            <a href="{{ route('kegiatan-detail', $utama->slug) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-pub hover:underline">
                                Lihat Detail Kegiatan
                                <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </article>
            @else
                <p class="text-sm text-pub-muted">Belum ada kegiatan{{ $pilih ? ' di bidang ini' : '' }}.</p>
            @endif

            @if ($kegiatan->count() > 1)
                <div class="grid grid-cols-1 items-stretch gap-6 md:grid-cols-2">
                    @foreach ($kegiatan->skip(1) as $item)
                        <a href="{{ route('kegiatan-detail', $item->slug) }}"
                            class="{{ $kartu }} flex h-full flex-col overflow-hidden transition-transform duration-150 hover:-translate-y-0.5">
                            <img src="{{ $item->photo }}" alt="{{ $item->name }}" class="h-48 w-full object-cover">
                            <div class="flex flex-1 flex-col justify-between gap-2 p-6">
                                <div class="flex flex-col gap-1">
                                    @if ($item->bidang)
                                        <span class="{{ $chip }} {{ $warna($item) }}">{{ $item->bidang->nama_bidang }}</span>
                                    @endif
                                    <h3 class="text-lg font-semibold">{{ $item->name }}</h3>
                                    <p class="text-[13px] leading-5 text-pub-muted">{{ $ringkas($item, 130) }}</p>
                                </div>
                                <span class="inline-flex items-center gap-1 text-[13px] font-medium text-pub">
                                    Baca Detail <span class="material-symbols-outlined text-[16px]!" aria-hidden="true">arrow_forward</span>
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
