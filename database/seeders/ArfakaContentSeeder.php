<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\CompanyProfile;
use App\Models\Gallery;
use App\Models\TravelPackage;
use App\Models\TravelPackageDetail;
use App\Models\TravelPackageGallery;
use App\Models\TravelPackageItinerary;
use App\Models\TravelPackagePoint;
use Illuminate\Database\Seeder;

class ArfakaContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCompanyProfile();
        $this->seedBanners();
        $categories = $this->seedCategories();
        $this->polishExistingPackages($categories);
        $this->seedReferencePackages($categories);
        $this->seedAllPackageDetailsAndGalleries();
        $this->polishGalleries();
    }

    protected function seedCompanyProfile(): void
    {
        $profile = CompanyProfile::first();

        $aboutText = 'PT. Arfaka Pratama Abadi (ARFAKA Tour Organizer) adalah penyedia layanan perjalanan wisata, outbound, gathering, serta event organizer yang melayani kebutuhan private trip, family gathering, corporate outing, study tour, hingga open trip domestik maupun mancanegara. Dengan motto "Guide Better Activity", tim profesional kami menghadirkan itinerary yang fleksibel, transparansi biaya, serta pendampingan tour leader berpengalaman.';

        if ($profile) {
            $profile->update([
                'about_text' => $aboutText,
            ]);
        } else {
            CompanyProfile::create([
                'about_text' => $aboutText,
            ]);
        }
    }

    protected function seedBanners(): void
    {
        $bannerLinks = [
            'Pulau Seribu' => '/paket-wisata/domestik',
            'Bali' => '/paket-wisata/domestik/BALI',
        ];

        foreach ($bannerLinks as $title => $link) {
            $banner = Banner::where('title', $title)->first();
            if ($banner && empty($banner->link)) {
                $banner->update(['link' => $link]);
            }
        }
    }

    protected function seedCategories(): array
    {
        $items = [
            ['slug' => 'private-trip', 'name' => 'Private TRIP'],
            ['slug' => 'luxury-trip', 'name' => 'Luxury Trip'],
            ['slug' => 'open-trip', 'name' => 'Open Trip'],
            ['slug' => 'family-gathering', 'name' => 'Family Gathering'],
            ['slug' => 'corporate-outing', 'name' => 'Corporate Outing'],
            ['slug' => 'study-tour', 'name' => 'Study Tour'],
            ['slug' => 'honeymoon', 'name' => 'Honeymoon'],
        ];

        $map = [];
        foreach ($items as $item) {
            $cat = Category::firstOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name']]
            );
            $map[$item['slug']] = $cat->id;
        }

        return $map;
    }

    protected function polishExistingPackages(array $categories): void
    {
        // Hapus baris contoh template Excel ("Contoh: 2 PAX / 5-9 PAX") yang ikut terimpor
        TravelPackageDetail::where('participant_count', 'like', 'Contoh:%')->delete();

        // 1. Bali
        if ($bali = TravelPackage::where('slug', 'bali-location')->first()) {
            $bali->update([
                'name' => 'Explore Bali Paradise 5H4M',
                'price' => 1500000,
                'original_price' => null,
                'duration' => '5 Hari 4 Malam',
                'location' => 'BALI',
                'image' => 'packages-thumbnails/bali-paradise.webp',
                'description' => 'Nikmati pesona Pulau Dewata selama 5 hari 4 malam bersama Arfaka Tour Organizer. Perjalanan mencakup destinasi ikonik mulai dari kawasan budaya Ubud, panorama Danau Beratan Bedugul, keindahan tebing Uluwatu, hingga suasana santai pantai selatan Bali dengan pilihan akomodasi dan itinerary fleksibel sesuai kebutuhan rombongan Anda.',
            ]);
            $bali->categories()->syncWithoutDetaching([
                $categories['private-trip'],
                $categories['family-gathering'],
            ]);

            $this->replaceItineraries($bali, [
                ['day_number' => 1, 'title' => 'Penjemputan Bandara & Pantai Selatan', 'activity' => "Penjemputan di Bandara Internasional I Gusti Ngurah Rai.\nMengunjungi Pantai Melasti atau Pantai Pandawa.\nMenikmati sunset di kawasan Pura Luhur Uluwatu.\nMakan malam khas Bali di Jimbaran (opsional sesuai paket) dan check-in hotel."],
                ['day_number' => 2, 'title' => 'Eksplorasi Ubud & Kintamani', 'activity' => "Sarapan di hotel dan bertolak menuju kawasan seni Ubud.\nMengunjungi Desa Celuk dan Tegalalang Rice Terrace.\nMenikmati panorama Gunung dan Danau Batur di Kintamani sambil makan siang.\nSinggah di Tirta Empul Tampak Siring dan kembali ke hotel."],
                ['day_number' => 3, 'title' => 'Bedugul & Tanah Lot Sunset', 'activity' => "Sarapan di hotel, perjalanan menuju dataran tinggi Bedugul.\nMengunjungi Pura Ulun Danu Beratan yang ikonik.\nMakan siang di restoran lokal area Bedugul.\nMenuju Pura Tanah Lot untuk menikmati pemandangan matahari terbenam."],
                ['day_number' => 4, 'title' => 'Watersport Tanjung Benoa & Belanja Oleh-Oleh', 'activity' => "Sarapan di hotel dan aktivitas bahari di Tanjung Benoa (opsional wahana air).\nMengunjungi Garuda Wisnu Kencana (GWK Cultural Park).\nWisata belanja oleh-oleh khas Bali di Krisna atau Joger.\nKembali ke hotel untuk beristirahat."],
                ['day_number' => 5, 'title' => 'Waktu Bebas & Pengantaran Bandara', 'activity' => "Sarapan dan proses check-out hotel.\nWaktu bebas di sekitar area Kuta atau Seminyak.\nPengantaran menuju Bandara I Gusti Ngurah Rai untuk kepulangan."],
            ]);

            $this->replacePoints($bali, [
                'inclusion' => [
                    'Transportasi wisata AC sesuai jumlah peserta beserta BBM dan driver profesional',
                    'Akomodasi hotel 4 malam (sekamar berdua/bertiga sesuai pilihan)',
                    'Sarapan pagi di hotel serta makan siang dan makan malam sesuai program',
                    'Tiket masuk objek wisata sesuai itinerary',
                    'Air mineral selama perjalanan dan dokumentasi foto perjalanan',
                ],
                'exclusion' => [
                    'Tiket pesawat pulang-pergi menuju Denpasar, Bali',
                    'Pengeluaran pribadi, laundry, minibar, dan wahana watersport opsional',
                    'Tipping driver dan tour guide (bersifat sukarela)',
                ],
                'note' => [
                    'Harga pada tabel menyesuaikan jumlah peserta dan jenis paket perjalanan yang dipilih.',
                    'Jadwal dan urutan destinasi bersifat fleksibel menyesuaikan kondisi lalu lintas dan cuaca.',
                    'Pemesanan dengan DP minimal 30% dan pelunasan maksimal H-3 sebelum keberangkatan.',
                ],
            ]);
        }

        // 2. Jakarta
        if ($jakarta = TravelPackage::where('slug', 'jakarta-hari-ini')->first()) {
            $jakarta->update([
                'name' => 'Jakarta City & Heritage Tour 5H4M',
                'original_price' => null,
                'duration' => '5 Hari 4 Malam',
                'location' => 'JAKARTA',
                'image' => 'packages-thumbnails/jakarta-monas.webp',
                'description' => 'Jelajahi sisi historis, modern, hingga wisata keluarga terbaik di ibu kota bersama Arfaka Tour Organizer. Program dirancang ideal untuk study tour, corporate outing, maupun family gathering dengan rute terkurasi dari kawasan Kota Tua, Monas, Taman Mini Indonesia Indah, hingga rekreasi Ancol dan Kepulauan Seribu.',
            ]);
            $jakarta->categories()->syncWithoutDetaching([
                $categories['private-trip'],
                $categories['study-tour'],
                $categories['corporate-outing'],
            ]);

            $this->replaceItineraries($jakarta, [
                ['day_number' => 1, 'title' => 'Kedatangan & Wisata Sejarah Kota Tua', 'activity' => "Penjemputan rombongan di titik kumpul / stasiun / bandara Jakarta.\nMengunjungi kawasan wisata sejarah Kota Tua dan Museum Fatahillah.\nMakan siang di restoran lokal dan check-in hotel.\nMakan malam bersama dan istirahat."],
                ['day_number' => 2, 'title' => 'Ikon Ibu Kota & Taman Mini Indonesia Indah', 'activity' => "Sarapan di hotel dan sesi foto di kawasan Monumen Nasional (Monas).\nMelanjutkan perjalanan menuju Taman Mini Indonesia Indah (TMII) untuk wisata budaya Nusantara.\nMakan siang dan eksplorasi anjungan daerah.\nKembali ke hotel pada sore hari."],
                ['day_number' => 3, 'title' => 'Rekreasi Ancol & Dunia Fantasi / Sea World', 'activity' => "Sarapan di hotel dan menuju kawasan Taman Impian Jaya Ancol.\nMenikmati wahana rekreasi pilihan (Dufan / Sea World / Pantai Ancol).\nMakan siang di area wisata.\nSore hari bersantai di tepi pantai dan kembali ke hotel."],
                ['day_number' => 4, 'title' => 'Wisata Edukasi & Belanja Oleh-Oleh Jakarta', 'activity' => "Sarapan di hotel.\nMengunjungi Kebun Binatang Ragunan atau Museum Nasional / Perpustakaan Nasional.\nMakan siang dan berbelanja oleh-oleh khas Jakarta.\nMakan malam perpisahan bersama rombongan."],
                ['day_number' => 5, 'title' => 'Check-Out & Kepulangan', 'activity' => "Sarapan pagi dan proses check-out hotel.\nSinggah di pusat kuliner khas Betawi.\nPengantaran menuju bandara atau stasiun untuk kepulangan."],
            ]);

            $this->replacePoints($jakarta, [
                'inclusion' => [
                    'Transportasi bus/kendaraan wisata AC selama 5 hari',
                    'Akomodasi hotel 4 malam sesuai pilihan kelas',
                    'Konsumsi makan sesuai program dan air mineral harian',
                    'Tiket masuk objek wisata sesuai itinerary',
                    'Tour leader pendamping dan dokumentasi kegiatan',
                ],
                'exclusion' => [
                    'Tiket pesawat atau kereta api dari kota asal',
                    'Keperluan pribadi di luar program paket',
                    'Asuransi perjalanan tambahan di luar ketentuan standar',
                ],
                'note' => [
                    'Cocok untuk rombongan sekolah, instansi, maupun keluarga besar.',
                    'Susunan acara dapat disesuaikan dengan agenda khusus seperti kunjungan industri atau meeting.',
                ],
            ]);
        }

        // 3. Italia (lengkapkan hari 6-8 agar sesuai 8H7M)
        if ($italy = TravelPackage::where('slug', 'a-little-romance-in-italy')->first()) {
            $italy->update([
                'duration' => '8 Hari 7 Malam',
                'location' => 'ITALIA',
            ]);
            if ($italy->itineraries()->count() <= 5) {
                $this->replaceItineraries($italy, [
                    ['day_number' => 1, 'title' => 'Welcome to Rome', 'activity' => "Keberangkatan menuju Roma, Italia.\nTiba di Bandara Internasional Roma.\nPerjalanan menuju hotel dan check-in.\nIstirahat dan menikmati suasana kota Roma."],
                    ['day_number' => 2, 'title' => 'Exploring the Eternal City', 'activity' => "Mengunjungi Colosseum, ikon bersejarah kota Roma.\nMenjelajahi kawasan Roman Forum.\nMengunjungi Trevi Fountain.\nBerfoto dan menikmati keindahan arsitektur klasik Roma."],
                    ['day_number' => 3, 'title' => 'Discovering Vatican City', 'activity' => "Mengunjungi Vatican City.\nMelihat kemegahan St. Peter's Basilica.\nMenjelajahi St. Peter's Square.\nMengunjungi Museum Vatikan (menyesuaikan jadwal dan tiket).\nKembali ke hotel."],
                    ['day_number' => 4, 'title' => 'Florence & Tuscany Charm', 'activity' => "Perjalanan menuju kota seni Florence.\nMengunjungi Piazza del Duomo dan Ponte Vecchio.\nMenikmati kuliner khas Tuscany.\nCheck-in hotel di area Florence."],
                    ['day_number' => 5, 'title' => 'Venice Island Experience', 'activity' => "Melanjutkan perjalanan menuju Venesia.\nMenjelajahi Piazza San Marco dan Jembatan Rialto.\nWaktu bebas menikmati suasana kanal Venesia (opsional Gondola).\nCheck-in hotel dan istirahat."],
                    ['day_number' => 6, 'title' => 'Journey to Milan', 'activity' => "Perjalanan menuju Milan.\nMengunjungi Duomo di Milano.\nMenjelajahi Galleria Vittorio Emanuele II.\nMenikmati suasana pusat kota Milan."],
                    ['day_number' => 7, 'title' => 'Enjoying the Milan Experience', 'activity' => "Mengunjungi Sforza Castle.\nMenikmati wisata belanja di kawasan pusat kota.\nBerburu oleh-oleh khas Italia.\nWaktu bebas untuk menikmati kuliner dan suasana Milan."],
                    ['day_number' => 8, 'title' => 'Departure from Milan', 'activity' => "Sarapan di hotel dan proses check-out.\nPengantaran menuju Bandara Internasional Milan Malpensa.\nPenerbangan kembali ke tanah air."],
                ]);
            }
        }

        // 4. Jepang (Tukurasu)
        if ($japan = TravelPackage::where('slug', 'tukurasu')->first()) {
            $japan->update([
                'name' => 'Pesona Tokyo & Gunung Fuji — Tukurasu 4H3M',
                'duration' => '4 Hari 3 Malam',
                'location' => 'JEPANG',
                'description' => 'Rasakan perpaduan budaya tradisional dan modernitas Jepang dalam perjalanan 4 hari 3 malam bersama Arfaka Tour Organizer. Mulai dari kawasan ikonik Asakusa, panorama megah Gunung Fuji di Kawaguchiko, hingga gemerlap distrik Shibuya dan Ginza.',
            ]);
            $japan->categories()->syncWithoutDetaching([
                $categories['private-trip'],
                $categories['open-trip'],
            ]);

            $this->replaceItineraries($japan, [
                ['day_number' => 1, 'title' => 'Kedatangan di Tokyo & Shibuya', 'activity' => "Tiba di Bandara Internasional Narita / Haneda, Tokyo.\nPenjemputan dan perjalanan menuju hotel untuk check-in.\nMakan malam dan berjalan santai menikmati gemerlap Shibuya Crossing."],
                ['day_number' => 2, 'title' => 'Wisata Gunung Fuji & Danau Kawaguchiko', 'activity' => "Sarapan di hotel dan perjalanan menuju area Gunung Fuji.\nMengunjungi Danau Kawaguchiko dan desa tradisional Oshino Hakkai.\nMakan siang menu lokal Jepang dan berfoto berlatar Gunung Fuji.\nKembali ke Tokyo pada sore hari."],
                ['day_number' => 3, 'title' => 'Tokyo City Tour: Asakusa & Ginza', 'activity' => "Sarapan di hotel.\nMengunjungi Kuil Senso-ji di Asakusa dan kawasan Nakamise Street.\nBerfoto dengan latar Tokyo Skytree.\nWaktu bebas belanja oleh-oleh di Ginza atau Akihabara."],
                ['day_number' => 4, 'title' => 'Check-Out & Kepulangan', 'activity' => "Sarapan pagi dan proses check-out hotel.\nPengantaran menuju bandara untuk penerbangan kembali ke Indonesia."],
            ]);

            $this->replacePoints($japan, [
                'inclusion' => [
                    'Akomodasi hotel setaraf bintang 3/4 selama 3 malam di Tokyo',
                    'Sarapan pagi di hotel serta makan siang dan makan malam sesuai jadwal',
                    'Transportasi wisata selama program berlangsung',
                    'Pendampingan tour guide berpengalaman',
                    'Kunjungan ke kawasan pusat oleh-oleh Tokyo',
                ],
                'exclusion' => [
                    'Tiket pesawat internasional pulang-pergi dan airport tax',
                    'Biaya pengurusan Visa Jepang',
                    'Pengeluaran pribadi dan perubahan rute di luar itinerary',
                ],
                'note' => [
                    'Paspor wajib memiliki masa berlaku minimal 6 bulan sebelum tanggal keberangkatan.',
                    'Urutan kunjungan menyesuaikan kondisi cuaca, terutama untuk area Gunung Fuji.',
                ],
            ]);
        }
    }

    protected function seedReferencePackages(array $categories): void
    {
        $packages = [
            [
                'slug' => 'pangandaran-beach-green-canyon-3h2m',
                'type' => 'domestik',
                'name' => 'Eksplorasi Pantai Pangandaran & Green Canyon 3H2M',
                'is_recommended' => true,
                'price' => 1150000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'PANGANDARAN',
                'image' => 'packages-thumbnails/pangandaran-green-canyon.webp',
                'categories' => ['open-trip', 'family-gathering', 'corporate-outing'],
                'description' => 'Nikmati liburan seru di pesisir selatan Jawa Barat bersama Arfaka Tour Organizer. Paket ini menggabungkan wisata bahari Pantai Pangandaran, petualangan body rafting di Green Canyon (Cukang Taneuh), hingga sunset di Pantai Batu Karas dan Citumang. Estimasi harga mulai dari Rp 1.150.000/orang dan dapat disesuaikan untuk rombongan kantor atau keluarga.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Perjalanan Menuju Pangandaran & Sunset Pantai Barat', 'activity' => "Keberangkatan dari titik kumpul menuju Pangandaran.\nTiba di Pangandaran, makan siang dan check-in penginapan.\nBermain air dan menikmati sunset di Pantai Barat Pangandaran.\nMakan malam seafood segar dan istirahat."],
                    ['day_number' => 2, 'title' => 'Petualangan Green Canyon & Batu Karas', 'activity' => "Sarapan pagi di hotel.\nMengunjungi Green Canyon (Cukang Taneuh) untuk wisata perahu dan body rafting.\nMakan siang dan melanjutkan perjalanan ke Pantai Batu Karas & Batu Hiu.\nKembali ke hotel dan acara kebersamaan malam hari."],
                    ['day_number' => 3, 'title' => 'Cagar Alam Pangandaran & Kepulangan', 'activity' => "Sarapan pagi dan check-out penginapan.\nMengunjungi Cagar Alam Pananjung atau Sungai Citumang.\nSinggah di pusat oleh-oleh khas Pangandaran.\nPerjalanan pulang menuju kota asal."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC pulang-pergi sesuai jumlah peserta',
                    'Akomodasi hotel/penginapan 2 malam di area Pangandaran',
                    'Konsumsi makan sesuai program dan air mineral',
                    'Tiket masuk wisata Pangandaran, Green Canyon, dan Batu Hiu',
                    'Tour leader dan dokumentasi foto kegiatan',
                ],
                'exclusions' => [
                    'Biaya aktivitas body rafting opsional di luar paket dasar',
                    'Pengeluaran pribadi dan oleh-oleh',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan tanggal keberangkatan serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                    'Tersedia paket custom untuk Corporate Outing & Family Gathering lengkap dengan outbound games.',
                ],
            ],
            [
                'slug' => 'bandung-ciwidey-lembang-escape-3h2m',
                'type' => 'domestik',
                'name' => 'Pesona Bandung, Lembang & Ciwidey 3H2M',
                'is_recommended' => false,
                'price' => 1250000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'BANDUNG',
                'image' => 'packages-thumbnails/bandung-kawah-putih.webp',
                'categories' => ['private-trip', 'family-gathering', 'study-tour'],
                'description' => 'Rasakan sejuknya udara Kota Kembang dalam perjalanan 3 hari 2 malam mengunjungi destinasi populer di Lembang dan Ciwidey. Dari panorama Kawah Putih, hamparan kebun teh Rancabali, hingga wisata kuliner dan belanja ikonik di pusat kota Bandung. Harga merupakan estimasi mulai dari yang fleksibel sesuai jumlah peserta.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Kedatangan & Eksplorasi Lembang', 'activity' => "Penjemputan peserta di titik kumpul / Stasiun Bandung.\nMengunjungi kawasan wisata Lembang (Farmhouse / Floating Market / Orchid Forest).\nMakan siang di restoran Sunda dan check-in hotel.\nWaktu bebas di kawasan Braga pada malam hari."],
                    ['day_number' => 2, 'title' => 'Wisata Alam Ciwidey & Kawah Putih', 'activity' => "Sarapan di hotel dan perjalanan menuju Bandung Selatan (Ciwidey).\nMengunjungi Kawah Putih dan Jembatan Gantung Rengganis / Situ Patenggang.\nMakan siang di sekitar perkebunan teh.\nKembali ke kota Bandung untuk wisata kuliner."],
                    ['day_number' => 3, 'title' => 'Belanja Oleh-Oleh & Kepulangan', 'activity' => "Sarapan dan check-out hotel.\nWisata belanja oleh-oleh khas Bandung (Kartika Sari / Cihampelas).\nPengantaran menuju stasiun atau kepulangan ke kota asal."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC selama 3 hari',
                    'Akomodasi hotel 2 malam di area Bandung',
                    'Sarapan hotel dan makan sesuai jadwal',
                    'Tiket masuk destinasi sesuai itinerary',
                    'Pendampingan tour leader Arfaka',
                ],
                'exclusions' => [
                    'Tiket kereta api/pesawat dari kota asal',
                    'Wahana berbayar tambahan dan pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan tanggal keberangkatan serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'dieng-plateau-golden-sunrise-2h1m',
                'type' => 'domestik',
                'name' => 'Dieng Plateau & Golden Sunrise Sikunir 2H1M',
                'is_recommended' => false,
                'price' => 850000,
                'duration' => '2 Hari 1 Malam',
                'location' => 'DIENG',
                'image' => 'packages-thumbnails/dieng-sikunir.webp',
                'categories' => ['open-trip', 'private-trip'],
                'description' => 'Saksikan keindahan matahari terbit dari Puncak Sikunir dan jelajahi pesona negeri di atas awan Dataran Tinggi Dieng. Paket 2 hari 1 malam mencakup Kawah Sikidang, Kompleks Candi Arjuna, Telaga Warna, serta wisata kuliner khas Wonosobo. Harga merupakan estimasi mulai dari yang ekonomis dan transparan.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Tiba di Dieng, Candi Arjuna & Telaga Warna', 'activity' => "Penjemputan di titik kumpul dan perjalanan menuju Wonosobo / Dieng.\nMengunjungi Kompleks Candi Arjuna dan Kawah Sikidang.\nMenikmati pemandangan Telaga Warna dan Batu Ratapan Angin.\nCheck-in penginapan di Dieng dan istirahat."],
                    ['day_number' => 2, 'title' => 'Golden Sunrise Sikunir & Kepulangan', 'activity' => "Persiapan dini hari menuju Bukit Sikunir untuk menyaksikan Golden Sunrise.\nSarapan dan menikmati Mie Ongklok khas Wonosobo.\nCheck-out penginapan, singgah di pusat oleh-oleh Carica, dan perjalanan pulang."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC selama program',
                    'Homestay/penginapan 1 malam di area Dieng',
                    'Tiket masuk seluruh objek wisata Dieng sesuai itinerary',
                    'Guide lokal dan dokumentasi perjalanan',
                ],
                'exclusions' => [
                    'Transportasi dari kota asal menuju titik kumpul (jika memilih meeting point lokal)',
                    'Perlengkapan pribadi (jaket tebal, senter, sarung tangan)',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan tanggal keberangkatan serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                    'Disarankan membawa pakaian hangat karena suhu Dieng dapat mencapai di bawah 10°C pada dini hari.',
                ],
            ],
            [
                'slug' => 'yogyakarta-heritage-adventure-3h2m',
                'type' => 'domestik',
                'name' => 'Yogyakarta Heritage & Merapi Adventure 3H2M',
                'is_recommended' => false,
                'price' => 1350000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'YOGYAKARTA',
                'image' => 'packages-thumbnails/yogyakarta-prambanan.webp',
                'categories' => ['study-tour', 'family-gathering', 'corporate-outing'],
                'description' => 'Padukan kekayaan budaya Jawa dengan petualangan seru di Yogyakarta selama 3 hari 2 malam. Mulai dari Lava Tour Gunung Merapi menggunakan jeep, kemegahan Candi Prambanan, menyusuri pesisir Gunungkidul atau Tebing Breksi, hingga suasana malam Malioboro yang hangat. Harga merupakan estimasi mulai dari untuk rombongan.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Kedatangan, Prambanan & Malioboro', 'activity' => "Penjemputan di Bandara YIA / Stasiun Tugu Yogyakarta.\nMengunjungi Candi Prambanan dan Tebing Breksi.\nCheck-in hotel dan waktu bebas menikmati suasana malam Malioboro."],
                    ['day_number' => 2, 'title' => 'Merapi Lava Tour & Wisata Kuliner', 'activity' => "Sarapan di hotel dan perjalanan menuju lereng Gunung Merapi.\nSeru-seruan Jeep Merapi Lava Tour mengunjungi Bunker Kaliadem & Museum Sisa Hartaku.\nMakan siang khas Jogja dan mengunjungi HeHa Sky View / Pantai Gunungkidul.\nKembali ke hotel."],
                    ['day_number' => 3, 'title' => 'Keraton Yogyakarta, Tamansari & Kepulangan', 'activity' => "Sarapan dan check-out hotel.\nWisata sejarah di Keraton Yogyakarta dan Istana Air Tamansari.\nBerburu oleh-oleh Bakpia Pathok dan pengantaran ke bandara/stasiun."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC selama 3 hari dan Jeep Merapi Lava Tour',
                    'Akomodasi hotel 2 malam di Yogyakarta',
                    'Makan sesuai jadwal dan air mineral harian',
                    'Tiket masuk objek wisata dan tour leader',
                ],
                'exclusions' => [
                    'Tiket pesawat/kereta dari dan ke kota asal',
                    'Pengeluaran pribadi di luar program',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan tanggal keberangkatan serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'bromo-malang-batu-adventure-3h2m',
                'type' => 'domestik',
                'name' => 'Bromo Sunrise & Wisata Kota Batu Malang 3H2M',
                'is_recommended' => false,
                'price' => 1450000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'BROMO - MALANG',
                'image' => 'packages-thumbnails/bromo-malang.webp',
                'categories' => ['open-trip', 'private-trip', 'corporate-outing'],
                'description' => 'Rasakan pengalaman ikonik mengejar matahari terbit di Penanjakan Gunung Bromo dengan Jeep 4x4, dilanjutkan menjelajahi Pasir Berbisik, Padang Savana Teletubbies, dan Kawah Bromo. Perjalanan disempurnakan dengan udara sejuk Kota Batu Malang serta Museum Angkut atau Jatim Park. Estimasi harga mulai dari Rp 1.450.000/orang.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Kedatangan di Malang & Kota Batu', 'activity' => "Penjemputan di Stasiun / Bandara Malang atau Surabaya.\nWisata ke Museum Angkut / Jatim Park di Kota Batu.\nCheck-in hotel di Malang/Batu dan istirahat lebih awal."],
                    ['day_number' => 2, 'title' => 'Bromo Sunrise Jeep 4x4 Adventure', 'activity' => "Dini hari berangkat menuju kawasan Taman Nasional Bromo Tengger Semeru dengan Jeep 4x4.\nMenyaksikan Bromo Sunrise di Penanjakan / Kingkong Hill.\nEksplorasi Kawah Bromo, Pasir Berbisik, dan Savana Bukit Teletubbies.\nKembali ke hotel untuk sarapan dan istirahat."],
                    ['day_number' => 3, 'title' => 'Petik Apel Batu & Kepulangan', 'activity' => "Sarapan pagi dan check-out hotel.\nWisata edukasi petik apel khas Batu dan belanja oleh-oleh Malang.\nPengantaran kembali menuju bandara/stasiun."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC dan sewa Jeep Hardtop 4x4 Bromo',
                    'Akomodasi hotel 2 malam di area Malang/Batu',
                    'Tiket masuk Taman Nasional Bromo & wisata Batu sesuai jadwal',
                    'Driver, BBM, dan tour leader berpengalaman',
                ],
                'exclusions' => [
                    'Tiket transportasi dari kota asal',
                    'Sewa kuda di area Bromo dan pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan tanggal keberangkatan serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'labuan-bajo-sailing-komodo-3h2m',
                'type' => 'domestik',
                'name' => 'Labuan Bajo & Sailing Komodo Phinisi 3H2M',
                'is_recommended' => false,
                'price' => 3250000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'LABUAN BAJO',
                'image' => 'packages-thumbnails/labuan-bajo-padar.webp',
                'categories' => ['open-trip', 'private-trip', 'honeymoon'],
                'description' => 'Berlayar mengarungi perairan biru Taman Nasional Komodo menggunakan kapal Phinisi selama 3 hari 2 malam. Kunjungi Pulau Padar yang ikonik, Pink Beach, Pulau Komodo, Taka Makassar, Manta Point, hingga Pulau Kanawa dengan fasilitas menginap di atas kapal yang nyaman. Harga merupakan estimasi mulai dari per peserta.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Penjemputan, Pulau Kelor & Sunset Kalong', 'activity' => "Penjemputan di Bandara Komodo, Labuan Bajo menuju pelabuhan.\nBerlayar menuju Pulau Kelor untuk trekking ringan dan snorkeling di Manjarite.\nMenikmati sunset spektakuler di Pulau Kalong sambil makan malam di kapal."],
                    ['day_number' => 2, 'title' => 'Pulau Padar, Pink Beach & Pulau Komodo', 'activity' => "Trekking pagi di Pulau Padar untuk panorama 3 teluk yang ikonik.\nBersantai dan berfoto di pasir merah muda Pink Beach.\nMelihat satwa purba Komodo di Pulau Komodo bersama ranger.\nSnorkeling di Taka Makassar dan Manta Point."],
                    ['day_number' => 3, 'title' => 'Pulau Kanawa & Kembali ke Labuan Bajo', 'activity' => "Sarapan di kapal dan snorkeling terakhir di Pulau Kanawa.\nKembali berlayar menuju Pelabuhan Labuan Bajo.\nPengantaran menuju Bandara Komodo untuk kepulangan."],
                ],
                'inclusions' => [
                    'Sailing kapal Phinisi AC 3 hari 2 malam (sharing/private cabin sesuai pilihan)',
                    'Makan selama di atas kapal, kopi/teh, dan air mineral',
                    'Alat snorkeling, life jacket, serta dokumentasi underwater & drone',
                    'Antar-jemput bandara/hotel area Labuan Bajo',
                ],
                'exclusions' => [
                    'Tiket pesawat menuju Labuan Bajo',
                    'Tiket masuk Taman Nasional Komodo (PNBP)',
                    'Tipping kru kapal dan pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan kelas kapal Phinisi, tanggal keberangkatan, serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'singapura-malaysia-twin-city-4h3m',
                'type' => 'mancanegara',
                'name' => 'Wisata 2 Negara Singapura & Malaysia 4H3M',
                'is_recommended' => false,
                'price' => 5950000,
                'duration' => '4 Hari 3 Malam',
                'location' => 'SINGAPURA - MALAYSIA',
                'image' => 'packages-thumbnails/singapura-malaysia.webp',
                'categories' => ['open-trip', 'private-trip', 'family-gathering'],
                'description' => 'Jelajahi dua negara tetangga favorit Asia Tenggara dalam satu perjalanan praktis 4 hari 3 malam bersama Arfaka Tour Organizer. Kunjungi ikon Merlion Park, Gardens by the Bay, Universal Studios area di Singapura, lalu menyeberang ke Melaka, Putrajaya, Genting Highlands, dan Menara Kembar Petronas di Kuala Lumpur. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Singapura City Tour & Menuju Johor', 'activity' => "Tiba di Bandara Changi Singapura dan berfoto di Jewel Changi.\nCity tour mengunjungi Merlion Park, Marina Bay Sands area, dan Gardens by the Bay.\nSinggah di Sentosa Island / Universal Studios Globe.\nMenyeberang menuju Johor Bahru untuk check-in hotel."],
                    ['day_number' => 2, 'title' => 'Melaka Heritage & Menuju Kuala Lumpur', 'activity' => "Sarapan dan bertolak menuju kota bersejarah Melaka (Red Square & Jonker Street).\nMelanjutkan perjalanan menuju Putrajaya dan Kuala Lumpur.\nCheck-in hotel di Kuala Lumpur dan waktu bebas di Bukit Bintang."],
                    ['day_number' => 3, 'title' => 'Batu Caves, Genting Highlands & Petronas', 'activity' => "Sarapan di hotel.\nMengunjungi Batu Caves dan naik kereta gantung menuju Genting Highlands.\nKembali ke Kuala Lumpur untuk sesi foto di Menara Kembar Petronas (KLCC) dan belanja cokelat/oleh-oleh."],
                    ['day_number' => 4, 'title' => 'Belanja Oleh-Oleh & Kepulangan', 'activity' => "Sarapan dan proses check-out hotel.\nSinggah di pusat oleh-oleh Pasar Seni / Central Market.\nPengantaran menuju Bandara KLIA untuk kepulangan ke Indonesia."],
                ],
                'inclusions' => [
                    'Transportasi bus wisata AC selama di Singapura dan Malaysia',
                    'Akomodasi hotel setaraf bintang 3 selama 3 malam',
                    'Sarapan pagi di hotel dan makan sesuai program',
                    'Tiket cable car Genting Highlands dan pendampingan tour leader',
                ],
                'exclusions' => [
                    'Tiket pesawat internasional pulang-pergi dan bagasi tambahan',
                    'Asuransi perjalanan dan pengeluaran pribadi',
                    'Tipping driver dan guide lokal',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan musim liburan, kurs mata uang, serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                    'Paspor wajib berlaku minimal 6 bulan sebelum tanggal keberangkatan.',
                ],
            ],
            [
                'slug' => 'bangkok-pattaya-city-culinary-4h3m',
                'type' => 'mancanegara',
                'name' => 'Bangkok & Pattaya City Tour 4H3M',
                'is_recommended' => false,
                'price' => 6250000,
                'duration' => '4 Hari 3 Malam',
                'location' => 'THAILAND',
                'image' => 'packages-thumbnails/bangkok-pattaya.webp',
                'categories' => ['open-trip', 'private-trip', 'corporate-outing'],
                'description' => 'Nikmati serunya wisata belanja, budaya, dan kuliner halal-friendly di Bangkok dan Pattaya selama 4 hari 3 malam. Kunjungi Wat Arun, menyusuri Sungai Chao Phraya, Nong Nooch Village di Pattaya, hingga night market populer di Bangkok. Harga merupakan estimasi mulai dari yang dapat disesuaikan untuk grup.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Kedatangan di Bangkok & Asiatique', 'activity' => "Tiba di Bandara Suvarnabhumi / Don Mueang Bangkok.\nPenjemputan dan menuju hotel untuk check-in.\nMalam hari mengunjungi Asiatique The Riverfront Night Market."],
                    ['day_number' => 2, 'title' => 'Bangkok Menuju Pattaya', 'activity' => "Sarapan di hotel dan bertolak ke Pattaya.\nMengunjungi Nong Nooch Tropical Garden & Laser Buddha.\nBerfoto di Pattaya Beach dan menikmati kuliner lokal.\nCheck-in hotel di Pattaya."],
                    ['day_number' => 3, 'title' => 'Kembali ke Bangkok, Wat Arun & Belanja', 'activity' => "Sarapan dan kembali menuju Bangkok.\nMenyeberangi Sungai Chao Phraya menuju Wat Arun.\nWisata belanja di MBK Center / Platinum Fashion Mall.\nCheck-in hotel di Bangkok."],
                    ['day_number' => 4, 'title' => 'Waktu Bebas & Kepulangan', 'activity' => "Sarapan di hotel dan check-out.\nBelanja oleh-oleh khas Thailand sebelum menuju bandara.\nPenerbangan kembali ke tanah air."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC selama 4 hari di Thailand',
                    'Akomodasi hotel bintang 3 selama 3 malam (Bangkok & Pattaya)',
                    'Makan sesuai itinerary (tersedia opsi menu halal-friendly)',
                    'Tiket objek wisata sesuai program dan tour guide lokal',
                ],
                'exclusions' => [
                    'Tiket pesawat pulang-pergi dari Indonesia',
                    'Tipping guide lokal dan pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan musim liburan dan jumlah peserta. Hubungi admin untuk penawaran resmi.',
                    'Paspor wajib berlaku minimal 6 bulan sebelum keberangkatan.',
                ],
            ],
            [
                'slug' => 'kepulauan-seribu-island-hopping-2h1m',
                'type' => 'domestik',
                'name' => 'Kepulauan Seribu Island Hopping & Snorkeling 2H1M',
                'is_recommended' => false,
                'price' => 650000,
                'duration' => '2 Hari 1 Malam',
                'location' => 'KEPULAUAN SERIBU',
                'image' => 'packages-thumbnails/kepulauan-seribu.webp',
                'categories' => ['open-trip', 'family-gathering', 'corporate-outing'],
                'description' => 'Liburan singkat bebas macet ke Kepulauan Seribu (Pulau Pari / Pulau Tidung / Pulau Harapan) selama 2 hari 1 malam. Nikmati aktivitas snorkeling di perairan jernih, jelajah pulau, bersepeda santai di tepi pantai, hingga makan malam BBQ bersama rombongan. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Penyeberangan Kapal & Snorkeling Pulau', 'activity' => "Berkumpul di Dermaga Muara Angke / Marina Ancol sesuai pilihan kapal.\nPenyeberangan menuju pulau tujuan dan check-in homestay AC.\nMakan siang lalu aktivitas snorkeling dan jelajah pulau sekitar.\nMenikmati sunset di pantai dan makan malam BBQ bersama."],
                    ['day_number' => 2, 'title' => 'Sunrise Pantai, Bersepeda & Kepulangan', 'activity' => "Menikmati matahari terbit dan sarapan pagi.\nWaktu bebas bersepeda santai atau banana boat (opsional).\nCheck-out penginapan dan penyeberangan kembali ke Jakarta."],
                ],
                'inclusions' => [
                    'Tiket kapal penyeberangan pulang-pergi Jakarta – Kepulauan Seribu',
                    'Penginapan homestay AC 1 malam di pulau',
                    'Makan 3x termasuk makan malam BBQ dan air mineral',
                    'Kapal tradisional untuk hopping island, alat snorkeling, dan dokumentasi underwater',
                ],
                'exclusions' => [
                    'Transportasi menuju dermaga keberangkatan',
                    'Wahana watersport tambahan dan pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan pilihan pulau, dermaga (Muara Angke/Marina Ancol), serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'bogor-puncak-corporate-outbound-2h1m',
                'type' => 'domestik',
                'name' => 'Bogor & Puncak Corporate Outbound Gathering 2H1M',
                'is_recommended' => false,
                'price' => 750000,
                'duration' => '2 Hari 1 Malam',
                'location' => 'BOGOR - PUNCAK',
                'image' => 'packages-thumbnails/bogor-puncak.webp',
                'categories' => ['corporate-outing', 'family-gathering', 'private-trip'],
                'description' => 'Program spesial Arfaka Tour Organizer untuk kebutuhan company gathering, team building, dan outbound di kawasan sejuk Bogor & Puncak. Dilengkapi fasilitator berpengalaman, fun games kekompakan tim, malam keakraban, dan akomodasi resort/villa nyaman. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Kedatangan, Ice Breaking & Malam Keakraban', 'activity' => "Keberangkatan rombongan menuju resort/villa di area Puncak atau Sentul.\nWelcome drink, sesi ice breaking, dan makan siang.\nCheck-in kamar dan istirahat sore.\nMakan malam bersama, api unggun/hiburan musik, dan sesi malam keakraban."],
                    ['day_number' => 2, 'title' => 'Team Building Outbound & Kepulangan', 'activity' => "Sarapan pagi di resort.\nSesi utama Outbound Team Building & Fun Games dipandu fasilitator Arfaka.\nMakan siang penutup, pembagian doorprize/dokumentasi, dan perjalanan pulang."],
                ],
                'inclusions' => [
                    'Akomodasi resort/hotel/villa 1 malam di area Bogor/Puncak',
                    'Konsumsi makan 3x dan snack coffee break',
                    'Program outbound team building lengkap dengan fasilitator & peralatan games',
                    'Spanduk acara dan dokumentasi foto/video kegiatan',
                ],
                'exclusions' => [
                    'Transportasi bus (dapat ditambahkan sesuai titik jemput)',
                    'Hiburan tambahan seperti organ tunggal/paintball di luar paket dasar',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan pilihan venue, fasilitas tambahan, serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'anyer-carita-family-gathering-2h1m',
                'type' => 'domestik',
                'name' => 'Anyer Beach Family & Company Gathering 2H1M',
                'is_recommended' => false,
                'price' => 800000,
                'duration' => '2 Hari 1 Malam',
                'location' => 'ANYER - BANTEN',
                'image' => 'packages-thumbnails/anyer-banten.webp',
                'categories' => ['family-gathering', 'corporate-outing'],
                'description' => 'Nikmati suasana pantai yang tenang dan mudah dijangkau dari Jabodetabek untuk acara family gathering maupun corporate outing di Anyer. Dilengkapi sesi fun games pantai, gala dinner, dan waktu santai bersama keluarga atau rekan kerja. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Perjalanan ke Anyer, Sunset & Gala Dinner', 'activity' => "Keberangkatan dari titik kumpul menuju kawasan Pantai Anyer.\nMakan siang dan check-in resort tepi pantai.\nWaktu santai menikmati pantai atau kolam renang resort.\nMakan malam bersama dan sesi kebersamaan malam hari."],
                    ['day_number' => 2, 'title' => 'Beach Fun Games & Kepulangan', 'activity' => "Sarapan pagi di resort.\nKegiatan fun games pantai yang seru dan ramah keluarga.\nMakan siang, singgah di pusat oleh-oleh Banten, dan perjalanan kembali ke kota asal."],
                ],
                'inclusions' => [
                    'Akomodasi resort tepi pantai 1 malam di Anyer',
                    'Makan sesuai program dan snack',
                    'Fasilitator fun games pantai dan sound system standar',
                    'Spanduk gathering dan dokumentasi kegiatan',
                ],
                'exclusions' => [
                    'Transportasi bus/elf dari kota asal (opsional sesuai permintaan)',
                    'Permainan watersport berbayar (banana boat, jetski) dan pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan pilihan resort, tanggal (weekday/weekend), serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'garut-cipanas-kawah-papandayan-2h1m',
                'type' => 'domestik',
                'name' => 'Garut Cipanas & Kawah Papandayan Escape 2H1M',
                'is_recommended' => false,
                'price' => 850000,
                'duration' => '2 Hari 1 Malam',
                'location' => 'GARUT',
                'image' => 'packages-thumbnails/garut-papandayan.webp',
                'categories' => ['private-trip', 'open-trip', 'family-gathering'],
                'description' => 'Segarkan pikiran di Kota Intan Garut selama 2 hari 1 malam. Jelajahi pesona Kawah Papandayan dan Hutan Mati yang fotogenik, berendam di pemandian air panas alami Cipanas, serta wisata kuliner khas Sunda dan oleh-oleh Dodol Garut. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Situ Bagendit, Kuliner & Pemandian Cipanas', 'activity' => "Perjalanan menuju Garut dan mengunjungi Situ Bagendit.\nMakan siang menu khas Sunda dan check-in hotel di kawasan Cipanas.\nRelaksasi berendam air panas alami di area hotel/pemandian Cipanas.\nMakan malam dan istirahat."],
                    ['day_number' => 2, 'title' => 'Eksplorasi Gunung Papandayan & Oleh-Oleh', 'activity' => "Sarapan dan check-out hotel.\nMenuju Taman Wisata Alam Gunung Papandayan (Kawah, Hutan Mati, Pondok Saladah).\nSinggah di sentra kuliner dan oleh-oleh Dodol Garut sebelum pulang."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC pulang-pergi sesuai jumlah peserta',
                    'Akomodasi hotel 1 malam di kawasan Cipanas Garut',
                    'Tiket masuk wisata Gunung Papandayan & Situ Bagendit',
                    'Sarapan hotel, tour leader, dan air mineral',
                ],
                'exclusions' => [
                    'Makan di luar jadwal paket dan pengeluaran pribadi',
                    'Porter/ojek lokal di area Papandayan jika diperlukan',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan tanggal keberangkatan serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'belitung-laskar-pelangi-island-3h2m',
                'type' => 'domestik',
                'name' => 'Belitung Laskar Pelangi & Hopping Island 3H2M',
                'is_recommended' => false,
                'price' => 1850000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'BELITUNG',
                'image' => 'packages-thumbnails/belitung-lengkuas.webp',
                'categories' => ['private-trip', 'open-trip', 'family-gathering'],
                'description' => 'Jelajahi keindahan gugusan pulau granit di Negeri Laskar Pelangi, Belitung, selama 3 hari 2 malam. Kunjungi Pulau Lengkuas dengan mercusuar ikoniknya, Pulau Pasir, Pantai Tanjung Tinggi, Replika SD Laskar Pelangi, serta Museum Kata Andrea Hirata. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Kedatangan & Wisata Belitung Timur (Laskar Pelangi)', 'activity' => "Penjemputan di Bandara H.A.S. Hanandjoeddin, Tanjung Pandan.\nMenikmati Mie Belitung khas lokal.\nWisata ke Belitung Timur: Replika SD Laskar Pelangi, Museum Kata Andrea Hirata, dan Vihara Dewi Kwan Im.\nCheck-in hotel dan makan malam."],
                    ['day_number' => 2, 'title' => 'Hopping Island Pulau Lengkuas & Tanjung Tinggi', 'activity' => "Sarapan di hotel dan menuju Pantai Tanjung Kelayang.\nIsland hopping mengunjungi Pulau Batu Garuda, Pulau Pasir, Pulau Batu Berlayar, dan Pulau Lengkuas (snorkeling & foto mercusuar).\nMenikmati sunset di Pantai Tanjung Tinggi (lokasi syuting Laskar Pelangi)."],
                    ['day_number' => 3, 'title' => 'Danau Kaolin, Oleh-Oleh & Kepulangan', 'activity' => "Sarapan dan check-out hotel.\nMengunjungi Rumah Adat Belitung dan Danau Kaolin yang biru jernih.\nBerburu oleh-oleh khas Belitung dan pengantaran ke bandara."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC selama 3 hari di Belitung',
                    'Akomodasi hotel setaraf bintang 3 selama 2 malam',
                    'Boat tradisional untuk island hopping dan alat snorkeling',
                    'Sarapan hotel, makan sesuai program, dan tiket masuk objek wisata',
                ],
                'exclusions' => [
                    'Tiket pesawat pulang-pergi menuju Tanjung Pandan (Belitung)',
                    'Pengeluaran pribadi dan tipping guide/driver',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan tanggal keberangkatan serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'lombok-gili-trawangan-mandalika-3h2m',
                'type' => 'domestik',
                'name' => 'Lombok, Gili Trawangan & Mandalika 3H2M',
                'is_recommended' => false,
                'price' => 2150000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'LOMBOK',
                'image' => 'packages-thumbnails/lombok-gili.webp',
                'categories' => ['open-trip', 'private-trip', 'family-gathering'],
                'description' => 'Eksplorasi keindahan alam dan budaya Pulau Seribu Masjid dalam paket wisata Lombok 3 hari 2 malam. Mulai dari snorkeling di Gili Trawangan, mengunjungi Desa Adat Sade, Pantai Kuta Mandalika, Bukit Merese, hingga belanja mutiara dan tenun khas Lombok. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Kedatangan, Desa Sade & Kuta Mandalika', 'activity' => "Penjemputan di Bandara Internasional Zainuddin Abdul Madjid, Lombok.\nMengunjungi Desa Tenun Sukarara dan Rumah Adat Suku Sasak di Desa Sade.\nMengunjungi Pantai Kuta Mandalika, Pantai Tanjung Aan, dan Bukit Merese.\nCheck-in hotel di area Senggigi/Mataram."],
                    ['day_number' => 2, 'title' => 'Gili Trawangan Snorkeling & Bukit Malimbu', 'activity' => "Sarapan di hotel dan menuju Pelabuhan Teluk Nare.\nMenyeberang ke Gili Trawangan, bersepeda keliling pulau atau snorkeling di 3 Gili.\nSore hari kembali ke Lombok dan berfoto di Bukit Malimbu yang menawan."],
                    ['day_number' => 3, 'title' => 'Wisata Kota Mataram & Kepulangan', 'activity' => "Sarapan dan check-out hotel.\nMengunjungi Islamic Center NTB dan pusat oleh-oleh khas Lombok (kaos, mutiara, makanan).\nPengantaran ke Bandara Internasional Lombok."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC selama 3 hari',
                    'Akomodasi hotel 2 malam di Lombok',
                    'Private/sharing boat penyeberangan ke Gili Trawangan',
                    'Makan sesuai jadwal, tiket masuk wisata, dan guide lokal',
                ],
                'exclusions' => [
                    'Tiket pesawat pulang-pergi ke Lombok',
                    'Sewa sepeda/cidomo di Gili Trawangan dan pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan tanggal keberangkatan serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'lombok-romantic-honeymoon-4h3m',
                'type' => 'domestik',
                'name' => 'Lombok Romantic Honeymoon & Villa Escape 4H3M',
                'is_recommended' => false,
                'price' => 3450000,
                'duration' => '4 Hari 3 Malam',
                'location' => 'LOMBOK',
                'image' => 'packages-thumbnails/lombok-honeymoon.webp',
                'categories' => ['honeymoon', 'private-trip', 'luxury-trip'],
                'description' => 'Rayakan momen bulan madu romantis berdua di Lombok selama 4 hari 3 malam. Dilengkapi private transport, menginap di resort/villa pilihan, romantic sunset dinner di tepi pantai, snorkeling privat di Gili Nanggu/Gili Trawangan, serta kunjungan ke Bukit Merese. Harga merupakan estimasi mulai dari per orang.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Penjemputan VIP & Check-in Villa/Resort', 'activity' => "Penjemputan privat di Bandara Lombok.\nMengunjungi Pantai Kuta Mandalika dan Bukit Merese untuk menikmati sunset.\nCheck-in resort/villa dengan dekorasi honeymoon dan istirahat."],
                    ['day_number' => 2, 'title' => 'Private Island Hopping Gili Nanggu', 'activity' => "Sarapan di resort.\nMenyeberang dengan private boat ke Gili Nanggu, Gili Sudak, dan Gili Kedis yang tenang.\nSnorkeling berdua dan makan siang seafood tepi pantai.\nKembali ke resort dan romantic candle light dinner."],
                    ['day_number' => 3, 'title' => 'Air Terjun Sendang Gile & Malimbu Sunset', 'activity' => "Sarapan di resort.\nPerjalanan santai ke kawasan Senaru mengunjungi Air Terjun Sendang Gile.\nSinggah di Bukit Malimbu saat matahari terbenam."],
                    ['day_number' => 4, 'title' => 'Spa / Waktu Santai & Kepulangan', 'activity' => "Sarapan pagi dan waktu bebas menikmati fasilitas resort.\nCheck-out, singgah di sentra mutiara Lombok, dan pengantaran ke bandara."],
                ],
                'inclusions' => [
                    'Private transport AC selama 4 hari khusus pasangan',
                    'Akomodasi resort/villa 3 malam dengan setup honeymoon',
                    '1x Romantic Candle Light Dinner dan private boat Gili Nanggu',
                    'Sarapan harian, makan sesuai program, dan tiket objek wisata',
                ],
                'exclusions' => [
                    'Tiket pesawat pulang-pergi',
                    'Pengeluaran pribadi di luar paket',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta (berlaku untuk minimal 2 peserta/couple) dan dapat berubah menyesuaikan pilihan villa/resort serta tanggal keberangkatan. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'raja-ampat-wayag-piaynemo-4h3m',
                'type' => 'domestik',
                'name' => 'Raja Ampat Piaynemo & Wayag Eksotis 4H3M',
                'is_recommended' => false,
                'price' => 6950000,
                'duration' => '4 Hari 3 Malam',
                'location' => 'RAJA AMPAT',
                'image' => 'packages-thumbnails/raja-ampat-piaynemo.webp',
                'categories' => ['open-trip', 'private-trip', 'luxury-trip'],
                'description' => 'Wujudkan impian mengunjungi surga bahari Indonesia Timur di Raja Ampat selama 4 hari 3 malam. Nikmati panorama ikonik gugusan karst Piaynemo, Telaga Bintang, Pasir Timbul, Desa Wisata Arborek, hingga Kali Biru Warsambin dengan pendampingan tim lokal berpengalaman. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Tiba di Sorong & Menyeberang ke Waisai', 'activity' => "Penjemputan di Bandara Domine Eduard Osok, Sorong menuju pelabuhan.\nPenyeberangan kapal cepat menuju Waisai, Raja Ampat.\nCheck-in resort/homestay tepi pantai dan makan malam."],
                    ['day_number' => 2, 'title' => 'Piaynemo, Telaga Bintang & Arborek', 'activity' => "Sarapan dan berlayar menggunakan speedboat menuju Piaynemo.\nTrekking ringan ke puncak Piaynemo dan Telaga Bintang.\nSnorkeling di Desa Arborek, Yenbuba, dan berfoto di Pasir Timbul."],
                    ['day_number' => 3, 'title' => 'Kali Biru Warsambin & Friwen', 'activity' => "Sarapan pagi.\nMengunjungi Kali Biru Warsambin yang jernih dan sejuk di tengah hutan.\nBersantai dan snorkeling di Pantai Friwen serta Batu Pensil."],
                    ['day_number' => 4, 'title' => 'Kembali ke Sorong & Kepulangan', 'activity' => "Sarapan dan check-out penginapan.\nPenyeberangan kapal cepat kembali ke Sorong.\nSinggah membeli oleh-oleh Papua dan pengantaran ke Bandara Sorong."],
                ],
                'inclusions' => [
                    'Tiket kapal cepat Sorong – Waisai pulang-pergi',
                    'Akomodasi resort/homestay 3 malam di Raja Ampat',
                    'Speedboat island hopping, makan selama tur, dan air mineral',
                    'Guide lokal, alat snorkeling, dan dokumentasi',
                ],
                'exclusions' => [
                    'Tiket pesawat menuju Sorong',
                    'PIN/Kartu Jasa Lingkungan Raja Ampat (Tarif Layanan Pemeliharaan Lingkungan)',
                    'Pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan jumlah peserta, pilihan resort, serta ketersediaan speedboat. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'banyuwangi-ijen-baluran-de-djawatan-3h2m',
                'type' => 'domestik',
                'name' => 'Banyuwangi Kawah Ijen Blue Fire & Baluran 3H2M',
                'is_recommended' => false,
                'price' => 1350000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'BANYUWANGI',
                'image' => 'packages-thumbnails/banyuwangi-ijen.webp',
                'categories' => ['open-trip', 'private-trip'],
                'description' => 'Jelajahi pesona "The Sunrise of Java" Banyuwangi selama 3 hari 2 malam. Saksikan fenomena langka Blue Fire di Kawah Ijen, savana Afrika ala Taman Nasional Baluran, hutan magis De Djawatan, hingga sunset menawan di Pantai Pulau Merah. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'De Djawatan & Sunset Pantai Pulau Merah', 'activity' => "Penjemputan di Stasiun/Bandara Banyuwangi.\nMengunjungi hutan trembesi De Djawatan Benculuk.\nMenikmati sore dan sunset di Pantai Pulau Merah.\nCheck-in hotel dan makan malam kuliner khas Banyuwangi."],
                    ['day_number' => 2, 'title' => 'Taman Nasional Baluran & Teluk Banyubiru', 'activity' => "Sarapan di hotel.\nEksplorasi Taman Nasional Baluran (Savana Bekol & Pantai Bama).\nKembali ke kota untuk istirahat lebih awal sebelum pendakian Ijen."],
                    ['day_number' => 3, 'title' => 'Ijen Blue Fire Trekking & Kepulangan', 'activity' => "Berangkat dini hari menuju Paltuding untuk pendakian Kawah Ijen.\nMenyaksikan Blue Fire dan sunrise di puncak Kawah Ijen.\nKembali ke hotel untuk sarapan, check-out, dan pengantaran ke bandara/stasiun."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC selama 3 hari',
                    'Akomodasi hotel 2 malam di Banyuwangi',
                    'Tiket masuk Kawah Ijen, Baluran, De Djawatan, dan Pulau Merah',
                    'Guide lokal Ijen, masker gas standar, dan sarapan',
                ],
                'exclusions' => [
                    'Tiket kereta/pesawat ke Banyuwangi',
                    'Sewa troli Ijen dan pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan tanggal keberangkatan serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'karimunjawa-snorkeling-paradise-3h2m',
                'type' => 'domestik',
                'name' => 'Karimunjawa Snorkeling & Sunset Paradise 3H2M',
                'is_recommended' => false,
                'price' => 1250000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'KARIMUNJAWA',
                'image' => 'packages-thumbnails/karimunjawa.webp',
                'categories' => ['open-trip', 'private-trip', 'family-gathering'],
                'description' => 'Lepaskan penat di kepulauan tropis Karimunjawa, Jepara, selama 3 hari 2 malam. Nikmati keindahan terumbu karang dan ikan hias saat snorkeling di Pulau Menjangan Kecil, Tanjung Gelam, hingga berfoto di Bukit Love dengan suasana laut yang tenang. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Penyeberangan Jepara & Bukit Love Sunset', 'activity' => "Berkumpul di Pelabuhan Kartini Jepara dan menyeberang dengan kapal Express Bahari / Ferry.\nTiba di Karimunjawa, check-in penginapan, dan makan siang.\nMengunjungi Bukit Love dan menikmati sunset di Pantai Tanjung Gelam."],
                    ['day_number' => 2, 'title' => 'Full Day Snorkeling & Island Hopping', 'activity' => "Sarapan pagi di penginapan.\nTur laut seharian menuju spot snorkeling Maer, Pulau Menjangan Kecil, dan Pulau Cemara.\nMakan siang ikan bakar BBQ di pulau dan kembali sore hari."],
                    ['day_number' => 3, 'title' => 'Oleh-Oleh & Kembali ke Jepara', 'activity' => "Sarapan dan check-out penginapan.\nSinggah di pusat oleh-oleh Karimunjawa sebelum menuju pelabuhan.\nPenyeberangan kembali menuju Jepara."],
                ],
                'inclusions' => [
                    'Tiket kapal penyeberangan Jepara – Karimunjawa PP',
                    'Penginapan 2 malam di Karimunjawa sesuai pilihan',
                    'Kapal wisata tour laut, alat snorkeling, life jacket, dan dokumentasi underwater',
                    'Makan sesuai jadwal termasuk BBQ lunch di pulau',
                ],
                'exclusions' => [
                    'Transportasi dari kota asal menuju Pelabuhan Jepara',
                    'Tiket masuk kolam hiu (opsional) dan pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan jenis kapal, penginapan, serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'medan-danau-toba-samosir-3h2m',
                'type' => 'domestik',
                'name' => 'Medan, Danau Toba & Pulau Samosir 3H2M',
                'is_recommended' => false,
                'price' => 1950000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'DANAU TOBA',
                'image' => 'packages-thumbnails/danau-toba-samosir.webp',
                'categories' => ['family-gathering', 'private-trip', 'corporate-outing'],
                'description' => 'Jelajahi kemegahan danau vulkanik terbesar di Asia Tenggara bersama Arfaka Tour Organizer. Kunjungi Danau Toba, Pulau Samosir, Desa Tomok, Bukit Holbung / Sipiso-piso, serta wisata kuliner legendaris di Kota Medan selama 3 hari 2 malam. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Tiba di Kualanamu, Parapat & Samosir', 'activity' => "Penjemputan di Bandara Internasional Kualanamu, Medan.\nPerjalanan menuju Parapat melalui Pematangsiantar (singgah toko paten).\nMenyeberang menuju Pulau Samosir dan check-in hotel."],
                    ['day_number' => 2, 'title' => 'Budaya Batak Samosir & Berastagi', 'activity' => "Sarapan di hotel dan mengunjungi Desa Tomok (Makam Raja Sidabutar & Tari Sigale-gale).\nKembali ke daratan menuju Air Terjun Sipiso-piso dan dataran tinggi Berastagi.\nCheck-in hotel di Berastagi atau Medan."],
                    ['day_number' => 3, 'title' => 'Medan City Tour, Oleh-Oleh & Kepulangan', 'activity' => "Sarapan dan check-out hotel.\nMengunjungi Istana Maimun dan Masjid Raya Al-Mashun Medan.\nBerburu oleh-oleh Bolu Meranti / Bika Ambon dan pengantaran ke Bandara Kualanamu."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC selama 3 hari',
                    'Akomodasi hotel 2 malam (Samosir & Medan/Berastagi)',
                    'Penyeberangan ferry ke Pulau Samosir PP',
                    'Makan sesuai jadwal, tiket masuk wisata, dan guide/driver',
                ],
                'exclusions' => [
                    'Tiket pesawat menuju Medan',
                    'Pengeluaran pribadi dan tipping',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan tanggal keberangkatan serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'padang-bukittinggi-minangkabau-3h2m',
                'type' => 'domestik',
                'name' => 'Wisata Minangkabau Padang & Bukittinggi 3H2M',
                'is_recommended' => false,
                'price' => 1850000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'PADANG - BUKITTINGGI',
                'image' => 'packages-thumbnails/padang-bukittinggi.webp',
                'categories' => ['family-gathering', 'private-trip', 'study-tour'],
                'description' => 'Nikmati keindahan Ranah Minang selama 3 hari 2 malam mulai dari Lembah Anai, Jam Gadang Bukittinggi, Ngarai Sianok, Lembah Harau, Istano Basa Pagaruyung, hingga kuliner otentik Minangkabau yang menggugah selera. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Lembah Anai, Pagaruyung & Bukittinggi', 'activity' => "Penjemputan di Bandara Internasional Minangkabau.\nSinggah di Air Terjun Lembah Anai dan Pusat Dokumentasi Minangkabau.\nMengunjungi Istano Basa Pagaruyung dan check-in hotel di Bukittinggi."],
                    ['day_number' => 2, 'title' => 'Lembah Harau, Kelok 9 & Jam Gadang', 'activity' => "Sarapan di hotel.\nMengunjungi Lembah Harau yang dikelilingi tebing granit serta Jembatan Kelok 9.\nSore hari mengunjungi Ngarai Sianok, Lobang Jepang, dan Jam Gadang Bukittinggi."],
                    ['day_number' => 3, 'title' => 'Padang City Tour & Kepulangan', 'activity' => "Sarapan dan check-out hotel.\nMenuju Kota Padang melewati Danau Maninjau / Puncak Lawang.\nSinggah di Pantai Padang dan sentra oleh-oleh sebelum menuju bandara."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC selama 3 hari di Sumatera Barat',
                    'Akomodasi hotel 2 malam di Bukittinggi/Padang',
                    'Makan sesuai jadwal dan tiket masuk objek wisata',
                    'Driver sekaligus pemandu wisata ramah',
                ],
                'exclusions' => [
                    'Tiket pesawat ke Padang',
                    'Pengeluaran pribadi dan oleh-oleh',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan tanggal keberangkatan serta jumlah peserta. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'derawan-maratua-kakaban-3h2m',
                'type' => 'domestik',
                'name' => 'Kepulauan Derawan, Maratua & Danau Kakaban 3H2M',
                'is_recommended' => false,
                'price' => 3350000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'DERAWAN',
                'image' => 'packages-thumbnails/derawan-maratua.webp',
                'categories' => ['open-trip', 'private-trip'],
                'description' => 'Rasakan keajaiban laut Kalimantan Timur di Kepulauan Derawan selama 3 hari 2 malam. Berenang bersama ubur-ubur tidak menyengat di Danau Kakaban, melihat penyu hijau di Sangalaki, bersantai di resort atas air Maratua, dan snorkeling di Gusung Sanggalau. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Tiba di Berau & Menuju Pulau Derawan', 'activity' => "Penjemputan di Bandara Kalimarau Berau menuju Pelabuhan Tanjung Batu.\nMenyeberang dengan speedboat menuju Pulau Derawan.\nCheck-in penginapan tepi laut dan melihat penyu di sekitar dermaga."],
                    ['day_number' => 2, 'title' => 'Maratua, Kakaban & Pulau Sangalaki', 'activity' => "Sarapan pagi dan berlayar menuju Pulau Maratua.\nSnorkeling di Danau Kakaban bersama ubur-ubur tak menyengat.\nMengunjungi Pulau Sangalaki (konservasi tukik) dan Gusung Sanggalau."],
                    ['day_number' => 3, 'title' => 'Kembali ke Berau & Kepulangan', 'activity' => "Sarapan dan check-out penginapan.\nSpeedboat kembali ke Tanjung Batu dan pengantaran menuju Bandara Kalimarau Berau."],
                ],
                'inclusions' => [
                    'Antar-jemput Bandara Berau – Tanjung Batu PP & speedboat hopping island',
                    'Penginapan water cottage / homestay AC 2 malam di Derawan',
                    'Makan selama tur, alat snorkeling, dan guide lokal',
                ],
                'exclusions' => [
                    'Tiket pesawat menuju Berau / Tarakan',
                    'Pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan jumlah peserta dan pilihan penginapan. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'sumba-explore-sabana-air-terjun-4h3m',
                'type' => 'domestik',
                'name' => 'Explore Tanah Sumba Sabana & Air Terjun 4H3M',
                'is_recommended' => false,
                'price' => 3650000,
                'duration' => '4 Hari 3 Malam',
                'location' => 'SUMBA',
                'image' => 'packages-thumbnails/sumba-wairinding.webp',
                'categories' => ['open-trip', 'private-trip'],
                'description' => 'Jelajahi eksotisme Pulau Sumba dari ujung barat hingga timur selama 4 hari 3 malam. Kunjungi Kampung Adat Ratenggaro, Danau Weekuri, Air Terjun Tanggedu, Bukit Wairinding yang memukau, hingga Pantai Walakiri dengan siluet pohon bakau menari saat senja. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Sumba Barat Daya: Ratenggaro & Weekuri', 'activity' => "Tiba di Bandara Tambolaka, Sumba Barat Daya.\nMengunjungi Kampung Adat Ratenggaro dan Pantai Pero.\nBerenang di laguna jernih Danau Weekuri dan sunset di Pantai Mandorak."],
                    ['day_number' => 2, 'title' => 'Bukit Lendongara & Menuju Sumba Timur', 'activity' => "Sarapan dan mengunjungi Bukit Lendongara.\nPerjalanan darat menuju Sumba Timur melewati lanskap perbukitan.\nMenikmati sunset di Bukit Wairinding dan check-in hotel di Waingapu."],
                    ['day_number' => 3, 'title' => 'Air Terjun Tanggedu & Pantai Walakiri', 'activity' => "Sarapan di hotel.\nMenjelajahi Air Terjun Tanggedu (Grand Canyon-nya Sumba).\nSore hari berburu foto sunset ikonik di Pantai Walakiri."],
                    ['day_number' => 4, 'title' => 'Bukit Tenau & Kepulangan dari Waingapu', 'activity' => "Sarapan pagi dan check-out hotel.\nSinggah di Bukit Tenau dan pusat tenun ikat Sumba.\nPengantaran menuju Bandara Umbu Mehang Kunda, Waingapu."],
                ],
                'inclusions' => [
                    'Transportasi wisata AC (Innova/Hiace) selama 4 hari di Sumba',
                    'Akomodasi hotel 3 malam (Sumba Barat Daya & Waingapu)',
                    'Makan sesuai program, air mineral, tiket wisata, dan guide lokal',
                ],
                'exclusions' => [
                    'Tiket pesawat rute datang Tambolaka dan pulang Waingapu',
                    'Donasi adat opsional dan pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat berubah menyesuaikan jumlah peserta dan tanggal keberangkatan. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'semarang-solo-heritage-study-tour-3h2m',
                'type' => 'domestik',
                'name' => 'Semarang & Solo Heritage Study Tour 3H2M',
                'is_recommended' => false,
                'price' => 1150000,
                'duration' => '3 Hari 2 Malam',
                'location' => 'SOLO - SEMARANG',
                'image' => 'packages-thumbnails/semarang-solo.webp',
                'categories' => ['study-tour', 'corporate-outing', 'family-gathering'],
                'description' => 'Paket wisata edukasi dan budaya ideal untuk rombongan sekolah, kampus, maupun instansi mengunjungi Semarang dan Solo selama 3 hari 2 malam. Mencakup Lawang Sewu, Kota Lama Semarang, Sam Poo Kong, Keraton Surakarta, Museum Manusia Purba Sangiran / Kampung Batik Laweyan. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Semarang City & Heritage Tour', 'activity' => "Penjemputan rombongan dan tiba di Semarang.\nMengunjungi Lawang Sewu, Kelenteng Sam Poo Kong, dan kawasan Kota Lama Semarang.\nMakan malam dan check-in hotel."],
                    ['day_number' => 2, 'title' => 'Menuju Solo, Sangiran & Kampung Batik', 'activity' => "Sarapan dan bertolak menuju Solo.\nKunjungan edukasi ke Museum Sangiran atau De Tjolomadoe.\nMengunjungi Keraton Kasunanan Surakarta dan Kampung Batik Laweyan.\nCheck-in hotel di Solo."],
                    ['day_number' => 3, 'title' => 'Oleh-Oleh Khas Jawa Tengah & Kepulangan', 'activity' => "Sarapan dan check-out hotel.\nSinggah di pusat oleh-oleh Bandeng Juwana / Serabi Notosuman.\nPerjalanan kembali menuju kota asal."],
                ],
                'inclusions' => [
                    'Transportasi bus/kendaraan wisata AC selama 3 hari',
                    'Akomodasi hotel 2 malam (Semarang & Solo)',
                    'Makan sesuai jadwal, tiket masuk wisata edukasi, dan tour leader',
                    'Spanduk rombongan dan dokumentasi kegiatan',
                ],
                'exclusions' => [
                    'Tiket kereta/pesawat bila keberangkatan di luar jangkauan bus',
                    'Pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat disesuaikan dengan kurikulum kunjungan studi atau agenda instansi. Hubungi admin untuk penawaran resmi.',
                ],
            ],
            [
                'slug' => 'bali-edukasi-study-tour-4h3m',
                'type' => 'domestik',
                'name' => 'Bali Edukasi & Study Tour Rombongan 4H3M',
                'is_recommended' => false,
                'price' => 1450000,
                'duration' => '4 Hari 3 Malam',
                'location' => 'BALI',
                'image' => 'packages-thumbnails/bali-study-tour.webp',
                'categories' => ['study-tour', 'corporate-outing'],
                'description' => 'Program khusus rombongan sekolah, universitas, dan instansi untuk wisata edukasi sekaligus rekreasi di Pulau Bali selama 4 hari 3 malam. Mencakup kunjungan desa budaya Penglipuran, GWK Cultural Park, Tanah Lot, Pantai Pandawa, serta opsi kunjungan kampus/industri. Harga merupakan estimasi mulai dari.',
                'itineraries' => [
                    ['day_number' => 1, 'title' => 'Kedatangan di Bali & Pantai Pandawa', 'activity' => "Penjemputan rombongan di Bandara Ngurah Rai / Pelabuhan Gilimanuk.\nMengunjungi Pantai Pandawa dan Garuda Wisnu Kencana (GWK).\nMakan malam dan check-in hotel."],
                    ['day_number' => 2, 'title' => 'Kunjungan Edukasi & Desa Adat Penglipuran', 'activity' => "Sarapan di hotel.\nSesi kunjungan edukasi/industri atau Desa Adat Penglipuran yang bersih dan lestari.\nMenonton Tari Barong / Kecak sesuai jadwal dan kembali ke hotel."],
                    ['day_number' => 3, 'title' => 'Bedugul, Tanah Lot & Oleh-Oleh Khas Bali', 'activity' => "Sarapan di hotel.\nMengunjungi Pura Ulun Danu Beratan Bedugul dan Pura Tanah Lot.\nWisata belanja oleh-oleh di Krisna / Agung Bali."],
                    ['day_number' => 4, 'title' => 'Check-Out & Kepulangan', 'activity' => "Sarapan dan proses check-out hotel.\nPengantaran menuju bandara atau perjalanan darat kembali ke kota asal."],
                ],
                'inclusions' => [
                    'Transportasi bus wisata AC selama 4 hari di Bali',
                    'Akomodasi hotel 3 malam (sekamar bertiga/berempat untuk rombongan)',
                    'Konsumsi makan sesuai program, tiket wisata, dan tour leader Arfaka',
                    'Spanduk acara dan dokumentasi rombongan',
                ],
                'exclusions' => [
                    'Tiket pesawat/transportasi menuju Bali (tersedia opsi paket all-in)',
                    'Pengeluaran pribadi',
                ],
                'notes' => [
                    'Harga merupakan estimasi mulai per peserta dan dapat disesuaikan untuk rombongan besar (minimal 30 pax) serta agenda kunjungan khusus. Hubungi admin untuk penawaran resmi.',
                ],
            ],
        ];

        foreach ($packages as $data) {
            $package = TravelPackage::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'type' => $data['type'],
                    'name' => $data['name'],
                    'is_recommended' => $data['is_recommended'],
                    'price' => $data['price'],
                    'original_price' => null,
                    'duration' => $data['duration'],
                    'location' => $data['location'],
                    'image' => $data['image'],
                    'description' => $data['description'],
                ]
            );

            $categoryIds = collect($data['categories'])
                ->map(fn($slug) => $categories[$slug] ?? null)
                ->filter()
                ->values()
                ->all();
            if (!empty($categoryIds)) {
                $package->categories()->sync($categoryIds);
            }

            $this->replaceItineraries($package, $data['itineraries']);
            $this->replacePoints($package, [
                'inclusion' => $data['inclusions'],
                'exclusion' => $data['exclusions'],
                'note' => $data['notes'],
            ]);
        }
    }

    protected function replaceItineraries(TravelPackage $package, array $itineraries): void
    {
        $package->itineraries()->delete();
        foreach ($itineraries as $index => $item) {
            TravelPackageItinerary::create([
                'travel_package_id' => $package->id,
                'day_number' => $item['day_number'],
                'title' => $item['title'],
                'activity' => $item['activity'],
                'order' => $index + 1,
            ]);
        }
    }

    protected function replacePoints(TravelPackage $package, array $groupedPoints): void
    {
        $package->points()->delete();
        foreach ($groupedPoints as $type => $items) {
            foreach ($items as $index => $content) {
                TravelPackagePoint::create([
                    'travel_package_id' => $package->id,
                    'type' => $type,
                    'content' => $content,
                    'order' => $index + 1,
                ]);
            }
        }
    }

    protected function seedAllPackageDetailsAndGalleries(): void
    {
        // Bersihkan entri galeri lama yang file fisiknya tidak ada di storage
        foreach (TravelPackageGallery::all() as $pg) {
            if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($pg->image)) {
                $pg->delete();
            }
        }
        foreach (Gallery::all() as $g) {
            if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($g->image)) {
                $g->delete();
            }
        }

        $detailsMap = [
            'bali-location' => [
                'galleries' => [
                    'packages-thumbnails/bali-paradise.webp',
                    'galleries/galeri-bali.webp',
                    'packages-thumbnails/bali-study-tour.webp',
                ],
            ],
            'jakarta-hari-ini' => [
                'galleries' => [
                    'packages-thumbnails/jakarta-monas.webp',
                    'galleries/galeri-pulau-seribu.webp',
                ],
            ],
            'a-little-romance-in-italy' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '10+ PAX' => 35000000,
                    '6-9 PAX' => 37500000,
                    '4-5 PAX' => 41000000,
                    '2-3 PAX' => 46500000,
                ],
                'galleries' => [
                    'packages-thumbnails/Ndq4XURO0HbA1X5C2HLUbcTatgaLF96nhLabXTA8.jpg',
                    'packages-galleries/INDQ5g9sktUiiY9Xm3DSyPl8ZOGhtKRZgis6mjHc.jpg',
                ],
            ],
            'bali-edukasi-study-tour-4h3m' => [
                'trip_type' => 'study_tour',
                'tiers' => [
                    '40+ PAX' => 1450000,
                    '25-39 PAX' => 1650000,
                    '15-24 PAX' => 1950000,
                ],
                'galleries' => [
                    'packages-thumbnails/bali-study-tour.webp',
                    'packages-thumbnails/bali-paradise.webp',
                    'galleries/galeri-bali.webp',
                ],
            ],
            'pangandaran-beach-green-canyon-3h2m' => [
                'trip_type' => 'all_in_darat',
                'tiers' => [
                    '11-15 PAX' => 1150000,
                    '7-10 PAX' => 1300000,
                    '4-6 PAX' => 1500000,
                    '2-3 PAX' => 1950000,
                ],
                'galleries' => [
                    'packages-thumbnails/pangandaran-green-canyon.webp',
                    'galleries/galeri-bandung.webp',
                ],
            ],
            'bandung-ciwidey-lembang-escape-3h2m' => [
                'trip_type' => 'all_in_darat',
                'tiers' => [
                    '11-15 PAX' => 1250000,
                    '7-10 PAX' => 1450000,
                    '4-6 PAX' => 1750000,
                    '2-3 PAX' => 2350000,
                ],
                'galleries' => [
                    'packages-thumbnails/bandung-kawah-putih.webp',
                    'galleries/galeri-bandung.webp',
                ],
            ],
            'dieng-plateau-golden-sunrise-2h1m' => [
                'trip_type' => 'all_in_darat',
                'tiers' => [
                    '11-15 PAX' => 850000,
                    '7-10 PAX' => 980000,
                    '4-6 PAX' => 1200000,
                    '2-3 PAX' => 1650000,
                ],
                'galleries' => [
                    'packages-thumbnails/dieng-sikunir.webp',
                    'galleries/galeri-dieng.webp',
                ],
            ],
            'yogyakarta-heritage-adventure-3h2m' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '11-15 PAX' => 1350000,
                    '7-10 PAX' => 1550000,
                    '4-6 PAX' => 1850000,
                    '2-3 PAX' => 2450000,
                ],
                'galleries' => [
                    'packages-thumbnails/yogyakarta-prambanan.webp',
                    'galleries/galeri-yogyakarta.webp',
                ],
            ],
            'bromo-malang-batu-adventure-3h2m' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '11-15 PAX' => 1450000,
                    '7-10 PAX' => 1650000,
                    '4-6 PAX' => 1950000,
                    '2-3 PAX' => 2650000,
                ],
                'galleries' => [
                    'packages-thumbnails/bromo-malang.webp',
                    'galleries/galeri-bromo.webp',
                ],
            ],
            'labuan-bajo-sailing-komodo-3h2m' => [
                'trip_type' => 'sailing_trip',
                'tiers' => [
                    '11-15 PAX' => 3250000,
                    '7-10 PAX' => 3550000,
                    '4-6 PAX' => 3950000,
                    '2-3 PAX' => 4450000,
                ],
                'galleries' => [
                    'packages-thumbnails/labuan-bajo-padar.webp',
                    'galleries/galeri-labuan-bajo.webp',
                ],
            ],
            'kepulauan-seribu-island-hopping-2h1m' => [
                'trip_type' => 'all_in_laut',
                'tiers' => [
                    '15+ PAX' => 650000,
                    '7-14 PAX' => 725000,
                    '4-6 PAX' => 825000,
                    '2-3 PAX' => 975000,
                ],
                'galleries' => [
                    'packages-thumbnails/kepulauan-seribu.webp',
                    'galleries/galeri-pulau-seribu.webp',
                ],
            ],
            'bogor-puncak-corporate-outbound-2h1m' => [
                'trip_type' => 'outbound_gathering',
                'tiers' => [
                    '40+ PAX' => 750000,
                    '25-39 PAX' => 850000,
                    '15-24 PAX' => 980000,
                ],
                'galleries' => [
                    'packages-thumbnails/bogor-puncak.webp',
                    'galleries/galeri-bandung.webp',
                ],
            ],
            'anyer-carita-family-gathering-2h1m' => [
                'trip_type' => 'outbound_gathering',
                'tiers' => [
                    '40+ PAX' => 800000,
                    '25-39 PAX' => 900000,
                    '15-24 PAX' => 1050000,
                ],
                'galleries' => [
                    'packages-thumbnails/anyer-banten.webp',
                    'galleries/galeri-pulau-seribu.webp',
                ],
            ],
            'garut-cipanas-kawah-papandayan-2h1m' => [
                'trip_type' => 'all_in_darat',
                'tiers' => [
                    '11-15 PAX' => 850000,
                    '7-10 PAX' => 980000,
                    '4-6 PAX' => 1180000,
                    '2-3 PAX' => 1550000,
                ],
                'galleries' => [
                    'packages-thumbnails/garut-papandayan.webp',
                    'packages-thumbnails/bandung-kawah-putih.webp',
                ],
            ],
            'belitung-laskar-pelangi-island-3h2m' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '11-15 PAX' => 1850000,
                    '7-10 PAX' => 2050000,
                    '4-6 PAX' => 2350000,
                    '2-3 PAX' => 2850000,
                ],
                'galleries' => [
                    'packages-thumbnails/belitung-lengkuas.webp',
                    'galleries/galeri-belitung.webp',
                ],
            ],
            'lombok-gili-trawangan-mandalika-3h2m' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '11-15 PAX' => 2150000,
                    '7-10 PAX' => 2350000,
                    '4-6 PAX' => 2650000,
                    '2-3 PAX' => 3150000,
                ],
                'galleries' => [
                    'packages-thumbnails/lombok-gili.webp',
                    'packages-thumbnails/lombok-honeymoon.webp',
                ],
            ],
            'lombok-romantic-honeymoon-4h3m' => [
                'trip_type' => 'honeymoon_couple',
                'tiers' => [
                    '2 PAX' => 3450000,
                ],
                'galleries' => [
                    'packages-thumbnails/lombok-honeymoon.webp',
                    'packages-thumbnails/lombok-gili.webp',
                ],
            ],
            'raja-ampat-wayag-piaynemo-4h3m' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '11-15 PAX' => 6950000,
                    '7-10 PAX' => 7650000,
                    '4-6 PAX' => 8750000,
                    '2-3 PAX' => 10500000,
                ],
                'galleries' => [
                    'packages-thumbnails/raja-ampat-piaynemo.webp',
                    'galleries/galeri-raja-ampat.webp',
                ],
            ],
            'banyuwangi-ijen-baluran-de-djawatan-3h2m' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '11-15 PAX' => 1350000,
                    '7-10 PAX' => 1550000,
                    '4-6 PAX' => 1850000,
                    '2-3 PAX' => 2350000,
                ],
                'galleries' => [
                    'packages-thumbnails/banyuwangi-ijen.webp',
                    'galleries/galeri-bromo.webp',
                ],
            ],
            'karimunjawa-snorkeling-paradise-3h2m' => [
                'trip_type' => 'all_in_laut',
                'tiers' => [
                    '11-15 PAX' => 1250000,
                    '7-10 PAX' => 1400000,
                    '4-6 PAX' => 1650000,
                    '2-3 PAX' => 2050000,
                ],
                'galleries' => [
                    'packages-thumbnails/karimunjawa.webp',
                    'galleries/galeri-pulau-seribu.webp',
                ],
            ],
            'medan-danau-toba-samosir-3h2m' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '11-15 PAX' => 1950000,
                    '7-10 PAX' => 2150000,
                    '4-6 PAX' => 2450000,
                    '2-3 PAX' => 2950000,
                ],
                'galleries' => [
                    'packages-thumbnails/danau-toba-samosir.webp',
                    'galleries/galeri-danau-toba.webp',
                ],
            ],
            'padang-bukittinggi-minangkabau-3h2m' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '11-15 PAX' => 1850000,
                    '7-10 PAX' => 2050000,
                    '4-6 PAX' => 2350000,
                    '2-3 PAX' => 2850000,
                ],
                'galleries' => [
                    'packages-thumbnails/padang-bukittinggi.webp',
                    'galleries/galeri-bukittinggi.webp',
                ],
            ],
            'derawan-maratua-kakaban-3h2m' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '11-15 PAX' => 3350000,
                    '7-10 PAX' => 3650000,
                    '4-6 PAX' => 4150000,
                    '2-3 PAX' => 4950000,
                ],
                'galleries' => [
                    'packages-thumbnails/derawan-maratua.webp',
                    'galleries/galeri-labuan-bajo.webp',
                ],
            ],
            'sumba-explore-sabana-air-terjun-4h3m' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '11-15 PAX' => 3650000,
                    '7-10 PAX' => 3950000,
                    '4-6 PAX' => 4450000,
                    '2-3 PAX' => 5250000,
                ],
                'galleries' => [
                    'packages-thumbnails/sumba-wairinding.webp',
                    'galleries/galeri-sumba.webp',
                ],
            ],
            'semarang-solo-heritage-study-tour-3h2m' => [
                'trip_type' => 'study_tour',
                'tiers' => [
                    '40+ PAX' => 1150000,
                    '25-39 PAX' => 1300000,
                    '15-24 PAX' => 1550000,
                ],
                'galleries' => [
                    'packages-thumbnails/semarang-solo.webp',
                    'galleries/galeri-yogyakarta.webp',
                ],
            ],
            'singapura-malaysia-twin-city-4h3m' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '15+ PAX' => 5950000,
                    '10-14 PAX' => 6350000,
                    '6-9 PAX' => 6950000,
                    '2-5 PAX' => 7850000,
                ],
                'galleries' => [
                    'packages-thumbnails/singapura-malaysia.webp',
                    'galleries/galeri-singapura.webp',
                ],
            ],
            'bangkok-pattaya-city-culinary-4h3m' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '15+ PAX' => 6250000,
                    '10-14 PAX' => 6650000,
                    '6-9 PAX' => 7250000,
                    '2-5 PAX' => 8150000,
                ],
                'galleries' => [
                    'packages-thumbnails/bangkok-pattaya.webp',
                    'galleries/galeri-bangkok.webp',
                ],
            ],
            'tukurasu' => [
                'trip_type' => 'land_tour',
                'tiers' => [
                    '10+ PAX' => 18000000,
                    '6-9 PAX' => 19500000,
                    '4-5 PAX' => 21500000,
                    '2-3 PAX' => 24500000,
                ],
            ],
        ];

        foreach ($detailsMap as $slug => $cfg) {
            $package = TravelPackage::where('slug', $slug)->first();
            if (!$package) {
                continue;
            }

            if (!empty($cfg['tiers'])) {
                foreach ($cfg['tiers'] as $paxLabel => $price) {
                    TravelPackageDetail::updateOrCreate(
                        [
                            'travel_package_id' => $package->id,
                            'participant_count' => $paxLabel,
                            'trip_type' => $cfg['trip_type'],
                        ],
                        ['price' => $price]
                    );
                }
            }

            if (!empty($cfg['galleries'])) {
                foreach ($cfg['galleries'] as $idx => $imgPath) {
                    TravelPackageGallery::updateOrCreate(
                        [
                            'travel_package_id' => $package->id,
                            'order' => $idx + 1,
                        ],
                        ['image' => $imgPath]
                    );
                }
            }
        }
    }

    protected function polishGalleries(): void
    {
        $items = [
            'galleries/galeri-pulau-seribu.webp' => [
                'location' => 'Pulau Seribu',
                'customer' => 'Tim Arfaka',
                'caption' => 'Dokumentasi keseruan wisata bahari dan jelajah pulau di Kepulauan Seribu bersama Arfaka Tour.',
            ],
            'galleries/VJBLNnetY4jQ9o7HUsrFMJJBId8IKPM6KC2jZ9aU.jpg' => [
                'location' => 'Italia',
                'customer' => 'Yudikandar',
                'caption' => 'Momen perjalanan wisata Eropa menikmati keindahan arsitektur klasik di Milan, Italia.',
            ],
            'galleries/galeri-bali.webp' => [
                'location' => 'Bali',
                'customer' => 'Herman Family',
                'caption' => 'Liburan keluarga penuh kehangatan menikmati panorama pantai eksotis di Nusa Penida & Bali.',
            ],
            'galleries/gHpuBqHDoMa8XZrU9Cto2nC9kCDIuxyvFV7VYRaw.jpg' => [
                'location' => 'Jepang',
                'customer' => 'Bapak Alamagus',
                'caption' => 'Menikmati pemandangan ikonik Gunung Fuji yang memukau dalam rangkaian tur Jepang.',
            ],
            'galleries/galeri-bromo.webp' => [
                'location' => 'Bromo - Malang',
                'customer' => 'Peserta Open Trip Arfaka',
                'caption' => 'Panorama kaldera Gunung Bromo yang megah saat perjalanan Jeep 4x4 pagi hari.',
            ],
            'galleries/galeri-yogyakarta.webp' => [
                'location' => 'Yogyakarta',
                'customer' => 'Rombongan Study Tour',
                'caption' => 'Kunjungan wisata sejarah dan budaya Nusantara di kawasan candi ikonik Yogyakarta.',
            ],
            'galleries/galeri-labuan-bajo.webp' => [
                'location' => 'Labuan Bajo',
                'customer' => 'Sailing Komodo Trip',
                'caption' => 'Suasana dermaga Labuan Bajo sebelum berlayar menjelajahi Taman Nasional Komodo.',
            ],
            'galleries/galeri-raja-ampat.webp' => [
                'location' => 'Raja Ampat',
                'customer' => 'Private Trip Papua Barat',
                'caption' => 'Keindahan gugusan pulau karst dan perairan jernih khas Raja Ampat.',
            ],
            'galleries/galeri-danau-toba.webp' => [
                'location' => 'Danau Toba',
                'customer' => 'Family Gathering Sumatera',
                'caption' => 'Lanskap tenang Danau Toba dan perbukitan hijau Pulau Samosir.',
            ],
            'galleries/galeri-bukittinggi.webp' => [
                'location' => 'Padang - Bukittinggi',
                'customer' => 'Wisata Ranah Minang',
                'caption' => 'Berfoto di ikon bersejarah Jam Gadang di jantung Kota Bukittinggi.',
            ],
            'galleries/galeri-belitung.webp' => [
                'location' => 'Belitung',
                'customer' => 'Island Hopping Belitung',
                'caption' => 'Formasi batu granit raksasa yang unik di Pantai Tanjung Tinggi, Belitung.',
            ],
            'galleries/galeri-bandung.webp' => [
                'location' => 'Bandung',
                'customer' => 'Outing Perusahaan',
                'caption' => 'Menikmati udara sejuk pegunungan dan kawah wisata alam di Bandung Utara.',
            ],
            'galleries/galeri-sumba.webp' => [
                'location' => 'Sumba',
                'customer' => 'Explore Tanah Sumba',
                'caption' => 'Air jernih berwarna biru kehijauan di laguna alami Danau Weekuri, Sumba.',
            ],
            'galleries/galeri-singapura.webp' => [
                'location' => 'Singapura - Malaysia',
                'customer' => 'Grup Wisata 2 Negara',
                'caption' => 'Kemegahan Supertree Grove di Gardens by the Bay saat city tour Singapura.',
            ],
            'galleries/galeri-bangkok.webp' => [
                'location' => 'Thailand',
                'customer' => 'Bangkok Pattaya Tour',
                'caption' => 'Pemandangan pesisir teluk Pattaya yang memikat dari sudut pandang bukit.',
            ],
            'galleries/galeri-dieng.webp' => [
                'location' => 'Dieng',
                'customer' => 'Open Trip Dieng',
                'caption' => 'Kompleks Candi Arjuna yang diselimuti kabut tipis pagi di Dataran Tinggi Dieng.',
            ],
        ];

        foreach ($items as $image => $fields) {
            Gallery::updateOrCreate(
                ['image' => $image],
                $fields
            );
        }
    }
}
