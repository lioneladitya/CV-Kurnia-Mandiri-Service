<?php

namespace App\Livewire\Admin;

use App\Models\Customer;
use App\Models\CustomerReceipt;
use App\Models\JobWorkOrder;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\View\View;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $query = '';

    public function clear(): void
    {
        $this->query = '';
    }

    public function render(): View
    {
        $term = trim($this->query);
        $results = [
            'vehicles' => collect(),
            'salesOrders' => collect(),
            'jobWorkOrders' => collect(),
            'workOrders' => collect(),
            'invoices' => collect(),
            'receipts' => collect(),
            'customers' => collect(),
        ];

        if (mb_strlen($term) >= 2) {
            $results['vehicles'] = Vehicle::query()
                ->with('customer')
                ->search($term)
                ->limit(4)
                ->get();

            $results['salesOrders'] = SalesOrder::query()
                ->with('customer')
                ->search($term)
                ->orderByDesc('so_date')
                ->limit(4)
                ->get();

            $results['jobWorkOrders'] = JobWorkOrder::query()
                ->with('customer')
                ->search($term)
                ->orderByDesc('request_date')
                ->limit(4)
                ->get();

            $results['workOrders'] = WorkOrder::query()
                ->with('customer')
                ->search($term)
                ->orderByDesc('job_date')
                ->limit(4)
                ->get();

            $results['invoices'] = SalesInvoice::query()
                ->with('customer')
                ->search($term)
                ->orderByDesc('invoice_date')
                ->limit(4)
                ->get();

            $results['receipts'] = CustomerReceipt::query()
                ->with('customer')
                ->search($term)
                ->orderByDesc('payment_date')
                ->limit(4)
                ->get();

            $results['customers'] = Customer::query()
                ->search($term)
                ->limit(4)
                ->get();
        }

        $totalHits = collect($results)->sum(fn ($c) => $c->count());

        return view('livewire.admin.global-search', [
            'results' => $results,
            'totalHits' => $totalHits,
            'hasQuery' => mb_strlen($term) >= 2,
        ]);
    }
}
