<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CompanyProfile;
use App\Models\TravelPackage;
use Illuminate\Http\Request;

class TravelPackageController extends Controller
{

    // Halaman pilih lokasi — setelah pilih tipe
    public function byTipe(string $tipe)
    {
        // ambil lokasi beserta gambarnya
        $lokasi = TravelPackage::where('type', $tipe)
            // Ambil lokasi, dan pilih satu gambar saja (MIN/MAX) sebagai perwakilan
            ->selectRaw('location, MIN(image) as image')
            ->groupBy('location')          // Hanya group by lokasi agar 100% unik
            ->orderBy('location', 'asc')
            ->get();

        return view('pilihKotaNegara', compact('tipe', 'lokasi'));
    }


    // Halaman listing paket — setelah pilih lokasi & fitur search di destinasi
    public function byLokasi(Request $request, string $tipe, string $lokasi)
    {
        // Validasi dasar untuk mencegah input aneh atau payload terlalu besar
        $request->validate([
            'cari' => 'nullable|string|max:255',
            'kategori' => 'nullable|string|max:255',
        ]);

        $query = TravelPackage::where('type', $tipe)->where('location', $lokasi);

        if ($request->hasAny(['cari', 'kategori'])) {
            if ($request->filled('cari')) {
                $keyword = trim($request->cari);
                $query->where('name', 'like', '%' . $keyword . '%');
            }
            if ($request->filled('kategori')) {
                $kategoriSlug = trim($request->kategori);
                // ✅ ganti whereJsonContains -> whereHas relasi categories
                $query->whereHas('categories', function ($q) use ($kategoriSlug) {
                    $q->where('slug', $kategoriSlug); // sesuaikan 'slug' atau 'name' dengan value yang dikirim form
                });
            }
        }

        $packages = $query->with('categories')
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $notFound = $packages->isEmpty() && ($request->filled('cari') || $request->filled('kategori'));

        // AMBIL SEMUA DATA KATEGORI DARI DATABASE
        $categories = Category::all();

        return view('destinasi', compact('tipe', 'lokasi', 'packages', 'notFound', 'categories'));
    }


    // Tampikan Semua Paket (Katalog Global + Filter & Sort)
    public function index(Request $request)
    {
        $request->validate([
            'cari' => 'nullable|string|max:255',
            'tipe' => 'nullable|in:domestik,mancanegara',
            'kategori' => 'nullable|string|max:255',
            'lokasi' => 'nullable|string|max:255',
            'urut' => 'nullable|in:terbaru,rekomendasi,termurah,termahal',
        ]);

        $query = TravelPackage::query()
            ->when($request->filled('cari'), function ($q) use ($request) {
                $keyword = trim($request->cari);
                $q->where(function ($sub) use ($keyword) {
                    $sub->where('name', 'like', '%' . $keyword . '%')
                        ->orWhere('location', 'like', '%' . $keyword . '%')
                        ->orWhere('description', 'like', '%' . $keyword . '%');
                });
            })
            ->when($request->filled('tipe'), fn($q) => $q->where('type', $request->tipe))
            ->when($request->filled('lokasi'), fn($q) => $q->where('location', $request->lokasi))
            ->when($request->filled('kategori'), fn($q) => $q->whereHas(
                'categories',
                fn($q2) => $q2->where('slug', $request->kategori)
            ))
            ->with('categories');

        match ($request->urut) {
            'rekomendasi' => $query->orderByDesc('is_recommended')->latest(),
            'termurah'    => $query->orderBy('price', 'asc'),
            'termahal'    => $query->orderBy('price', 'desc'),
            default       => $query->latest(),
        };

        $packages = $query->paginate(9)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $locations = TravelPackage::query()
            ->when($request->filled('tipe'), fn($q) => $q->where('type', $request->tipe))
            ->select('location')
            ->distinct()
            ->orderBy('location')
            ->pluck('location');

        return view('katalogPaket', compact('packages', 'categories', 'locations'));
    }

    // Halaman detail paket
    public function show(string $slug)
    {
        $package = TravelPackage::with([
            'details',
            'categories',
            'galleries',
            'itineraries',
            'inclusions',
            'exclusions',
            'notes',
        ])
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedPackages = TravelPackage::where('id', '!=', $package->id)
            ->where('type', $package->type)
            ->with('categories')
            ->inRandomOrder()
            ->take(3)
            ->get();

        // ambil no wa
        $no_wa = CompanyProfile::value('phone');

        return view('detailPaket', compact('package', 'relatedPackages', 'no_wa'));
    }
}
