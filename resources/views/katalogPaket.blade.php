@extends('layouts')

@section('title', 'Katalog Paket Wisata - Arfaka Tour & Travel')
@section('meta_description', 'Jelajahi seluruh paket wisata domestik dan mancanegara dari ARFAKA Tour Organizer. Filter berdasarkan destinasi, kategori, dan estimasi harga.')

@section('content')

    {{-- Header --}}
    <section class="py-20 md:py-36 relative overflow-hidden">
        <div class="absolute left-0 top-0 w-full h-screen -z-10">
            <img src="{{ asset('img/homepage.avif') }}" alt="Katalog Paket Wisata Arfaka Tour" class="w-full h-full object-cover">
            <div class="bg-linear-to-t from-gray-950 via-gray-950/80 to-gray-950/50 absolute inset-x-0 bottom-0 h-full"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 md:px-6 lg:px-12 relative z-10">
            <nav class="flex mt-8 text-sm md:text-lg font-medium" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="text-white hover:text-travel-tertiary">Beranda</a>
                <span class="mx-2 text-white">/</span>
                <span class="text-travel-tertiary">Katalog Paket Wisata</span>
            </nav>

            <h1 class="text-4xl md:text-6xl font-black text-white leading-tight mt-3">
                Katalog <span class="text-travel-primary">Paket Wisata</span>
            </h1>
            <p class="mt-4 text-gray-300 text-lg max-w-2xl">
                Temukan berbagai pilihan paket wisata domestik dan mancanegara, mulai dari open trip, private trip, family gathering, corporate outing, hingga study tour.
            </p>
        </div>
    </section>

    {{-- Filter & Search Bar --}}
    <section class="max-w-7xl mx-auto px-4 md:px-6 lg:px-12 -mt-10 relative z-20">
        <form action="{{ route('packages.index') }}" method="GET"
            class="bg-white rounded-3xl shadow-xl border border-gray-100 p-6 md:p-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                {{-- Keyword --}}
                <div class="lg:col-span-2">
                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Cari Paket / Destinasi</label>
                    <input type="search" name="cari" value="{{ request('cari') }}"
                        placeholder="Misal: Bali, Pangandaran, Outbound, Bromo..."
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:border-travel-primary focus:ring-2 focus:ring-travel-primary/20 outline-none text-sm">
                </div>

                {{-- Tipe --}}
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Wilayah</label>
                    <select name="tipe" onchange="this.form.submit()"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:border-travel-primary outline-none text-sm">
                        <option value="">Semua Wilayah</option>
                        <option value="domestik" {{ request('tipe') === 'domestik' ? 'selected' : '' }}>Domestik</option>
                        <option value="mancanegara" {{ request('tipe') === 'mancanegara' ? 'selected' : '' }}>Mancanegara</option>
                    </select>
                </div>

                {{-- Lokasi --}}
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Kota / Negara</label>
                    <select name="lokasi" onchange="this.form.submit()"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:border-travel-primary outline-none text-sm">
                        <option value="">Semua Lokasi</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc }}" {{ request('lokasi') === $loc ? 'selected' : '' }}>{{ $loc }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Urutkan --}}
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">Urutkan</label>
                    <select name="urut" onchange="this.form.submit()"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:border-travel-primary outline-none text-sm">
                        <option value="terbaru" {{ request('urut', 'terbaru') === 'terbaru' ? 'selected' : '' }}>Terbaru</option>
                        <option value="rekomendasi" {{ request('urut') === 'rekomendasi' ? 'selected' : '' }}>Rekomendasi</option>
                        <option value="termurah" {{ request('urut') === 'termurah' ? 'selected' : '' }}>Harga Terendah</option>
                        <option value="termahal" {{ request('urut') === 'termahal' ? 'selected' : '' }}>Harga Tertinggi</option>
                    </select>
                </div>
            </div>

            {{-- Filter Kategori (Pills) + Tombol Cari/Reset --}}
            <div class="mt-5 pt-5 border-t border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex flex-wrap gap-2 items-center">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-widest mr-1">Kategori:</span>
                    <label class="cursor-pointer">
                        <input type="radio" name="kategori" value="" class="hidden peer" onchange="this.form.submit()"
                            {{ request('kategori') == '' ? 'checked' : '' }}>
                        <span class="px-4 py-1.5 rounded-full border border-gray-200 bg-white text-gray-600 text-xs font-semibold transition peer-checked:bg-travel-primary peer-checked:text-white peer-checked:border-travel-primary block">
                            Semua
                        </span>
                    </label>
                    @foreach ($categories as $kategori)
                        <label class="cursor-pointer">
                            <input type="radio" name="kategori" value="{{ $kategori->slug }}" class="hidden peer" onchange="this.form.submit()"
                                {{ request('kategori') == $kategori->slug ? 'checked' : '' }}>
                            <span class="px-4 py-1.5 rounded-full border border-gray-200 bg-white text-gray-600 text-xs font-semibold transition peer-checked:bg-travel-primary peer-checked:text-white peer-checked:border-travel-primary block">
                                {{ $kategori->name }}
                            </span>
                        </label>
                    @endforeach
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    @if (request()->hasAny(['cari', 'tipe', 'kategori', 'lokasi', 'urut']))
                        <a href="{{ route('packages.index') }}"
                            class="px-4 py-2.5 rounded-full text-xs font-semibold text-gray-600 bg-gray-100 hover:bg-gray-200 transition">
                            Reset Filter
                        </a>
                    @endif
                    <button type="submit"
                        class="px-6 py-2.5 rounded-full text-xs font-bold text-white bg-travel-primary hover:bg-travel-primary-dark transition cursor-pointer">
                        Terapkan
                    </button>
                </div>
            </div>
        </form>
    </section>

    {{-- Grid Paket --}}
    <main class="max-w-7xl mx-auto px-4 md:px-6 lg:px-12 py-14">
        <div class="flex items-center justify-between mb-8">
            <p class="text-sm text-gray-500">
                Menampilkan <strong class="text-gray-900">{{ $packages->total() }}</strong> paket wisata tersedia
            </p>
            <a href="/custom-paket" class="text-sm font-semibold text-travel-primary hover:underline">
                Butuh Paket Custom? →
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @forelse ($packages as $paket)
                <x-tour-card :paket="$paket" />
            @empty
                <div class="col-span-full py-16 text-center bg-gray-50 rounded-3xl border border-gray-100">
                    <p class="text-gray-500 text-lg font-medium mb-4">Tidak ada paket yang cocok dengan filter Anda.</p>
                    <a href="{{ route('packages.index') }}"
                        class="inline-flex items-center px-6 py-3 rounded-full bg-travel-primary text-white text-sm font-semibold hover:bg-travel-primary-dark transition">
                        Lihat Semua Paket
                    </a>
                </div>
            @endforelse
        </div>

        <div class="mt-12">
            {{ $packages->links() }}
        </div>
    </main>

@endsection
