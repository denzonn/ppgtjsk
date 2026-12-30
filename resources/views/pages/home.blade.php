@extends('layouts.app')

@section('title')
    Beranda — PPGT Jemaat Satria Kasih
@endsection

@php
    $tahunPeriode = $periode ? $periode->tahun_mulai . ' – ' . $periode->tahun_selesai : '';
    $tgl = fn($d, $f) => \Carbon\Carbon::parse($d)->locale('id')->isoFormat($f);
    $jam = fn($w) => substr((string) $w, 0, 5); // kolom TIME: "19:00:00" → "19:00"
    $agenda = $kegiatanMingguan->first();

    $chip = 'inline-flex self-start items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold tracking-[0.3px]';
    $h2 =
        'font-display text-2xl leading-[30px] font-bold tracking-[-0.2px] text-pub-ink text-balance lg:text-[32px] lg:leading-[38px]';
    $kartu = 'rounded-2xl bg-white shadow-[0_1px_3px_rgba(16,24,40,0.06)]';
    $tautan = 'inline-flex items-center gap-1 text-sm font-semibold text-pub hover:underline';
    $ikon = ['auto_stories', 'hub', 'school', 'volunteer_activism', 'groups', 'groups', 'groups', 'diversity_3'];
@endphp

@section('content')
    <div class="font-beranda text-pub-ink antialiased">

        <!-- Hero -->
        @php
            // Tidak ada agenda → gambar "Latar Hero Beranda" (Gambar Situs) jadi latar penuh hero, teks putih di atas lapisan gelap.
            $penuh = ! $agenda;
            $redup = $penuh ? 'text-white/75' : 'text-pub-muted';
        @endphp
        <section @class(['pt-16 bg-pub-bg' => ! $penuh, 'relative isolate flex min-h-[580px] items-center lg:min-h-[720px] overflow-hidden bg-pub text-white' => $penuh])>
            @if ($penuh)
                <img src="{{ \App\Models\SiteImage::url('hero') }}" alt="" aria-hidden="true"
                    class="absolute inset-0 -z-10 size-full object-cover">
                <div class="absolute inset-0 -z-10 bg-black/45"></div>
                <div class="absolute inset-x-0 top-0 -z-10 h-32 bg-linear-to-b from-black/50 to-transparent"></div>
            @endif
            <div @class(['mx-auto grid max-w-7xl grid-cols-1 items-center gap-8 px-6 lg:grid-cols-12',
                'py-12 lg:py-16' => ! $penuh, 'w-full pt-28 pb-16' => $penuh])>
                <div @class(['flex min-w-0 flex-col gap-6', 'lg:col-span-6' => ! $penuh, 'mx-auto max-w-3xl items-center text-center lg:col-span-12' => $penuh])>
                    @if ($tahunPeriode && ! $penuh)
                        <span class="{{ $chip }} bg-pub-accent-soft py-1.5 text-pub-tertiary">
                            <span class="material-symbols-outlined text-[16px]!" aria-hidden="true">celebration</span>
                            Periode Pelayanan {{ $tahunPeriode }}
                        </span>
                    @endif

                    <h1
                        @class(['font-display text-[32px] leading-[38px] font-bold tracking-[-0.4px] text-balance lg:text-5xl lg:leading-[54px] lg:tracking-[-0.75px]', 'drop-shadow-lg sm:text-[44px] sm:leading-[52px] lg:text-6xl lg:leading-[68px]' => $penuh])>
                        Bertumbuh Bersama dalam Iman, Kasih, dan Pelayanan</h1>

                    @if ($penuh)
                        <blockquote class="flex max-w-2xl flex-col gap-2 text-white/85">
                            <p class="text-base leading-[26px] text-pretty italic lg:text-lg lg:leading-7">
                                “Karena tidak ada seorang pun yang dapat meletakkan dasar lain dari pada dasar yang telah diletakkan, yaitu Yesus Kristus.”</p>
                            <cite class="text-sm font-semibold not-italic text-white/70">1 Korintus 3:11 (TB)</cite>
                        </blockquote>
                    @else
                    <p class="max-w-prose text-base leading-[26px] text-pretty {{ $redup }}">
                        Selamat datang di portal resmi Persekutuan Pemuda Gereja Toraja (PPGT) Jemaat Satria Kasih. Temukan
                        jadwal ibadah mingguan, renungan harian, dan ruang bertumbuh bagi setiap anak muda di Makassar.</p>
                    @endif

                    <div @class(['flex flex-wrap items-center gap-4 pt-1', 'justify-center' => $penuh])>
                        <a href="#kegiatan"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-pub px-6 py-3 text-sm font-semibold text-white transition-colors duration-150 hover:bg-pub-2">
                            <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">calendar_month</span>
                            Jadwal Kegiatan
                        </a>
                        <a href="#pengurus"
                            class="inline-flex items-center justify-center rounded-xl border border-pub-line bg-white px-6 py-3 text-sm font-semibold text-pub transition-colors duration-150 hover:bg-[#eeedf5]">
                            Pengurus PPGT
                        </a>
                    </div>

                    <div @class(['grid grid-cols-1 gap-4 pt-2 sm:grid-cols-3', 'w-full sm:gap-10' => $penuh])>
                        <div class="flex flex-col gap-1">
                            @if (! $agenda)
                                {{-- Tidak ada agenda: tampilkan jumlah bidang pelayanan periode berjalan --}}
                                <span class="text-xs font-semibold {{ $redup }}">Bidang Pelayanan</span>
                                <span class="text-base font-semibold tabular-nums">{{ $bidang->count() ? $bidang->count() . ' Bidang' : '-' }}</span>
                            @else
                                <span class="text-xs font-semibold {{ $redup }}">Agenda Terdekat</span>
                                <span class="text-base font-semibold tabular-nums">
                                    {{ $agenda ? $tgl($agenda->tanggal, 'dddd') . ', ' . $jam($agenda->waktu) : '-' }}</span>
                            @endif
                        </div>
                        <div class="flex flex-col gap-1">
                            <span class="text-xs font-semibold {{ $redup }}">Anggota Terdata</span>
                            <span
                                class="text-base font-semibold tabular-nums">{{ number_format($jumlahAnggota, 0, ',', '.') }}
                                Pemuda</span>
                        </div>
                        <div class="flex flex-col gap-1">
                            <span class="text-xs font-semibold {{ $redup }}">Wilayah Pelayanan</span>
                            <span
                                class="text-base font-semibold">{{ $jumlahKelompok ? $jumlahKelompok . ' Kelompok' : '-' }}</span>
                        </div>
                    </div>
                </div>

                @if ($agenda)
                <div class="min-w-0 lg:col-span-6">
                    <div class="relative overflow-hidden rounded-3xl bg-white shadow-[0_8px_24px_rgba(16,24,40,0.08)]">
                        <img src="{{ \App\Models\SiteImage::url('hero') }}"
                            alt="Persekutuan pemuda PPGT Jemaat Satria Kasih" class="h-64 w-full object-cover lg:h-[420px]">
                        @if ($agenda)
                            <div class="flex items-center justify-between gap-4 bg-white p-6">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="material-symbols-outlined shrink-0 text-[22px]! text-pub-accent"
                                        aria-hidden="true">music_note</span>
                                    <div class="min-w-0">
                                        <p class="text-base font-semibold">{{ $agenda->kegiatan?->name }}</p>
                                        <p class="text-[13px] leading-5 text-pub-muted">
                                            {{ $tgl($agenda->tanggal, 'dddd, D MMMM YYYY') }} •
                                            {{ strip_tags($agenda->tempat) }}</p>
                                    </div>
                                </div>
                                <span
                                    class="shrink-0 rounded-full bg-pub-soft px-3 py-1 font-angka text-xs font-medium text-pub-on-soft tabular-nums">
                                    {{ $jam($agenda->waktu) }}</span>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </section>

        @if ($renungan->isNotEmpty())
            @php
                $r = $renungan[0];
                // Link YouTube biasa (watch?v= / live/ / shorts/ / youtu.be/) tidak bisa disematkan; ubah ke format embed.
                $video = preg_replace(
                    ['~youtube\.com/(?:watch\?(?:\S*&)?v=|live/|shorts/)([\w-]+)\S*~', '~youtu\.be/([\w-]+)\S*~'],
                    'youtube.com/embed/$1',
                    (string) $r->url_youtube,
                );
                $ringkas = \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags($r->isi))), 320);
            @endphp
            <!-- Renungan Harian -->
            <section class="mx-auto max-w-7xl px-6 py-12">
                <div class="{{ $kartu }} grid grid-cols-1 items-center gap-6 p-6 lg:grid-cols-12 lg:gap-8 lg:p-8">
                    <div class="flex flex-col gap-2 lg:col-span-4 lg:pr-6">
                        <span class="{{ $chip }} bg-pub-accent-soft text-pub-tertiary">
                            <span class="material-symbols-outlined text-[16px]!" aria-hidden="true">menu_book</span>
                            Renungan Harian
                        </span>
                        <h2 class="{{ $h2 }}">{{ $r->judul }}</h2>
                        @if ($r->ayat)
                            <p class="font-angka text-sm font-medium text-pub-sky">{{ $r->ayat }}</p>
                        @endif
                    </div>
                    <div class="flex min-w-0 flex-col gap-4 lg:col-span-8">
                        @if ($ringkas !== '')
                            <details class="group">
                                <summary class="list-none [&::-webkit-details-marker]:hidden">
                                    <p class="text-base leading-[26px] text-pretty group-open:hidden">“{{ $ringkas }}”</p>
                                    <span class="{{ $tautan }} mt-2 cursor-pointer group-open:hidden">Baca
                                        selengkapnya</span>
                                </summary>
                                @if ($video)
                                    <iframe src="{{ $video }}" allowfullscreen
                                        class="mb-4 aspect-video w-full max-w-xl rounded-lg"></iframe>
                                @endif
                                <div class="rich-text text-base leading-[26px]">{!! $r->isi !!}</div>
                            </details>
                        @elseif ($video)
                            {{-- Renungan tanpa teks (mis. hanya video dari YouTube): videonya langsung ditampilkan --}}
                            <iframe src="{{ $video }}" allowfullscreen loading="lazy" title="{{ $r->judul }}"
                                class="aspect-video w-full rounded-xl"></iframe>
                        @endif
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                            <span class="text-[13px] text-pub-muted">Ditulis oleh Tim Renungan Harian GT</span>
                            <a href="{{ route('artikel') }}" class="{{ $tautan }}">
                                Baca Artikel Lainnya
                                <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <!-- Kegiatan & Jadwal Seminggu -->
        @php $tanpaKegiatan = $kegiatan->isEmpty() && $kegiatanMingguan->isEmpty(); @endphp
        @unless ($tanpaKegiatan && $ultah->isNotEmpty())
        <section id="kegiatan" class="scroll-mt-24 bg-pub-bg py-12">
            <div class="mx-auto flex max-w-7xl flex-col gap-8 px-6">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <div class="flex flex-col gap-1">
                        <h2 class="{{ $h2 }}">Kegiatan &amp; Jadwal Seminggu</h2>
                        <p class="text-sm text-pub-muted">Agenda pelayanan, persekutuan, dan program kerja PPGT Jemaat
                            Satria Kasih.</p>
                    </div>
                    <a href="{{ route('kegiatan') }}" class="{{ $tautan }} shrink-0">
                        Lihat Semua Kegiatan
                        <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_forward</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
                    <div class="grid min-w-0 grid-cols-1 items-stretch gap-6 sm:grid-cols-2 lg:col-span-7">
                        @forelse ($kegiatan as $item)
                            <a href="{{ route('kegiatan-detail', $item->slug) }}"
                                class="flex h-full flex-col overflow-hidden rounded-2xl bg-white shadow-[0_1px_3px_rgba(16,24,40,0.06)] transition-transform duration-150 hover:-translate-y-0.5">
                                <img src="{{ $item->photo }}" alt="{{ $item->name }}" class="h-40 w-full object-cover">
                                <div class="flex flex-1 flex-col justify-between gap-2 p-6">
                                    <div class="flex flex-col gap-1">
                                        @if ($item->program)
                                            <span
                                                class="{{ $chip }} bg-pub-soft px-2.5 py-0.5 text-pub-on-soft">{{ $item->program->name }}</span>
                                        @endif
                                        <h3 class="text-lg font-semibold">{{ $item->name }}</h3>
                                        <p class="text-[13px] leading-5 text-pub-muted">
                                            {{ \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags($item->description))), 110) }}
                                        </p>
                                    </div>
                                    <span class="inline-flex items-center gap-1 text-[13px] font-medium text-pub">
                                        Baca Selengkapnya <span class="material-symbols-outlined text-[16px]!"
                                            aria-hidden="true">arrow_forward</span>
                                    </span>
                                </div>
                            </a>
                        @empty
                            <div class="{{ $kartu }} flex flex-col items-center gap-3 px-6 py-12 text-center sm:col-span-2">
                                <span class="material-symbols-outlined grid size-14 place-items-center rounded-2xl bg-pub-soft text-[28px]! text-pub" aria-hidden="true">event_upcoming</span>
                                <h3 class="font-display text-lg font-semibold">Belum ada kegiatan</h3>
                                <p class="max-w-sm text-sm text-pub-muted">Kegiatan pelayanan periode ini akan tampil di sini setelah dipublikasikan pengurus.</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="{{ $kartu }} flex min-w-0 flex-col gap-4 p-6 lg:col-span-5">
                        <div class="flex items-center justify-between gap-2 pb-2">
                            <div class="min-w-0">
                                <h3 class="font-display text-xl font-semibold">Jadwal Minggu Ini</h3>
                                @if ($kegiatanMingguan->isNotEmpty())
                                    <p class="text-[13px] text-pub-muted">
                                        {{ $tgl($kegiatanMingguan->first()->tanggal, 'D MMM') }} –
                                        {{ $tgl($kegiatanMingguan->last()->tanggal, 'D MMMM YYYY') }}</p>
                                @endif
                            </div>
                            <span class="material-symbols-outlined shrink-0 text-[24px]! text-pub"
                                aria-hidden="true">event_note</span>
                        </div>

                        <div class="flex flex-col divide-y divide-pub-line/40">
                            @forelse ($kegiatanMingguan as $item)
                                <div class="flex items-start justify-between gap-4 py-3">
                                    <div class="flex min-w-0 flex-col gap-1">
                                        <span
                                            class="text-xs font-semibold text-pub-sky">{{ $tgl($item->tanggal, 'dddd, D MMM YYYY') }}</span>
                                        <span class="text-base font-semibold">{{ $item->kegiatan?->name }}</span>
                                        @if ($item->maps)
                                            <a href="{{ $item->maps }}" target="_blank" rel="noopener"
                                                class="text-[13px] text-pub-muted hover:text-pub hover:underline">{{ strip_tags($item->tempat) }}</a>
                                        @else
                                            <span
                                                class="text-[13px] text-pub-muted">{{ strip_tags($item->tempat) }}</span>
                                        @endif
                                    </div>
                                    <span
                                        class="shrink-0 rounded-xl bg-[#eeedf5] px-2.5 py-1 font-angka text-xs font-medium tabular-nums">{{ $jam($item->waktu) }}</span>
                                </div>
                            @empty
                                <p class="py-3 text-sm text-pub-muted">Tidak ada kegiatan minggu ini.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </section>
        @endunless

        {{-- Ulang tahun anggota minggu ini: bagian tersendiri. Kalau tidak ada kegiatan & jadwal, bagian ini menggantikan bagian Kegiatan. --}}
        @if ($ultah->isNotEmpty())
            @php
                $inisial = fn ($nama) => collect(preg_split('/\s+/', trim($nama)))->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
            @endphp
            <section id="{{ $tanpaKegiatan ? 'kegiatan' : 'ulang-tahun' }}" @class(['scroll-mt-24 py-12', 'bg-pub-bg' => $tanpaKegiatan])>
                <div class="mx-auto flex max-w-7xl flex-col gap-8 px-6">
                    <div class="flex flex-wrap items-end justify-between gap-6">
                        <div class="flex flex-col gap-1">
                            <h2 class="{{ $h2 }}">Ulang Tahun Minggu Ini</h2>
                            <p class="text-sm text-pub-muted">{{ $tgl(today(), 'D MMM') }} – {{ $tgl(today()->addDays(6), 'D MMMM YYYY') }} · jangan lupa ucapkan selamat &amp; doakan ya 🙏</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-pub-accent-soft px-4 py-1.5 text-sm font-semibold text-pub-tertiary tabular-nums">
                            <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">cake</span>
                            {{ $ultah->sum(fn ($x) => count($x[1])) }} anggota</span>
                    </div>

                    {{-- Masonry: kartu naik mengisi ruang kosong di bawah kartu yang pendek. --}}
                    <div class="columns-1 gap-6 sm:columns-2 lg:columns-4">
                        @foreach ($ultah as [$t, $orang])
                            <div @class([$kartu, 'mb-6 flex break-inside-avoid flex-col gap-4 p-5',
                                'bg-linear-to-br! from-pub-accent-soft to-white ring-1 ring-pub-accent/25' => $t->isToday()])>
                                <div class="flex items-center gap-3">
                                    <div @class(['flex w-12 shrink-0 flex-col items-center rounded-xl py-1.5',
                                        'bg-pub-accent text-white' => $t->isToday(), 'bg-[#eeedf5]' => ! $t->isToday()])>
                                        <span class="font-angka text-lg leading-6 font-bold tabular-nums">{{ $t->format('d') }}</span>
                                        <span class="text-[11px] font-semibold uppercase opacity-75">{{ $tgl($t, 'MMM') }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold">{{ $t->isToday() ? '🎉 Hari ini' : ($t->isTomorrow() ? 'Besok' : $tgl($t, 'dddd')) }}</p>
                                        <p class="text-[13px] text-pub-muted">{{ $tgl($t, 'dddd, D MMMM') }}</p>
                                    </div>
                                </div>
                                <div class="flex flex-col divide-y divide-pub-line/40">
                                    @foreach ($orang as $o)
                                        <div class="flex items-center gap-3 py-2">
                                            <span @class(['grid size-9 shrink-0 place-items-center rounded-full text-xs font-bold',
                                                'bg-pub-accent text-white' => $t->isToday(), 'bg-pub-soft text-pub-on-soft' => ! $t->isToday()])>{{ $inisial($o->nama) }}</span>
                                            <div class="min-w-0">
                                                <p class="truncate text-[15px] font-semibold">{{ $o->nama }}</p>
                                                @if ($o->wilayah)
                                                    <p class="text-xs text-pub-muted">{{ $o->wilayah }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <!-- Pengurus -->
        <section id="pengurus" class="mx-auto flex max-w-7xl scroll-mt-24 flex-col gap-8 px-6 py-12">
            <div class="mx-auto flex max-w-2xl flex-col gap-1 text-center">
                <h2 class="{{ $h2 }}">Pengurus PPGT {{ $tahunPeriode }}</h2>
                <p class="text-sm text-pub-muted">Rekan-rekan pengurus inti (KSWB) dan koordinator bidang pelayanan yang
                    siap
                    mendampingi perjalanan iman dan kegiatanmu.</p>
            </div>

            @if ($ksb->isNotEmpty())
                <div class="grid grid-cols-1 items-stretch gap-6 md:grid-cols-2 lg:grid-cols-4">
                    @foreach ($ksb as $item)
                        <article class="{{ $kartu }} flex h-full items-center gap-4 p-6">
                            <img src="{{ $item->foto }}" alt="{{ $item->nama }} — {{ $item->jabatan }}"
                                class="size-20 shrink-0 rounded-full object-cover">
                            <div class="flex min-w-0 flex-col gap-1">
                                <span class="text-xs font-semibold text-pub-sky">{{ $item->jabatan }}</span>
                                @if ($item->instagram)
                                    <a href="{{ $item->instagram }}" target="_blank" rel="noopener"
                                        class="text-lg font-semibold hover:text-pub">{{ $item->nama }}</a>
                                @else
                                    <h3 class="text-lg font-semibold">{{ $item->nama }}</h3>
                                @endif
                                @if ($item->motto)
                                    <p class="line-clamp-2 text-[13px] text-pub-muted">
                                        {{ trim(html_entity_decode(strip_tags($item->motto))) }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="grid grid-cols-1 items-stretch gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($bidang as $item)
                    @php
                        // Dikenali dari kata kunci, bukan nama persis — nama bidang/jabatan bisa diubah tiap periode.
                        $orang = $pengurus[$loop->index];
                        $jab = fn ($a) => mb_strtolower((string) $a->jabatan?->nama_jabatan);
                        $ketua = $orang->first(fn ($a) => str_contains($jab($a), 'ketua') && ! str_contains($jab($a), 'wakil'));
                    @endphp
                    <article
                        class="flex h-full flex-col gap-2 rounded-2xl bg-white p-6 shadow-[0_1px_3px_rgba(16,24,40,0.06)]">
                        <header class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="text-base font-semibold">{{ $item->nama_bidang }}</h3>
                                @if ($ketua)
                                    <p class="text-[13px] text-pub-sky">Ketua: {{ $ketua->nama_anggota }}</p>
                                @endif
                            </div>
                            <span class="material-symbols-outlined shrink-0 text-[22px]! text-pub"
                                aria-hidden="true">{{ $ikon[$loop->index % count($ikon)] }}</span>
                        </header>
                        <p class="text-[13px] leading-5 text-pub-muted">
                            {{ $orang->reject(fn ($a) => $a === $ketua)->pluck('nama_anggota')->implode(', ') ?: '-' }}
                        </p>
                    </article>
                @endforeach
            </div>

            {{-- Koordinator kelompok: berdiri sendiri (bukan bidang), diatur di admin > Kelompok --}}
            @if ($koordinatorKelompok->isNotEmpty())
                <div class="flex flex-col gap-4 pt-4">
                    <div class="flex flex-col gap-1 text-center">
                        <h3 class="font-display text-xl font-semibold">Koordinator Kelompok</h3>
                        <p class="text-sm text-pub-muted">Hubungi koordinator kelompok wilayahmu untuk info pelayanan dan ibadah kelompok.</p>
                    </div>
                    <div class="grid grid-cols-1 items-stretch gap-6 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($koordinatorKelompok as $k)
                            <article class="flex h-full flex-col gap-3 rounded-2xl bg-white p-6 shadow-[0_1px_3px_rgba(16,24,40,0.06)]">
                                <header class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h4 class="text-base font-semibold">{{ $k->nama }}</h4>
                                        @if ($k->keterangan)
                                            <p class="text-[12px] leading-4 text-pub-muted">{{ $k->keterangan }}</p>
                                        @endif
                                    </div>
                                    <span class="material-symbols-outlined shrink-0 text-[22px]! text-pub" aria-hidden="true">groups</span>
                                </header>
                                <dl class="flex flex-col gap-2 text-[13px]">
                                    @forelse ($k->pengurus as $p)
                                        @php $wa = \App\Models\KontakSitus::nomorWa($p->anggota?->no_hp); @endphp
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <dt class="text-[12px] text-pub-sky">{{ $p->namaJabatan() }}</dt>
                                                <dd class="truncate font-medium">{{ $p->nama_anggota }}</dd>
                                            </div>
                                            @if (strlen($wa) >= 10)
                                                <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" aria-label="WhatsApp {{ $p->nama_anggota }}"
                                                    class="inline-flex shrink-0 items-center gap-1 rounded-full bg-success-50 px-2.5 py-1 text-[12px] font-semibold text-success-700 hover:bg-success-100">
                                                    <i class="fa-brands fa-whatsapp"></i> Chat</a>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="text-pub-muted">Koordinator belum ditetapkan.</p>
                                    @endforelse
                                </dl>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <!-- Pundi Kasih / Saran / FAQ -->
        <section class="bg-pub-bg py-12">
            <div class="mx-auto grid max-w-7xl grid-cols-1 items-start gap-8 px-6 lg:grid-cols-12">
                <div class="flex min-w-0 flex-col gap-6 lg:col-span-5">
                    @php $rekening = $pundiKasih->filter(fn ($p) => $p->no_rek && $p->no_rek !== '-'); @endphp
                    @if ($rekening->isNotEmpty())
                        <div class="flex flex-col gap-2 rounded-3xl bg-pub p-6 text-white shadow-sm">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider text-pub-soft">Pundi
                                    Kasih</span>
                                <span class="material-symbols-outlined text-[22px]!"
                                    aria-hidden="true">account_balance</span>
                            </div>
                            <p class="text-sm text-pretty text-white/90">Bagi teman-teman yang ingin berbagi kasih untuk
                                mendukung
                                pelayanan PPGT Jemaat Satria Kasih:</p>
                            @foreach ($rekening as $item)
                                <div class="flex flex-col gap-1 rounded-xl bg-pub-2 p-4">
                                    <span class="font-angka text-sm font-medium tabular-nums">{{ $item->bank?->name }} •
                                        {{ $item->no_rek }}</span>
                                    <span class="text-[13px] text-white/80">a/n {{ $item->atas_nama }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($sekilasAnggota->isNotEmpty())
                        <div class="{{ $kartu }} flex flex-col gap-2 p-6">
                            <h3 class="font-display text-xl font-semibold">Sekilas Info</h3>
                            <div class="rich-text text-sm text-pub-muted">
                                @foreach ($sekilasAnggota as $item)
                                    {!! $item->description !!}
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <form id="saran" action="{{ route('user.saran') }}" method="post"
                        class="{{ $kartu }} flex scroll-mt-24 flex-col gap-4 p-6">
                        @csrf
                        {{-- Jebakan bot: kolom tak terlihat (manusia tidak mengisi) + waktu form dibuka (dicek minimal 3 detik). --}}
                        <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
                            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>
                        <input type="hidden" name="_mulai" value="{{ encrypt(now()->timestamp) }}">
                        <div class="flex flex-col gap-1">
                            <h3 class="font-display text-xl font-semibold">Kotak Saran Pemuda</h3>
                            <p class="text-[13px] text-pub-muted">Punya ide kegiatan atau masukan untuk pelayanan PPGT?</p>
                        </div>
                        @php $input = 'w-full rounded-xl border border-pub-line bg-white px-4 py-2.5 text-sm placeholder:text-[#747683] focus:border-pub focus:outline-none focus:ring-2 focus:ring-pub/20'; @endphp
                        <label class="flex flex-col gap-1">
                            <span class="text-[13px] font-medium">Nama (Opsional)</span>
                            <input type="text" name="nama" value="{{ old('nama') }}" maxlength="100" placeholder="Masukkan nama Anda"
                                class="{{ $input }}">
                        </label>
                        <label class="flex flex-col gap-1">
                            <span class="text-[13px] font-medium">Saran &amp; Masukan</span>
                            <textarea name="saran" rows="3" required minlength="10" maxlength="2000" placeholder="Tulis saran Anda untuk PPGT Jemaat Satria Kasih..."
                                class="{{ $input }}">{{ old('saran') }}</textarea>
                        </label>
                        <button type="submit"
                            class="w-full rounded-xl bg-pub px-6 py-3 text-sm font-semibold text-white transition-colors duration-150 hover:bg-pub-2">Kirim
                            Saran</button>
                    </form>
                </div>

                <div class="flex min-w-0 flex-col gap-4 lg:col-span-7">
                    <div class="flex flex-col gap-1">
                        <h2 class="{{ $h2 }}">Pertanyaan Umum (FAQ)</h2>
                        <p class="text-sm text-pub-muted">Informasi cepat seputar keanggotaan, jadwal ibadah, dan iuran
                            PPGT JSK.</p>
                    </div>
                    <div class="flex flex-col gap-2">
                        @forelse ($faq as $item)
                            <details name="faq"
                                class="group overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(16,24,40,0.06)]"
                                @if ($loop->first) open @endif>
                                <summary
                                    class="flex cursor-pointer list-none items-center justify-between gap-4 px-6 py-4 transition-colors duration-150 hover:bg-pub-bg [&::-webkit-details-marker]:hidden">
                                    <span class="text-base font-semibold">{{ $item->pertanyaan }}</span>
                                    <span
                                        class="material-symbols-outlined shrink-0 text-[20px]! text-pub transition-transform duration-250 group-open:rotate-180"
                                        aria-hidden="true">expand_more</span>
                                </summary>
                                <div class="rich-text px-6 pb-4 pt-2 text-sm leading-[22px] text-pub-muted">
                                    {!! $item->jawaban !!}</div>
                            </details>
                        @empty
                            <p class="text-sm text-pub-muted">Belum ada FAQ.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
