<?php

namespace App\Enums;

enum WorkOrderStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Invoiced = 'invoiced';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Terbuka',
            self::InProgress => 'Sedang Dikerjakan',
            self::Completed => 'Selesai',
            self::Invoiced => 'Sudah Difaktur',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Open => 'bg-sky-100 text-sky-800 border-sky-200',
            self::InProgress => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Completed => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Invoiced => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            self::Cancelled => 'bg-rose-100 text-rose-800 border-rose-200',
        };
    }
}
