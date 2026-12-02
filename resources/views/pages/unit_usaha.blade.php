@extends('layouts.app')

@section('title')
    Unit Usaha — PPGT Jemaat Satria Kasih
@endsection

@section('content')
    @php
        $pil = 'inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-sm font-semibold transition-colors duration-150';
    @endphp
    <div class="font-beranda text-pub-ink antialiased">
        <section class="bg-pub-bg pt-16">
            <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-8 sm:px-6 lg:py-12">
                <div class="flex max-w-2xl flex-col gap-1">
                    <h1 class="pub-h1">Unit Usaha</h1>
                    <p class="pub-desk">Jasa, produk, dan sewa alat dari PPGT Jemaat Satria Kasih. Setiap pemesanan ikut mendukung pelayanan dan kegiatan pemuda.</p>
                </div>

                @if ($jumlah->isNotEmpty())
                    <nav class="flex flex-wrap gap-2" aria-label="Saring jenis layanan">
                        <a href="{{ route('unit-usaha') }}" @class([$pil, 'bg-pub text-white' => ! $jenis, 'bg-white text-pub-muted hover:text-pub' => $jenis])>
                            Semua <span class="tabular-nums opacity-70">{{ $jumlah->sum() }}</span></a>
                        @foreach (\App\Models\UnitUsaha::JENIS as $k => [$label, $ikon])
                            @continue(! $jumlah->has($k))
                            <a href="{{ route('unit-usaha', ['jenis' => $k]) }}" @class([$pil, 'bg-pub text-white' => $jenis === $k, 'bg-white text-pub-muted hover:text-pub' => $jenis !== $k])>
                                <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">{{ $ikon }}</span>{{ $label }}
                                <span class="tabular-nums opacity-70">{{ $jumlah[$k] }}</span></a>
                        @endforeach
                    </nav>
                @endif
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:py-12">
            <div class="grid grid-cols-1 items-start gap-6 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($layanan as $item)
                    @php([$label, $ikon] = \App\Models\UnitUsaha::JENIS[$item->jenis] ?? ['Layanan', 'storefront'])
                    <article class="pub-kartu flex flex-col overflow-hidden">
                        <div class="relative">
                            @if ($item->foto)
                                <img src="{{ $item->foto }}" alt="{{ $item->nama }}" class="h-48 w-full object-cover" loading="lazy">
                            @else
                                <div class="grid h-48 place-items-center bg-pub-soft">
                                    <span class="material-symbols-outlined text-[48px]! text-pub" aria-hidden="true">{{ $ikon }}</span>
                                </div>
                            @endif
                            <span class="absolute top-3 left-3 inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-xs font-semibold text-pub shadow-sm">
                                <span class="material-symbols-outlined text-[14px]!" aria-hidden="true">{{ $ikon }}</span>{{ $label }}</span>
                        </div>

                        <div class="flex flex-1 flex-col gap-3 p-6">
                            <div class="flex flex-col gap-1">
                                <h2 class="text-lg font-semibold">{{ $item->nama }}</h2>
                                <p class="text-sm leading-6 text-pub-muted">{{ $item->ringkasan }}</p>
                            </div>

                            @if ($item->deskripsi)
                                {{-- Penjelasan lengkap dibuka-tutup (native <details>, tanpa JS) --}}
                                <details class="group rounded-xl bg-pub-bg px-4 py-3 text-sm">
                                    <summary class="flex cursor-pointer list-none items-center justify-between font-semibold text-pub">
                                        Selengkapnya
                                        <span class="material-symbols-outlined text-[18px]! transition-transform group-open:rotate-180" aria-hidden="true">expand_more</span>
                                    </summary>
                                    <p class="mt-2 leading-6 whitespace-pre-line text-pub-muted">{{ $item->deskripsi }}</p>
                                </details>
                            @endif

                            <div class="mt-auto flex flex-col gap-3 border-t border-pub-line/40 pt-4">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-base font-bold text-pub">{{ $item->harga ?: 'Hubungi kami' }}</span>
                                    @unless ($item->tersedia)
                                        <span class="rounded-full bg-[#eeedf5] px-2.5 py-1 text-xs font-semibold text-pub-muted">Sedang tidak tersedia</span>
                                    @endunless
                                </div>
                                <p class="flex items-center gap-1.5 text-[13px] text-pub-muted">
                                    <span class="material-symbols-outlined text-[16px]!" aria-hidden="true">person</span>
                                    {{ $item->nama_kontak }} · {{ \App\Models\KontakSitus::nomorTampil($item->no_wa) }}</p>
                                @if ($item->tersedia)
                                    <a href="{{ $item->linkWa() }}" target="_blank" rel="noopener"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#25d366] px-4 py-2.5 text-sm font-semibold text-white transition-colors duration-150 hover:bg-[#1ebe5b]">
                                        <i class="fa-brands fa-whatsapp text-base" aria-hidden="true"></i> Pesan / Tanya via WhatsApp</a>
                                @else
                                    <span class="inline-flex cursor-not-allowed items-center justify-center gap-2 rounded-xl bg-[#eeedf5] px-4 py-2.5 text-sm font-semibold text-pub-muted">
                                        <i class="fa-brands fa-whatsapp text-base" aria-hidden="true"></i> Belum bisa dipesan</span>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="pub-kartu flex flex-col items-center gap-3 px-6 py-16 text-center md:col-span-2 lg:col-span-3">
                        <span class="material-symbols-outlined grid size-14 place-items-center rounded-2xl bg-pub-soft text-[28px]! text-pub" aria-hidden="true">storefront</span>
                        <h2 class="font-display text-lg font-semibold">Segera hadir</h2>
                        <p class="max-w-sm text-sm text-pub-muted">Layanan Unit Usaha PPGT sedang disiapkan. Nantikan jasa, produk, dan sewa alat dari kami.</p>
                    </div>
                @endforelse
            </div>

            @if ($layanan->isNotEmpty())
                {{-- Cara pesan --}}
                <div class="mt-12 grid grid-cols-1 gap-4 rounded-3xl bg-pub-bg p-6 sm:grid-cols-3 lg:p-8">
                    @foreach ([['touch_app', 'Pilih layanan', 'Lihat jasa, produk, atau alat yang Anda butuhkan.'], ['chat', 'Hubungi via WhatsApp', 'Tekan tombol WhatsApp, pesan pembuka sudah terisi otomatis.'], ['handshake', 'Sepakati & selesai', 'Atur jadwal, jumlah, dan pembayaran langsung dengan kontak kami.']] as $i => [$ikon, $judul, $isi])
                        <div class="flex gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white font-angka text-sm font-bold text-pub">{{ $i + 1 }}</span>
                            <div>
                                <p class="font-semibold">{{ $judul }}</p>
                                <p class="text-[13px] leading-5 text-pub-muted">{{ $isi }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
