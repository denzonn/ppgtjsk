{{-- Sidebar artikel (Artikel Populer + Topik), dipakai di halaman daftar & detail artikel --}}
@php $kartu = 'flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-[0_1px_3px_rgba(16,24,40,0.06)]'; @endphp
{{-- data-ikut-scroll: sidebar meluncur pelan mengikuti scroll (resources/js/app.js) --}}
<aside data-ikut-scroll
    class="flex min-w-0 flex-col gap-6 self-start font-beranda text-pub-ink transition-transform duration-700 ease-[cubic-bezier(0.2,0,0,1)] will-change-transform motion-reduce:transition-none">
    <div class="{{ $kartu }}">
        <h2 class="font-display text-xl font-semibold">Artikel Populer</h2>
        <ol class="flex flex-col divide-y divide-pub-line/40">
            @forelse ($popularArtikel as $item)
                <li class="py-2.5">
                    <a href="{{ route('artikel-detail', $item->slug) }}" class="block text-base font-semibold hover:text-pub">{{ $item->judul }}</a>
                </li>
            @empty
                <li class="py-2.5 text-sm text-pub-muted">Belum ada artikel.</li>
            @endforelse
        </ol>
    </div>

    @if ($randomTags->isNotEmpty())
        <div class="{{ $kartu }}">
            <h2 class="font-display text-xl font-semibold">Topik</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($randomTags as $item)
                    <a href="{{ route('artikel', ['tag' => $item]) }}"
                        class="rounded-full px-3 py-1.5 text-xs font-semibold tracking-[0.3px] transition-colors duration-150 hover:bg-pub hover:text-white {{ ($tag ?? null) === $item ? 'bg-pub text-white' : ($loop->first ? 'bg-pub-soft text-pub-on-soft' : 'bg-[#eeedf5] text-pub-ink') }}">{{ $item }}</a>
                @endforeach
            </div>
        </div>
    @endif
</aside>
