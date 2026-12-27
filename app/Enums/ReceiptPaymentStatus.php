<?php

namespace App\Enums;

enum ReceiptPaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Proses Pembayaran',
            self::Paid => 'Terbayar Lunas',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Paid => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        };
    }
}
