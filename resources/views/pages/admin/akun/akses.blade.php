@extends('layouts.admin')

@section('title')
    Akses Menu {{ $akun->name }}
@endsection

@section('content')
    <form action="{{ route('akun.update', $akun) }}" method="POST" class="mx-auto flex w-full max-w-4xl flex-col gap-5">
        @csrf
        @method('PUT')
        <header class="flex items-center gap-3">
            <a href="{{ route('akun.index') }}" title="Kembali ke Akun"
                class="grid size-9 place-items-center rounded-lg border border-admin-border bg-white text-admin-text hover:text-admin-heading">
                <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_back</span>
            </a>
            <span class="grid size-11 place-items-center rounded-xl bg-admin-light text-admin ring-1 ring-admin/15">
                <span class="material-symbols-outlined text-[22px]!" aria-hidden="true">admin_panel_settings</span>
            </span>
            <div>
                <h1 class="text-xl font-bold tracking-tight">Akses menu {{ $akun->name }}</h1>
                <p class="text-sm text-admin-text">{{ $akun->email }} · periode {{ $akun->periode?->label() }}</p>
            </div>
        </header>

        <section class="rounded-2xl border border-admin-border bg-white p-5">
            @include('pages.admin.akun.partials.akses', ['dipilih' => $akun->akses, 'bolehDiberi' => $bolehDiberi])
        </section>

        <div class="flex justify-end gap-2">
            <a href="{{ route('akun.index') }}" class="rounded-lg border border-admin-border bg-white px-4 py-2.5 text-sm font-semibold hover:bg-admin-body">Batal</a>
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-admin px-5 py-2.5 text-sm font-semibold text-white hover:bg-admin-dark">
                <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">save</span> Simpan akses
            </button>
        </div>
    </form>
@endsection
