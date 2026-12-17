<?php

namespace Tests\Unit;

use App\Helpers\Terbilang;
use PHPUnit\Framework\TestCase;

class TerbilangTest extends TestCase
{
    public function test_it_converts_prompt_example_and_common_amounts(): void
    {
        $this->assertSame('Nol', Terbilang::convert(0));
        $this->assertSame('Sebelas', Terbilang::convert(11));
        $this->assertSame('Seratus', Terbilang::convert(100));
        $this->assertSame('Seribu', Terbilang::convert(1000));
        $this->assertSame('Tujuh juta enam ratus ribu', Terbilang::convert(7600000));
        $this->assertSame('Empat juta delapan puluh delapan ribu', Terbilang::convert(4088000));
        $this->assertSame('Tujuh juta enam ratus ribu rupiah', Terbilang::convert(7600000, true));
        $this->assertSame(
            'Seratus dua puluh lima juta lima ratus ribu tujuh ratus lima puluh',
            Terbilang::convert(125500750)
        );
    }

    public function test_it_handles_decimals_negatives_currency_and_indonesian_short_dates(): void
    {
        $this->assertSame('Seribu lima ratus koma lima', Terbilang::convert(1500.50));
        $this->assertSame('Minus lima puluh ribu', Terbilang::convert(-50000));
        $this->assertSame('Rp 7.600.000', Terbilang::formatCurrency(7600000));
        $this->assertSame('7.600.000', Terbilang::formatAmount(7600000));
        $this->assertSame('5 Des 2026', Terbilang::formatDateId('2026-12-05'));
        $this->assertSame('2 Des 2026', Terbilang::formatDateId('2026-12-02'));
    }
}
