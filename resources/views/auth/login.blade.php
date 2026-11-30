@extends('layouts.loginapp')

@section('title', 'Masuk ke SATKAS — PPGT Jemaat Satria Kasih')

@section('content')
    <div class="flex min-h-screen flex-col justify-between bg-pub-bg font-beranda text-pub-ink antialiased">

        <header class="mx-auto flex w-full max-w-7xl items-center justify-between px-6 py-6">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-pub-muted transition-colors duration-150 hover:text-pub">
                <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_back</span>
                Kembali ke Beranda
            </a>
            <span class="font-angka text-xs font-medium text-pub-muted">PPGT Satria Kasih</span>
        </header>

        <main class="flex flex-col items-center justify-center gap-6 px-6 py-8">
            <div class="flex max-w-md flex-col items-center gap-2 text-center">
                <img src="{{ \App\Models\SiteImage::url('logo') }}" alt="" class="size-12 rounded-xl object-cover shadow-sm">
                <h1 class="font-display text-2xl leading-[30px] font-bold tracking-[-0.2px] lg:text-[32px] lg:leading-[38px]">Masuk ke SATKAS</h1>
                <p class="text-sm text-pretty text-pub-muted">Portal resmi administrasi dan keanggotaan PPGT Jemaat Satria Kasih.</p>
            </div>

            <form method="POST" action="{{ route('login') }}" class="pub-kartu flex w-full max-w-md flex-col gap-4 p-6 lg:p-8">
                @csrf

                @error('email')
                    <p role="alert" class="rounded-xl bg-danger-50 px-4 py-2.5 text-sm text-danger-600">{{ $message }}</p>
                @enderror

                <label class="pub-label">
                    <span>Alamat Email</span>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus
                        placeholder="nama@ppgtsatriakasih.org" @error('email') aria-invalid="true" @enderror
                        class="pub-input @error('email') border-danger-500 @enderror">
                </label>

                <div class="flex flex-col gap-1">
                    <div class="flex items-center justify-between">
                        <label for="password" class="text-[13px] font-medium">Kata Sandi</label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-pub hover:underline">Lupa kata sandi?</a>
                        @endif
                    </div>
                    <div class="relative flex items-center">
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                            placeholder="Masukkan kata sandi" @error('password') aria-invalid="true" @enderror
                            class="pub-input pr-10 @error('password') border-danger-500 @enderror">
                        <button type="button" data-toggle-password aria-label="Tampilkan kata sandi"
                            class="absolute right-3 text-[#747683] hover:text-pub-ink">
                            <span class="material-symbols-outlined text-[20px]!" aria-hidden="true">visibility</span>
                        </button>
                    </div>
                    @error('password')
                        <p role="alert" class="text-xs text-danger-500">{{ $message }}</p>
                    @enderror
                </div>

                <label class="inline-flex cursor-pointer items-center gap-1.5 text-[13px] text-pub-muted">
                    <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }} class="size-4 accent-pub">
                    Ingat saya
                </label>

                <button type="submit" class="pub-tombol w-full">Masuk ke Akun</button>
            </form>

            <p class="text-center text-[13px] text-pub-muted">
                Belum memiliki akses?
                @php($wa = \App\Models\KontakSitus::berlaku(\App\Models\Periode::berjalan())->kontak[0]['wa'] ?? null)
                <a href="{{ $wa ? 'https://wa.me/' . \App\Models\KontakSitus::nomorWa($wa) : route('home') }}" target="_blank" rel="noopener" class="font-medium text-pub hover:underline">Hubungi Pengurus</a>
            </p>
        </main>

        <footer class="px-6 py-6 text-center text-[13px] text-pub-muted">
            © {{ date('Y') }} PPGT Jemaat Satria Kasih • Sistem Administrasi Jemaat
        </footer>
    </div>
@endsection

@push('addon-script')
    <script>
        document.querySelector('[data-toggle-password]')?.addEventListener('click', (e) => {
            const btn = e.currentTarget;
            const input = document.getElementById('password');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.querySelector('span').textContent = show ? 'visibility_off' : 'visibility';
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    </script>
@endpush
