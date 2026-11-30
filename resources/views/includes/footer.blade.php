@php
    $h3 = 'font-display text-lg font-semibold text-white';
    $linkTerkait = App\Models\LinkTerkait::all();
    // Isian periode berjalan, atau terusan dari periode sebelumnya (diatur di admin > Beranda > Alamat & Kontak).
    $kontak = App\Models\KontakSitus::berlaku(App\Models\Periode::berjalan());
@endphp
<footer class="{{ request()->is('/') ? '' : 'mt-16' }} bg-pub font-beranda text-white">
    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-6 py-12 md:grid-cols-12">
        <div class="flex min-w-0 flex-col gap-2 md:col-span-5">
            <div class="flex items-center gap-1">
                <span class="material-symbols-outlined text-[20px]!" aria-hidden="true">location_on</span>
                <h3 class="{{ $h3 }}">Sekretariat PPGT Satria Kasih</h3>
            </div>
            <p class="max-w-prose text-[13px] leading-5 text-pretty text-white/80">
                {{ $kontak->alamat }}{{ $kontak->petunjuk ? ' (' . $kontak->petunjuk . ')' : '' }}
            </p>
            @if ($kontak->maps_url)
                <a href="{{ $kontak->maps_url }}" target="_blank" rel="noopener" class="text-[13px] font-semibold text-white hover:underline">Buka di Google Maps</a>
            @endif
        </div>

        <div class="flex min-w-0 flex-col gap-2 md:col-span-4">
            <h3 class="{{ $h3 }}">Hubungi Kami</h3>
            <div class="flex flex-col gap-1 text-[13px] text-white/85">
                @foreach ($kontak->kontak ?? [] as $k)
                    <p>{{ $k['jabatan'] ? $k['jabatan'] . ' (' . $k['nama'] . ')' : $k['nama'] }}@if ($k['wa']): <a href="https://wa.me/{{ \App\Models\KontakSitus::nomorWa($k['wa']) }}" target="_blank" rel="noopener"
                            class="font-angka tabular-nums hover:underline">{{ \App\Models\KontakSitus::nomorTampil($k['wa']) }}</a>@endif</p>
                @endforeach
                @if ($kontak->instagram || $kontak->youtube)
                    <p class="flex items-center gap-4 pt-1 text-lg">
                        @if ($kontak->instagram)
                            <a href="{{ $kontak->instagram }}" target="_blank" rel="noopener" aria-label="Instagram" class="hover:text-white"><i class="fa-brands fa-instagram"></i></a>
                        @endif
                        @if ($kontak->youtube)
                            <a href="{{ $kontak->youtube }}" target="_blank" rel="noopener" aria-label="YouTube" class="hover:text-white"><i class="fa-brands fa-youtube"></i></a>
                        @endif
                    </p>
                @endif
            </div>
        </div>

        <div class="flex min-w-0 flex-col gap-2 md:col-span-3">
            <h3 class="{{ $h3 }}">Tautan Terkait</h3>
            <ul class="flex flex-col gap-1 text-[13px] text-white/80">
                @forelse ($linkTerkait as $item)
                    <li><a href="{{ $item->link }}" target="_blank" rel="noopener" class="hover:text-white hover:underline">{{ $item->label }}</a></li>
                @empty
                    <li>Belum ada tautan.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="bg-black/10">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-6 py-4 text-[13px] text-white/70">
            <span>© {{ now()->year }} PPGT Jemaat Satria Kasih. Seluruh hak cipta dilindungi.</span>
            <span>Gereja Toraja Jemaat Satria Kasih</span>
        </div>
    </div>
</footer>
