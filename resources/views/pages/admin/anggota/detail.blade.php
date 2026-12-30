@extends('layouts.admin')

@section('title', 'Detail Persetujuan Anggota')

@section('content')
    @php
        $baris = fn ($label, $isi, $mono = false) => '<div class="flex flex-col gap-1"><span class="f-eyebrow">' . e($label) . '</span><span class="' . ($mono ? 'font-mono text-[13px]' : 'text-sm') . ' text-admin-heading">' . e(filled($isi) ? $isi : '—') . '</span></div>';
        $lahir = $data->tanggal_lahir ? \Carbon\Carbon::parse($data->tanggal_lahir)->locale('id')->isoFormat('D MMMM YYYY') : null;
        $cek = [
            [strlen((string) $data->nik) === 16 && filled($data->no_hp), 'NIK 16 digit & kontak lengkap'],
            [filled($data->wilayah), 'Wilayah ' . ($data->wilayah ?: 'kelompok') . ' terisi'],
            [filled($data->keanggotaan), 'Status keanggotaan ' . ($data->keanggotaan ?: '') . ' tercatat'],
        ];
    @endphp
    <x-admin.form :kembali="route('data-anggota.approval')" label="Verifikasi Pendaftar Baru" judul="Detail Persetujuan Anggota" lebar="6xl">
        <section class="flex flex-col justify-between gap-4 rounded-2xl border border-admin-border bg-white p-6 md:flex-row md:items-center">
            <div class="flex min-w-0 items-center gap-4">
                <span class="grid size-14 shrink-0 place-items-center rounded-full bg-ink-50 text-xl font-bold text-ink-500">
                    {{ collect(preg_split('/\s+/', trim($data->nama)))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->join('') }}
                </span>
                <div class="flex min-w-0 flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-bold text-admin-heading">{{ $data->nama }}</h2>
                        <span class="inline-flex items-center gap-1 rounded-full bg-bronze-100 px-2.5 py-0.5 text-xs font-medium text-bronze-700">
                            <span class="material-symbols-outlined text-[14px]!">schedule</span>Menunggu Persetujuan
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[13px] text-slate-500">
                        <span class="inline-flex items-center gap-1.5 font-mono"><span class="material-symbols-outlined text-[15px]!">badge</span>{{ $data->nik ?: '—' }}</span>
                        <span class="inline-flex items-center gap-1.5 font-mono"><span class="material-symbols-outlined text-[15px]!">call</span>{{ $data->no_hp ?: '—' }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-[15px]!">mail</span>{{ $data->email ?: '—' }}</span>
                    </div>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                @if ($data->wilayah)<span class="rounded-[10px] bg-ink-50 px-3 py-1.5 text-xs font-semibold text-ink-700">{{ $data->wilayah }}</span>@endif
                @if ($data->keanggotaan)<span class="rounded-[10px] bg-slate-100 px-3 py-1.5 text-xs font-semibold text-admin-heading">{{ $data->keanggotaan }}</span>@endif
            </div>
        </section>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <div class="flex flex-col gap-4 lg:col-span-8">
                @foreach ([
                    ['person', 'Identitas Pribadi', [['NIK', $data->nik, true], ['Nama Lengkap', $data->nama], ['Tempat, Tanggal Lahir', trim($data->tempat_lahir . ', ' . $lahir, ', ')], ['Jenis Kelamin', $data->jenis_kelamin], ['Golongan Darah / Rhesus', $data->golongan_darah . ' / ' . $data->rhesus], ['Bersedia Mendonor', $data->bersedia]]],
                    ['school', 'Keanggotaan, Pendidikan & Keluarga', [['Status Pernikahan', $data->status], ['Status Keanggotaan', $data->keanggotaan], ['Pendidikan Terakhir', $data->pendidikan], ['Pekerjaan', $data->pekerjaan], ['Nama Ayah', $data->nama_ayah], ['Nama Ibu', $data->nama_ibu]]],
                    ['location_on', 'Domisili & Wilayah Pelayanan', [['Status Domisili', $data->domisili], ['Keterangan Tinggal', $data->keterangan_tinggal], ['Wilayah Pelayanan', $data->wilayah], ['Alamat', $data->alamat]]],
                ] as [$ikon, $judul, $isi])
                    <section class="f-kartu-sm">
                        <div class="flex items-center gap-2 border-b border-admin-border pb-2">
                            <span class="material-symbols-outlined text-[18px]! text-ink-500">{{ $ikon }}</span>
                            <h3 class="text-sm font-semibold text-admin-heading">{{ $judul }}</h3>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            @foreach ($isi as $b)
                                {!! $baris(...$b) !!}
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            <aside class="f-kartu-sm lg:sticky lg:top-24 lg:col-span-4">
                <div>
                    <p class="f-eyebrow text-ink-500!">Tindakan Admin</p>
                    <h3 class="mt-0.5 text-base font-semibold text-admin-heading">Keputusan Persetujuan</h3>
                </div>
                <div class="flex flex-col gap-2 rounded-[10px] border border-admin-border bg-slate-50 p-4 text-[13px] text-admin-heading">
                    @foreach ($cek as [$ok, $teks])
                        <span class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[16px]! {{ $ok ? 'text-success-500' : 'text-bronze-500' }}">{{ $ok ? 'check_circle' : 'error' }}</span>{{ $teks }}
                        </span>
                    @endforeach
                </div>
                <div class="flex flex-col gap-2 border-t border-admin-border pt-4">
                    <form action="{{ route('data-anggota.accData', $data->id) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-[10px] bg-success-500 px-4 py-2.5 text-[13px] font-semibold text-white transition-colors hover:bg-ink-800">
                        <span class="material-symbols-outlined text-[18px]!">check_circle</span>Setujui Anggota
                        </button>
                    </form>
                    <form action="{{ route('data-anggota.destroy', $data->id) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" data-konfirmasi="Tolak pendaftaran {{ $data->nama }}? Data pendaftar akan dihapus."
                            class="inline-flex w-full items-center justify-center gap-2 rounded-[10px] border border-danger-500 bg-white px-4 py-2.5 text-[13px] font-semibold text-danger-500 transition-colors hover:bg-danger-50">
                            <span class="material-symbols-outlined text-[18px]!">cancel</span>Tolak Pendaftaran
                        </button>
                    </form>
                </div>
            </aside>
        </div>
    </x-admin.form>
@endsection
