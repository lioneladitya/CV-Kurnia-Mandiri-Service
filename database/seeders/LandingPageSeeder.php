<?php

namespace Database\Seeders;

use App\Models\LandingGallery;
use App\Models\LandingService;
use App\Models\LandingSetting;
use App\Models\LandingSlider;
use App\Models\LandingTestimonial;
use Illuminate\Database\Seeder;

class LandingPageSeeder extends Seeder
{
    public function run(): void
    {
        LandingSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'workshop_name' => 'CV. KURNIA MANDIRI SERVICE',
                'tagline' => 'Bengkel Umum, Perawatan Armada Niaga & Suku Cadang Resmi',
                'about_title' => 'Mitra Perawatan Armada Niaga & Kendaraan Operasional',
                'about_description' => "CV. KURNIA MANDIRI SERVICE hadir mendukung kelancaran operasional armada niaga dan kendaraan perusahaan Anda di Bandar Lampung. Setiap unit ditangani melalui alur Estimasi & Sales Order, Perintah Kerja Bengkel (PKB) dengan pencatatan nomor seri komponen, hingga penagihan faktur yang rapi dan terverifikasi.",
                'about_image_path' => 'images/landing/about-workshop.jpg',
                'address' => 'Jl. Hj. Komarudin, depan Perum Glora Persada, Rajabasa, Bandar Lampung',
                'whatsapp_number' => '+62 822-7766-2112',
                'operating_hours' => 'Senin - Sabtu, 08:00 - 17:00 WIB',
                'google_maps_url' => 'https://maps.google.com/?q=Jl.+Hj.+Komarudin+Rajabasa+Bandar+Lampung',
                'footer_text' => 'Bengkel perawatan kendaraan niaga, armada logistik, serta pengadaan suku cadang resmi dengan administrasi PKB dan penagihan terintegrasi.',
            ]
        );

        if (LandingSlider::query()->count() === 0) {
            LandingSlider::query()->insert([
                [
                    'badge_text' => 'Armada & Kendaraan Niaga',
                    'title' => 'Perawatan Armada Terjadwal, Operasional Bisnis Tetap Lancar',
                    'subtitle' => 'Penanganan unit truk diesel, box logistik, dan kendaraan operasional dengan prosedur bengkel terstandar serta pelaporan pengerjaan bengkel yang jelas.',
                    'image_path' => 'images/landing/hero-fleet.jpg',
                    'cta_text' => 'Booking via WhatsApp',
                    'cta_url' => '#kontak',
                    'sort_order' => 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'badge_text' => 'Overhaul Mesin & Kopling',
                    'title' => 'Overhaul Kopling, Transmisi & Mesin Diesel Presisi',
                    'subtitle' => 'Penggantian disc clutch, cover clutch, release bearing, dan penyetelan mekanikal menggunakan komponen genuine serta OEM bergaransi kerja.',
                    'image_path' => 'images/landing/hero-engine.jpg',
                    'cta_text' => 'Lihat Layanan',
                    'cta_url' => '#layanan',
                    'sort_order' => 2,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'badge_text' => 'Kelistrikan & Cek Progres',
                    'title' => 'Diagnosa Kelistrikan & Pantau Status Pengerjaan Unit',
                    'subtitle' => 'Pengecekan sistem kelistrikan armada, pengisian aki, dan transparansi tahap pengerjaan unit langsung melalui nomor polisi atau nomor PKB/SO.',
                    'image_path' => 'images/landing/hero-electrical.jpg',
                    'cta_text' => 'Cek Status Unit',
                    'cta_url' => '#cek-status',
                    'sort_order' => 3,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (LandingService::query()->count() === 0) {
            LandingService::query()->insert([
                [
                    'title' => 'Service Berkala Armada',
                    'description' => 'Perawatan rutin interval KM meliputi penggantian oli mesin, oli gardan dan transmisi, filter solar, filter udara, grease up, dan penyetelan rem.',
                    'icon_or_image' => 'wrench',
                    'sort_order' => 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Overhaul Mesin & Kopling',
                    'description' => 'Pengerjaan turun kopling set, overhaul transmisi, perbaikan sistem pengereman berat, serta kalibrasi komponen penggerak kendaraan niaga.',
                    'icon_or_image' => 'engine',
                    'sort_order' => 2,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Kelistrikan & AC Kendaraan',
                    'description' => 'Pemeriksaan jalur kabel bodi, alternator, motor starter, lampu kerja, sekring, dan perawatan sistem pendingin kabin agar unit siap jalan jauh.',
                    'icon_or_image' => 'bolt',
                    'sort_order' => 3,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Suku Cadang, Ban & Aki',
                    'description' => 'Penyediaan sparepart genuine maupun OEM, penggantian ban truk dan aki komersial lengkap dengan pencatatan nomor seri lama dan baru pada PKB.',
                    'icon_or_image' => 'tire',
                    'sort_order' => 4,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (LandingTestimonial::query()->count() === 0) {
            LandingTestimonial::query()->insert([
                [
                    'client_name' => 'Divisi Operasional Armada (Contoh)',
                    'company_name' => 'PT Batavia Prosperindo Trans Tbk',
                    'content' => 'Pencatatan PKB, kelengkapan berkas tagihan, dan kesesuaian rincian part sangat membantu proses verifikasi administrasi armada di lapangan.',
                    'rating' => 5,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'client_name' => 'Koordinator Fleet (Contoh)',
                    'company_name' => 'PT. Logistik Nusantara Jaya',
                    'content' => 'Penggantian ban dan aki langsung tercatat nomor seri di PKB serta faktur sehingga riwayat pemakaian komponen setiap unit lebih mudah diaudit.',
                    'rating' => 5,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'client_name' => 'Pengelola Unit (Contoh)',
                    'company_name' => 'CV. Berkah Transindo',
                    'content' => 'Penanganan cepat, estimasi pekerjaan jelas sebelum unit dikerjakan, dan komunikasi Service Advisor selalu responsif saat ada temuan tambahan.',
                    'rating' => 5,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (LandingGallery::query()->count() === 0) {
            LandingGallery::query()->insert([
                [
                    'title' => 'Area Perawatan Armada & Truk Box Niaga',
                    'category' => 'Armada',
                    'image_path' => 'images/landing/hero-fleet.jpg',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Overhaul Kopling Set & Transmisi Isuzu ELF',
                    'category' => 'Overhaul',
                    'image_path' => 'images/landing/hero-engine.jpg',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Inspeksi Kelistrikan & Sistem Starter Unit',
                    'category' => 'Kelistrikan',
                    'image_path' => 'images/landing/hero-electrical.jpg',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Fasilitas Bay Bengkel & Peralatan Kerja',
                    'category' => 'Workshop',
                    'image_path' => 'images/landing/about-workshop.jpg',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Stok Suku Cadang Resmi, Ban & Aki Komersial',
                    'category' => 'Suku Cadang',
                    'image_path' => 'images/landing/gallery-parts.jpg',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }
}
