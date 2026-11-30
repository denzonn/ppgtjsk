@extends('layouts.admin')

@section('title', 'Tambah Akun')

@section('content')
    <x-admin.form :kembali="route('akun.index')" label="Manajemen Akses" judul="Tambah Akun Pengelola" lebar="6xl">
        <x-slot:aksi>
            <button type="submit" form="formAkun" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">person_add</span>Buat Akun Admin</button>
        </x-slot:aksi>
        <form id="formAkun" action="{{ route('akun.store') }}" method="POST" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            @csrf
            <div class="flex flex-col gap-4 lg:sticky lg:top-24 lg:col-span-4">
                <article class="overflow-hidden rounded-2xl border border-admin-border bg-white">
                    <div class="flex items-center justify-between bg-ink-500 px-4 py-3">
                        <span class="rounded-full bg-white px-2 py-0.5 text-xs font-medium text-ink-500">Pratinjau Kartu</span>
                        <span class="font-mono text-xs text-white">SATKAS</span>
                    </div>
                    <div class="flex flex-col gap-3 p-4">
                        <div class="-mt-7 flex items-center gap-3">
                            <span class="relative grid size-12 shrink-0 place-items-center rounded-xl border-2 border-white bg-ink-800 font-bold text-white shadow-md"
                                data-pratinjau-isi="anggota" data-format="inisial" data-kosong="?"></span>
                            <p class="min-w-0 truncate pt-5 text-sm font-semibold text-admin-heading" data-pratinjau-isi="anggota" data-kosong="Pilih anggota"></p>
                        </div>
                        <div class="flex items-center justify-between rounded-[10px] bg-slate-50 p-2.5">
                            <span class="text-xs font-medium uppercase text-slate-500">Periode</span>
                            <span class="text-xs font-semibold text-ink-600" data-pratinjau-isi="periode"></span>
                        </div>
                    </div>
                </article>

                <section class="f-kartu-sm">
                    <h2 class="text-sm font-semibold text-admin-heading">Identitas Akun</h2>
                    <div class="f-label">
                        <label for="data_anggota_id">Anggota <span class="f-wajib">*</span></label>
                        <select name="data_anggota_id" id="data_anggota_id" class="f-input" data-pratinjau="anggota" data-cari="— Cari nama atau email —">
                            <option value="">— Cari nama atau email —</option>
                            @foreach ($anggota as $a)
                                <option value="{{ $a->id }}" data-sub="{{ $a->email }}" @selected(old('data_anggota_id') == $a->id)>{{ $a->nama }}</option>
                            @endforeach
                        </select>
                        <span class="font-normal text-slate-500">
                            {{ $anggota->isEmpty() ? 'Belum ada anggota aktif yang punya email dan belum punya akun.' : 'Hanya anggota yang punya email (dipakai untuk login).' }}
                        </span>
                    </div>
                    <label class="f-label">
                        <span>Periode <span class="f-wajib">*</span></span>
                        <select name="periode_id" id="periode_id" class="f-input" data-pratinjau="periode">
                            @foreach ($periode as $p)
                                <option value="{{ $p->id }}" @selected(old('periode_id') == $p->id)>{{ $p->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="f-label">
                        <span>Password <span class="f-wajib">*</span></span>
                        <input type="password" name="password" id="password" class="f-input" placeholder="Minimal 8 karakter">
                    </label>
                    <label class="f-label">
                        <span>Ulangi Password <span class="f-wajib">*</span></span>
                        <input type="password" name="password_confirmation" id="password_confirmation" class="f-input" placeholder="Ketik ulang password">
                    </label>
                </section>
            </div>

            <section class="f-kartu lg:col-span-8">
                @include('pages.admin.akun.partials.akses', ['dipilih' => null, 'bolehDiberi' => $bolehDiberi])
            </section>
        </form>
    </x-admin.form>
@endsection
