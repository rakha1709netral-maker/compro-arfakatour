<?php

use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\TravelPackageController;
use Illuminate\Support\Facades\Route;

// Halaman utama
Route::get('/', [HomeController::class, 'index'])->name('home');

// Halaman detail paket (ditaruh di atas agar tidak terjadi route shadowing)
Route::get('/paket-wisata/detail/{slug}', [TravelPackageController::class, 'show'])
    ->name('packages.detailPaket');

// Katalog semua paket dengan filter & pencarian global
Route::get('/katalog-paket', [TravelPackageController::class, 'index'])
    ->name('packages.index');

// Halaman pilih tipe (domestik / mancanegara)
Route::get('/paket-wisata', [HomeController::class, 'showLocations'])
    ->name('packages.tipe');

// Halaman pilih lokasi
Route::get('/paket-wisata/{tipe}', [TravelPackageController::class, 'byTipe'])
    ->name('packages.by-tipe')
    ->where('tipe', 'domestik|mancanegara');

// Halaman listing per lokasi
Route::get('/paket-wisata/{tipe}/{lokasi}', [TravelPackageController::class, 'byLokasi'])
    ->name('packages.lokasiPaket');

Route::view('/custom-paket', 'customPaket')->name('packages.custom');
Route::get('/tentang-arfaka', [HomeController::class, 'about'])->name('about');
Route::get('/about', [HomeController::class, 'about']);

// Halaman galeri
Route::get('/galeri', [GalleryController::class, 'galeri'])->name('gallery');
