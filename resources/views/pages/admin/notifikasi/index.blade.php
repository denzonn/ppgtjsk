@extends('layouts.admin')

@section('title', 'Notifikasi Ulang Tahun')

@php
    $form = $ubah;
    $saluranLama = old('saluran', $form->saluran ?? 'telegram');
    $bot = config('services.telegram.username');
    $chip = fn ($ok) => $ok ? 'bg-success-50 text-success-700' : 'bg-bronze-50 text-bronze-600';
    $hariTeks = fn ($n) => match ($n) { 0 => 'Hari H', 1 => 'H-1 (besok)', default => "H-{$n}" };
    // WhatsApp disembunyikan sampai FONNTE_TOKEN diisi (kecuali sedang mengubah penerima WhatsApp lama).
    $adaWa = $siap['whatsapp'] || $saluranLama === 'whatsapp';
@endphp

@section('content')
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-ink-500">Sistem</p>
                <h1 class="text-2xl font-bold tracking-tight text-admin-heading">Notifikasi Ulang Tahun</h1>
                <p class="mt-1 text-[13px] text-slate-500">Setiap pagi pukul 07.00 WITA, daftar anggota yang berulang tahun dikirim otomatis ke penerima di bawah.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                @foreach (\App\Models\PenerimaNotifikasi::SALURAN as $k => $label)
                    @continue($k === 'whatsapp' && ! $adaWa)
                    <span class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 {{ $chip($siap[$k]) }}">
                        <span class="material-symbols-outlined text-[16px]!">{{ $siap[$k] ? 'check_circle' : 'error' }}</span>
                        {{ $label }} {{ $siap[$k] ? 'siap' : 'belum diatur' }}
                    </span>
                @endforeach
                <a href="{{ route('log.index', ['model' => \App\Models\PenerimaNotifikasi::class]) }}" class="btn-batal inline-flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px]!">history</span>Riwayat Perubahan
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-danger-50 p-4 text-sm text-danger-700 ring-1 ring-danger-200">
                <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <!-- Kolom kiri: form lalu daftar penerima (satu tumpukan, tidak ikut tinggi kolom kanan) -->
            <div class="flex flex-col gap-6 lg:col-span-7">
            <!-- Form tambah / ubah penerima -->
            <form action="{{ $form ? route('notifikasi.update', $form) : route('notifikasi.store') }}" method="POST" class="f-kartu">
                @csrf
                @if ($form) @method('PUT') @endif
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-admin-heading">{{ $form ? 'Ubah Penerima' : 'Tambah Penerima' }}</h2>
                        <p class="mt-1 text-[13px] text-slate-500">Cukup isi nama. Setelah disimpan, kirim <b>tautan sambung</b> ke orangnya — dia tinggal klik lalu tekan Start di bot.</p>
                    </div>
                    @if ($form)
                        <a href="{{ route('notifikasi.index') }}" class="text-xs font-semibold text-slate-500 hover:text-ink-600">Batal ubah</a>
                    @endif
                </div>

                <label class="f-label">
                    <span>Nama Penerima <span class="f-wajib">*</span></span>
                    <input type="text" name="nama" value="{{ old('nama', $form->nama ?? '') }}" required class="f-input" placeholder="mis. Sekretaris — Hardianto">
                </label>

                @if ($adaWa)
                    <fieldset class="flex flex-col gap-1.5">
                        <legend class="mb-1.5 text-xs font-semibold text-admin-heading">Kirim Lewat <span class="f-wajib">*</span></legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['telegram' => 'send', 'whatsapp' => 'chat'] as $k => $ikon)
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-[10px] border border-admin-border bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-admin-heading transition-colors has-checked:border-ink-500 has-checked:bg-ink-50 has-checked:text-ink-600">
                                    <input type="radio" name="saluran" value="{{ $k }}" @checked($saluranLama === $k) class="peer sr-only" data-saluran>
                                    <span class="material-symbols-outlined text-[20px]!">{{ $ikon }}</span>{{ \App\Models\PenerimaNotifikasi::SALURAN[$k] }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @else
                    <input type="hidden" name="saluran" value="telegram">
                @endif

                {{-- Telegram: chat ID opsional (terisi otomatis lewat tautan). WhatsApp: nomor wajib. --}}
                <details class="group rounded-[10px] border border-admin-border bg-slate-50 px-3.5 py-2.5" data-bantuan="telegram"
                    @if ($saluranLama !== 'telegram') hidden @endif @if (old('tujuan', $form->tujuan ?? null)) open @endif>
                    <summary class="cursor-pointer list-none text-xs font-semibold text-slate-600 [&::-webkit-details-marker]:hidden">
                        <span class="material-symbols-outlined text-[16px]! transition-transform group-open:rotate-90">chevron_right</span>
                        Sudah tahu chat ID-nya? Isi manual (opsional)
                    </summary>
                    <input type="text" name="tujuan" value="{{ old('tujuan', $form?->saluran === 'telegram' ? $form->tujuan : '') }}" inputmode="numeric" class="f-input f-mono mt-2"
                        placeholder="123456789" @if ($saluranLama !== 'telegram') disabled @endif data-tujuan-tg>
                </details>
                @if ($adaWa)
                    <label class="f-label" data-bantuan="whatsapp" @if ($saluranLama !== 'whatsapp') hidden @endif>
                        <span>Nomor WhatsApp <span class="f-wajib">*</span></span>
                        <input type="text" name="tujuan" value="{{ old('tujuan', $form?->saluran === 'whatsapp' ? $form->tujuan : '') }}" inputmode="numeric" class="f-input f-mono"
                            placeholder="081234567890" @if ($saluranLama !== 'whatsapp') disabled @endif data-tujuan-wa>
                    </label>
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="f-label">
                        <span>Kirim Pengingat <span class="f-wajib">*</span></span>
                        <select name="hari" class="f-input">
                            @foreach (range(0, 7) as $n)
                                <option value="{{ $n }}" @selected((int) old('hari', $form->hari ?? 2) === $n)>{{ $hariTeks($n) }}{{ $n > 1 ? ' — ' . $n . ' hari sebelumnya' : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="flex cursor-pointer items-center gap-3 self-end rounded-[10px] border border-admin-border bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-admin-heading">
                        <input type="checkbox" name="aktif" value="1" @checked(session()->hasOldInput() ? old('aktif') : ($form->aktif ?? true)) class="peer sr-only">
                        <span class="relative h-5 w-9 shrink-0 rounded-full bg-slate-300 transition-colors peer-checked:bg-ink-500 after:absolute after:left-0.5 after:top-0.5 after:size-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                        Aktif
                    </label>
                </div>

                <div class="f-aksi">
                    <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">{{ $form ? 'save' : 'person_add' }}</span>{{ $form ? 'Simpan Perubahan' : 'Tambah Penerima' }}</button>
                </div>
            </form>

        <!-- Daftar penerima (kolom kiri, di bawah form) -->
        <section class="f-kartu gap-0! p-0! overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4">
                <h2 class="text-base font-semibold text-admin-heading">Penerima ({{ $penerima->count() }})</h2>
            </div>
            <ul class="divide-y divide-admin-border border-t border-admin-border">
                @forelse ($penerima as $p)
                    <li class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center {{ $p->aktif ? '' : 'opacity-60' }} {{ $form?->id === $p->id ? 'bg-ink-50/60' : '' }}">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $p->saluran === 'telegram' ? 'bg-sky-50 text-sky-500' : 'bg-success-50 text-success-500' }}">
                            <span class="material-symbols-outlined text-[20px]!">{{ $p->saluran === 'telegram' ? 'send' : 'chat' }}</span>
                        </span>

                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-semibold text-admin-heading">{{ $p->nama }}</span>
                                @if ($p->terhubung())
                                    <span class="rounded-full bg-success-50 px-2 py-0.5 text-[11px] font-semibold text-success-700">Terhubung</span>
                                @else
                                    <span class="inline-flex items-center gap-0.5 rounded-full bg-bronze-50 px-2 py-0.5 text-[11px] font-semibold text-bronze-600">
                                        <span class="material-symbols-outlined text-[13px]!">hourglass_top</span>Menunggu Start</span>
                                @endif
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">{{ $hariTeks($p->hari) }}</span>
                                @unless ($p->aktif)
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">Nonaktif</span>
                                @endunless
                            </div>

                            @if ($p->terhubung())
                                <p class="text-[12px] text-slate-500">
                                    <span class="font-mono">{{ $p->tujuan }}</span> ·
                                    @if ($p->terakhir_status)
                                        {{ $p->terakhir_kirim ? 'terakhir ' . $p->terakhir_kirim->locale('id')->isoFormat('D MMM YYYY') : 'belum terkirim' }}
                                        <span class="{{ str_starts_with((string) $p->terakhir_status, 'Gagal') ? 'text-danger-600' : '' }}">— {{ $p->terakhir_status }}</span>
                                    @else
                                        belum pernah dikirim
                                    @endif
                                </p>
                            @elseif ($link = $p->tautanTelegram())
                                <div class="flex min-w-0 items-center gap-1">
                                    <code class="min-w-0 truncate rounded-md bg-slate-100 px-2 py-0.5 text-[12px] text-slate-600">{{ $link }}</code>
                                    <button type="button" data-salin="{{ $link }}" class="inline-flex shrink-0 items-center gap-0.5 rounded-lg px-2 py-1 text-xs font-semibold text-ink-600 hover:bg-ink-50">
                                        <span class="material-symbols-outlined text-[16px]!">content_copy</span><span>Salin</span></button>
                                </div>
                            @else
                                <p class="text-[12px] text-danger-600">Isi TELEGRAM_BOT_USERNAME di .env untuk membuat tautan.</p>
                            @endif
                        </div>

                        <div class="flex shrink-0 items-center gap-1 sm:justify-end">
                            <form action="{{ route('notifikasi.tes', $p) }}" method="POST">@csrf
                                <button class="inline-flex items-center gap-1 rounded-lg border border-admin-border px-2.5 py-1.5 text-xs font-semibold text-ink-600 hover:bg-ink-50" title="Kirim pesan tes">
                                    <span class="material-symbols-outlined text-[16px]!">send</span>Tes</button>
                            </form>
                            <a href="{{ route('notifikasi.index', ['ubah' => $p->id]) }}" class="grid size-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-ink-600" title="Ubah">
                                <span class="material-symbols-outlined text-[18px]!">edit</span></a>
                            <form action="{{ route('notifikasi.destroy', $p) }}" method="POST">@csrf @method('DELETE')
                                <button type="submit" data-konfirmasi="Penerima {{ $p->nama }} tidak akan menerima pengingat lagi." data-konfirmasi-judul="Hapus penerima?" data-konfirmasi-jenis="bahaya" class="grid size-8 place-items-center rounded-lg text-slate-500 hover:bg-danger-50 hover:text-danger-600" title="Hapus">
                                    <span class="material-symbols-outlined text-[18px]!">delete</span></button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="px-6 py-8 text-center text-[13px] text-slate-500">Belum ada penerima. Tambahkan lewat form di atas.</li>
                @endforelse
            </ul>
        </section>
            </div>

            <!-- Pratinjau ulang tahun 7 hari ke depan: kolom kanan, menempel & bisa di-scroll sendiri -->
            <aside class="f-kartu-sm gap-0! p-0! overflow-hidden lg:sticky lg:top-24 lg:col-span-5">
                <div class="flex items-center justify-between border-b border-admin-border px-5 py-4">
                    <div>
                        <span class="f-eyebrow text-ink-500!">Ulang Tahun 7 Hari ke Depan</span>
                        <p class="mt-0.5 text-[12px] text-slate-500">{{ collect($mendatang)->sum(fn ($x) => count($x[1])) }} anggota aktif</p>
                    </div>
                    <span class="grid size-9 place-items-center rounded-xl bg-bronze-50 text-bronze-500"><span class="material-symbols-outlined text-[20px]!">cake</span></span>
                </div>
                <div class="flex max-h-[calc(100vh-14rem)] flex-col overflow-y-auto">
                    @forelse ($mendatang as [$tgl, $daftar])
                        @php $selisih = (int) now('Asia/Makassar')->startOfDay()->diffInDays($tgl); @endphp
                        <div class="border-b border-admin-border/70 px-5 py-3 last:border-b-0">
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-admin-heading">{{ $tgl->locale('id')->isoFormat('dddd, D MMM') }}</p>
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $selisih === 0 ? 'bg-bronze-50 text-bronze-600' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $selisih === 0 ? 'Hari ini' : ($selisih === 1 ? 'Besok' : $selisih . ' hari lagi') }}</span>
                            </div>
                            <ul class="flex flex-col gap-1 text-[13px]">
                                @foreach ($daftar as $a)
                                    <li class="flex items-center justify-between gap-2">
                                        <span class="truncate text-admin-heading">{{ $a->nama }}</span>
                                        <span class="shrink-0 text-[12px] text-slate-400">{{ $a->wilayah }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-[13px] text-slate-500">Tidak ada anggota aktif yang berulang tahun dalam 7 hari ke depan.</p>
                    @endforelse
                </div>
            </aside>
        </div>
    </div>
@endsection

@push('addon-script')
    <script>
        // Tampilkan isian sesuai saluran; isian saluran lain dinonaktifkan supaya tidak ikut terkirim.
        document.querySelectorAll('[data-saluran]').forEach((r) => r.addEventListener('change', () => {
            document.querySelectorAll('[data-bantuan]').forEach((el) => {
                el.hidden = el.dataset.bantuan !== r.value;
                el.querySelectorAll('input').forEach((i) => (i.disabled = el.hidden));
            });
            document.querySelector('[data-tujuan-wa]')?.toggleAttribute('required', r.value === 'whatsapp');
        }));

        // Salin tautan sambung Telegram.
        document.querySelectorAll('[data-salin]').forEach((b) => b.addEventListener('click', async () => {
            await navigator.clipboard.writeText(b.dataset.salin);
            b.lastElementChild.textContent = 'Tersalin';
            setTimeout(() => (b.lastElementChild.textContent = 'Salin'), 1500);
        }));
    </script>
@endpush
