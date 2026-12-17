<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InvoicePaymentStatus;
use App\Enums\JobWorkOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\WorkOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\CustomerReceipt;
use App\Models\JobWorkOrder;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\WorkOrder;
use App\Models\WorkshopSetting;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $now = now();
        $startOfMonth = $now->copy()->startOfMonth()->toDateString();
        $endOfMonth = $now->copy()->endOfMonth()->toDateString();
        $sixMonthsStart = $now->copy()->subMonths(5)->startOfMonth()->toDateString();

        $activePkbCount = WorkOrder::query()
            ->whereIn('status', [WorkOrderStatus::Open->value, WorkOrderStatus::InProgress->value])
            ->count();

        $completedPkbPendingInvoiceCount = WorkOrder::query()
            ->where('status', WorkOrderStatus::Completed->value)
            ->count();

        $pendingSoCount = SalesOrder::query()
            ->whereIn('status', [SalesOrderStatus::Draft->value, SalesOrderStatus::PendingApproval->value])
            ->count();

        $activeWoCount = JobWorkOrder::query()
            ->whereIn('status', [
                JobWorkOrderStatus::Draft->value,
                JobWorkOrderStatus::Approved->value,
                JobWorkOrderStatus::InProgress->value,
            ])
            ->count();

        $totalOwing = (float) SalesInvoice::query()
            ->whereIn('payment_status', [InvoicePaymentStatus::Unpaid->value, InvoicePaymentStatus::Partial->value])
            ->sum('owing_amount');

        $unpaidInvoicesCount = SalesInvoice::query()
            ->whereIn('payment_status', [InvoicePaymentStatus::Unpaid->value, InvoicePaymentStatus::Partial->value])
            ->count();

        $overdueInvoicesCount = SalesInvoice::query()
            ->whereIn('payment_status', [InvoicePaymentStatus::Unpaid->value, InvoicePaymentStatus::Partial->value])
            ->whereNotNull('due_date')
            ->where('due_date', '<', $now->toDateString())
            ->count();

        $monthlyInvoiced = (float) SalesInvoice::query()
            ->whereBetween('invoice_date', [$startOfMonth, $endOfMonth])
            ->sum('total_invoice');

        $monthlyIncome = (float) CustomerReceipt::query()
            ->whereBetween('payment_date', [$startOfMonth, $endOfMonth])
            ->sum('total_payment');

        $monthlyReceiptsCount = CustomerReceipt::query()
            ->whereBetween('payment_date', [$startOfMonth, $endOfMonth])
            ->count();

        $collectionRate = $monthlyInvoiced > 0
            ? min(100, (int) round(($monthlyIncome / $monthlyInvoiced) * 100))
            : ($monthlyIncome > 0 ? 100 : 0);

        $pipelineCounts = [
            'wo' => JobWorkOrder::query()->where('status', '!=', JobWorkOrderStatus::Cancelled->value)->count(),
            'so' => SalesOrder::query()->where('status', '!=', SalesOrderStatus::Cancelled->value)->count(),
            'pkb' => WorkOrder::query()->where('status', '!=', WorkOrderStatus::Cancelled->value)->count(),
            'invoice' => SalesInvoice::query()->count(),
            'receipt' => CustomerReceipt::query()->count(),
        ];

        // Portable 6-month trend (PostgreSQL + SQLite compatible)
        $invoiceRows = SalesInvoice::query()
            ->whereBetween('invoice_date', [$sixMonthsStart, $endOfMonth])
            ->get(['invoice_date', 'total_invoice'])
            ->groupBy(fn ($row) => $row->invoice_date->format('Y-m'));

        $receiptRows = CustomerReceipt::query()
            ->whereBetween('payment_date', [$sixMonthsStart, $endOfMonth])
            ->get(['payment_date', 'total_payment'])
            ->groupBy(fn ($row) => $row->payment_date->format('Y-m'));

        $rawTrend = [];
        $maxTrendValue = 0.0;
        for ($i = 5; $i >= 0; $i--) {
            $monthDate = $now->copy()->subMonths($i);
            $ym = $monthDate->format('Y-m');
            $invoiced = (float) ($invoiceRows->get($ym)?->sum('total_invoice') ?? 0);
            $paid = (float) ($receiptRows->get($ym)?->sum('total_payment') ?? 0);
            $maxTrendValue = max($maxTrendValue, $invoiced, $paid);

            $rawTrend[] = [
                'label' => $monthDate->translatedFormat('M y'),
                'invoiced' => $invoiced,
                'paid' => $paid,
            ];
        }

        $monthlyTrend = array_map(function (array $row) use ($maxTrendValue): array {
            $row['invoicedPct'] = $maxTrendValue > 0 ? max($row['invoiced'] > 0 ? 8 : 0, (int) round(($row['invoiced'] / $maxTrendValue) * 100)) : 0;
            $row['paidPct'] = $maxTrendValue > 0 ? max($row['paid'] > 0 ? 8 : 0, (int) round(($row['paid'] / $maxTrendValue) * 100)) : 0;

            return $row;
        }, $rawTrend);

        $incompleteQuery = JobWorkOrder::query()
            ->with(['customer', 'vehicle'])
            ->where('status', '!=', JobWorkOrderStatus::Cancelled->value)
            ->where(function ($sub) {
                $sub->where('checklist_wo_stamped', false)
                    ->orWhere('checklist_bank_statement', false)
                    ->orWhere('checklist_service_receipt', false)
                    ->orWhere('checklist_billing_name', false);
            });

        $incompleteBillingCount = (clone $incompleteQuery)->count();
        $incompleteBillingWos = (clone $incompleteQuery)
            ->orderByDesc('request_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $activeWorkOrders = WorkOrder::query()
            ->with(['customer', 'vehicle', 'serviceAdvisor'])
            ->whereIn('status', [WorkOrderStatus::Open->value, WorkOrderStatus::InProgress->value, WorkOrderStatus::Completed->value])
            ->orderByDesc('job_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $unpaidInvoices = SalesInvoice::query()
            ->with(['customer', 'vehicle'])
            ->whereIn('payment_status', [InvoicePaymentStatus::Unpaid->value, InvoicePaymentStatus::Partial->value])
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $recentSalesOrders = SalesOrder::query()
            ->with(['customer', 'vehicle'])
            ->orderByDesc('so_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'setting' => WorkshopSetting::current(),
            'activePkbCount' => $activePkbCount,
            'completedPkbPendingInvoiceCount' => $completedPkbPendingInvoiceCount,
            'pendingSoCount' => $pendingSoCount,
            'activeWoCount' => $activeWoCount,
            'totalOwing' => $totalOwing,
            'unpaidInvoicesCount' => $unpaidInvoicesCount,
            'overdueInvoicesCount' => $overdueInvoicesCount,
            'monthlyInvoiced' => $monthlyInvoiced,
            'monthlyIncome' => $monthlyIncome,
            'monthlyReceiptsCount' => $monthlyReceiptsCount,
            'collectionRate' => $collectionRate,
            'pipelineCounts' => $pipelineCounts,
            'monthlyTrend' => $monthlyTrend,
            'incompleteBillingCount' => $incompleteBillingCount,
            'incompleteBillingWos' => $incompleteBillingWos,
            'activeWorkOrders' => $activeWorkOrders,
            'unpaidInvoices' => $unpaidInvoices,
            'recentSalesOrders' => $recentSalesOrders,
        ]);
    }
}
