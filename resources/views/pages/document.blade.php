@extends('layouts.app')

@section('title')
    Dokumen PPGT — PPGT Jemaat Satria Kasih
@endsection

@section('content')
    <div class="font-beranda text-pub-ink antialiased">
        <section class="bg-pub-bg pt-16">
            <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-8 sm:px-6 lg:py-12">
                <div class="flex max-w-2xl flex-col gap-1">
                    <h1 class="pub-h1">Dokumen PPGT</h1>
                    <p class="pub-desk">Silakan unduh dokumen organisasi, tata gereja, keputusan rapat, dan program kerja resmi PPGT Jemaat Satria Kasih.</p>
                </div>

                {{-- data-filter: saring langsung saat mengetik (app.js); Enter tetap mencari di server --}}
                <form action="{{ route('document.search') }}" method="GET" class="relative flex max-w-xl items-center">
                    <span class="material-symbols-outlined pointer-events-none absolute left-3 text-[20px]! text-[#747683]" aria-hidden="true">search</span>
                    <input type="search" name="search" value="{{ $searchQuery ?? '' }}" data-filter="#daftar-dokumen"
                        placeholder="Cari dokumen (mis. AD/ART, Program Kerja)..." class="pub-input py-3 pl-10">
                </form>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:py-12">
            <div id="daftar-dokumen" class="grid grid-cols-1 items-stretch gap-6 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($documen as $item)
                    @php $ext = strtoupper(pathinfo(parse_url($item->file, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)); @endphp
                    <article data-item class="pub-kartu flex h-full flex-col justify-between gap-4 p-6">
                        <div class="flex items-start gap-2">
                            <span class="material-symbols-outlined shrink-0 text-[24px]! text-pub" aria-hidden="true">folder</span>
                            <h2 class="text-base font-semibold">{{ $item->judul }}</h2>
                        </div>
                        <a href="{{ $item->file }}" target="_blank" rel="noopener"
                            class="inline-flex items-center gap-1 self-end rounded-xl bg-pub px-4 py-2 text-[13px] font-medium text-white transition-colors duration-150 hover:bg-pub-2">
                            <span class="material-symbols-outlined text-[16px]!" aria-hidden="true">download</span>
                            Unduh{{ $ext ? ' ' . $ext : '' }}
                        </a>
                    </article>
                @empty
                    <p class="text-sm text-pub-muted">Dokumen tidak ditemukan.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
