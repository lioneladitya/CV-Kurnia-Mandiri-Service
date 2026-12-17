<?php

namespace App\Enums;

enum JobWorkOrderStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Approved => 'Approved (WO)',
            self::InProgress => 'Diproses',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Approved => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::InProgress => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Completed => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            self::Cancelled => 'bg-rose-100 text-rose-800 border-rose-200',
        };
    }
}
