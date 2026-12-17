<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\CustomerReceipt;
use App\Models\JobWorkOrder;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\WorkOrder;
use App\Models\WorkshopSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class PdfExportController extends Controller
{
    public function salesOrder(Request $request, SalesOrder $salesOrder): Response
    {
        $salesOrder->load(['customer', 'vehicle', 'serviceAdvisor', 'items']);
        $setting = WorkshopSetting::current();

        $pdf = Pdf::loadView('pdf.sales-order', [
            'salesOrder' => $salesOrder,
            'setting' => $setting,
            'logoDataUri' => $this->resolveLogoDataUri($setting),
        ])->setPaper('a4', 'portrait');

        $filename = $this->safeFilename($salesOrder->so_number) . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function workOrder(Request $request, WorkOrder $workOrder): Response
    {
        $workOrder->load(['salesOrder', 'customer', 'vehicle', 'serviceAdvisor', 'items']);
        $setting = WorkshopSetting::current();

        $pdf = Pdf::loadView('pdf.work-order', [
            'workOrder' => $workOrder,
            'setting' => $setting,
            'logoDataUri' => $this->resolveLogoDataUri($setting),
        ])->setPaper('a4', 'portrait');

        $filename = $this->safeFilename($workOrder->pkb_number) . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function salesInvoice(Request $request, SalesInvoice $salesInvoice): Response
    {
        $salesInvoice->load(['salesOrder', 'workOrder', 'customer', 'vehicle', 'serviceAdvisor', 'items']);
        $setting = WorkshopSetting::current();
        $defaultBank = BankAccount::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->first();

        $pdf = Pdf::loadView('pdf.sales-invoice', [
            'invoice' => $salesInvoice,
            'setting' => $setting,
            'defaultBank' => $defaultBank,
            'logoDataUri' => $this->resolveLogoDataUri($setting),
        ])->setPaper('a4', 'portrait');

        $filename = $this->safeFilename($salesInvoice->invoice_number) . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function customerReceipt(Request $request, CustomerReceipt $customerReceipt): Response
    {
        $customerReceipt->load(['customer', 'bankAccount', 'items']);
        $setting = WorkshopSetting::current();

        $pdf = Pdf::loadView('pdf.customer-receipt', [
            'receipt' => $customerReceipt,
            'setting' => $setting,
            'logoDataUri' => $this->resolveLogoDataUri($setting),
        ])->setPaper('a4', 'portrait');

        $filename = $this->safeFilename($customerReceipt->form_number) . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function jobWorkOrder(Request $request, JobWorkOrder $jobWorkOrder): Response
    {
        $jobWorkOrder->load(['customer', 'vehicle', 'serviceAdvisor', 'items']);
        $setting = WorkshopSetting::current();
        $vendorLogoDataUri = $this->resolveLogoDataUri($setting);

        $pdf = Pdf::loadView('pdf.job-work-order', [
            'wo' => $jobWorkOrder,
            'setting' => $setting,
            'customerLogoDataUri' => $this->resolveFileDataUri($jobWorkOrder->customer?->logo_path),
            'vendorLogoDataUri' => $vendorLogoDataUri,
            'logoDataUri' => $vendorLogoDataUri,
        ])->setPaper('a4', 'portrait');

        $filename = $this->safeFilename($jobWorkOrder->wo_number) . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function bankStatement(Request $request): Response
    {
        $setting = WorkshopSetting::current();

        $bankAccount = null;
        if ($request->filled('bank_account_id')) {
            $bankAccount = BankAccount::query()->find($request->integer('bank_account_id'));
        }
        if (! $bankAccount) {
            $bankAccount = BankAccount::query()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->firstOrFail();
        }

        $jobWorkOrder = $request->filled('job_work_order_id')
            ? JobWorkOrder::query()->with(['customer', 'vehicle'])->find($request->integer('job_work_order_id'))
            : null;

        $salesOrder = $request->filled('sales_order_id')
            ? SalesOrder::query()->with(['customer', 'vehicle'])->find($request->integer('sales_order_id'))
            : null;

        $salesInvoice = $request->filled('sales_invoice_id')
            ? SalesInvoice::query()->with(['customer', 'vehicle'])->find($request->integer('sales_invoice_id'))
            : null;

        $pdf = Pdf::loadView('pdf.bank-statement', [
            'setting' => $setting,
            'bank' => $bankAccount,
            'wo' => $jobWorkOrder,
            'salesOrder' => $salesOrder,
            'invoice' => $salesInvoice,
            'logoDataUri' => $this->resolveLogoDataUri($setting),
        ])->setPaper('a4', 'portrait');

        $filename = 'Surat-Pernyataan-Rekening-' . $this->safeFilename($bankAccount->bank_name) . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    private function safeFilename(string $documentNumber): string
    {
        return str_replace(['/', '\\', ' '], '-', $documentNumber);
    }

    private function resolveLogoDataUri(WorkshopSetting $setting): ?string
    {
        if ($setting->logo_path) {
            $dataUri = $this->resolveFileDataUri($setting->logo_path);
            if ($dataUri) {
                return $dataUri;
            }
        }

        $defaultLogo = public_path('images/kms-logo.png');
        if (is_file($defaultLogo)) {
            $contents = file_get_contents($defaultLogo);
            if ($contents !== false) {
                return 'data:image/png;base64,' . base64_encode($contents);
            }
        }

        return null;
    }

    private function resolveFileDataUri(?string $publicPath): ?string
    {
        if (! $publicPath || ! Storage::disk('public')->exists($publicPath)) {
            return null;
        }

        $contents = Storage::disk('public')->get($publicPath);
        $mime = Storage::disk('public')->mimeType($publicPath) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    }
}
