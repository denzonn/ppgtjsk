@extends('layouts.app')

@section('title')
    Artikel — PPGT Jemaat Satria Kasih
@endsection

@php
    $ringkas = fn ($a, $n) => \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags($a->isi))), $n);
    $menit = fn ($a) => max(1, (int) ceil(str_word_count(strip_tags($a->isi)) / 200)) . ' menit baca';
    $topik = fn ($a) => json_decode($a->tags)[0] ?? null;
    $kartu = 'rounded-2xl bg-white shadow-[0_1px_3px_rgba(16,24,40,0.06)]';
    $pill = 'rounded-full px-3 py-1 text-xs font-semibold tracking-[0.3px]';
    $lead = $artikel->first();
@endphp

@section('content')
    <div class="font-beranda text-pub-ink antialiased">
        <!-- Judul halaman -->
        <section class="bg-pub-bg pt-16">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-8 sm:px-6 lg:py-12">
                <h1 class="font-display text-[28px] leading-[34px] font-bold tracking-[-0.25px] lg:text-4xl lg:leading-[42px] lg:tracking-[-0.5px]">
                    Artikel PPGT JSK</h1>
                <p class="max-w-2xl text-sm text-pretty text-pub-muted lg:text-base lg:leading-[26px]">
                    Tulisan rohani, refleksi pelayanan, serta liputan kegiatan pemuda PPGT Jemaat Satria Kasih.</p>

                {{-- Pilihan topik versi HP; di desktop ada di sidebar --}}
                @if ($randomTags->isNotEmpty())
                    <div class="flex flex-wrap gap-1 pt-1 lg:hidden">
                        <a href="{{ route('artikel') }}" class="{{ $pill }} {{ $tag ? 'bg-white text-pub-muted' : 'bg-pub text-white' }}">Semua</a>
                        @foreach ($randomTags as $item)
                            <a href="{{ route('artikel', ['tag' => $item]) }}"
                                class="{{ $pill }} {{ $tag === $item ? 'bg-pub text-white' : 'bg-white text-pub-muted' }}">{{ $item }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="mx-auto grid max-w-7xl grid-cols-1 items-start gap-8 px-4 py-8 sm:px-6 lg:grid-cols-12 lg:py-12">
            <div class="flex min-w-0 flex-col gap-8 lg:col-span-8">
                @if ($tag)
                    <p class="flex flex-wrap items-center gap-2 text-sm text-pub-muted">
                        Topik: <span class="{{ $pill }} bg-pub text-white">{{ $tag }}</span>
                        <a href="{{ route('artikel') }}" class="font-semibold text-pub hover:underline">Tampilkan semua</a>
                    </p>
                @endif

                @if ($lead)
                    <!-- Artikel utama -->
                    <article class="{{ $kartu }} overflow-hidden">
                        <a href="{{ route('artikel-detail', $lead->slug) }}">
                            <img src="{{ $lead->photo }}" alt="{{ $lead->judul }}" class="h-44 w-full object-cover sm:h-72">
                        </a>
                        <div class="flex flex-col gap-2 p-4 sm:p-8">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($topik($lead))
                                    <span class="{{ $pill }} bg-pub-accent-soft text-pub-tertiary">{{ $topik($lead) }}</span>
                                @endif
                                <span class="font-angka text-xs font-medium text-pub-muted">
                                    {{ $lead->tanggal ? \Carbon\Carbon::parse($lead->tanggal)->locale('id')->isoFormat('D MMMM YYYY') . ' • ' : '' }}{{ $menit($lead) }}</span>
                            </div>
                            <h2 class="font-display text-lg leading-6 font-semibold text-balance sm:text-2xl sm:leading-[30px] sm:tracking-[-0.15px]">
                                <a href="{{ route('artikel-detail', $lead->slug) }}" class="hover:text-pub">{{ $lead->judul }}</a></h2>
                            <p class="text-[13px] leading-5 text-pretty text-pub-muted sm:text-sm sm:leading-[22px]">{{ $ringkas($lead, 260) }}</p>
                            <a href="{{ route('artikel-detail', $lead->slug) }}" class="inline-flex items-center gap-1 pt-1 text-sm font-semibold text-pub hover:underline">
                                Baca Artikel Lengkap
                                <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_forward</span>
                            </a>
                        </div>
                    </article>
                @else
                    <p class="text-sm text-pub-muted">Belum ada artikel{{ $tag ? ' untuk topik ini' : '' }}.</p>
                @endif

                @if ($artikel->count() > 1)
                    <div class="grid grid-cols-1 items-stretch gap-4 sm:grid-cols-2 sm:gap-6">
                        @foreach ($artikel->skip(1) as $item)
                            <a href="{{ route('artikel-detail', $item->slug) }}"
                                class="{{ $kartu }} flex h-full flex-col overflow-hidden transition-transform duration-150 hover:-translate-y-0.5">
                                <img src="{{ $item->photo }}" alt="{{ $item->judul }}" class="h-44 w-full object-cover">
                                <div class="flex flex-1 flex-col justify-between gap-2 p-4 sm:p-6">
                                    <div class="flex flex-col gap-1">
                                        @if ($topik($item))
                                            <span class="text-xs font-semibold tracking-[0.3px] text-pub-sky">{{ $topik($item) }}<span class="sm:hidden"> • {{ str_replace(' baca', '', $menit($item)) }}</span></span>
                                        @endif
                                        <h3 class="text-lg font-semibold">{{ $item->judul }}</h3>
                                        <p class="text-[13px] leading-5 text-pub-muted">{{ $ringkas($item, 110) }}</p>
                                    </div>
                                    <span class="hidden font-angka text-xs font-medium text-[#747683] sm:block">{{ $menit($item) }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="hidden min-w-0 self-stretch lg:col-span-4 lg:block">
                @include('pages.partials.artikel-sidebar')
            </div>
        </section>
    </div>
@endsection
