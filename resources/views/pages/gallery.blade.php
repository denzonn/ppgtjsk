@extends('layouts.app')

@section('title')
    Galeri — PPGT Jemaat Satria Kasih
@endsection

@push('addon-style')
    <link rel="stylesheet" href="{{ asset('lightbox/dist/css/lightbox.min.css') }}">
@endpush

@php
    $bulan = fn ($k) => $k->created_at?->locale('id')->isoFormat('MMM YYYY');
@endphp

@section('content')
    <div class="font-beranda text-pub-ink antialiased">
        <section class="bg-pub-bg pt-16">
            <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-8 sm:px-6 lg:py-12">
                <div class="flex max-w-2xl flex-col gap-1">
                    <h1 class="pub-h1">Dokumentasi Kegiatan</h1>
                    <p class="pub-desk">Jangan lewatkan momen spesial kami. Lihat galeri foto kegiatan dan kebersamaan pemuda PPGT Jemaat Satria Kasih.</p>
                </div>

                @if ($album->isNotEmpty())
                    {{-- Album bisa banyak: satu baris yang bisa digeser, bukan menumpuk ke bawah --}}
                    <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" aria-label="Pilih album">
                        <a href="{{ route('gallery') }}" class="pub-pill {{ $pilih ? '' : 'pub-pill-aktif' }}">Semua Album</a>
                        @foreach ($album as $item)
                            <a href="{{ route('gallery', ['kegiatan' => $item->id]) }}" class="pub-pill {{ $pilih?->id === $item->id ? 'pub-pill-aktif' : '' }}">{{ $item->name }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:py-12">
            @if ($pilih)
                <div class="mb-6 flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 class="pub-h2">{{ $pilih->name }}</h2>
                        <a href="{{ route('kegiatan-detail', $pilih->slug) }}" class="text-[13px] font-semibold text-pub hover:underline">Lihat detail kegiatan</a>
                    </div>
                    <span class="font-angka text-xs font-medium text-pub-muted">{{ $foto->count() }} Foto</span>
                </div>
                <div class="grid grid-cols-1 items-stretch gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($foto as $item)
                        <a href="{{ $item->photo }}" data-lightbox="album" data-title="{{ $pilih->name }}" class="pub-kartu group overflow-hidden">
                            <img src="{{ $item->photo }}" alt="Dokumentasi {{ $pilih->name }} {{ $loop->iteration }}" loading="lazy"
                                class="h-56 w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
                        </a>
                    @endforeach
                </div>
            @else
                <div class="grid grid-cols-1 items-stretch gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($album as $item)
                        <a href="{{ route('gallery', ['kegiatan' => $item->id]) }}" class="pub-kartu group flex h-full flex-col overflow-hidden">
                            <img src="{{ $item->photo }}" alt="{{ $item->name }}" loading="lazy"
                                class="h-56 w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
                            <div class="flex items-center justify-between gap-2 p-4">
                                <div class="min-w-0">
                                    <p class="text-base font-semibold">{{ $item->name }}</p>
                                    <p class="text-[13px] text-pub-muted">{{ $item->galeri_count }} foto</p>
                                </div>
                                <span class="shrink-0 font-angka text-xs font-medium text-pub-sky">{{ $bulan($item) }}</span>
                            </div>
                        </a>
                    @empty
                        <p class="text-sm text-pub-muted">Belum ada dokumentasi.</p>
                    @endforelse
                </div>
            @endif
        </section>
    </div>
@endsection

@push('addon-script')
    <script src="{{ asset('lightbox/dist/js/lightbox.min.js') }}"></script>
    <script>
        lightbox.option({ maxWidth: 1000, maxHeight: 700, sanitizeTitle: true });
    </script>
@endpush
