@extends('layouts.admin')

@section('title', 'Unit Usaha')

@section('content')
    <div class="flex flex-col gap-5">
        <header class="flex flex-col justify-between gap-3 rounded-xl border border-admin-border bg-white p-5 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-xl font-bold tracking-tight">Unit Usaha</h1>
                <p class="text-sm text-admin-text">Jasa, produk, dan sewa alat yang ditawarkan PPGT. Tampil di halaman publik <a href="{{ route('unit-usaha') }}" target="_blank" class="font-semibold text-admin hover:underline">Unit Usaha</a>.</p>
            </div>
            <a href="{{ route('unit-usaha.create') }}"
                class="inline-flex items-center gap-1.5 self-start rounded-lg bg-admin px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-admin-dark sm:self-auto">
                <span class="material-symbols-outlined text-[16px]!" aria-hidden="true">add</span> Tambah Layanan
            </a>
        </header>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($data as $item)
                @php([$label, $ikon] = \App\Models\UnitUsaha::JENIS[$item->jenis] ?? ['-', 'storefront'])
                <article @class(['group flex flex-col overflow-hidden rounded-xl border border-admin-border bg-white', 'opacity-60' => ! $item->tersedia])>
                    @if ($item->foto)
                        <img src="{{ $item->foto }}" alt="" class="h-36 w-full object-cover">
                    @else
                        <div class="grid h-36 place-items-center bg-admin-light">
                            <span class="material-symbols-outlined text-[40px]! text-admin" aria-hidden="true">{{ $ikon }}</span>
                        </div>
                    @endif
                    <div class="flex flex-1 flex-col gap-2 p-4">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-50 px-2 py-0.5 text-[11px] font-semibold text-ink-600">
                                <span class="material-symbols-outlined text-[13px]!" aria-hidden="true">{{ $ikon }}</span>{{ $label }}</span>
                            @unless ($item->tersedia)
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">Tidak tersedia</span>
                            @endunless
                        </div>
                        <h3 class="font-bold text-admin-heading">{{ $item->nama }}</h3>
                        <p class="line-clamp-2 text-[13px] text-admin-text">{{ $item->ringkasan }}</p>
                        @if ($item->harga)
                            <p class="text-sm font-semibold text-admin">{{ $item->harga }}</p>
                        @endif
                        <div class="mt-auto flex items-center justify-between gap-2 border-t border-admin-border pt-3">
                            <p class="min-w-0 truncate text-xs text-admin-text">
                                <span class="font-semibold text-admin-heading">{{ $item->nama_kontak }}</span> ·
                                {{ \App\Models\KontakSitus::nomorTampil($item->no_wa) }}</p>
                            <div class="flex shrink-0 gap-0.5">
                                <a href="{{ route('unit-usaha.edit', $item->id) }}" title="Ubah"
                                    class="flex size-8 items-center justify-center rounded-lg text-admin-text hover:bg-admin-body hover:text-admin-heading">
                                    <span class="material-symbols-outlined text-[17px]!" aria-hidden="true">edit</span></a>
                                <form action="{{ route('unit-usaha.destroy', $item->id) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Hapus" data-konfirmasi="Layanan &quot;{{ $item->nama }}&quot; akan dihapus dari halaman Unit Usaha."
                                        class="flex size-8 items-center justify-center rounded-lg text-admin-text hover:bg-danger-50 hover:text-danger-600">
                                        <span class="material-symbols-outlined text-[17px]!" aria-hidden="true">delete</span></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <p class="col-span-full rounded-xl border border-admin-border bg-white p-10 text-center text-sm text-admin-text">
                    Belum ada layanan. Klik <b>Tambah Layanan</b> untuk mengisi jasa, produk, atau sewa alat yang ditawarkan.</p>
            @endforelse
        </div>
    </div>
@endsection
