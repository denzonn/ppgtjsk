<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @stack('prepend-style')
    @include('includes.admin.style')
    @stack('addon-style')
    @if (Auth::user()?->isAdminUtama())
        {{-- Admin utama hanya melihat: sembunyikan tombol tambah/ubah/hapus, kecuali Periode & Akun.
             ponytail: disembunyikan lewat CSS (server tetap menolak via middleware hanya.lihat);
             pindah ke @can per view kalau ada tombol yang lolos. --}}
        <style>
            main a[href$="/create"]:not([href*="/admin/periode"]):not([href*="/admin/akun"]),
            main a[href*="/create?"]:not([href*="/admin/periode"]):not([href*="/admin/akun"]),
            main a[href$="/edit"]:not([href*="/admin/periode"]):not([href*="/admin/akun"]),
            main form[method="POST" i]:not([action*="/admin/periode"]):not([action*="/admin/akun"]) {
                display: none !important;
            }
        </style>
    @endif

    <title>
        @yield('title')
    </title>
    <link rel="shortcut icon" href="{{ \App\Models\SiteImage::url('favicon') }}" type="image/x-icon">
</head>

<body
    class="group/admin bg-admin-body font-public text-[15px] leading-[22px] text-admin-heading antialiased [&_:is(h1,h2,h3)]:font-headline [&_a:not([class])]:font-semibold [&_a:not([class])]:text-admin">
    <div class="flex min-h-screen">
        @include('includes.admin.sidebar')

        <div class="flex min-w-0 flex-1 flex-col">
            @include('includes.admin.navbar')
            {{-- pb-24: ruang untuk tombol Panduan melayang supaya tidak menutupi pagination/tombol terakhir --}}
            <main class="mx-auto flex w-full max-w-[1200px] flex-1 flex-col p-6 pb-24">
                @include('includes.admin.persiapan')
                @yield('content')
            </main>
        </div>
    </div>

    @include('includes.notif')

    {{-- Panduan coach mark (resources/js/panduan.js). Akun baru wajib menyelesaikan tur pengenalan. --}}
    @auth
        <script type="application/json" data-panduan>{!! json_encode([
            'uid' => Auth::id(),
            'peran' => Auth::user()->isAdminUtama() ? 'utama' : 'periode',
            'nama' => Auth::user()->name,
            'periode' => Auth::user()->periode?->label(),
            'wajib' => Auth::user()->panduan_selesai_at === null,
            'halaman' => Route::currentRouteName(),
            'selesai' => route('panduan.selesai'),
        ], JSON_HEX_TAG) !!}</script>
        <button type="button" data-panduan-buka data-tour="panduan"
            class="fixed bottom-6 right-6 z-40 inline-flex items-center gap-1.5 rounded-full bg-admin px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-admin/30 transition-colors hover:bg-admin-dark">
            <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">menu_book</span>
            Panduan
        </button>
    @endauth

    @stack('prepend-script')
    @include('includes.admin.script')
    @stack('addon-script')
</body>

</html>
