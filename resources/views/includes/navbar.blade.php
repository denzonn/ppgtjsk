@php
    $link = 'block py-2 text-sm font-semibold tracking-[0.1px] text-pub-muted transition-colors duration-150 hover:text-pub lg:py-1';
    $active = 'text-pub! lg:border-b-2 lg:border-pub';
    $ppgtActive = request()->is('kegiatan*', 'gallery*', 'profil*', 'dokument*');
@endphp
{{-- Beranda tanpa agenda (hero foto penuh): navbar transparan di atas foto. --}}
<nav data-navbar @if (request()->is('/') && isset($kegiatanMingguan) && $kegiatanMingguan->isEmpty()) data-transparan @endif class="group/nav fixed inset-x-0 top-0 z-50 bg-white/95 font-beranda shadow-[0_1px_0_rgba(16,24,40,0.06)] backdrop-blur">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-6 px-6 py-3">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2">
            <img src="{{ \App\Models\SiteImage::url('logo') }}" class="size-10 rounded-xl object-cover" alt="" />
            <span class="flex flex-col">
                <span class="font-display text-base font-semibold leading-tight text-pub-ink">PPGT Satria Kasih</span>
                <span class="text-xs font-semibold tracking-[0.3px] text-pub-muted">Gereja Toraja • Makassar</span>
            </span>
        </a>
        <button type="button" data-navbar-toggle aria-label="Menu" aria-expanded="false"
            class="ml-auto rounded-lg px-3 py-1 text-xl text-pub-ink lg:hidden">
            <i class="fa-solid fa-bars"></i>
        </button>

        <ul class="hidden w-full group-data-open/nav:flex max-lg:flex-col max-lg:pb-2 lg:ml-auto lg:flex lg:w-auto lg:items-center lg:gap-6">
            <li><a href="{{ route('home') }}" class="{{ $link }} {{ request()->is('/') ? $active : '' }}">Beranda</a></li>
            <li><a href="{{ route('artikel') }}" class="{{ $link }} {{ request()->is('artikel*') ? $active : '' }}">Artikel</a></li>
            <li><a href="{{ route('form-anggota') }}" class="{{ $link }} {{ request()->is('form-anggota*') ? $active : '' }}">Keanggotaan</a></li>
            <li><a href="{{ route('iuran') }}" class="{{ $link }} {{ request()->is('iuran*') ? $active : '' }}">Iuran</a></li>
            <li class="group/dd relative">
                <button type="button" class="{{ $link }} {{ $ppgtActive ? $active : '' }} inline-flex items-center gap-1">
                    PPGT <i class="fa-solid fa-chevron-down text-[10px]"></i>
                </button>
                <div
                    class="invisible absolute left-0 top-full z-10 min-w-48 translate-y-[-6px] rounded-xl bg-white py-2 opacity-0 shadow-[0_12px_32px_rgba(16,24,40,0.12)] transition-all duration-200 group-focus-within/dd:visible group-focus-within/dd:translate-y-0 group-focus-within/dd:opacity-100 group-hover/dd:visible group-hover/dd:translate-y-0 group-hover/dd:opacity-100 lg:mt-2">
                    @foreach ([['profil', 'Profil', 'profil*'], ['document', 'Dokumen', 'dokument*'], ['kegiatan', 'Kegiatan', 'kegiatan*'], ['gallery', 'Galeri', 'gallery*']] as [$route, $label, $pattern])
                        <a href="{{ route($route) }}"
                            class="flex h-10 items-center px-5 text-sm font-medium hover:bg-pub-bg hover:text-pub {{ request()->is($pattern) ? 'text-pub' : 'text-pub-muted' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </li>
            <li><a href="{{ route('unit-usaha') }}" class="{{ $link }} {{ request()->is('unit-usaha*') ? $active : '' }}">Unit Usaha</a></li>
            @auth
                <li>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="{{ $link }}">Keluar</button>
                    </form>
                </li>
            @endauth
        </ul>
    </div>
</nav>
