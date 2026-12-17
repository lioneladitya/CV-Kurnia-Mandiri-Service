<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    public const TYPE_SALES_ORDER = 'sales_order';
    public const TYPE_JOB_WORK_ORDER = 'job_work_order';
    public const TYPE_WORK_ORDER = 'work_order';
    public const TYPE_SALES_INVOICE = 'sales_invoice';
    public const TYPE_CUSTOMER_RECEIPT = 'customer_receipt';

    public function nextSalesOrderNumber(): string
    {
        $seq = $this->incrementSequence(self::TYPE_SALES_ORDER, 'GLOBAL');

        return $this->formatSalesOrderNumber($seq);
    }

    public function previewNextSalesOrderNumber(): string
    {
        $seq = $this->peekNextSequence(self::TYPE_SALES_ORDER, 'GLOBAL');

        return $this->formatSalesOrderNumber($seq);
    }

    public function nextJobWorkOrderNumber(?CarbonInterface $date = null): string
    {
        $year = ($date ?? now())->format('Y');
        $seq = $this->incrementSequence(self::TYPE_JOB_WORK_ORDER, $year);

        return $this->formatJobWorkOrderNumber($year, $seq);
    }

    public function previewNextJobWorkOrderNumber(?CarbonInterface $date = null): string
    {
        $year = ($date ?? now())->format('Y');
        $seq = $this->peekNextSequence(self::TYPE_JOB_WORK_ORDER, $year);

        return $this->formatJobWorkOrderNumber($year, $seq);
    }

    public function nextWorkOrderNumber(?CarbonInterface $date = null): string
    {
        $year = ($date ?? now())->format('y');
        $seq = $this->incrementSequence(self::TYPE_WORK_ORDER, $year);

        return $this->formatWorkOrderNumber($year, $seq);
    }

    public function previewNextWorkOrderNumber(?CarbonInterface $date = null): string
    {
        $year = ($date ?? now())->format('y');
        $seq = $this->peekNextSequence(self::TYPE_WORK_ORDER, $year);

        return $this->formatWorkOrderNumber($year, $seq);
    }

    public function nextSalesInvoiceNumber(?CarbonInterface $date = null): string
    {
        $year = ($date ?? now())->format('y');
        $seq = $this->incrementSequence(self::TYPE_SALES_INVOICE, $year);

        return $this->formatSalesInvoiceNumber($year, $seq);
    }

    public function previewNextSalesInvoiceNumber(?CarbonInterface $date = null): string
    {
        $year = ($date ?? now())->format('y');
        $seq = $this->peekNextSequence(self::TYPE_SALES_INVOICE, $year);

        return $this->formatSalesInvoiceNumber($year, $seq);
    }

    public function nextCustomerReceiptNumber(?CarbonInterface $date = null): string
    {
        $year = ($date ?? now())->format('y');
        $seq = $this->incrementSequence(self::TYPE_CUSTOMER_RECEIPT, $year);

        return $this->formatCustomerReceiptNumber($year, $seq);
    }

    public function previewNextCustomerReceiptNumber(?CarbonInterface $date = null): string
    {
        $year = ($date ?? now())->format('y');
        $seq = $this->peekNextSequence(self::TYPE_CUSTOMER_RECEIPT, $year);

        return $this->formatCustomerReceiptNumber($year, $seq);
    }

    private function formatSalesOrderNumber(int $seq): string
    {
        return 'ESTKMS' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    private function formatJobWorkOrderNumber(string $year, int $seq): string
    {
        return sprintf('WO %s/%s', $year, str_pad((string) $seq, 5, '0', STR_PAD_LEFT));
    }

    private function formatWorkOrderNumber(string $year, int $seq): string
    {
        return sprintf('PKB/%s/%s', $year, str_pad((string) $seq, 4, '0', STR_PAD_LEFT));
    }

    private function formatSalesInvoiceNumber(string $year, int $seq): string
    {
        return sprintf('KMS%s%s', $year, str_pad((string) $seq, 4, '0', STR_PAD_LEFT));
    }

    private function formatCustomerReceiptNumber(string $year, int $seq): string
    {
        return sprintf('CR/%s/%s', $year, str_pad((string) $seq, 4, '0', STR_PAD_LEFT));
    }

    private function incrementSequence(string $docType, string $periodKey): int
    {
        return DB::transaction(function () use ($docType, $periodKey): int {
            $sequence = DocumentSequence::query()
                ->where('doc_type', $docType)
                ->where('period_key', $periodKey)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = DocumentSequence::query()->create([
                    'doc_type' => $docType,
                    'period_key' => $periodKey,
                    'last_number' => 1,
                ]);

                return 1;
            }

            $sequence->last_number++;
            $sequence->save();

            return (int) $sequence->last_number;
        });
    }

    private function peekNextSequence(string $docType, string $periodKey): int
    {
        $sequence = DocumentSequence::query()
            ->where('doc_type', $docType)
            ->where('period_key', $periodKey)
            ->first();

        return $sequence ? ((int) $sequence->last_number + 1) : 1;
    }
}
