@extends('layouts.admin')

@section('title', 'Alamat & Kontak')

@php
    $p = fn ($x) => $x ? $x->tahun_mulai . '–' . $x->tahun_selesai : '-';
    $kontak = old('kontak', $data->kontak ?? []);
    $baris = min(6, max(4, count($kontak) + 1)); // maksimal 6 kontak (validasi controller)
@endphp

@section('content')
    <x-admin.form :kembali="route('dashboard')" label="Footer Situs Publik" judul="Alamat & Kontak" lebar="6xl">
        <x-slot:aksi>
            <a href="{{ route('log.index', ['model' => \App\Models\KontakSitus::class]) }}" class="btn-batal inline-flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px]!">history</span>Riwayat Perubahan
            </a>
        </x-slot:aksi>

        @if ($asal !== null)
            <div class="f-info">
                <span class="material-symbols-outlined text-[18px]! text-bronze-500">arrow_forward</span>
                <span>
                    Periode {{ $p($periode) }} belum mengisi alamat &amp; kontak sendiri.
                    {{ $asal ? 'Footer saat ini meneruskan isian periode ' . $p($asal) . '.' : 'Footer saat ini memakai isian bawaan.' }}
                    Simpan form ini untuk menetapkan isian periode {{ $p($periode) }}; periode berikutnya akan meneruskannya sampai diubah.
                </span>
            </div>
        @endif

        <form action="{{ route('kontak-situs.update') }}" method="POST" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            @csrf
            @method('PUT')

            <div class="f-kartu lg:col-span-7">
                <div>
                    <h2 class="text-base font-semibold text-admin-heading">Sekretariat</h2>
                    <p class="mt-1 text-[13px] text-slate-500">Tampil di kolom pertama footer semua halaman publik.</p>
                </div>
                <label class="f-label"><span>Alamat <span class="f-wajib">*</span></span>
                    <textarea name="alamat" rows="2" required class="f-input">{{ old('alamat', $data->alamat) }}</textarea>
                </label>
                <label class="f-label">Petunjuk Arah
                    <input type="text" name="petunjuk" value="{{ old('petunjuk', $data->petunjuk) }}" class="f-input" placeholder="mis. Masuk Telkomas lalu belok kiri…">
                </label>
                <label class="f-label">Tautan Google Maps
                    <input type="url" name="maps_url" value="{{ old('maps_url', $data->maps_url) }}" class="f-input f-mono" placeholder="https://maps.app.goo.gl/…">
                </label>

                <div class="border-t border-admin-border pt-5">
                    <h2 class="text-base font-semibold text-admin-heading">Hubungi Kami</h2>
                    <p class="mt-1 text-[13px] text-slate-500">Baris tanpa nama tidak disimpan. Nomor diubah otomatis jadi tautan WhatsApp.</p>
                </div>
                <div class="flex flex-col gap-3">
                    @for ($i = 0; $i < $baris; $i++)
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-[9rem_1fr_11rem]">
                            <input type="text" name="kontak[{{ $i }}][jabatan]" value="{{ $kontak[$i]['jabatan'] ?? '' }}" class="f-input" placeholder="Jabatan" aria-label="Jabatan {{ $i + 1 }}">
                            <input type="text" name="kontak[{{ $i }}][nama]" value="{{ $kontak[$i]['nama'] ?? '' }}" class="f-input" placeholder="Nama" aria-label="Nama {{ $i + 1 }}">
                            <input type="tel" inputmode="numeric" name="kontak[{{ $i }}][wa]" value="{{ $kontak[$i]['wa'] ?? '' }}" class="f-input f-mono" placeholder="08xxxxxxxxxx" aria-label="No. WhatsApp {{ $i + 1 }}">
                        </div>
                    @endfor
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-admin-border pt-5 sm:grid-cols-2">
                    <label class="f-label">Instagram
                        <input type="url" name="instagram" value="{{ old('instagram', $data->instagram) }}" class="f-input f-mono" placeholder="https://www.instagram.com/…">
                    </label>
                    <label class="f-label">YouTube
                        <input type="url" name="youtube" value="{{ old('youtube', $data->youtube) }}" class="f-input f-mono" placeholder="https://www.youtube.com/@…">
                    </label>
                </div>

                <div class="f-aksi">
                    <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">save</span>Simpan untuk Periode {{ $p($periode) }}</button>
                </div>
            </div>

            <aside class="f-kartu-sm lg:col-span-5">
                <span class="f-eyebrow text-ink-500!">Cara kerja</span>
                <ul class="flex flex-col gap-2 text-[13px] leading-relaxed text-slate-600">
                    <li class="flex gap-2"><span class="material-symbols-outlined text-[18px]! text-ink-500">calendar_month</span>Setiap periode punya isian sendiri, diisi oleh pengurus periode itu.</li>
                    <li class="flex gap-2"><span class="material-symbols-outlined text-[18px]! text-ink-500">arrow_forward</span>Periode baru otomatis meneruskan isian periode sebelumnya, jadi footer tidak pernah kosong.</li>
                    <li class="flex gap-2"><span class="material-symbols-outlined text-[18px]! text-ink-500">history</span>Setiap penyimpanan tercatat di Log (siapa, kapan, sebelum &amp; sesudah).</li>
                </ul>
            </aside>
        </form>
    </x-admin.form>
@endsection
