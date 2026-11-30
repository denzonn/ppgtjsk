@extends('layouts.app')

@section('title')
    {{ $kegiatan->name }} — PPGT Jemaat Satria Kasih
@endsection

@php
    $kartu = 'rounded-2xl bg-white shadow-[0_1px_3px_rgba(16,24,40,0.06)]';
    $chip = 'rounded-full px-3 py-1 text-xs font-semibold tracking-[0.3px]';
    $label = 'text-xs font-semibold tracking-[0.3px] text-pub-muted';
@endphp

@section('content')
    <div class="font-beranda text-pub-ink antialiased">
        <section class="mx-auto flex max-w-7xl flex-col gap-8 px-4 pb-12 pt-24 sm:px-6 lg:pt-28">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[13px] font-medium text-pub-muted">
                <a href="{{ route('kegiatan') }}" class="inline-flex items-center gap-1 text-pub hover:underline">
                    <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_back</span>
                    Kembali ke Kegiatan
                </a>
                <span aria-hidden="true">/</span>
                <span class="text-pub-ink">{{ $kegiatan->name }}</span>
            </nav>

            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
                <figure class="{{ $kartu }} overflow-hidden lg:col-span-5">
                    <img src="{{ $kegiatan->photo }}" alt="{{ $kegiatan->name }}" class="h-72 w-full object-cover lg:h-80">
                </figure>

                <div class="{{ $kartu }} flex flex-col gap-6 p-6 lg:col-span-7 lg:p-8">
                    <div class="flex flex-col gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($kegiatan->bidang)
                                <span class="{{ $chip }} bg-pub-soft text-pub-on-soft">{{ $kegiatan->bidang->nama_bidang }}</span>
                            @endif
                            @if ($kegiatan->tahun)
                                <span class="{{ $chip }} bg-pub-accent-soft text-pub-tertiary">{{ $kegiatan->tahun }}</span>
                            @endif
                        </div>
                        <h1 class="font-display text-[28px] leading-[34px] font-bold tracking-[-0.25px] text-balance lg:text-4xl lg:leading-[42px] lg:tracking-[-0.5px]">
                            {{ $kegiatan->name }}</h1>
                    </div>

                    <div class="flex flex-col gap-1">
                        <h2 class="font-display text-lg font-semibold">Deskripsi Kegiatan</h2>
                        <div class="rich-text max-w-prose text-base leading-[26px] text-pretty text-pub-muted">{!! $kegiatan->description !!}</div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 rounded-xl bg-pub-bg p-4 sm:grid-cols-2">
                        <div class="flex flex-col gap-1">
                            <span class="{{ $label }}">Program Kerja</span>
                            <span class="text-base font-semibold">{{ $kegiatan->program?->name ?? '-' }}</span>
                        </div>
                        <div class="flex flex-col gap-1">
                            <span class="{{ $label }}">Bidang</span>
                            <span class="text-base font-semibold">{{ $kegiatan->bidang?->nama_bidang ?? '-' }}</span>
                        </div>
                    </div>

                    @if ($linkDrive)
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach ($linkDrive as $item)
                                <a href="{{ $item }}" target="_blank" rel="noopener"
                                    class="inline-flex items-center gap-2 rounded-xl bg-pub px-5 py-3 text-sm font-semibold text-white transition-colors duration-150 hover:bg-pub-2">
                                    <span class="material-symbols-outlined text-[20px]!" aria-hidden="true">folder_open</span>
                                    Buka Dokumentasi Drive{{ count($linkDrive) > 1 ? ' ' . $loop->iteration : '' }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <!-- Galeri kegiatan -->
        <section class="bg-pub-bg">
            <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-12 sm:px-6">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="flex flex-col gap-1">
                        <h2 class="font-display text-2xl leading-[30px] font-bold tracking-[-0.2px] lg:text-[32px] lg:leading-[38px]">Galeri Kegiatan</h2>
                        <p class="text-sm text-pub-muted">Momen kebersamaan selama {{ $kegiatan->name }}.</p>
                    </div>
                    <span class="font-angka text-xs font-medium text-pub-muted tabular-nums">{{ $gallery->count() }} Foto Dokumentasi</span>
                </div>

                @if ($gallery->isNotEmpty())
                    <div class="grid grid-cols-1 items-stretch gap-6 sm:grid-cols-2 md:grid-cols-3">
                        @foreach ($gallery as $item)
                            <a href="{{ $item->photo }}" target="_blank" rel="noopener" class="{{ $kartu }} group overflow-hidden">
                                <img src="{{ $item->photo }}" alt="Dokumentasi {{ $kegiatan->name }} {{ $loop->iteration }}" loading="lazy"
                                    class="h-56 w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-pub-muted">Belum ada foto dokumentasi.</p>
                @endif
            </div>
        </section>
    </div>
@endsection
