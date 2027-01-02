{{-- 1. Panggil file layout utama --}}
@extends('layouts')

{{-- 2. Tentukan judul khusus untuk tab browser halaman ini --}}
@section('title', $package->name . ' - Arfaka Tour & Travel')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($package->description ?? $package->name . ' - ' . $package->location), 155))
@section('og_image', $package->image ? Storage::url($package->image) : asset('img/posterHome.webp'))

{{-- 3. Masukkan semua isi halaman ke dalam section 'content' --}}
@section('content')

    {{-- hero section --}}
    <div class="w-full h-[40vh] md:h-[50vh] relative">
        <img src="{{ Storage::url($package->image) }}" alt="{{ $package->name }}" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-linear-to-t from-gray-950 via-gray-950/40 to-transparent"></div>

        <div class="absolute bottom-0 left-0 w-full p-6 md:p-12 max-w-7xl mx-auto">
            <div class="flex items-center text-travel-tertiary mb-2 font-medium">
                <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                </svg>
                {{ $package->location }}
            </div>
            <h1 class="text-3xl md:text-5xl lg:text-6xl font-black text-white leading-tight mb-4">
                {{ $package->name }}
            </h1>
        </div>
    </div>

    <main class="max-w-7xl mx-auto px-4 md:px-6 lg:px-12 py-12 relative z-10">
        <div class="flex flex-col lg:flex-row gap-10">

            <div class="lg:w-2/3 space-y-12">
                {{-- Kategori & Deskripsi --}}
                <section>
                    @if ($package->categories->isNotEmpty())
                        <div class="flex flex-wrap gap-2 mb-4">
                            @foreach ($package->categories as $kategori)
                                <span
                                    class="bg-lime-50 border border-travel-secondary-dark text-travel-secondary-dark text-xs md:text-sm font-extrabold uppercase tracking-widest px-2.5 py-1 rounded-full">
                                    {{ $kategori->name }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                    <h2 class="text-2xl font-bold text-gray-900 mb-4">Tentang Perjalanan Ini</h2>
                    <p class="text-gray-600 leading-relaxed text-lg">{{ $package->description }}</p>
                </section>

                {{-- rencana perjalanan --}}
                @if ($package->itineraries->isNotEmpty())
                <section>
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Rencana Perjalanan</h2>
                    <div class="space-y-6">
                        @foreach ($package->itineraries as $jadwal)
                            <div class="group bg-white p-6 border border-gray-200 shadow-sm relative overflow-hidden">
                                <div
                                    class="absolute left-0 top-0 w-1.5 bg-lime-400 h-0 transition-all duration-300 ease-out group-hover:h-full">
                                </div>

                                <h3 class="font-bold text-lg text-gray-900 mb-4 ml-2">
                                    Hari ke {{ $jadwal->day_number }}
                                    @if ($jadwal->title)
                                        - {{ $jadwal->title }}
                                    @endif
                                </h3>

                                <ul class="space-y-3 ml-2">
                                    {{-- Memecah teks activity berdasarkan baris baru (enter) agar menjadi list --}}
                                    @php $kegiatans = explode("\n", $jadwal->activity); @endphp
                                    @foreach ($kegiatans as $kegiatan)
                                        @if (trim($kegiatan) !== '')
                                            <li class="flex items-start text-gray-600">
                                                <div class="mt-1.5 mr-3 w-1.5 h-1.5 rounded-full bg-gray-400 shrink-0">
                                                </div>
                                                {{ $kegiatan }}
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </section>
                @endif

                <section class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="bg-white rounded-2xl p-6 border border-green-100 shadow-sm">
                        <h3 class="font-bold text-lg text-gray-900 mb-4 flex items-center">
                            <svg class="w-6 h-6 text-green-500 mr-2" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            Termasuk
                        </h3>
                        <ul class="space-y-2">
                            @foreach ($package->inclusions as $item)
                                <li class="text-gray-600 text-sm flex items-start">
                                    <span class="text-green-500 mr-2">✓</span> {{ $item->content }}
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="bg-white rounded-2xl p-6 border border-red-100 shadow-sm">
                        <h3 class="font-bold text-lg text-gray-900 mb-4 flex items-center">
                            <svg class="w-6 h-6 text-red-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            Tidak Termasuk
                        </h3>
                        <ul class="space-y-2">
                            @foreach ($package->exclusions as $item)
                                <li class="text-gray-600 text-sm flex items-start">
                                    <span class="text-red-500 mr-2">✕</span> {{ $item->content }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>

                {{-- gallery preview --}}
                <section>
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Galeri Destinasi</h2>
                    @if ($package->galleries->isNotEmpty())
                        <div class="relative w-full rounded-3xl overflow-hidden shadow-lg group">

                            <div id="carousel-track"
                                class="flex transition-transform duration-500 ease-in-out h-64 md:h-96">
                                @foreach ($package->galleries as $img)
                                    <div class="min-w-full h-full">
                                        <img src="{{ Storage::url($img->image) }}" alt="Preview"
                                            class="w-full h-full object-cover">
                                    </div>
                                @endforeach
                            </div>

                            <button id="prevBtn"
                                class="absolute left-4 top-1/2 -translate-y-1/2 bg-white/30 hover:bg-white text-gray-900 p-3 rounded-full backdrop-blur-sm transition-all duration-300 opacity-0 group-hover:opacity-100 shadow-md cursor-pointer">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 19l-7-7 7-7"></path>
                                </svg>
                            </button>

                            <button id="nextBtn"
                                class="absolute right-4 top-1/2 -translate-y-1/2 bg-white/30 hover:bg-white text-gray-900 p-3 rounded-full backdrop-blur-sm transition-all duration-300 opacity-0 group-hover:opacity-100 shadow-md cursor-pointer">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7">
                                    </path>
                                </svg>
                            </button>

                            <div class="absolute bottom-4 left-1/2 -translate-x-1/2 flex space-x-2">
                                @foreach ($package->galleries as $index => $img)
                                    <button
                                        class="indicator-btn cursor-pointer h-2.5 rounded-full transition-all duration-300 {{ $index == 0 ? 'w-6 bg-lime-400' : 'w-2.5 bg-white/50' }}"
                                        data-index="{{ $index }}"></button>
                                @endforeach
                            </div>

                        </div>
                    @else
                        <p class="text-gray-500 italic">*Belum ada foto galeri untuk paket ini.</p>
                    @endif
                </section>

                {{-- catatan penting --}}
                <section class="bg-amber-50 rounded-2xl p-6 border border-amber-200">
                    <h3 class="font-bold text-lg text-amber-900 mb-3 flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Catatan Penting
                    </h3>
                    <ul class="list-disc list-inside space-y-1 text-sm text-amber-800">
                        @foreach ($package->notes as $note)
                            <li>{{ $note->content }}</li>
                        @endforeach
                    </ul>
                </section>

                {{-- Tampilan Tabel Excel --}}
                @php
                    $filteredDetails = $package->details->filter(fn($d) => !str_starts_with(strtolower(trim($d->participant_count)), 'contoh:'));
                @endphp
                @if ($filteredDetails->isNotEmpty())
                    @php
                        $labelMap = [
                            'sunset_trip' => 'Sunset Trip',
                            'medium_trip' => 'Medium Trip',
                            'long_trip'   => 'Long Trip',
                        ];
                        $grouped = $filteredDetails->groupBy('participant_count');

                        // ✅ Pakai urutan dari kolom urutan_trip, bukan dari pluck
                        $tipeTrips = collect($package->trip_sequence ?? [])
                            ->filter(fn($t) => $filteredDetails->pluck('trip_type')->contains($t))
                            ->values();

                        // Fallback jika urutan_trip kosong
                        if ($tipeTrips->isEmpty()) {
                            $tipeTrips = $filteredDetails->pluck('trip_type')->unique()->values();
                        }

                        $urutanPeserta = ['2 PAX', '3 PAX', '4 PAX', '5-9 PAX', '10 PAX'];
                        $sortedKeys = collect($urutanPeserta)
                            ->filter(fn($k) => $grouped->has($k))
                            ->merge($grouped->keys()->diff($urutanPeserta));
                    @endphp

                    <div class="mb-10 bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">

                        {{-- Header Card --}}
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center gap-3">
                            <span class="text-xl">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" class="lucide lucide-tickets-icon lucide-tickets">
                                    <path d="m3.173 8.18 11-5a2 2 0 0 1 2.647.993L18.56 8" />
                                    <path d="M6 10V8" />
                                    <path d="M6 14v1" />
                                    <path d="M6 19v2" />
                                    <rect x="2" y="8" width="20" height="13" rx="2" />
                                </svg>
                            </span>
                            <h3 class="font-bold text-gray-800 text-lg">Harga per Jumlah Peserta</h3>
                        </div>

                        {{-- Table Wrapper (Responsive X) --}}
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left text-gray-600">
                                <thead class="text-xs text-gray-500 uppercase bg-gray-50/50 border-b border-gray-200">
                                    <tr>
                                        <th scope="col" class="px-6 py-4 font-bold whitespace-nowrap">
                                            Jumlah Peserta
                                        </th>
                                        @foreach ($tipeTrips as $tipe)
                                            <th scope="col" class="px-6 py-4 font-bold text-center whitespace-nowrap">
                                                {{ $labelMap[$tipe] ?? ucwords(str_replace('_', ' ', $tipe)) }}
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($sortedKeys as $peserta)
                                        @php $baris = $grouped[$peserta]->keyBy('trip_type'); @endphp

                                        <tr class="hover:bg-gray-50/80 transition-colors duration-200">
                                            {{-- Kolom Jumlah Peserta --}}
                                            <td class="px-6 py-4 font-semibold text-gray-900 whitespace-nowrap">
                                                {{ $peserta }}
                                            </td>

                                            {{-- Kolom Harga --}}
                                            @foreach ($tipeTrips as $tipe)
                                                <td class="px-6 py-4">
                                                    @if (isset($baris[$tipe]))
                                                        {{-- Trik Sejajar: Gunakan flex dan lebar tetap (w-28) --}}
                                                        <div class="flex justify-between items-center w-28 mx-auto">
                                                            <span
                                                                class="text-gray-400 text-xs font-normal mt-0.5">Rp</span>
                                                            <span
                                                                class="font-serif text-base text-gray-900 font-medium tracking-wide">
                                                                {{ number_format($baris[$tipe]->price, 0, ',', '.') }}
                                                            </span>
                                                        </div>
                                                    @else
                                                        <div class="text-center text-gray-300 italic">—</div>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Footer Card --}}
                        <div class="px-6 py-3 bg-gray-50/50 border-t border-gray-100">
                            <p class="text-xs text-gray-500 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                Hubungi kami untuk informasi lebih lanjut.
                            </p>
                        </div>
                    </div>
                @endif

            </div>

            <div class="lg:w-1/3">
                @php
                    $waNumber = \App\Models\CompanyProfile::formatWhatsapp($no_wa ?? '');
                    $tierList = ($filteredDetails ?? collect())->map(function ($d) {
                        $raw = strtoupper(trim($d->participant_count));
                        $min = 1;
                        $max = 9999;
                        if (preg_match('/(\d+)\s*[-–]\s*(\d+)/', $raw, $m)) {
                            $min = (int) $m[1];
                            $max = (int) $m[2];
                        } elseif (preg_match('/(\d+)\s*\+/', $raw, $m)) {
                            $min = (int) $m[1];
                            $max = 9999;
                        } elseif (preg_match('/(\d+)/', $raw, $m)) {
                            $min = (int) $m[1];
                            $max = (int) $m[1];
                        }
                        return [
                            'label' => $d->participant_count,
                            'trip_type' => $d->trip_type,
                            'trip_label' => $d->trip_label,
                            'min' => $min,
                            'max' => $max,
                            'price' => (int) $d->price,
                        ];
                    })->values();
                    $availableTripTypes = $tierList->pluck('trip_label', 'trip_type')->unique()->toArray();
                @endphp
                <div class="bg-white rounded-3xl p-6 md:p-8 border border-gray-200 shadow-xl sticky top-28"
                    x-data="{
                        pax: {{ $tierList->isNotEmpty() ? max(2, (int) $tierList->min('min')) : 2 }},
                        tanggal: '',
                        selectedTripType: @js(array_key_first($availableTripTypes) ?? ''),
                        basePrice: {{ (int) $package->price }},
                        tiers: @js($tierList),
                        packageName: @js($package->name),
                        duration: @js($package->duration),
                        waNumber: @js($waNumber),
                        formatRupiah(n) {
                            return new Intl.NumberFormat('id-ID').format(n);
                        },
                        activeTier() {
                            const pool = this.selectedTripType
                                ? this.tiers.filter(t => t.trip_type === this.selectedTripType)
                                : this.tiers;
                            if (!pool.length) return null;
                            const exact = pool.find(t => this.pax >= t.min && this.pax <= t.max);
                            if (exact) return exact;
                            const sorted = [...pool].sort((a, b) => a.min - b.min);
                            if (this.pax < sorted[0].min) return sorted[0];
                            return sorted[sorted.length - 1];
                        },
                        unitPrice() {
                            const t = this.activeTier();
                            return t ? t.price : this.basePrice;
                        },
                        whatsappUrl() {
                            if (!this.waNumber) return '/custom-paket';
                            const t = this.activeTier();
                            const tierInfo = t ? `\nTier Harga: ${t.label} (${t.trip_label})` : '';
                            const tglText = this.tanggal ? `\nRencana Tanggal: ${this.tanggal}` : '';
                            const total = this.pax * this.unitPrice();
                            const msg = `Halo Arfaka Tour & Travel,\nSaya tertarik dengan paket *${this.packageName}* (${this.duration}).${tierInfo}\nJumlah Peserta: ${this.pax} orang${tglText}\nEstimasi Harga/pax: Rp ${this.formatRupiah(this.unitPrice())}\nEstimasi Total: Rp ${this.formatRupiah(total)}\nMohon info ketersediaan, rincian harga resmi, dan pemesanannya.`;
                            return `https://wa.me/${this.waNumber}?text=${encodeURIComponent(msg)}`;
                        }
                    }">
                    <div class="mb-6">
                        <span class="text-gray-500 text-sm font-medium">Estimasi Mulai Dari</span>
                        <div class="text-3xl font-black text-gray-900 mt-1">
                            Rp {{ number_format($package->price, 0, ',', '.') }}
                            <span class="text-sm font-normal text-gray-400">/ pax</span>
                        </div>
                        <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">
                            *Harga estimasi per peserta (belum termasuk tiket pesawat/kereta menuju meeting point kecuali tertulis), dapat berubah saat high season &amp; menyesuaikan jumlah peserta.
                        </p>
                    </div>

                    <div class="space-y-3 mb-6 text-sm">
                        <div class="flex items-center text-gray-600">
                            <svg class="w-5 h-5 mr-3 text-travel-secondary shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span class="font-medium">Durasi:</span> <span
                                class="ml-auto font-semibold text-gray-900">{{ $package->duration }}</span>
                        </div>
                        <div class="flex items-center text-gray-600">
                            <svg class="w-5 h-5 mr-3 text-travel-secondary shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z">
                                </path>
                            </svg>
                            <span class="font-medium">Lokasi:</span> <span
                                class="ml-auto font-semibold text-gray-900">{{ $package->location }}</span>
                        </div>
                    </div>

                    {{-- Kalkulator Estimasi Grup Terintegrasi Tier --}}
                    <div class="bg-zinc-50 rounded-2xl p-4 border border-gray-100 mb-6 space-y-3">
                        @if (count($availableTripTypes) > 1)
                            <div>
                                <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1">Tipe Paket</label>
                                <select x-model="selectedTripType"
                                    class="w-full px-3 py-2 rounded-xl border border-gray-200 bg-white text-xs font-semibold text-gray-700 outline-none focus:border-travel-primary">
                                    @foreach ($availableTripTypes as $tKey => $tLabel)
                                        <option value="{{ $tKey }}">{{ $tLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-gray-600 uppercase tracking-wider">Jumlah Peserta</span>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="pax = Math.max(1, pax - 1)" aria-label="Kurangi peserta"
                                    class="w-9 h-9 rounded-lg bg-white border border-gray-200 hover:bg-gray-100 font-bold text-gray-700 cursor-pointer">−</button>
                                <input type="number" x-model.number="pax" min="1" max="500"
                                    class="w-12 text-center font-bold text-gray-900 text-sm bg-white border border-gray-200 rounded-lg py-1.5 outline-none focus:border-travel-primary">
                                <button type="button" @click="pax++" aria-label="Tambah peserta"
                                    class="w-9 h-9 rounded-lg bg-white border border-gray-200 hover:bg-gray-100 font-bold text-gray-700 cursor-pointer">+</button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1">Rencana Berangkat (Opsional)</label>
                            <input type="date" x-model="tanggal" min="{{ date('Y-m-d') }}"
                                class="w-full px-3 py-2 rounded-xl border border-gray-200 bg-white text-xs text-gray-700 outline-none focus:border-travel-primary">
                        </div>

                        <div class="pt-2.5 border-t border-gray-200 space-y-1">
                            <template x-if="activeTier()">
                                <div class="flex items-center justify-between text-xs text-gray-500">
                                    <span>Tier aktif (<span class="font-semibold text-gray-700" x-text="activeTier().label"></span>)</span>
                                    <span class="font-semibold text-travel-secondary" x-text="'Rp ' + formatRupiah(unitPrice()) + ' / pax'"></span>
                                </div>
                            </template>
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-gray-600 font-semibold">Estimasi Total (<span x-text="pax"></span> pax)</span>
                                <span class="text-base font-extrabold text-gray-900" x-text="'Rp ' + formatRupiah(pax * unitPrice())"></span>
                            </div>
                        </div>
                    </div>

                    <a :href="whatsappUrl()" @if($waNumber) target="_blank" rel="noopener noreferrer" @endif
                        class="block w-full text-center bg-gray-900 hover:bg-black text-travel-tertiary font-bold text-base md:text-lg py-4 rounded-full transition-colors shadow-lg">
                        Pesan via WhatsApp
                    </a>

                    <p class="text-center text-xs text-gray-400 mt-4">Konsultasi gratis &amp; penawaran resmi via admin</p>
                </div>
            </div>

        </div>

        {{-- Paket Wisata Terkait --}}
        @if (isset($relatedPackages) && $relatedPackages->isNotEmpty())
            <section class="mt-20 pt-14 border-t border-gray-200">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-10 gap-4">
                    <div>
                        <span class="text-travel-primary font-bold tracking-widest text-xs uppercase block mb-2">Jelajahi Lebih Banyak</span>
                        <h2 class="text-2xl md:text-3xl font-serif font-bold text-gray-900">Paket Wisata Lainnya</h2>
                    </div>
                    <a href="{{ route('packages.index') }}" class="text-sm font-semibold text-gray-900 hover:text-travel-primary transition">
                        Lihat Semua Paket →
                    </a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    @foreach ($relatedPackages as $related)
                        <x-tour-card :paket="$related" />
                    @endforeach
                </div>
            </section>
        @endif
    </main>


    {{-- push kode js ke layouts utama --}}
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const track = document.getElementById('carousel-track');
                const prevBtn = document.getElementById('prevBtn');
                const nextBtn = document.getElementById('nextBtn');
                const indicators = document.querySelectorAll('.indicator-btn');

                if (!track) return; // Hentikan script jika tidak ada carousel

                let currentIndex = 0;
                const totalSlides = indicators.length;


                function updateCarousel() {
                    // Geser track ke kiri sesuai index
                    track.style.transform = `translateX(-${currentIndex * 100}%)`;

                    // Update tampilan titik indikator
                    indicators.forEach((dot, index) => {
                        if (index === currentIndex) {
                            dot.classList.add('w-6', 'bg-lime-400');
                            dot.classList.remove('w-2.5', 'bg-white/50');
                        } else {
                            dot.classList.add('w-2.5', 'bg-white/50');
                            dot.classList.remove('w-6', 'bg-lime-400');
                        }
                    });
                }

                // Event Tombol Kanan
                nextBtn.addEventListener('click', () => {
                    currentIndex = (currentIndex === totalSlides - 1) ? 0 : currentIndex + 1;
                    updateCarousel();
                });

                // Event Tombol Kiri
                prevBtn.addEventListener('click', () => {
                    currentIndex = (currentIndex === 0) ? totalSlides - 1 : currentIndex - 1;
                    updateCarousel();
                });

                // Event Klik pada Titik Indikator
                indicators.forEach((dot, index) => {
                    dot.addEventListener('click', () => {
                        currentIndex = index;
                        updateCarousel();
                    });
                });
            });
        </script>
    @endpush

@endsection
