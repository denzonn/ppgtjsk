{{-- Flash session → toast (resources/js/notif.js). Kesalahan validasi ikut ditampilkan sebagai toast gagal. --}}
@php
    $pesanNotif = collect(['success' => 'sukses', 'error' => 'gagal', 'warning' => 'peringatan', 'info' => 'info', 'status' => 'info'])
        ->filter(fn ($j, $k) => session()->has($k) && is_string(session($k)))
        ->map(fn ($j, $k) => [$j, session($k)])->values();
    if (isset($errors) && $errors->any()) {
        // Semua pesan (maks. 5) dalam satu toast; pesan per isian juga ditempel di bawah kolomnya (app.js).
        $semua = collect($errors->all())->unique()->values();
        $daftar = $semua->take(5)->map(fn ($p) => '• ' . $p)->implode("\n") . ($semua->count() > 5 ? "\n…dan " . ($semua->count() - 5) . ' lainnya' : '');
        $pesanNotif->push(['gagal', $semua->count() > 1 ? $daftar : $semua->first(), $semua->count() > 1 ? 'Ada ' . $semua->count() . ' isian yang perlu diperbaiki' : 'Periksa kembali isian']);
    }
    if ($pesanNotif->isEmpty() && Auth::user()?->role == 'ADMIN' && request()->is('admin/*') && !session('welcome_back')) {
        session(['welcome_back' => true]);
        $pesanNotif->push(['info', 'Selamat datang kembali, ' . Auth::user()->name, 'Halo!']);
    }
@endphp
@if (isset($errors) && $errors->any())
    <script type="application/json" data-galat-isian>{!! json_encode($errors->getMessages(), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
@if ($pesanNotif->isNotEmpty())
    <script type="application/json" data-notif>{!! json_encode($pesanNotif, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
