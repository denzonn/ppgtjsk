<?php

namespace App\Http\Controllers\Api;

use App\Casts\PublicUrl;

use App\Http\Controllers\Controller;
use App\Models\GalleryKegiatan;
use App\Models\Kegiatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryController extends BaseController
{
    public function index()
    {
        $gallery = GalleryKegiatan::all();

        return $this->sendResponse($gallery, 'Success get all gallery');
    }

    public function create()
    {
        $kegiatan =  Kegiatan::all();

        return $this->sendResponse($kegiatan, 'Success get all kegiatan');
    }

    public function store(Request $request)
    {
        $data = $request->all();
        $request->validate(['kegiatan_id' => 'required|integer']);

        $kegiatan = Kegiatan::pastikanAda($data['kegiatan_id'] ?? null, 'kegiatan_id', 'Kegiatan tidak ditemukan di periode ini.');
        $name = $kegiatan->name;
        $this->validate($request, [
            'photo' => 'required|array',
            'photo.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:3072'
        ]);

        if ($request->hasFile('photo')) {
            $images = $request->file('photo');

            foreach ($images as $image) {
                $file_name = "kegiatan-" . \Str::limit(\Str::slug($name), 80, '') . "-" . uniqid() . "." . $image->extension();

                $path = $image->storeAs('photo', $file_name, 'public');

                $data['photo'] = GalleryKegiatan::create([
                    'kegiatan_id' => $data['kegiatan_id'],
                    'photo' => $path
                ]);
            }
        }

        return $this->sendResponse($data, 'Success create gallery');
    }

    public function destroy($id)
    {
        // Delete photo
        $gallery = GalleryKegiatan::findOrFail($id);
        Storage::disk('public')->delete(PublicUrl::toPath($gallery->getRawOriginal('photo')));
        $gallery->delete();

        return $this->sendResponse($gallery, 'Success delete gallery');
    }
}
