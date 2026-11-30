@extends('layouts.app')

@section('title')
    Profil PPGT — PPGT Jemaat Satria Kasih
@endsection

@php
    $p = $pilih?->periodeKepengurusan;
    // Paragraf pertama masuk kartu utama; sisanya dikelompokkan: deretan paragraf / deretan kartu grup.
    $blok = \App\Models\Admin\Profil::susunan($pilih?->content);
    $pembuka = ($blok[0][0] ?? null) === 'teks' ? array_shift($blok)[1] : null;
    $bagian = [];
    foreach ($blok as $b) {
        $jenis = $b[0];
        if ($bagian && end($bagian)[0] === $jenis) {
            $bagian[array_key_last($bagian)][1][] = $jenis === 'teks' ? $b[1] : $b;
        } else {
            $bagian[] = [$jenis, [$jenis === 'teks' ? $b[1] : $b]];
        }
    }
    $tahun = fn ($x) => $x->periodeKepengurusan ? $x->periodeKepengurusan->tahun_mulai . ' – ' . $x->periodeKepengurusan->tahun_selesai : '-';
@endphp

@section('content')
    <div class="font-beranda text-pub-ink antialiased">
        <section class="bg-pub-bg pt-16">
            <div class="mx-auto flex max-w-7xl flex-wrap items-end justify-between gap-6 px-4 py-8 sm:px-6 lg:py-12">
                <div class="flex max-w-2xl flex-col gap-1">
                    <h1 class="pub-h1">Profil PPGT Jemaat Satria Kasih</h1>
                    <p class="pub-desk">Sejarah pembentukan dan susunan kepengurusan PPGT Jemaat Satria Kasih dari periode ke periode.</p>
                </div>

                @if ($profil->count() > 1)
                    <form action="{{ route('profil') }}" method="GET" class="min-w-[220px]">
                        <label class="pub-label">
                            <span class="text-xs font-semibold text-pub-muted">Pilih Periode Kepengurusan</span>
                            <select name="periode" onchange="this.form.submit()" class="pub-input font-semibold">
                                @foreach ($profil as $item)
                                    <option value="{{ $item->id }}" @selected($item->id === $pilih->id)>Periode {{ $tahun($item) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <noscript><button class="pub-tombol mt-2 w-full">Tampilkan</button></noscript>
                    </form>
                @endif
            </div>
        </section>

        <section class="mx-auto flex max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 lg:py-12">
            @if ($pilih)
                <div class="pub-kartu grid grid-cols-1 overflow-hidden lg:grid-cols-12">
                    @if ($pilih->photo)
                        <div class="lg:col-span-5">
                            <img src="{{ $pilih->photo }}" alt="Pengurus PPGT Periode {{ $tahun($pilih) }}" class="h-64 w-full object-cover lg:h-full lg:min-h-80">
                        </div>
                    @endif
                    <div class="flex flex-col justify-center gap-4 p-6 lg:p-8 {{ $pilih->photo ? 'lg:col-span-7' : 'lg:col-span-12' }}">
                        <span class="inline-flex self-start rounded-full bg-pub-soft px-3 py-1 text-xs font-semibold tracking-[0.3px] text-pub-on-soft">
                            Periode ke-{{ $profil->search(fn ($x) => $x->id === $pilih->id) + 1 }} • {{ $tahun($pilih) }}</span>
                        <h2 class="font-display text-2xl leading-[30px] font-semibold tracking-[-0.15px]">Kepengurusan {{ $tahun($pilih) }}</h2>
                        @if ($pembuka)
                            <p class="max-w-prose text-sm leading-[22px] text-pretty text-pub-muted lg:text-base lg:leading-[26px]">{{ $pembuka }}</p>
                        @endif
                    </div>
                </div>

                {{-- Sisa isi: paragraf narasi selebar halaman, susunan pengurus jadi kartu-kartu --}}
                @foreach ($bagian as $run)
                    @if ($run[0] === 'teks')
                        <div class="flex max-w-3xl flex-col gap-3">
                            @foreach ($run[1] as $p)
                                @if (str_starts_with($p, '•'))
                                    <p class="relative pl-5 text-sm leading-[22px] text-pretty text-pub-muted lg:text-base lg:leading-[26px]">
                                        <span class="absolute left-0 text-pub" aria-hidden="true">•</span>{{ trim(ltrim($p, '•')) }}</p>
                                @else
                                    <p class="text-sm leading-[22px] text-pretty text-pub-muted lg:text-base lg:leading-[26px]">{{ $p }}</p>
                                @endif
                            @endforeach
                        </div>
                    @else
                        <div class="grid grid-cols-1 items-stretch gap-6 md:grid-cols-2 lg:grid-cols-3">
                            @foreach ($run[1] as [, $judul, $baris])
                                <article class="pub-kartu flex h-full flex-col gap-2 p-6">
                                    <h3 class="text-lg font-semibold">{{ $judul }}</h3>
                                    <dl class="flex flex-col gap-1 text-[13px] leading-5">
                                        @foreach ($baris as [$label, $nilai])
                                            <div class="flex justify-between gap-4">
                                                <dt class="shrink-0 text-pub-muted">{{ $label }}</dt>
                                                <dd class="text-right font-medium">{{ $nilai }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </article>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            @else
                <p class="text-sm text-pub-muted">Profil belum diisi.</p>
            @endif
        </section>
    </div>
@endsection
