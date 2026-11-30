{{--
    Kerangka halaman tambah/ubah: tombol kembali + label kecil + judul, slot "aksi" di kanan, lalu isi.
    Pakai: <x-admin.form :kembali="route('x.index')" label="..." judul="..." warna="ink|bronze|success|danger" lebar="5xl|6xl">
--}}
@props(['kembali', 'label', 'judul', 'warna' => 'ink', 'lebar' => '5xl'])
@php
    $teks = ['ink' => 'text-ink-500', 'bronze' => 'text-bronze-500', 'success' => 'text-success-500', 'danger' => 'text-danger-500'][$warna];
@endphp
<div class="mx-auto flex w-full {{ $lebar === '6xl' ? 'max-w-6xl' : 'max-w-5xl' }} flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ $kembali }}" aria-label="Kembali"
                class="grid size-9 shrink-0 place-items-center rounded-[10px] border border-admin-border bg-white text-slate-500 transition-colors hover:bg-ink-50 hover:text-ink-600">
                <span class="material-symbols-outlined text-[18px]!">arrow_back</span>
            </a>
            <div>
                <p class="text-xs font-medium uppercase tracking-wider {{ $teks }}">{{ $label }}</p>
                <h1 class="text-2xl font-bold tracking-tight text-admin-heading">{{ $judul }}</h1>
            </div>
        </div>
        {{ $aksi ?? '' }}
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-danger-50 p-4 text-sm text-danger-700 ring-1 ring-danger-200 [&_ul]:list-disc [&_ul]:pl-5">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{ $slot }}
</div>
