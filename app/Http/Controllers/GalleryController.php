<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function galeri(Request $request)
    {
        $request->validate([
            'lokasi' => 'nullable|string|max:255',
        ]);

        $locations = Gallery::query()
            ->select('location')
            ->distinct()
            ->orderBy('location')
            ->pluck('location');

        $galeri = Gallery::query()
            ->when($request->filled('lokasi'), fn($q) => $q->where('location', $request->lokasi))
            ->latest()
            ->get();

        return view('galeri', compact('galeri', 'locations'));
    }
}
