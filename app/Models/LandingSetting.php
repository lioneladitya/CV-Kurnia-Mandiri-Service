<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class LandingSetting extends Model
{
    protected $fillable = [
        'workshop_name',
        'tagline',
        'about_title',
        'about_description',
        'about_image_path',
        'address',
        'whatsapp_number',
        'operating_hours',
        'google_maps_url',
        'footer_text',
    ];

    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'workshop_name' => config('workshop.company_name', 'CV. KURNIA MANDIRI SERVICE'),
            'tagline' => 'Bengkel Umum, Perawatan Armada Niaga & Suku Cadang Resmi',
            'about_title' => 'Mitra Perawatan Armada Niaga & Kendaraan Operasional',
            'about_description' => 'CV. KURNIA MANDIRI SERVICE melayani perawatan berkala, perbaikan mekanikal, overhaul mesin dan kopling, kelistrikan, serta penyediaan suku cadang resmi untuk kendaraan operasional perusahaan maupun perorangan di Bandar Lampung.',
            'about_image_path' => 'images/landing/about-workshop.jpg',
            'address' => 'Jl. Hj. Komarudin, depan Perum Glora Persada, Rajabasa, Bandar Lampung',
            'whatsapp_number' => '+62 822-7766-2112',
            'operating_hours' => 'Senin - Sabtu, 08:00 - 17:00 WIB',
            'google_maps_url' => 'https://maps.google.com/?q=Jl.+Hj.+Komarudin+Rajabasa+Bandar+Lampung',
            'footer_text' => 'Mitra terpercaya perawatan kendaraan niaga dan armada perusahaan dengan sistem Estimasi/SO, PKB, dan penagihan transparan.',
        ]);
    }

    public function whatsappUrl(?string $message = null): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_number) ?: '6282277662112';
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }

        $url = 'https://wa.me/' . $digits;
        if ($message !== null && trim($message) !== '') {
            $url .= '?text=' . rawurlencode(trim($message));
        }

        return $url;
    }

    public function aboutImageUrl(): ?string
    {
        if (! $this->about_image_path) {
            return is_file(public_path('images/landing/about-workshop.jpg'))
                ? asset('images/landing/about-workshop.jpg')
                : null;
        }

        if (str_starts_with($this->about_image_path, 'images/')) {
            return asset($this->about_image_path);
        }

        if ($this->exists && Storage::disk('public')->exists($this->about_image_path)) {
            return route('landing.media', ['type' => 'setting', 'id' => $this->id]) . '?v=' . ($this->updated_at?->timestamp ?? 1);
        }

        return null;
    }
}
