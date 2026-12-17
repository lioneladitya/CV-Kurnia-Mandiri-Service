<?php

namespace App\Enums;

enum InvoicePaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Lunas',
            self::Partial => 'Sebagian',
            self::Paid => 'Lunas',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Unpaid => 'bg-rose-100 text-rose-800 border-rose-200',
            self::Partial => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Paid => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        };
    }
}
