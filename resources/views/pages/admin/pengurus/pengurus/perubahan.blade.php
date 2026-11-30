@extends('layouts.admin')

@section('title', 'Pergantian Pengurus')

@php
    $p = $pengurus;
    $jenis = old('jenis', 'paw');
    $pilihan = [
        'paw' => ['swap_horiz', 'PAW', 'Pergantian Antar Waktu — orang lain menggantikan di posisi yang sama.'],
        'reshuffle' => ['shuffle', 'Reshuffle', 'Orang yang sama pindah ke bidang/jabatan lain.'],
        'akhiri' => ['person_off', 'Akhiri saja', 'Masa tugas selesai, posisi dibiarkan kosong.'],
    ];
    // Pengurus kelompok tidak punya bidang/jabatan tujuan → tanpa reshuffle.
    if ($p->diKelompok()) {
        unset($pilihan['reshuffle']);
    }
@endphp

@section('content')
    <x-admin.form :kembali="route('pengurus.index')" label="Reshuffle & PAW" judul="Pergantian Pengurus" lebar="6xl">
        <form action="{{ route('pengurus.perubahan.simpan', $p->id) }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            @csrf

            <div class="f-kartu lg:col-span-8">
                {{-- Posisi sekarang --}}
                <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-3">
                    <img src="{{ $p->foto ?: asset('images/default-orang.svg') }}" alt="" class="size-12 rounded-xl object-cover">
                    <div class="min-w-0">
                        <p class="font-semibold text-admin-heading">{{ $p->nama_anggota }}</p>
                        <p class="text-xs text-slate-500">{{ $p->namaJabatan() }} · {{ $p->namaTempat() }}
                            · menjabat {{ $p->mulai ? 'sejak ' . $p->mulai->locale('id')->isoFormat('D MMM YYYY') : 'sejak awal periode' }}</p>
                    </div>
                </div>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 text-xs font-semibold text-admin-heading">Jenis perubahan <span class="f-wajib">*</span></legend>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        @foreach ($pilihan as $k => [$ikon, $label, $desk])
                            <label class="flex cursor-pointer flex-col gap-1 rounded-xl border border-admin-border bg-white p-3 transition-colors has-checked:border-ink-500 has-checked:bg-ink-50">
                                <span class="flex items-center gap-2 text-sm font-semibold text-admin-heading">
                                    <input type="radio" name="jenis" value="{{ $k }}" @checked($jenis === $k) class="size-4 accent-[var(--color-ink-500)]" data-jenis>
                                    <span class="material-symbols-outlined text-[18px]! text-ink-500">{{ $ikon }}</span>{{ $label }}
                                </span>
                                <span class="text-[12px] leading-4 text-slate-500">{{ $desk }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="f-label">
                        <span>Tanggal berlaku <span class="f-wajib">*</span></span>
                        <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="f-input" required>
                    </label>
                    <label class="f-label" data-untuk="paw akhiri">
                        <span>Alasan {{ $p->nama_anggota }} berhenti <span class="f-wajib">*</span></span>
                        <select name="alasan" class="f-input">
                            <option value="">— Pilih alasan —</option>
                            @foreach (\App\Models\AnggotaBidang::ALASAN as $a)
                                <option value="{{ $a }}" @selected(old('alasan') === $a)>{{ $a }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                {{-- PAW: pengganti --}}
                <div class="flex flex-col gap-4 rounded-xl border border-admin-border p-4" data-untuk="paw">
                    <p class="text-sm font-semibold text-admin-heading">Pengganti</p>
                    <div class="f-label">
                        <label for="pengganti_anggota">Nama pengganti <span class="f-wajib">*</span></label>
                        <select name="pengganti_anggota" id="pengganti_anggota" data-cari="— Cari dari data keanggotaan —">
                            <option value=""></option>
                            @foreach ($anggota as $a)
                                @continue($a->id === $p->data_anggota_id)
                                <option value="{{ $a->id }}" data-sub="{{ $a->wilayah }}" @selected((string) old('pengganti_anggota') === (string) $a->id)>{{ $a->nama }}</option>
                            @endforeach
                        </select>
                        <span class="font-normal text-slate-500">Pengganti diambil dari data Keanggotaan.</span>
                    </div>
                    <label class="f-label">
                        <span>Foto pengganti <span class="font-normal text-slate-400">(opsional, bisa diisi nanti lewat Ubah)</span></span>
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="f-input">
                    </label>
                </div>

                {{-- Reshuffle: posisi baru --}}
                <div class="grid grid-cols-1 gap-4 rounded-xl border border-admin-border p-4 sm:grid-cols-2" data-untuk="reshuffle">
                    <p class="text-sm font-semibold text-admin-heading sm:col-span-2">Posisi baru {{ $p->nama_anggota }}</p>
                    <label class="f-label">
                        <span>Bidang tujuan <span class="f-wajib">*</span></span>
                        <select name="bidangs_id" class="f-input">
                            @foreach ($bidang as $b)
                                <option value="{{ $b->id }}" @selected((int) old('bidangs_id', $p->bidangs_id) === $b->id)>{{ $b->nama_bidang }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="f-label">
                        <span>Jabatan tujuan <span class="f-wajib">*</span></span>
                        <select name="jabatans_id" class="f-input">
                            @foreach ($jabatan as $j)
                                <option value="{{ $j->id }}" @selected((int) old('jabatans_id', $p->jabatans_id) === $j->id)>{{ $j->nama_jabatan }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <label class="f-label">
                    <span>Catatan / dasar keputusan <span class="font-normal text-slate-400">(opsional)</span></span>
                    <textarea name="catatan" rows="2" maxlength="500" class="f-input" placeholder="mis. Hasil rapat pleno 12 Maret 2027">{{ old('catatan') }}</textarea>
                </label>

                <div class="f-aksi">
                    <a href="{{ route('pengurus.index') }}" class="btn-batal">Batal</a>
                    <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">save</span>Simpan Pergantian</button>
                </div>
            </div>

            <aside class="f-kartu-sm lg:col-span-4">
                <span class="f-eyebrow text-ink-500!">Riwayat tetap tersimpan</span>
                <ul class="flex flex-col gap-2 text-[13px] leading-relaxed text-slate-600">
                    <li class="flex gap-2"><span class="material-symbols-outlined text-[18px]! text-ink-500">history</span>Data {{ $p->nama_anggota }} tidak dihapus — hanya ditutup dengan tanggal &amp; alasan.</li>
                    <li class="flex gap-2"><span class="material-symbols-outlined text-[18px]! text-ink-500">link</span>Posisi baru mencatat siapa yang digantikan / dari mana pindahnya.</li>
                    <li class="flex gap-2"><span class="material-symbols-outlined text-[18px]! text-ink-500">visibility</span>Beranda &amp; kuota bidang hanya menghitung pengurus yang masih aktif. Riwayatnya ada di menu Pengurus dan detail Periode.</li>
                </ul>
            </aside>
        </form>
    </x-admin.form>
@endsection

@push('addon-script')
    <script>
        // Tampilkan isian sesuai jenis perubahan (PAW / reshuffle / akhiri).
        const atur = () => {
            const j = document.querySelector('[data-jenis]:checked')?.value;
            document.querySelectorAll('[data-untuk]').forEach((el) => {
                const tampil = el.dataset.untuk.split(' ').includes(j);
                el.hidden = !tampil;
                el.querySelectorAll('input, select, textarea').forEach((i) => (i.disabled = !tampil));
            });
        };
        document.querySelectorAll('[data-jenis]').forEach((r) => r.addEventListener('change', atur));
        atur();
    </script>
@endpush
