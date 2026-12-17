<?php

namespace App\Helpers;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class Terbilang
{
    private const MONTHS_ID = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];
    private const UNITS = [
        '',
        'satu',
        'dua',
        'tiga',
        'empat',
        'lima',
        'enam',
        'tujuh',
        'delapan',
        'sembilan',
        'sepuluh',
        'sebelas',
    ];

    public static function convert(float|int|string|null $amount, bool $withRupiah = false): string
    {
        if ($amount === null || $amount === '') {
            return $withRupiah ? 'Nol rupiah' : 'Nol';
        }

        $numeric = round((float) $amount, 2);

        if ($numeric == 0.0) {
            return $withRupiah ? 'Nol rupiah' : 'Nol';
        }

        $isNegative = $numeric < 0;
        $absValue = abs($numeric);

        $integerPart = (int) floor($absValue);
        $fractionCents = (int) round(($absValue - $integerPart) * 100);

        if ($fractionCents === 100) {
            $integerPart++;
            $fractionCents = 0;
        }

        $words = $integerPart === 0 ? 'nol' : trim(self::spellInteger($integerPart));

        if ($fractionCents > 0) {
            $centsString = str_pad((string) $fractionCents, 2, '0', STR_PAD_LEFT);
            $centsString = rtrim($centsString, '0');
            $digitWords = [];
            foreach (str_split($centsString) as $digit) {
                $digitInt = (int) $digit;
                $digitWords[] = $digitInt === 0 ? 'nol' : self::UNITS[$digitInt];
            }
            $words .= ' koma ' . implode(' ', $digitWords);
        }

        if ($isNegative) {
            $words = 'minus ' . $words;
        }

        $words = preg_replace('/\s+/', ' ', trim($words)) ?? trim($words);

        if ($withRupiah) {
            $words .= ' rupiah';
        }

        return ucfirst($words);
    }

    public static function formatCurrency(float|int|string|null $amount, string $prefix = 'Rp '): string
    {
        $numeric = (float) ($amount ?? 0);

        return $prefix . number_format($numeric, 0, ',', '.');
    }

    public static function formatAmount(float|int|string|null $amount): string
    {
        $numeric = (float) ($amount ?? 0);

        return number_format($numeric, 0, ',', '.');
    }

    public static function formatDateId(CarbonInterface|string|null $date): string
    {
        if (! $date) {
            return '';
        }

        $carbon = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        $month = self::MONTHS_ID[$carbon->month] ?? $carbon->format('M');

        return sprintf('%d %s %s', $carbon->day, $month, $carbon->format('Y'));
    }

    private static function spellInteger(int $value): string
    {
        if ($value < 12) {
            return self::UNITS[$value];
        }

        if ($value < 20) {
            return self::spellInteger($value - 10) . ' belas';
        }

        if ($value < 100) {
            $tens = intdiv($value, 10);
            $rem = $value % 10;

            return trim(self::UNITS[$tens] . ' puluh ' . self::spellInteger($rem));
        }

        if ($value < 200) {
            return trim('seratus ' . self::spellInteger($value - 100));
        }

        if ($value < 1000) {
            $hundreds = intdiv($value, 100);
            $rem = $value % 100;

            return trim(self::UNITS[$hundreds] . ' ratus ' . self::spellInteger($rem));
        }

        if ($value < 2000) {
            return trim('seribu ' . self::spellInteger($value - 1000));
        }

        if ($value < 1_000_000) {
            $thousands = intdiv($value, 1000);
            $rem = $value % 1000;

            return trim(self::spellInteger($thousands) . ' ribu ' . self::spellInteger($rem));
        }

        if ($value < 1_000_000_000) {
            $millions = intdiv($value, 1_000_000);
            $rem = $value % 1_000_000;

            return trim(self::spellInteger($millions) . ' juta ' . self::spellInteger($rem));
        }

        if ($value < 1_000_000_000_000) {
            $billions = intdiv($value, 1_000_000_000);
            $rem = $value % 1_000_000_000;

            return trim(self::spellInteger($billions) . ' miliar ' . self::spellInteger($rem));
        }

        $trillions = intdiv($value, 1_000_000_000_000);
        $rem = $value % 1_000_000_000_000;

        return trim(self::spellInteger($trillions) . ' triliun ' . self::spellInteger($rem));
    }
}
