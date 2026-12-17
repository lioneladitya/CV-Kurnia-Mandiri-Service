<?php

namespace Tests\Feature;

use App\Livewire\Admin\GlobalSearch;
use App\Models\CustomerReceipt;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardAndSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_seeded_kpis_search_and_renders_batavia_reference_pdfs(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@kurniamandiri.co.id')->firstOrFail();
        $this->actingAs($admin);

        // Dashboard loads with seeded KPIs and real workshop data
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Operasional Bengkel')
            ->assertSee('ESTKMS606')
            ->assertSee('BE 8821 AB');

        // Global search matches plate, PO/WO, and customer
        Livewire::test(GlobalSearch::class)
            ->set('query', 'B 9858 SCP')
            ->assertSee('B 9858 SCP')
            ->assertSee('PKB/26/1099')
            ->assertSee('KMS261224');

        Livewire::test(GlobalSearch::class)
            ->set('query', 'WO 2026/89938')
            ->assertSee('ESTKMS606');

        Livewire::test(GlobalSearch::class)
            ->set('query', 'BATAVIA PROSPERINDO')
            ->assertSee('PT BATAVIA PROSPERINDO TRANS TBK');

        // Verify all 4 seeded reference PDFs render cleanly (including 19-item multi-page ESTKMS606)
        $so606 = SalesOrder::query()->where('so_number', 'ESTKMS606')->firstOrFail();
        $this->assertSame('4088000.00', number_format((float) $so606->total_order, 2, '.', ''));
        $this->assertSame('Empat juta delapan puluh delapan ribu', $so606->terbilang);

        $pkb1099 = WorkOrder::query()->where('pkb_number', 'PKB/26/1099')->firstOrFail();
        $inv261224 = SalesInvoice::query()->where('invoice_number', 'KMS261224')->firstOrFail();
        $cr261224 = CustomerReceipt::query()->where('form_number', 'KMS261224')->firstOrFail();

        $this->get(route('admin.sales-orders.pdf', $so606))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('admin.work-orders.pdf', $pkb1099))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('admin.invoices.pdf', $inv261224))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('admin.receipts.pdf', $cr261224))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
