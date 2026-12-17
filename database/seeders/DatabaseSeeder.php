<?php

namespace Database\Seeders;

use App\Enums\ItemCategory;
use App\Enums\JobWorkOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\UserRole;
use App\Enums\WorkOrderStatus;
use App\Models\BankAccount;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\DocumentSequence;
use App\Models\ServiceAdvisor;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkshopSetting;
use App\Services\DocumentNumberService;
use App\Services\DocumentWorkflowService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@kurniamandiri.co.id'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'phone' => '082277662112',
                'is_active' => true,
            ]
        );

        $saUser = User::query()->updateOrCreate(
            ['email' => 'sa@kurniamandiri.co.id'],
            [
                'name' => 'RADIT KHARISMA',
                'password' => Hash::make('password'),
                'role' => UserRole::ServiceAdvisor,
                'phone' => '0813-7700-3344',
                'is_active' => true,
            ]
        );

        WorkshopSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'name' => 'CV. KURNIA MANDIRI SERVICE',
                'tagline' => 'Bengkel Umum, Perawatan Armada & Suku Cadang',
                'address' => "Jl. Hj. Komarudin\ndepan Perum Glora Persada",
                'city' => 'Rajabasa, Bandar Lampung',
                'phone' => '082277662112',
                'email' => 'admin@kurniamandiri.co.id',
                'npwp' => '02.458.912.3-431.000',
                'default_currency' => 'IDR',
                'default_tax_percent' => 11.00,
                'default_terms' => '1/30 n/30',
                'default_prepared_by' => 'Jaya',
                'default_approved_by' => 'Ari Kurnia',
                'pdf_footer_note' => 'Setiap tagihan dilengkapi tanda terima service bertanda tangan & stempel resmi CV. KURNIA MANDIRI SERVICE.',
            ]
        );

        $mandiri = BankAccount::query()->create([
            'account_code' => '1000.06-MANDIRI',
            'bank_name' => 'Bank Mandiri',
            'account_number' => '1220001022261',
            'account_holder' => 'CV. KURNIA MANDIRI SERVICE',
            'branch' => 'Bandar Lampung',
            'is_default' => true,
            'is_active' => true,
        ]);

        $bca = BankAccount::query()->create([
            'account_code' => '1000.05-BCA',
            'bank_name' => 'Bank BCA',
            'account_number' => '5220881290',
            'account_holder' => 'CV. KURNIA MANDIRI SERVICE',
            'branch' => 'Bandar Lampung',
            'is_default' => false,
            'is_active' => true,
        ]);

        BankAccount::query()->create([
            'account_code' => '1000.01-KAS',
            'bank_name' => 'Kas Tunai Workshop',
            'account_number' => 'KAS-001',
            'account_holder' => 'CV. KURNIA MANDIRI SERVICE',
            'branch' => 'Rajabasa',
            'is_default' => false,
            'is_active' => true,
        ]);

        $saRadit = ServiceAdvisor::query()->create([
            'user_id' => $saUser->id,
            'code' => 'SA-001',
            'name' => 'RADIT KHARISMA',
            'phone' => '0813-7700-3344',
            'email' => 'sa@kurniamandiri.co.id',
            'is_active' => true,
        ]);

        $saJaya = ServiceAdvisor::query()->create([
            'code' => 'SA-002',
            'name' => 'Jaya',
            'phone' => '0812-7766-1100',
            'is_active' => true,
        ]);

        ServiceAdvisor::query()->create([
            'code' => 'SA-003',
            'name' => 'Ari Kurnia',
            'phone' => '0822-7766-2112',
            'is_active' => true,
        ]);

        // Customers
        $batavia = Customer::query()->create([
            'code' => 'CUST-0001',
            'name' => 'PT BATAVIA PROSPERINDO TRANS TBK',
            'customer_type' => 'company',
            'address' => "Lengkong Gudang Timur 99A\nTangerang Selatan Banten 15321, Indonesia",
            'pic_name' => 'epriyanti / egris.pratama',
            'phone' => '+62 21 5319 1717',
            'fax' => '+62 21 5319 1918',
            'email' => 'fleet@bataviaprosperindo.co.id',
            'default_terms' => '1/30 n/30',
        ]);

        $logistik = Customer::query()->create([
            'code' => 'CUST-0002',
            'name' => 'PT. LOGISTIK NUSANTARA JAYA',
            'customer_type' => 'company',
            'address' => 'Jl. Soekarno Hatta Bypass KM 9, Bandar Lampung',
            'pic_name' => 'Bpk. Agus Salim',
            'phone' => '0721-771122',
            'default_terms' => '1/30 n/30',
        ]);

        $berkah = Customer::query()->create([
            'code' => 'CUST-0003',
            'name' => 'CV. BERKAH TRANSINDO',
            'customer_type' => 'company',
            'address' => 'Jl. Raya Natar No. 45, Lampung Selatan',
            'pic_name' => 'Bpk. Hendro',
            'phone' => '0812-7200-8899',
            'default_terms' => 'NET 14',
        ]);

        // Vehicles
        $vBataviaElf = Vehicle::query()->create([
            'customer_id' => $batavia->id,
            'end_user_client' => 'PT. GLOBAL JET EXPRESS',
            'plate_number' => 'B 9858 SCP',
            'brand' => 'Isuzu',
            'model' => 'ELF NMR L 4.6 / E4 Box',
            'year' => 2024,
            'color' => 'White',
            'chassis_number' => 'MHCNMR81LRJ125713',
            'engine_number' => '4HL1G125713',
            'last_odometer' => 249472,
            'driver_name' => 'Rudi',
            'driver_phone' => '+62 853-8115-6949',
        ]);

        $vBataviaCanter = Vehicle::query()->create([
            'customer_id' => $batavia->id,
            'end_user_client' => 'PT. BATAVIA FLEET LAMPUNG',
            'plate_number' => 'B 9945 NXR',
            'brand' => 'Mitsubishi Fuso',
            'model' => 'Canter FE 74',
            'year' => 2022,
            'color' => 'Kuning',
            'last_odometer' => 196235,
        ]);

        $vLogistik = Vehicle::query()->create([
            'customer_id' => $logistik->id,
            'plate_number' => 'BE 9281 TXX',
            'brand' => 'Hino',
            'model' => 'Ranger FM 260 JD',
            'year' => 2023,
            'color' => 'Hijau',
            'last_odometer' => 118450,
        ]);

        $vBerkah = Vehicle::query()->create([
            'customer_id' => $berkah->id,
            'plate_number' => 'BE 8821 AB',
            'brand' => 'Mitsubishi',
            'model' => 'L300 Pick Up',
            'year' => 2023,
            'color' => 'Hitam',
            'last_odometer' => 64200,
        ]);

        // Catalog Items from WO 2026/89242 (Batavia)
        $discClutch = CatalogItem::query()->create([
            'code' => '8-98255-140-1 DISC CLUTCH ELF',
            'name' => '8-98255-140-1 DISC CLUTCH ELF NMR81 EURO4',
            'category' => ItemCategory::Sparepart,
            'unit' => 'PCS',
            'default_price' => 2550000,
            'requires_serial_number' => false,
        ]);

        $coverClutch = CatalogItem::query()->create([
            'code' => '8-97038831-3 COVER CLUTCH ELF',
            'name' => '8-97038831-3 COVER CLUTCH ELF NMR81 EURO4',
            'category' => ItemCategory::Sparepart,
            'unit' => 'PCS',
            'default_price' => 3300000,
            'requires_serial_number' => false,
        ]);

        $releaseBearing = CatalogItem::query()->create([
            'code' => '78TKL4801R RELEASE BEARING ELF',
            'name' => '78TKL4801R RELEASE BEARING ELF NMR81 EURO4',
            'category' => ItemCategory::Sparepart,
            'unit' => 'PCS',
            'default_price' => 700000,
            'requires_serial_number' => false,
        ]);

        $jasaKopling = CatalogItem::query()->create([
            'code' => 'JASA GANTI KOPLING SET',
            'name' => 'JASA GANTI KOPLING SET',
            'category' => ItemCategory::Jasa,
            'unit' => 'JASA',
            'default_price' => 900000,
            'requires_serial_number' => false,
        ]);

        $carbCleaner = CatalogItem::query()->create([
            'code' => 'TRC-V CARB CLEANER',
            'name' => 'TRC-V CARB CLEANER',
            'category' => ItemCategory::Sparepart,
            'unit' => 'PCS',
            'default_price' => 75000,
            'requires_serial_number' => false,
        ]);

        // Catalog Items from ESTKMS606 + Tires/Battery with Serial Number
        $so606Catalog = [
            ['JASA SERVICE BERKALA', 'SBE 290.000 KM', ItemCategory::Jasa, 'JASA', 200000, false],
            ['STEL REM ALL', 'STEL REM ALL', ItemCategory::Jasa, 'JASA', 200000, false],
            ['GREASE UP/TEMBAK GEMUK', 'GREASE UP/TEMBAK GEMUK', ItemCategory::Jasa, 'JASA', 75000, false],
            ['IAGO 15W-40', 'IAGO 15W-40', ItemCategory::Sparepart, 'LTR', 85000, false],
            ['Sakura C-1012/MX938500 - FILTE', 'Sakura C-1012/MX938500 - FILTER OLI CANTER L', ItemCategory::Sparepart, 'PCS', 150000, false],
            ['KM006101- FILTER SOLAR CANTER', 'KM006101- FILTER SOLAR CANTER ATAS (Kecil)', ItemCategory::Sparepart, 'PCS', 145000, false],
            ['KM006102- FILTER SOLAR CANTER', 'KM006102- FILTER SOLAR CANTER BAWAH (Besar)', ItemCategory::Sparepart, 'PCS', 215000, false],
            ['OEM ME017246-AIR FILTER CANTER', 'OEM ME017246-AIR FILTER CANTER', ItemCategory::Sparepart, 'PCS', 300000, false],
            ['WIPER BLADE', 'WIPER BLADE 16"', ItemCategory::Sparepart, 'PCS', 90000, false],
            ['JB XTRA GYRO 90 GL5', 'JB XTRA GYRO 90 GL5', ItemCategory::Sparepart, 'LTR', 80000, false],
            ['JB XTRA GYRO 140 GL5', 'JB XTRA GYRO 140 GL5', ItemCategory::Sparepart, 'LTR', 80000, false],
            ['GF ACCU 1 LITER BIRU', 'GF ACCU 1 LITER BIRU', ItemCategory::Sparepart, 'BTL', 23000, false],
            ['UPSOL RADIATOR COOLANT 1 L', 'UPSOL RADIATOR COOLANT 1 L', ItemCategory::Sparepart, 'BTL', 35000, false],
            ['C/P ELEKTRICAL LAMPU', 'C/P ELEKTRICAL LAMPU - LAMPU', ItemCategory::Jasa, 'JASA', 200000, false],
            ['BULB REM', 'BULB REM', ItemCategory::Sparepart, 'PCS', 30000, false],
            ['BULB FOGLAMP', 'BULB FOGLAMPH3', ItemCategory::Sparepart, 'PCS', 75000, false],
            ['FUSE 10 A', 'FUSE 10 A', ItemCategory::Sparepart, 'PCS', 15000, false],
            ['FUSE-15A', 'FUSE 15 A', ItemCategory::Sparepart, 'PCS', 15000, false],
            ['GAGANG SPION CANTER', 'GAGANG SPION CANTER', ItemCategory::Sparepart, 'PCS', 455000, false],
            ['SP-BAN-BS10', 'Ban Bridgestone R150 10.00-20 16PR', ItemCategory::Sparepart, 'PCS', 3250000, true],
            ['SP-AKI-N100', 'Aki GS Astra Hybrid N100 12V 100Ah', ItemCategory::Sparepart, 'PCS', 1950000, true],
        ];

        $catalogMap = [];
        foreach ($so606Catalog as [$code, $name, $cat, $unit, $price, $reqSn]) {
            $catalogMap[$code] = CatalogItem::query()->create([
                'code' => $code,
                'name' => $name,
                'category' => $cat,
                'unit' => $unit,
                'default_price' => $price,
                'requires_serial_number' => $reqSn,
            ]);
        }

        $yy = now()->format('y');
        DocumentSequence::query()->create(['doc_type' => DocumentNumberService::TYPE_SALES_ORDER, 'period_key' => 'GLOBAL', 'last_number' => 604]);
        DocumentSequence::query()->create(['doc_type' => DocumentNumberService::TYPE_WORK_ORDER, 'period_key' => $yy, 'last_number' => 1098]);
        DocumentSequence::query()->create(['doc_type' => DocumentNumberService::TYPE_SALES_INVOICE, 'period_key' => $yy, 'last_number' => 1223]);
        DocumentSequence::query()->create(['doc_type' => DocumentNumberService::TYPE_CUSTOMER_RECEIPT, 'period_key' => $yy, 'last_number' => 0]);

        /** @var DocumentWorkflowService $workflow */
        $workflow = app(DocumentWorkflowService::class);

        // CHAIN 1: Exact Batavia Reference (ESTKMS605 -> WO 2026/89242 -> PKB/26/1099 -> KMS261224 -> Cust. Receipt KMS261224)
        $soBatavia = $workflow->saveSalesOrder([
            'so_number' => 'ESTKMS605',
            'so_date' => '2026-12-01',
            'customer_id' => $batavia->id,
            'vehicle_id' => $vBataviaElf->id,
            'service_advisor_id' => $saJaya->id,
            'po_wo_number' => 'WO 2026/89242',
            'terms' => '1/30 n/30',
            'ship_date' => '2026-12-02',
            'order_by' => 'epriyanti',
            'ship_to' => 'PT BATAVIA PROSPERINDO TRANS TBK Di Tempat',
            'odometer' => 249472,
            'prepared_by' => 'Jaya',
            'approved_by' => 'Ari Kurnia',
            'status' => SalesOrderStatus::Approved->value,
        ], [
            ['catalog_item_id' => $jasaKopling->id, 'item_type' => 'jasa', 'item_code' => $jasaKopling->code, 'item_description' => $jasaKopling->name, 'qty' => 1, 'unit' => 'JASA', 'unit_price' => 900000, 'discount_type' => 'nominal', 'discount_value' => 0, 'tax_percent' => 0],
            ['catalog_item_id' => $discClutch->id, 'item_type' => 'sparepart', 'item_code' => $discClutch->code, 'item_description' => $discClutch->name, 'qty' => 1, 'unit' => 'PCS', 'unit_price' => 2550000, 'discount_type' => 'nominal', 'discount_value' => 0, 'tax_percent' => 0],
            ['catalog_item_id' => $coverClutch->id, 'item_type' => 'sparepart', 'item_code' => $coverClutch->code, 'item_description' => $coverClutch->name, 'qty' => 1, 'unit' => 'PCS', 'unit_price' => 3300000, 'discount_type' => 'nominal', 'discount_value' => 0, 'tax_percent' => 0],
            ['catalog_item_id' => $releaseBearing->id, 'item_type' => 'sparepart', 'item_code' => $releaseBearing->code, 'item_description' => $releaseBearing->name, 'qty' => 1, 'unit' => 'PCS', 'unit_price' => 700000, 'discount_type' => 'nominal', 'discount_value' => 0, 'tax_percent' => 0],
            ['catalog_item_id' => $carbCleaner->id, 'item_type' => 'sparepart', 'item_code' => $carbCleaner->code, 'item_description' => $carbCleaner->name, 'qty' => 2, 'unit' => 'PCS', 'unit_price' => 75000, 'discount_type' => 'nominal', 'discount_value' => 0, 'tax_percent' => 0],
        ], null, $admin);

        $woBatavia = $workflow->convertSalesOrderToJobWorkOrder($soBatavia, $admin);
        $woBatavia->update([
            'wo_number' => 'WO 2026/89242',
            'wo_category' => 'NORMAL',
            'request_date' => '2026-12-01',
            'estimated_completion_date' => '2026-12-02',
            'remark' => "km 249.472\nkeluhan overhoul clutch + ganti kampas kopling",
            'approved_by_client' => 'epriyanti',
            'executed_by_client' => 'egris.pratama',
            'executed_by_phone' => '+6281271375152',
            'checklist_wo_stamped' => true,
            'checklist_bank_statement' => true,
            'checklist_service_receipt' => true,
            'checklist_serial_numbers' => true,
            'checklist_billing_name' => true,
            'status' => JobWorkOrderStatus::Completed,
        ]);

        $pkbBatavia = $workflow->convertJobWorkOrderToWorkOrder($woBatavia->fresh(), $admin);
        $pkbBatavia = $workflow->saveWorkOrder([
            'job_date' => '2026-12-02',
            'customer_id' => $pkbBatavia->customer_id,
            'vehicle_id' => $pkbBatavia->vehicle_id,
            'service_advisor_id' => $pkbBatavia->service_advisor_id,
            'po_wo_number' => 'WO 2026/89242',
            'bill_to' => 'Di Tempat',
            'ship_to' => 'PT BATAVIA PROSPERINDO TRANS TBK Di Tempat',
            'odometer' => 249472,
            'prepared_by' => 'Jaya',
            'approved_by' => 'Ari Kurnia',
            'received_by' => 'Rudi',
            'status' => WorkOrderStatus::Completed->value,
        ], $pkbBatavia->items->map(fn ($i) => [
            'sales_order_item_id' => $i->sales_order_item_id,
            'catalog_item_id' => $i->catalog_item_id,
            'item_code' => $i->item_code,
            'item_description' => $i->item_description,
            'qty' => (float) $i->qty,
            'unit' => $i->unit,
            'serial_number' => null,
        ])->all(), $pkbBatavia, $admin);
        // Ensure exact PDF date/number match on PKB & Invoice
        $pkbBatavia->update(['pkb_number' => 'PKB/26/1099', 'job_date' => '2026-12-02']);

        $invBatavia = $workflow->convertWorkOrderToInvoice($pkbBatavia->fresh(), $admin);
        $invBatavia->update([
            'invoice_number' => 'KMS261224',
            'invoice_date' => '2026-12-05',
            'due_date' => '2027-01-04',
            'ship_date' => '2026-12-02',
            'prepared_by' => 'Jaya',
            'approved_by' => 'Ari Kurnia',
        ]);

        $workflow->createCustomerReceipt([
            'form_number' => 'KMS261224',
            'customer_id' => $batavia->id,
            'received_from' => 'PT BATAVIA PROSPERINDO TRANS TBK',
            'payment_date' => '2026-12-05',
            'cheque_date' => '2026-12-05',
            'bank_account_id' => $mandiri->id,
            'cheque_amount' => 7600000,
            'currency' => 'IDR',
            'rate' => 1,
            'memo' => 'B 9858 SCP',
            'regards_name' => 'Ari Kurnia',
        ], [
            ['sales_invoice_id' => $invBatavia->id, 'payment_amount' => 7600000, 'discount_amount' => 0],
        ], $admin);

        // CHAIN 2: Exact Batavia 19-Item Sales Order ESTKMS606 (Total 4.088.000, Approved -> Ready for PKB)
        $so606Items = [
            [$catalogMap['JASA SERVICE BERKALA'], 'JASA SERVICE BERKALA', 'SBE 290.000 KM', 1, 'JASA', 200000],
            [$catalogMap['STEL REM ALL'], 'STEL REM ALL', 'STEL REM ALL', 1, 'JASA', 200000],
            [$catalogMap['GREASE UP/TEMBAK GEMUK'], 'GREASE UP/TEMBAK GEMUK', 'GREASE UP/TEMBAK GEMUK', 1, 'JASA', 75000],
            [$catalogMap['IAGO 15W-40'], 'IAGO 15W-40', 'IAGO 15W-40', 10, 'LTR', 85000],
            [$catalogMap['Sakura C-1012/MX938500 - FILTE'], 'Sakura C-1012/MX938500 - FILTE', 'Sakura C-1012/MX938500 - FILTER OLI CANTER L', 1, 'PCS', 150000],
            [$catalogMap['KM006101- FILTER SOLAR CANTER'], 'KM006101- FILTER SOLAR CANTER', 'KM006101- FILTER SOLAR CANTER ATAS (Kecil)', 1, 'PCS', 145000],
            [$catalogMap['KM006102- FILTER SOLAR CANTER'], 'KM006102- FILTER SOLAR CANTER', 'KM006102- FILTER SOLAR CANTER BAWAH (Besar)', 1, 'PCS', 215000],
            [$catalogMap['OEM ME017246-AIR FILTER CANTER'], 'OEM ME017246-AIR FILTER CANTER', 'OEM ME017246-AIR FILTER CANTER', 1, 'PCS', 300000],
            [$catalogMap['WIPER BLADE'], 'WIPER BLADE', 'WIPER BLADE 16"', 2, 'PCS', 90000],
            [$catalogMap['JB XTRA GYRO 90 GL5'], 'JB XTRA GYRO 90 GL5', 'JB XTRA GYRO 90 GL5', 4, 'LTR', 80000],
            [$catalogMap['JB XTRA GYRO 140 GL5'], 'JB XTRA GYRO 140 GL5', 'JB XTRA GYRO 140 GL5', 6, 'LTR', 80000],
            [$catalogMap['GF ACCU 1 LITER BIRU'], 'GF ACCU 1 LITER BIRU', 'GF ACCU 1 LITER BIRU', 1, 'BTL', 23000],
            [$catalogMap['UPSOL RADIATOR COOLANT 1 L'], 'UPSOL RADIATOR COOLANT 1 L', 'UPSOL RADIATOR COOLANT 1 L', 2, 'BTL', 35000],
            [$catalogMap['C/P ELEKTRICAL LAMPU'], 'C/P ELEKTRICAL LAMPU', 'C/P ELEKTRICAL LAMPU - LAMPU', 1, 'JASA', 200000],
            [$catalogMap['BULB REM'], 'BULB REM', 'BULB REM', 1, 'PCS', 30000],
            [$catalogMap['BULB FOGLAMP'], 'BULB FOGLAMP', 'BULB FOGLAMPH3', 2, 'PCS', 75000],
            [$catalogMap['FUSE 10 A'], 'FUSE 10 A', 'FUSE 10 A', 2, 'PCS', 15000],
            [$catalogMap['FUSE-15A'], '0', 'FUSE 15 A', 1, 'PCS', 15000],
            [$catalogMap['GAGANG SPION CANTER'], 'GAGANG SPION CANTER', 'GAGANG SPION CANTER', 1, 'PCS', 455000],
        ];

        $so606 = $workflow->saveSalesOrder([
            'so_number' => 'ESTKMS606',
            'so_date' => '2026-12-05',
            'customer_id' => $batavia->id,
            'vehicle_id' => $vBataviaCanter->id,
            'service_advisor_id' => $saRadit->id,
            'po_wo_number' => 'WO 2026/89938',
            'terms' => '1/30 n/30',
            'ship_date' => '2026-12-05',
            'order_by' => 'RADIT',
            'ship_to' => 'PT BATAVIA PROSPERINDO TRANS TBK Di Tempat',
            'odometer' => 196235,
            'prepared_by' => 'Jaya',
            'approved_by' => 'Ari Kurnia',
            'status' => SalesOrderStatus::Approved->value,
        ], collect($so606Items)->map(fn ($row) => [
            'catalog_item_id' => $row[0]->id,
            'item_type' => $row[0]->category->value,
            'item_code' => $row[1],
            'item_description' => $row[2],
            'qty' => $row[3],
            'unit' => $row[4],
            'unit_price' => $row[5],
            'discount_type' => 'nominal',
            'discount_value' => 0,
            'tax_percent' => 0,
        ])->all(), null, $admin);

        $wo606 = $workflow->convertSalesOrderToJobWorkOrder($so606, $admin);
        $wo606->update([
            'remark' => 'Service berkala 290.000 KM + perbaikan lampu & spion',
            'checklist_bank_statement' => true,
            'checklist_billing_name' => true,
        ]);

        // CHAIN 3: Active Unpaid / Partial Invoice (Rp 7.600.000 with Serial Numbers) for Dashboard & Receipt Testing
        $ban = $catalogMap['SP-BAN-BS10'];
        $aki = $catalogMap['SP-AKI-N100'];
        $so3 = $workflow->saveSalesOrder([
            'so_number' => 'ESTKMS607',
            'so_date' => now()->subDays(3)->toDateString(),
            'customer_id' => $logistik->id,
            'vehicle_id' => $vLogistik->id,
            'service_advisor_id' => $saJaya->id,
            'po_wo_number' => 'WO 2026/90012',
            'terms' => '1/30 n/30',
            'odometer' => 118450,
            'prepared_by' => 'Jaya',
            'approved_by' => 'Ari Kurnia',
            'status' => SalesOrderStatus::Approved->value,
        ], [
            ['catalog_item_id' => $ban->id, 'item_code' => $ban->code, 'item_description' => $ban->name, 'qty' => 2, 'unit' => 'PCS', 'unit_price' => 3250000, 'discount_type' => 'nominal', 'discount_value' => 0, 'tax_percent' => 0],
            ['catalog_item_id' => $jasaKopling->id, 'item_code' => 'JS-PASANG-BAN', 'item_description' => 'Jasa Pasang & Spooring Ban Truk', 'qty' => 1, 'unit' => 'JASA', 'unit_price' => 1100000, 'discount_type' => 'nominal', 'discount_value' => 0, 'tax_percent' => 0],
        ], null, $admin);

        $pkb3 = $workflow->convertSalesOrderToWorkOrder($so3, $admin);
        $pkb3 = $workflow->saveWorkOrder([
            'job_date' => now()->subDays(2)->toDateString(),
            'customer_id' => $pkb3->customer_id,
            'vehicle_id' => $pkb3->vehicle_id,
            'service_advisor_id' => $pkb3->service_advisor_id,
            'po_wo_number' => $pkb3->po_wo_number,
            'bill_to' => $pkb3->bill_to,
            'ship_to' => $pkb3->ship_to,
            'odometer' => 118450,
            'prepared_by' => 'Jaya',
            'approved_by' => 'Ari Kurnia',
            'status' => WorkOrderStatus::Completed->value,
        ], $pkb3->items->map(fn ($i, $idx) => [
            'sales_order_item_id' => $i->sales_order_item_id,
            'catalog_item_id' => $i->catalog_item_id,
            'item_code' => $i->item_code,
            'item_description' => $i->item_description,
            'qty' => (float) $i->qty,
            'unit' => $i->unit,
            'serial_number' => $idx === 0 ? 'LAMA: BS881 / BARU: BS9901-9902' : null,
        ])->all(), $pkb3, $admin);

        $inv3 = $workflow->convertWorkOrderToInvoice($pkb3, $admin);
        $workflow->createCustomerReceipt([
            'customer_id' => $logistik->id,
            'received_from' => $logistik->name,
            'payment_date' => now()->subDay()->toDateString(),
            'bank_account_id' => $bca->id,
            'cheque_number' => 'BCA-DP-01',
            'cheque_amount' => 3000000,
            'currency' => 'IDR',
            'rate' => 1,
        ], [
            ['sales_invoice_id' => $inv3->id, 'payment_amount' => 3000000, 'discount_amount' => 0],
        ], $admin);

        // CHAIN 4: Active PKB In Progress (BE 8821 AB)
        $so4 = $workflow->saveSalesOrder([
            'so_number' => 'ESTKMS608',
            'so_date' => now()->toDateString(),
            'customer_id' => $berkah->id,
            'vehicle_id' => $vBerkah->id,
            'service_advisor_id' => $saRadit->id,
            'po_wo_number' => 'WO 2026/90045',
            'terms' => 'NET 14',
            'odometer' => 64200,
            'prepared_by' => 'Jaya',
            'approved_by' => 'Ari Kurnia',
            'status' => SalesOrderStatus::Approved->value,
        ], [
            ['catalog_item_id' => $aki->id, 'item_code' => $aki->code, 'item_description' => $aki->name, 'qty' => 1, 'unit' => 'PCS', 'unit_price' => 1950000, 'discount_type' => 'nominal', 'discount_value' => 0, 'tax_percent' => 0],
        ], null, $admin);

        $pkb4 = $workflow->convertSalesOrderToWorkOrder($so4, $admin);
        $workflow->updateWorkOrderStatus($pkb4, WorkOrderStatus::InProgress);

        // Sync document_sequences safely above all seeded numbers
        DocumentSequence::query()->updateOrCreate(
            ['doc_type' => DocumentNumberService::TYPE_SALES_ORDER, 'period_key' => 'GLOBAL'],
            ['last_number' => 608]
        );
        DocumentSequence::query()->updateOrCreate(
            ['doc_type' => DocumentNumberService::TYPE_JOB_WORK_ORDER, 'period_key' => now()->format('Y')],
            ['last_number' => 89938]
        );
        DocumentSequence::query()->updateOrCreate(
            ['doc_type' => DocumentNumberService::TYPE_WORK_ORDER, 'period_key' => $yy],
            ['last_number' => 1101]
        );
        DocumentSequence::query()->updateOrCreate(
            ['doc_type' => DocumentNumberService::TYPE_SALES_INVOICE, 'period_key' => $yy],
            ['last_number' => 1226]
        );
        DocumentSequence::query()->updateOrCreate(
            ['doc_type' => DocumentNumberService::TYPE_CUSTOMER_RECEIPT, 'period_key' => $yy],
            ['last_number' => 2]
        );

        $this->call(LandingPageSeeder::class);
    }
}
