<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkshopSetting extends Model
{
    protected $fillable = [
        'name',
        'tagline',
        'address',
        'city',
        'phone',
        'email',
        'npwp',
        'logo_path',
        'default_currency',
        'default_tax_percent',
        'default_terms',
        'default_prepared_by',
        'default_approved_by',
        'pdf_footer_note',
    ];

    protected function casts(): array
    {
        return [
            'default_tax_percent' => 'decimal:2',
        ];
    }

    public static function current(): self
    {
        return self::query()->first() ?? new self([
            'name' => config('workshop.company_name', 'CV. KURNIA MANDIRI SERVICE'),
            'tagline' => 'Bengkel Umum, Perawatan Armada & Suku Cadang',
            'default_currency' => 'IDR',
            'default_tax_percent' => 11.00,
            'default_terms' => '1/30 n/30',
        ]);
    }
}
