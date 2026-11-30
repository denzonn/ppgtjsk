@extends('layouts.admin')

@section('title', 'Admin Sekilas Anggota')

@section('content')
    <x-admin.form :kembali="route('sekilas-anggota.index')" label="Ubah Data Layanan Kasih" judul="Edit Sekilas Anggota" lebar="6xl">
        <x-slot:aksi>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-success-50 px-3 py-1.5 text-xs font-semibold text-success-700">
                <span class="material-symbols-outlined text-[16px]!">visibility</span>Tayang di Halaman Publik
            </span>
        </x-slot:aksi>
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <form action="{{ route('sekilas-anggota.update', $data->id) }}" method="POST" class="f-kartu lg:col-span-7">
                @csrf
                @method('PUT')
                <div>
                    <h2 class="text-base font-semibold text-admin-heading">Konten Pengumuman &amp; Kontak Kelompok</h2>
                    <p class="mt-1 text-[13px] text-slate-500">Teks ini tampil di bagian Sekilas Anggota supaya anggota mudah menghubungi pengurus kelompok untuk layanan kasih maupun pelayanan ibadah.</p>
                </div>
                <textarea name="description" id="description" rows="8" class="f-input" data-pratinjau="isi">{!! old('description', $data->description) !!}</textarea>
                <div class="f-info"><span class="material-symbols-outlined text-[18px]! text-ink-500">info</span>Pastikan nomor WhatsApp pengurus kelompok aktif dan ditulis lengkap agar anggota baru langsung bisa terhubung.</div>
                <div class="f-aksi">
                    <a href="{{ route('sekilas-anggota.index') }}" class="btn-batal">Batal</a>
                    <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">save</span>Simpan Perubahan</button>
                </div>
            </form>

            <aside class="f-kartu-sm lg:col-span-5">
                <div class="flex items-center justify-between">
                    <span class="f-eyebrow text-ink-500!">Pratinjau Tampilan Anggota</span>
                    <span class="rounded-full bg-ink-50 px-2.5 py-0.5 text-xs font-medium text-ink-600">Live</span>
                </div>
                <div class="flex flex-col gap-4 rounded-2xl bg-ink-800 p-6 text-white">
                    <div class="flex items-center gap-2.5">
                        <span class="grid size-9 place-items-center rounded-[10px] bg-ink-700"><span class="material-symbols-outlined text-[20px]!">volunteer_activism</span></span>
                        <div>
                            <p class="text-xs uppercase tracking-wider text-slate-400">Layanan Kasih &amp; Pelayanan</p>
                            <h3 class="text-sm font-semibold">Sekilas Anggota PPGT</h3>
                        </div>
                    </div>
                    <p class="text-[13px] leading-relaxed" data-pratinjau-isi="isi" data-kosong="Informasi layanan kasih dan kontak pengurus kelompok akan tampil di sini."></p>
                </div>
            </aside>
        </div>
    </x-admin.form>
@endsection

@push('addon-script')
    @include('pages.admin.partials.editor', ['pilih' => '#description'])
@endpush
