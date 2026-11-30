{{-- Panel persiapan periode (Kelompok → Bidang → Jabatan), tampil di atas halaman admin selama belum lengkap. --}}
@php
    $tampil = \App\Http\Middleware\PersiapanPeriode::berlaku(Auth::user()) && \App\Http\Middleware\PersiapanPeriode::berikutnya();
@endphp
@if ($tampil)
    @php
        $status = \App\Http\Middleware\PersiapanPeriode::status();
        $berikut = \App\Http\Middleware\PersiapanPeriode::berikutnya();
        $selesai = count(array_filter($status));
        $ikon = ['kelompok' => 'diversity_3', 'bidang' => 'account_tree', 'jabatan' => 'badge'];
    @endphp
    <section class="mb-6 rounded-2xl border border-bronze-200 bg-bronze-50/70 p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="flex items-center gap-1.5 text-sm font-semibold text-bronze-700">
                    <span class="material-symbols-outlined text-[20px]!">checklist</span>
                    Persiapan periode {{ Auth::user()->periode?->label() }}: {{ $selesai }}/3 selesai
                </p>
                <p class="mt-0.5 text-[13px] text-bronze-700/80">Isi berurutan dulu. Menu lain terbuka setelah ketiga langkah ini lengkap.</p>
            </div>
        </div>
        <ol class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
            @foreach (\App\Http\Middleware\PersiapanPeriode::LANGKAH as $kunci => [, $label])
                @php
                    $ok = $status[$kunci];
                    $aktif = $kunci === $berikut;
                    $terkunci = ! $ok && ! $aktif;
                @endphp
                <li>
                    <a @unless ($terkunci) href="{{ route($kunci . '.index') }}" @endunless
                        class="flex items-center gap-3 rounded-xl border bg-white px-4 py-3 text-sm transition-colors
                            {{ $ok ? 'border-success-200' : ($aktif ? 'border-bronze-400 ring-2 ring-bronze-200 hover:bg-bronze-50' : 'cursor-not-allowed border-admin-border opacity-60') }}">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $ok ? 'bg-success-50 text-success-600' : ($aktif ? 'bg-bronze-100 text-bronze-600' : 'bg-slate-100 text-slate-400') }}">
                            <span class="material-symbols-outlined text-[18px]!">{{ $ok ? 'check' : ($terkunci ? 'lock' : $ikon[$kunci]) }}</span>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs text-slate-500">Langkah {{ $loop->iteration }}</span>
                            <span class="block font-semibold text-admin-heading">{{ $label }}</span>
                        </span>
                        <span class="ml-auto text-xs font-semibold {{ $ok ? 'text-success-600' : ($aktif ? 'text-bronze-600' : 'text-slate-400') }}">
                            {{ $ok ? 'Selesai' : ($aktif ? 'Isi sekarang →' : 'Terkunci') }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ol>
    </section>
@endif
