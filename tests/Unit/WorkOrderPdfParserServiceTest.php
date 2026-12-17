<?php

namespace Tests\Unit;

use App\Services\WorkOrderPdfParserService;
use PHPUnit\Framework\TestCase;

class WorkOrderPdfParserServiceTest extends TestCase
{
    public function test_it_parses_batavia_work_order_text_accurately(): void
    {
        $sampleText = <<<'TEXT'
PT Batavia Prosperindo Trans Tbk
Lengkong Gudang Timur 99A
Tangerang Selatan Banten 15321, Indonesia
WORK ORDER
WO Number : WO 2026/89242
WO Category : NORMAL
Request Date : Tuesday, 01-Dec-2026
Estimated Completion Date : Wednesday, 02-Dec-2026
Remark : km 249.472
keluhan overhoul clutch + ganti kampas kopling
Revise Revised Remark :
Settled Km : 249472
Vendor : CV Kurnia Mandiri Service
Cp. Name : Ari kurnia
Cp. Phone : 082277662112
Cp. Address : Jl. Hj. Komarudin, depan Perum Glora Persada, Rajabasa, Bandar Lampung
Type : Isuzu ELF NMR L 4.6 / E4 Box Client : PT. GLOBAL JET EXPRESS
License Plate : B 9858 SCP Name : Rudi
Chassis Number : MHCNMR81LRJ125713 Phone : +62 853-8115-6949
Machine Number : 4HL1G125713 Year : 2024
Color : White
No Service / Sparepart Cost Total
1 [SM-AD] OVERHOUL CLUTCH [Isuzu ELF NMR L] 900,000.0
Total 900,000
No Sparepart Supplied By Qty Cost Total
1 [GENUINE] I8-98255 140-1 - DISC CLUTCH -
[GENUINE] I8-98255 140-1 - DISC CLUTCH WORKSHOP 1.0 2,550,000 2,550,000.0
2 [GENUINE] I8-97038 831-3 COVER CLUTCH -
[GENUINE] I8-97038 831-3 COVER CLUTCH WORKSHOP 1.0 3,300,000 3,300,000.0
3 [NSK] ZA-78TKL4801R-RELEASE BEARING NMR 81 -
[NSK] ZA-78TKL4801R-RELEASE BEARING NMR 81 WORKSHOP 1.0 700,000 700,000.0
4 [MT-CLEANER] CARBURATOR CLEANER - [MT-CLEANER]
CARBURATOR CLEANER WORKSHOP 2.0 75,000 150,000.0
Total 6,700,000
Total 7,600,000
Approved by, Executed by, Vendor,
epriyanti egris.pratama CV Kurnia Mandiri Service
01-Dec-2026 09:49 +6281271375152 Ari kurnia
Service Advisor 082277662112
Notes :
5. Setiap tagihan yang ditujukan ke batavia, harus dengan nama PT. BATAVIA PROSPERINDO TRANS, TBK
TEXT;

        $parser = new WorkOrderPdfParserService();
        $parsed = $parser->parseText($sampleText);

        $this->assertSame('WO 2026/89242', $parsed['wo_number']);
        $this->assertSame('NORMAL', $parsed['wo_category']);
        $this->assertSame('2026-12-01', $parsed['request_date']);
        $this->assertSame('2026-12-02', $parsed['estimated_completion_date']);
        $this->assertSame(249472, $parsed['odometer']);
        $this->assertStringContainsString('overhoul clutch', $parsed['remark']);
        $this->assertSame('PT Batavia Prosperindo Trans Tbk', $parsed['customer_name']);
        $this->assertSame('PT. GLOBAL JET EXPRESS', $parsed['end_user_client']);
        $this->assertSame('B 9858 SCP', $parsed['plate_number']);
        $this->assertSame('Isuzu', $parsed['brand']);
        $this->assertSame('ELF NMR L 4.6 / E4 Box', $parsed['model']);
        $this->assertSame('MHCNMR81LRJ125713', $parsed['chassis_number']);
        $this->assertSame('4HL1G125713', $parsed['engine_number']);
        $this->assertSame(2024, $parsed['year']);
        $this->assertSame('White', $parsed['color']);
        $this->assertSame('Rudi', $parsed['driver_name']);
        $this->assertSame('+62 853-8115-6949', $parsed['driver_phone']);
        $this->assertSame('epriyanti', $parsed['approved_by_client']);
        $this->assertSame('egris.pratama', $parsed['executed_by_client']);
        $this->assertSame('+6281271375152', $parsed['executed_by_phone']);

        $this->assertCount(5, $parsed['items']);
        $this->assertSame('jasa', $parsed['items'][0]['item_type']);
        $this->assertSame('900000', $parsed['items'][0]['unit_price']);

        $this->assertSame('sparepart', $parsed['items'][1]['item_type']);
        $this->assertSame('WORKSHOP', $parsed['items'][1]['supplied_by']);
        $this->assertSame('1', $parsed['items'][1]['qty']);
        $this->assertSame('2550000', $parsed['items'][1]['unit_price']);

        $this->assertSame('2', $parsed['items'][4]['qty']);
        $this->assertSame('75000', $parsed['items'][4]['unit_price']);
    }

    public function test_it_detects_scanned_pdf_when_file_has_no_extractable_text(): void
    {
        $parser = new WorkOrderPdfParserService();
        $result = $parser->parsePdfFile(__FILE__); // non-PDF file returns empty text gracefully

        $this->assertTrue($result['is_scanned']);
        $this->assertSame([], $result['items']);
    }
}
