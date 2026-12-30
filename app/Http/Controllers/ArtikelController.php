<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use Illuminate\Http\Request;

class ArtikelController extends Controller
{
    public function index(Request $request)
    {
        $tag = is_string($request->query('tag')) ? $request->query('tag') : null; // ?tag[]=... diabaikan

        // tags disimpan sebagai JSON (["Pelayanan","Pemuda"]); cocokkan elemen persisnya.
        $artikel = Artikel::when($tag, fn ($q) => $q->whereJsonContains('tags', $tag))
            ->orderByDesc('tanggal')->orderByDesc('id')->get();

        $allTags = Artikel::pluck('tags')->map(fn ($tags) => json_decode($tags))->flatten()->filter()->unique()->sort()->values();

        return view('pages.artikel', [
            'artikel' => $artikel,
            'tag' => $tag,
            'popularArtikel' => Artikel::orderBy('view_count', 'desc')->take(5)->get(),
            'randomTags' => $allTags,
        ]);
    }

    public function detail($slug)
    {
        $artikel = Artikel::where('slug', $slug)->latest('id')->firstOrFail(); // judul kembar: yang terbaru

        // Lewat query dasar: tanpa event model, supaya kunjungan tidak memenuhi log aktivitas & updated_at tidak berubah.
        Artikel::whereKey($artikel->id)->toBase()->increment('view_count');

        $relatedPosts = Artikel::inRandomOrder()
            ->whereNotIn('id', [$artikel->id])
            ->take(3)
            ->get();

        $popularArtikel = Artikel::orderBy('view_count', 'desc')->take(6)->get();

        $allTags = Artikel::pluck('tags')->map(function ($tags) {
            return json_decode($tags);
        })->flatten()->unique()->values();

        $randomTags = $allTags->random(min(8, $allTags->count()));

        return view('pages.artikel_detail', compact('artikel', 'relatedPosts', 'popularArtikel', 'randomTags'));
    }
}
