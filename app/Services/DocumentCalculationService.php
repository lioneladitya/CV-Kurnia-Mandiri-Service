<?php

namespace App\Services;

use App\Helpers\Terbilang;

class DocumentCalculationService
{
    /**
     * Calculate line item amounts.
     *
     * @param  array{
     *     qty?: float|int|string,
     *     unit_price?: float|int|string,
     *     discount_type?: string,
     *     discount_value?: float|int|string,
     *     tax_percent?: float|int|string
     * }  $item
     * @return array{
     *     qty: int,
     *     unit_price: float,
     *     discount_type: string,
     *     discount_value: float,
     *     discount_amount: float,
     *     tax_percent: float,
     *     tax_amount: float,
     *     amount: float
     * }
     */
    public function calculateLineItem(array $item): array
    {
        $qty = max(0, (int) round((float) ($item['qty'] ?? 0)));
        $unitPrice = max(0, round((float) ($item['unit_price'] ?? 0), 2));
        $discountType = ($item['discount_type'] ?? 'nominal') === 'percent' ? 'percent' : 'nominal';
        $discountValue = max(0, round((float) ($item['discount_value'] ?? 0), 2));
        $taxPercent = max(0, round((float) ($item['tax_percent'] ?? 0), 2));

        $gross = round($qty * $unitPrice, 2);

        if ($discountType === 'percent') {
            $discountValue = min($discountValue, 100);
            $discountAmount = round($gross * ($discountValue / 100), 2);
        } else {
            $discountAmount = round(min($discountValue, $gross), 2);
        }

        $net = max(0, round($gross - $discountAmount, 2));
        $taxAmount = round($net * ($taxPercent / 100), 2);

        return [
            'qty' => $qty,
            'unit_price' => $unitPrice,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'discount_amount' => $discountAmount,
            'tax_percent' => $taxPercent,
            'tax_amount' => $taxAmount,
            'amount' => $net,
        ];
    }

    /**
     * Calculate document-level subtotal, header discount, tax total, freight, grand total, and Terbilang.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     subtotal: float,
     *     discount_type: string,
     *     discount_rate: float,
     *     discount_amount: float,
     *     tax_total: float,
     *     freight: float,
     *     total: float,
     *     terbilang: string
     * }
     */
    public function calculateDocumentTotals(
        array $items,
        string $headerDiscountType = 'nominal',
        float|int|string $headerDiscountRate = 0,
        float|int|string $freight = 0
    ): array {
        $calculatedItems = [];
        $subtotal = 0.0;
        $taxTotal = 0.0;

        foreach ($items as $item) {
            $calc = $this->calculateLineItem($item);
            $calculatedItems[] = array_merge($item, $calc);
            $subtotal += $calc['amount'];
            $taxTotal += $calc['tax_amount'];
        }

        $subtotal = round($subtotal, 2);
        $taxTotal = round($taxTotal, 2);

        $headerDiscountType = $headerDiscountType === 'percent' ? 'percent' : 'nominal';
        $headerDiscountRate = max(0, round((float) $headerDiscountRate, 2));
        $freight = max(0, round((float) $freight, 2));

        if ($headerDiscountType === 'percent') {
            $headerDiscountRate = min($headerDiscountRate, 100);
            $discountAmount = round($subtotal * ($headerDiscountRate / 100), 2);
        } else {
            $discountAmount = round(min($headerDiscountRate, $subtotal), 2);
        }

        $total = max(0, round($subtotal - $discountAmount + $taxTotal + $freight, 2));

        return [
            'items' => $calculatedItems,
            'subtotal' => $subtotal,
            'discount_type' => $headerDiscountType,
            'discount_rate' => $headerDiscountRate,
            'discount_amount' => $discountAmount,
            'tax_total' => $taxTotal,
            'freight' => $freight,
            'total' => $total,
            'terbilang' => Terbilang::convert($total),
        ];
    }

    public function parseTermsDays(?string $terms): int
    {
        if (! $terms) {
            return 0;
        }

        $normalized = strtolower(trim($terms));

        if (in_array($normalized, ['cod', 'cash', 'tunai'], true)) {
            return 0;
        }

        if (preg_match('/n\s*\/\s*(\d+)/', $normalized, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match('/net\s*(\d+)/', $normalized, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match('/(\d+)\s*hari/', $normalized, $matches)) {
            return (int) $matches[1];
        }

        return 0;
    }
}
