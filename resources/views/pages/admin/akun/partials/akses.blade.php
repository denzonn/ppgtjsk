{{--
    Pemilih menu yang boleh diakses. Parameter: $dipilih (array|null = semua), $bolehDiberi (modul milik pembuat akun).
    Checkbox asli disembunyikan (sr-only, tetap bisa difokus & dikirim); kotak centang di sampingnya digambar lewat peer-*.
--}}
@php
    $dipilih = old('akses', $dipilih ?? \App\Support\Menu::semua());
    $kotak = 'grid size-5 shrink-0 place-items-center rounded-md border-2 border-slate-300 bg-white text-white transition-colors
        peer-checked:border-ink-500 peer-checked:bg-ink-500 peer-indeterminate:border-ink-500 peer-indeterminate:bg-ink-500
        peer-focus-visible:ring-2 peer-focus-visible:ring-ink-200 peer-disabled:opacity-40';
    $centang = '[.peer:checked~*_&]:block hidden text-[16px]! leading-none';
    $strip = '[.peer:indeterminate~*_&]:block hidden text-[16px]! leading-none';
@endphp
<div data-akses class="flex flex-col gap-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-base font-semibold text-admin-heading">Menu yang Boleh Diakses</p>
            <p class="mt-0.5 text-[13px] text-slate-500">Dashboard selalu bisa dibuka. Menu yang tidak dicentang disembunyikan dan tidak bisa dibuka.</p>
        </div>
        <div class="flex items-center gap-2 text-xs font-semibold">
            <span class="inline-flex items-center gap-1 rounded-full bg-ink-50 px-3 py-1.5 text-ink-700">
                <span class="material-symbols-outlined text-[16px]!" aria-hidden="true">checklist</span>
                <span data-akses-jumlah class="tabular-nums"></span> menu dipilih
            </span>
            <div class="inline-flex rounded-full border border-admin-border bg-white p-0.5">
                <button type="button" data-akses-semua="1" class="rounded-full px-3 py-1 text-slate-600 transition-colors hover:bg-ink-500 hover:text-white">Pilih semua</button>
                <button type="button" data-akses-semua="0" class="rounded-full px-3 py-1 text-slate-600 transition-colors hover:bg-danger-50 hover:text-danger-700">Kosongkan</button>
            </div>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach (\App\Support\Menu::MODUL as $grup => $isi)
            <fieldset class="flex flex-col overflow-hidden rounded-2xl border border-admin-border bg-slate-50/60" data-akses-grup>
                <legend class="sr-only">{{ $grup }}</legend>
                <label class="flex cursor-pointer items-center justify-between gap-2 border-b border-admin-border bg-white px-4 py-3">
                    <span class="flex items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-admin-heading">{{ $grup }}</span>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-medium text-slate-500" data-akses-grup-jumlah></span>
                    </span>
                    <span class="flex items-center gap-2 text-[11px] font-semibold text-slate-500">
                        Semua
                        <input type="checkbox" data-akses-grup-semua class="peer sr-only">
                        <span class="{{ $kotak }}" aria-hidden="true">
                            <span class="material-symbols-outlined {{ $centang }}">check</span>
                            <span class="material-symbols-outlined {{ $strip }}">remove</span>
                        </span>
                    </span>
                </label>

                <div class="flex flex-col gap-1.5 p-2">
                    @foreach ($isi as $kunci => [$label, $ikon])
                        @php $boleh = in_array($kunci, $bolehDiberi, true); @endphp
                        <label @unless ($boleh) title="Anda sendiri tidak punya akses ke menu ini" @endunless
                            class="group/item flex items-center gap-3 rounded-xl border px-3 py-2 transition-colors
                                {{ $boleh ? 'cursor-pointer border-transparent hover:border-admin-border hover:bg-white has-checked:border-ink-200 has-checked:bg-white has-checked:shadow-[0_1px_2px_rgba(15,23,42,0.06)]' : 'cursor-not-allowed border-transparent opacity-50' }}">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-500 transition-colors group-has-checked/item:bg-ink-50 group-has-checked/item:text-ink-600">
                                <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">{{ $ikon }}</span>
                            </span>
                            <span class="min-w-0 flex-1 truncate text-sm font-medium text-admin-heading">{{ $label }}</span>
                            @if ($boleh)
                                <input type="checkbox" name="akses[]" value="{{ $kunci }}" @checked(in_array($kunci, $dipilih, true)) class="peer sr-only">
                                <span class="{{ $kotak }}" aria-hidden="true">
                                    <span class="material-symbols-outlined {{ $centang }}">check</span>
                                </span>
                            @else
                                <input type="checkbox" name="akses[]" value="{{ $kunci }}" disabled class="sr-only">
                                <span class="material-symbols-outlined text-[18px]! text-slate-400" aria-hidden="true">lock</span>
                            @endif
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
    </div>

    @php
        $bolehMobile = auth()->user()->modulMobile();
        $mobile = old('akses') || old('akses_mobile') ? old('akses_mobile', []) : (isset($akun) ? $akun->modulMobile() : \App\Support\Menu::MOBILE);
    @endphp
    <fieldset class="rounded-2xl border border-admin-border bg-slate-50/60 p-4">
        <legend class="sr-only">Akses aplikasi mobile</legend>
        <p class="flex items-center gap-2 text-sm font-semibold text-admin-heading">
            <span class="material-symbols-outlined text-[18px]! text-ink-600" aria-hidden="true">smartphone</span>Akses di Aplikasi Mobile</p>
        <p class="mt-0.5 text-[13px] text-slate-500">Menu yang muncul di aplikasi HP, terpisah dari akses web di atas. Kosongkan semua kalau akun ini tidak memakai aplikasi mobile.</p>
        <div class="mt-3 grid gap-2 sm:grid-cols-3">
            @foreach (\App\Support\Menu::MOBILE as $kunci)
                @php [$label, $ikon] = \App\Support\Menu::info($kunci); $boleh = in_array($kunci, $bolehMobile, true); @endphp
                <label @unless ($boleh) title="Anda sendiri tidak punya akses ke menu ini" @endunless
                    class="flex items-center gap-2.5 rounded-xl border border-admin-border bg-white px-3 py-2.5 {{ $boleh ? 'cursor-pointer has-checked:border-ink-200 has-checked:bg-ink-50' : 'cursor-not-allowed opacity-50' }}">
                    <span class="material-symbols-outlined text-[18px]! text-slate-500" aria-hidden="true">{{ $ikon }}</span>
                    <span class="min-w-0 flex-1 text-sm font-medium text-admin-heading">{{ $label }}</span>
                    <input type="checkbox" name="akses_mobile[]" value="{{ $kunci }}" @checked(in_array($kunci, $mobile, true)) @disabled(! $boleh) class="peer sr-only">
                    <span class="{{ $kotak }}" aria-hidden="true"><span class="material-symbols-outlined {{ $centang }}">check</span></span>
                </label>
            @endforeach
        </div>
    </fieldset>
</div>

@push('addon-script')
    <script>
        (() => {
            const root = document.querySelector('[data-akses]');
            const kotak = () => [...root.querySelectorAll('input[name="akses[]"]:not(:disabled)')];
            const perbarui = () => {
                root.querySelectorAll('[data-akses-grup]').forEach((g) => {
                    const isi = [...g.querySelectorAll('input[name="akses[]"]:not(:disabled)')];
                    const semua = g.querySelector('[data-akses-grup-semua]');
                    const jumlah = isi.filter((k) => k.checked).length;
                    semua.checked = isi.length > 0 && jumlah === isi.length;
                    semua.indeterminate = !semua.checked && jumlah > 0;
                    semua.disabled = isi.length === 0;
                    g.querySelector('[data-akses-grup-jumlah]').textContent = `${jumlah}/${isi.length}`;
                });
                root.querySelector('[data-akses-jumlah]').textContent = kotak().filter((k) => k.checked).length;
            };
            root.addEventListener('change', (e) => {
                if (e.target.matches('[data-akses-grup-semua]')) {
                    e.target.closest('[data-akses-grup]').querySelectorAll('input[name="akses[]"]:not(:disabled)').forEach((k) => (k.checked = e.target.checked));
                }
                perbarui();
            });
            root.querySelectorAll('[data-akses-semua]').forEach((b) => b.addEventListener('click', () => {
                kotak().forEach((k) => (k.checked = b.dataset.aksesSemua === '1'));
                perbarui();
            }));
            perbarui();
        })();
    </script>
@endpush
