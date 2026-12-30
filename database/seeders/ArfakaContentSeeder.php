<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\CompanyProfile;
use App\Models\Gallery;
use App\Models\TravelPackage;
use App\Models\TravelPackageDetail;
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
                'image' => 'packages-galleries/ahG3rt28bDBiPKWwNP2orTQVDdzIKhhq0iA4rVBR.jpg',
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
                'image' => 'packages-galleries/qJMQsbs0K5GoYvPwHaiipFrSbq4l6P3c8ItfIsxi.jpg',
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
                'image' => 'packages-galleries/Z00NHekVRnk2k3pRCmyBe01fQZiBoTMuYb8Gi5Au.jpg',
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
                'image' => 'packages-galleries/ibIQVguy6oNNjXUBGCTKxDbXqUGMiAnJ2UuhGmHF.jpg',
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
                'image' => 'packages-galleries/Uj4HDqJKciIuPjNF0Oss9x64EdqaJY7bqSh6swbK.jpg',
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
                'image' => 'packages-galleries/oFU55YaTMftBf70Ok7zG8JGjvtSNfVgrsemElOTP.png',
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
                'image' => 'packages-galleries/2WHHtJxc8g4E3hr7yUJsuZ3peFYIRVzDnrdjiilU.jpg',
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
                'image' => 'packages-galleries/RIHCBvNqvDAqGBh4dON0GeB65NZc0Ip7hx2LDZey.jpg',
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

    protected function polishGalleries(): void
    {
        $updates = [
            'galleries/01M42GG80YRFPF9W374QKYSHM5.jpg' => [
                'customer' => 'Tim Arfaka',
                'caption' => 'Dokumentasi keseruan wisata bahari dan jelajah pulau di Kepulauan Seribu bersama Arfaka Tour.',
            ],
            'galleries/VJBLNnetY4jQ9o7HUsrFMJJBId8IKPM6KC2jZ9aU.jpg' => [
                'customer' => 'Yudikandar',
                'caption' => 'Momen perjalanan wisata Eropa menikmati keindahan arsitektur klasik di Milan, Italia.',
            ],
            'galleries/XfU4USi49lJR5EFgeKMhYky4N0kBQBUU0lbMgCwM.jpg' => [
                'customer' => 'Herman Family',
                'caption' => 'Liburan keluarga penuh kehangatan menikmati panorama pantai eksotis di Bali.',
            ],
            'galleries/gHpuBqHDoMa8XZrU9Cto2nC9kCDIuxyvFV7VYRaw.jpg' => [
                'customer' => 'Bapak Alamagus',
                'caption' => 'Menikmati pemandangan ikonik Gunung Fuji yang memukau dalam rangkaian tur Jepang.',
            ],
        ];

        foreach ($updates as $image => $fields) {
            $gallery = Gallery::where('image', $image)->first();
            if ($gallery) {
                $gallery->update($fields);
            }
        }
    }
}
