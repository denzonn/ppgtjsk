@extends('layouts.admin')

@section('title')
    Periode {{ $periode->label() }}
@endsection

@section('content')
    @php
        $ikon = [
            'pengurus' => 'groups', 'bidang' => 'account_tree', 'kelompok' => 'diversity_3', 'jabatan' => 'military_tech', 'foto-ksb' => 'photo_camera',
            'program-kerja' => 'task_alt', 'notulensi' => 'description', 'artikel' => 'article', 'kegiatan' => 'event',
            'galeri' => 'photo_library',
        ];
        $grup = [
            'Organisasi' => ['pengurus', 'bidang', 'jabatan', 'kelompok', 'foto-ksb'],
            'Program' => ['program-kerja', 'kegiatan', 'notulensi'],
            'Publikasi' => ['artikel', 'galeri'],
        ];
        $status = $periode->status();
        $nadaStatus = ['Aktif' => 'bg-emerald-400/15 text-emerald-300 ring-emerald-400/30', 'Akan datang' => 'bg-amber-400/15 text-amber-300 ring-amber-400/30', 'Selesai' => 'bg-white/10 text-slate-300 ring-white/20'][$status];

        // Progres masa jabatan: awal tahun mulai → akhir tahun selesai.
        $awal = now()->setDate($periode->tahun_mulai, 1, 1)->startOfDay();
        $akhir = now()->setDate($periode->tahun_selesai, 12, 31)->endOfDay();
        $progres = (int) round(max(0, min(1, $awal->diffInSeconds(now(), false) / $awal->diffInSeconds($akhir))) * 100);

        $ringkas = [['pengurus', 'Pengurus'], ['program-kerja', 'Program kerja'], ['kegiatan', 'Kegiatan'], ['galeri', 'Foto kegiatan']];
        $inisial = fn ($nama) => collect(preg_split('/\s+/', trim($nama)))->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
        $halaman = $baris instanceof \Illuminate\Contracts\Pagination\Paginator;
    @endphp

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        {{-- Ringkasan periode --}}
        <header class="overflow-hidden rounded-2xl bg-admin-ink text-white">
            <div class="flex flex-wrap items-start justify-between gap-4 p-6">
                <div class="flex items-start gap-4">
                    <a href="{{ route('periode.index') }}" title="Kembali ke daftar periode"
                        class="mt-1 grid size-9 shrink-0 place-items-center rounded-lg bg-white/10 text-slate-200 transition-colors hover:bg-white/20 hover:text-white">
                        <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_back</span>
                    </a>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Periode kepengurusan</p>
                        <h1 class="mt-0.5 text-3xl font-bold tracking-tight tabular-nums">{{ $periode->tahun_mulai }}–{{ $periode->tahun_selesai }}</h1>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full px-2.5 py-1 font-semibold ring-1 {{ $nadaStatus }}">{{ $status }}</span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-white/10 px-2.5 py-1 font-semibold text-slate-300 ring-1 ring-white/20">
                                <span class="material-symbols-outlined text-[14px]!" aria-hidden="true">visibility</span> Hanya lihat
                            </span>
                        </div>
                    </div>
                </div>

                <div class="w-full max-w-xs">
                    <div class="flex justify-between text-xs text-slate-400">
                        <span>Masa jabatan</span>
                        <span class="font-semibold text-white tabular-nums">{{ $progres }}%</span>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-white/10" role="progressbar" aria-valuenow="{{ $progres }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres masa jabatan">
                        <div class="h-full rounded-full bg-[#aec7f7]" style="width: {{ $progres }}%"></div>
                    </div>
                    <div class="mt-1.5 flex justify-between font-mono text-[11px] text-slate-400 tabular-nums">
                        <span>{{ $periode->tahun_mulai }}</span><span>{{ $periode->tahun_selesai }}</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 border-t border-white/10 md:grid-cols-4">
                @foreach ($ringkas as [$kunci, $label])
                    <a href="{{ route('periode.show', [$periode, 'tab' => $kunci]) }}"
                        class="group flex items-center gap-3 border-white/10 px-6 py-4 transition-colors hover:bg-white/5 not-first:border-l max-md:nth-3:border-l-0 max-md:nth-[n+3]:border-t">
                        <span class="grid size-9 place-items-center rounded-lg bg-white/10 text-[#aec7f7]">
                            <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">{{ $ikon[$kunci] }}</span>
                        </span>
                        <span>
                            <span class="block text-xl font-bold leading-none tabular-nums">{{ $jumlah[$kunci] }}</span>
                            <span class="mt-1 block text-xs text-slate-400 group-hover:text-slate-200">{{ $label }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </header>

        <div class="grid gap-6 lg:grid-cols-[220px_1fr]">
            {{-- Jenis data --}}
            <nav data-tab-periode class="sticky top-16 z-10 flex gap-1 self-start overflow-x-auto rounded-xl border border-admin-border bg-white/95 p-2 shadow-sm backdrop-blur lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:flex-col lg:overflow-y-auto" aria-label="Jenis data">
                @foreach ($grup as $judulGrup => $kunciGrup)
                    <span class="hidden px-3 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-wider text-admin-text first:pt-1 lg:block">{{ $judulGrup }}</span>
                    @foreach ($kunciGrup as $kunci)
                        @php $pilih = $kunci === $aktif; @endphp
                        <a href="{{ route('periode.show', [$periode, 'tab' => $kunci]) }}" @if ($pilih) aria-current="page" @endif
                            class="flex shrink-0 items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm transition-colors {{ $pilih ? 'bg-admin-light font-semibold text-admin' : 'font-medium text-admin-text hover:bg-admin-body hover:text-admin-heading' }}">
                            <span class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px]! {{ $pilih ? "[font-variation-settings:'FILL'_1]" : '' }}" aria-hidden="true">{{ $ikon[$kunci] }}</span>
                                {{ $semua[$kunci][0] }}
                            </span>
                            <span class="rounded px-1.5 py-0.5 font-mono text-[11px] tabular-nums {{ $pilih ? 'bg-white text-admin' : ($jumlah[$kunci] ? 'bg-admin-body text-admin-text' : 'text-slate-300') }}">{{ $jumlah[$kunci] }}</span>
                        </a>
                    @endforeach
                @endforeach
            </nav>

            <section id="data-periode" class="flex min-w-0 scroll-mt-20 flex-col gap-4">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-lg font-bold">
                        <span class="material-symbols-outlined text-[20px]! text-admin" aria-hidden="true">{{ $ikon[$aktif] }}</span>
                        {{ $semua[$aktif][0] }}
                    </h2>
                    <span class="text-xs text-admin-text tabular-nums">{{ $jumlah[$aktif] }} data</span>
                </div>

                @if ($baris->isEmpty())
                    <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-admin-border bg-white px-6 py-14 text-center">
                        <span class="grid size-12 place-items-center rounded-full bg-admin-body text-admin-text">
                            <span class="material-symbols-outlined text-[24px]!" aria-hidden="true">{{ $ikon[$aktif] }}</span>
                        </span>
                        <p class="text-sm font-semibold text-admin-heading">Belum ada data {{ strtolower($semua[$aktif][0]) }}</p>
                        <p class="text-xs text-admin-text">Data akan muncul setelah admin periode {{ $periode->label() }} mengisinya.</p>
                    </div>
                @elseif ($aktif === 'pengurus')
                    {{-- Pengurus per bidang; pimpinan (ketua/koordinator) di depan --}}
                    @php
                        $urut = fn ($p) => match (true) {
                            (bool) preg_match('/^(ketua|koordinator)/i', $p->namaJabatan()) => 0,
                            (bool) preg_match('/^wakil (ketua|koordinator)/i', $p->namaJabatan()) => 1,
                            (bool) preg_match('/sekretaris|bendahara/i', $p->namaJabatan()) => 2,
                            default => 3,
                        };
                        // Bidang yang memuat Ketua umum (jabatan persis "Ketua") tampil paling atas, sisanya urut abjad.
                        $perBidang = $baris->groupBy(fn ($p) => $p->bidang?->nama_bidang ?? ($p->kelompok ? 'Pengurus ' . $p->kelompok->nama : 'Tanpa bidang'))->sortKeys()
                            ->sortBy(fn ($g) => $g->contains(fn ($p) => strcasecmp(trim($p->namaJabatan()), 'Ketua') === 0) ? 0 : 1);
                    @endphp
                    @foreach ($perBidang as $namaBidang => $anggota)
                        <article class="overflow-hidden rounded-xl border border-admin-border bg-white">
                            <div class="flex items-center justify-between gap-3 border-b border-admin-border bg-admin-body/50 px-4 py-3">
                                <h3 class="text-sm font-bold text-admin-heading">{{ $namaBidang }}</h3>
                                <span class="rounded-full bg-white px-2 py-0.5 text-xs font-semibold text-admin-text ring-1 ring-admin-border tabular-nums">{{ $anggota->whereNull('selesai')->count() }} aktif{{ $anggota->whereNotNull('selesai')->count() ? ' · ' . $anggota->whereNotNull('selesai')->count() . ' riwayat' : '' }}</span>
                            </div>
                            <ul class="grid gap-px bg-admin-border sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($anggota->sortBy([fn ($a, $b) => [$urut($a), $a->jabatan?->nama_jabatan] <=> [$urut($b), $b->jabatan?->nama_jabatan], 'nama_anggota']) as $p)
                                    @php $pimpinan = $urut($p) < 2; @endphp
                                    <li class="flex items-center gap-3 bg-white px-4 py-3 {{ $p->selesai ? 'opacity-55' : '' }}">
                                        @if ($p->foto)
                                            <img data-default="orang" src="{{ $p->foto }}" alt="" loading="lazy" class="size-10 shrink-0 rounded-full object-cover ring-2 {{ $pimpinan ? 'ring-admin' : 'ring-admin-border' }}">
                                        @else
                                            <span class="grid size-10 shrink-0 place-items-center rounded-full text-xs font-bold {{ $pimpinan ? 'bg-admin text-white' : 'bg-admin-light text-admin' }}">{{ $inisial($p->nama_anggota) }}</span>
                                        @endif
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-semibold text-admin-heading">{{ $p->nama_anggota }}</span>
                                            <span class="mt-0.5 inline-block truncate rounded px-1.5 py-0.5 text-[11px] font-medium {{ $pimpinan ? 'bg-admin-light text-admin' : 'bg-admin-body text-admin-text' }}">{{ $p->namaJabatan() }}</span>
                                            {{-- Masa tugas: riwayat Reshuffle / PAW --}}
                                            @if ($p->selesai)
                                                <span class="mt-0.5 block text-[11px] text-danger-600">Selesai {{ $p->selesai->locale('id')->isoFormat('D MMM YYYY') }} · {{ $p->alasan_selesai }}</span>
                                            @elseif ($p->mulai)
                                                <span class="mt-0.5 block text-[11px] text-bronze-600">{{ $p->jenis === 'paw' ? 'PAW' : 'Reshuffle' }} · sejak {{ $p->mulai->locale('id')->isoFormat('D MMM YYYY') }}</span>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </article>
                    @endforeach
                @elseif ($aktif === 'galeri')
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                        @foreach ($baris as $item)
                            <figure class="group relative aspect-4/3 overflow-hidden rounded-xl bg-admin-body ring-1 ring-admin-border">
                                <img src="{{ $item->photo }}" alt="" loading="lazy" class="size-full object-cover transition-transform duration-300 group-hover:scale-105">
                                <figcaption class="absolute inset-x-0 bottom-0 truncate bg-linear-to-t from-black/70 to-transparent px-3 pb-2 pt-6 text-xs font-medium text-white">
                                    {{ $item->kegiatan?->name ?? 'Tanpa kegiatan' }}
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                @elseif ($aktif === 'foto-ksb')
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        @foreach ($baris as $item)
                            <figure class="overflow-hidden rounded-xl border border-admin-border bg-white">
                                <img data-default="orang" src="{{ $item->foto }}" alt="" loading="lazy" class="aspect-3/4 w-full bg-admin-body object-cover">
                                <figcaption class="px-3 py-2.5">
                                    <span class="block truncate text-sm font-semibold text-admin-heading">{{ $item->nama }}</span>
                                    <span class="block truncate text-xs text-admin-text">{{ $item->jabatan }}</span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                @elseif ($aktif === 'bidang')
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($baris as $item)
                            @php
                                $maks = $item->maksimal_orang;
                                $isi = $item->pengurus_count;
                                $persen = $maks ? min(100, (int) round($isi / $maks * 100)) : null;
                            @endphp
                            <article class="flex flex-col overflow-hidden rounded-xl border border-admin-border bg-white transition hover:-translate-y-0.5 hover:shadow-md">
                                @if ($item->foto_bidang)
                                    <img src="{{ $item->foto_bidang }}" alt="" loading="lazy" class="aspect-video w-full bg-admin-body object-cover">
                                @else
                                    <div class="grid aspect-video place-items-center bg-linear-to-br from-admin-light to-white text-admin">
                                        <span class="material-symbols-outlined text-[36px]!" aria-hidden="true">account_tree</span>
                                    </div>
                                @endif
                                <div class="flex flex-1 flex-col gap-3 p-4">
                                    <h3 class="text-sm font-bold leading-snug text-admin-heading">{{ $item->nama_bidang }}</h3>
                                    <div class="mt-auto">
                                        <div class="flex justify-between text-xs text-admin-text">
                                            <span>Pengurus</span>
                                            <span class="font-semibold text-admin-heading tabular-nums">{{ $isi }}{{ $maks ? ' / ' . $maks : '' }} orang</span>
                                        </div>
                                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-admin-body">
                                            <div class="h-full rounded-full {{ $persen === 100 ? 'bg-emerald-500' : 'bg-admin' }}" style="width: {{ $persen ?? ($isi ? 100 : 0) }}%"></div>
                                        </div>
                                        <p class="mt-1.5 text-[11px] text-admin-text">{{ $maks ? ($isi >= $maks ? 'Kuota penuh' : 'Sisa ' . ($maks - $isi) . ' kursi') : 'Tidak dibatasi' }}</p>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @elseif ($aktif === 'kelompok')
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($baris as $item)
                            <article class="flex items-start gap-3 rounded-xl border border-admin-border bg-white p-4">
                                <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-admin-light font-bold text-admin">{{ preg_match('/\d+/', $item->nama, $m) ? $m[0] : mb_substr($item->nama, 0, 1) }}</span>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold text-admin-heading">{{ $item->nama }}</h3>
                                    <p class="mt-0.5 text-xs leading-relaxed text-admin-text">{{ $item->keterangan ?: 'Tanpa keterangan wilayah' }}</p>
                                    @foreach ($item->pengurus as $p)
                                        <p class="mt-1 text-xs"><span class="text-admin-text">{{ $p->namaJabatan() }}:</span> <span class="font-semibold text-admin-heading">{{ $p->nama_anggota }}</span></p>
                                    @endforeach
                                </div>
                            </article>
                        @endforeach
                    </div>
                @elseif ($aktif === 'jabatan')
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($baris->sortByDesc(fn ($j) => $pemegang[$j->id] ?? 0) as $item)
                            @php $n = $pemegang[$item->id] ?? 0; @endphp
                            <div class="flex items-center gap-3 rounded-xl border border-admin-border bg-white p-3.5">
                                <span class="grid size-10 shrink-0 place-items-center rounded-lg {{ $n ? 'bg-admin-light text-admin' : 'bg-admin-body text-slate-400' }}">
                                    <span class="material-symbols-outlined text-[20px]!" aria-hidden="true">military_tech</span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-admin-heading">{{ $item->nama_jabatan }}</span>
                                    <span class="block text-xs text-admin-text">{{ $n ? $n . ' orang menjabat' : 'Belum diisi' }}</span>
                                </span>
                                <span class="font-mono text-lg font-bold tabular-nums {{ $n ? 'text-admin' : 'text-slate-300' }}">{{ $n }}</span>
                            </div>
                        @endforeach
                    </div>
                @elseif ($aktif === 'program-kerja')
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($baris as $item)
                            <article class="flex gap-4 rounded-xl border border-admin-border bg-white p-4 transition hover:border-admin/40 hover:shadow-sm">
                                <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-600">
                                    <span class="material-symbols-outlined text-[20px]!" aria-hidden="true">task_alt</span>
                                </span>
                                <div class="min-w-0">
                                    <span class="inline-block max-w-full truncate rounded bg-admin-body px-1.5 py-0.5 text-[11px] font-medium text-admin-text">{{ $item->bidang?->nama_bidang ?? 'Tanpa bidang' }}</span>
                                    <h3 class="mt-1 text-sm font-bold leading-snug text-admin-heading">{{ $item->name }}</h3>
                                    @if ($teks = trim(strip_tags($item->description ?? '')))
                                        <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-admin-text">{{ html_entity_decode($teks) }}</p>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @elseif ($aktif === 'kegiatan')
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($baris as $item)
                            <article class="flex flex-col overflow-hidden rounded-xl border border-admin-border bg-white transition hover:-translate-y-0.5 hover:shadow-md">
                                @if ($item->photo)
                                    <img src="{{ $item->photo }}" alt="" loading="lazy" class="aspect-video w-full bg-admin-body object-cover">
                                @else
                                    <div class="grid aspect-video place-items-center bg-linear-to-br from-amber-50 to-white text-amber-500">
                                        <span class="material-symbols-outlined text-[36px]!" aria-hidden="true">event</span>
                                    </div>
                                @endif
                                <div class="flex flex-1 flex-col gap-2 p-4">
                                    <span class="max-w-full self-start truncate rounded bg-admin-light px-1.5 py-0.5 text-[11px] font-medium text-admin">{{ $item->program?->name ?? 'Tanpa program' }}</span>
                                    <h3 class="text-sm font-bold leading-snug text-admin-heading">{{ $item->name }}</h3>
                                    @if ($teks = trim(strip_tags($item->description ?? '')))
                                        <p class="line-clamp-2 text-xs leading-relaxed text-admin-text">{{ html_entity_decode($teks) }}</p>
                                    @endif
                                    @if ($drive = collect(json_decode($item->link_drive ?? '[]', true) ?: [])->filter()->first())
                                        <a href="{{ $drive }}" target="_blank" rel="noopener"
                                            class="mt-auto inline-flex items-center gap-1 pt-1 text-xs font-semibold text-admin hover:underline">
                                            <span class="material-symbols-outlined text-[15px]!" aria-hidden="true">folder_open</span> Dokumentasi
                                        </a>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @elseif ($aktif === 'notulensi')
                    <ol class="relative flex flex-col gap-3 before:absolute before:inset-y-2 before:left-7 before:w-px before:bg-admin-border">
                        @foreach ($baris->sortByDesc('tanggal') as $item)
                            @php $tgl = rescue(fn () => \Carbon\Carbon::parse($item->tanggal)->locale('id'), null, false); @endphp
                            <li class="relative flex gap-4">
                                <span class="z-10 flex w-14 shrink-0 flex-col items-center self-start rounded-xl bg-admin py-1.5 text-white">
                                    <span class="text-lg font-bold leading-none tabular-nums">{{ $tgl?->format('d') ?? '–' }}</span>
                                    <span class="mt-0.5 text-[10px] font-semibold uppercase">{{ $tgl?->isoFormat('MMM YY') }}</span>
                                </span>
                                <div class="min-w-0 flex-1 rounded-xl border border-admin-border bg-white p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <h3 class="text-sm font-bold leading-snug text-admin-heading">{{ $item->judul }}</h3>
                                        @if ($item->file)
                                            <a href="{{ $item->file }}" target="_blank" rel="noopener"
                                                class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-admin-border px-2 py-1 text-xs font-semibold text-admin-heading hover:bg-admin-body">
                                                <span class="material-symbols-outlined text-[15px]!" aria-hidden="true">attach_file</span> Lampiran
                                            </a>
                                        @endif
                                    </div>
                                    @if ($teks = trim(strip_tags($item->isi ?? '')))
                                        <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-admin-text">{{ html_entity_decode($teks) }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @elseif ($aktif === 'artikel')
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($baris as $item)
                            @php $tgl = rescue(fn () => \Carbon\Carbon::parse($item->tanggal)->locale('id'), null, false); @endphp
                            <article class="flex flex-col overflow-hidden rounded-xl border border-admin-border bg-white transition hover:-translate-y-0.5 hover:shadow-md">
                                @if ($item->photo)
                                    <img src="{{ $item->photo }}" alt="" loading="lazy" class="aspect-video w-full bg-admin-body object-cover">
                                @else
                                    <div class="grid aspect-video place-items-center bg-linear-to-br from-admin-light to-white text-admin">
                                        <span class="material-symbols-outlined text-[36px]!" aria-hidden="true">article</span>
                                    </div>
                                @endif
                                <div class="flex flex-1 flex-col gap-2 p-4">
                                    <p class="text-[11px] font-medium text-admin-text">{{ $tgl?->isoFormat('D MMMM YYYY') ?? $item->tanggal }}</p>
                                    <h3 class="line-clamp-2 text-sm font-bold leading-snug text-admin-heading">{{ $item->judul }}</h3>
                                    <p class="line-clamp-3 text-xs leading-relaxed text-admin-text">{{ html_entity_decode(trim(strip_tags($item->isi ?? ''))) }}</p>
                                    @if ($item->tags)
                                        <div class="mt-auto flex flex-wrap gap-1 pt-1">
                                            @foreach (array_slice(array_filter((array) (json_decode($item->tags, true) ?? explode(',', $item->tags))), 0, 3) as $tag)
                                                <span class="rounded-full bg-admin-body px-2 py-0.5 text-[11px] text-admin-text">#{{ $tag }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                @if ($halaman && $baris->hasPages())
                    <div>{{ $baris->links() }}</div>
                @endif
            </section>
        </div>
    </div>
@endsection

@push('addon-script')
    <script>
        // Pindah tab tanpa loncat ke atas: posisi scroll dibawa ke halaman berikutnya,
        // dibatasi sampai awal daftar supaya tab yang datanya sedikit tetap terlihat.
        document.querySelectorAll('[data-tab-periode] a').forEach((a) =>
            a.addEventListener('click', () => sessionStorage.setItem('periode-scroll', scrollY)));
        const y = sessionStorage.getItem('periode-scroll');
        if (y !== null) {
            sessionStorage.removeItem('periode-scroll');
            const awal = document.getElementById('data-periode').getBoundingClientRect().top + scrollY - 80;
            scrollTo({ top: Math.min(+y, awal), behavior: 'instant' });
        }
    </script>
@endpush
