<?php

namespace Tests\Unit;

use App\Services\DocumentCalculationService;
use PHPUnit\Framework\TestCase;

class DocumentCalculationServiceTest extends TestCase
{
    private DocumentCalculationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DocumentCalculationService();
    }

    public function test_it_calculates_line_and_document_totals_accurately(): void
    {
        $result = $this->service->calculateDocumentTotals([
            [
                'qty' => 2,
                'unit_price' => 3000000,
                'discount_type' => 'percent',
                'discount_value' => 10, // 600,000 disc -> 5,400,000 net
                'tax_percent' => 11,    // 594,000 tax
            ],
            [
                'qty' => 1,
                'unit_price' => 2500000,
                'discount_type' => 'nominal',
                'discount_value' => 200000, // 2,300,000 net
                'tax_percent' => 0,
            ],
        ], 'nominal', 100000, 150000);

        $this->assertSame(7700000.0, $result['subtotal']);
        $this->assertSame(100000.0, $result['discount_amount']);
        $this->assertSame(594000.0, $result['tax_total']);
        $this->assertSame(150000.0, $result['freight']);
        $this->assertSame(8344000.0, $result['total']);
        $this->assertSame('Delapan juta tiga ratus empat puluh empat ribu', $result['terbilang']);
    }

    public function test_it_calculates_header_percent_discount_and_parses_terms(): void
    {
        $result = $this->service->calculateDocumentTotals([
            ['qty' => 2, 'unit_price' => 1000000, 'discount_type' => 'nominal', 'discount_value' => 0, 'tax_percent' => 0],
        ], 'percent', 5, 0);

        $this->assertSame(2000000.0, $result['subtotal']);
        $this->assertSame(100000.0, $result['discount_amount']);
        $this->assertSame(1900000.0, $result['total']);

        $this->assertSame(30, $this->service->parseTermsDays('1/30 n/30'));
        $this->assertSame(14, $this->service->parseTermsDays('NET 14'));
        $this->assertSame(0, $this->service->parseTermsDays('COD'));
    }
}
