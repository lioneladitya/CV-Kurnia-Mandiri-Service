<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerReceiptItem extends Model
{
    protected $fillable = [
        'customer_receipt_id',
        'sales_invoice_id',
        'invoice_number_snapshot',
        'invoice_date_snapshot',
        'invoice_amount',
        'owing_before',
        'payment_amount',
        'discount_amount',
        'owing_after',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date_snapshot' => 'date',
            'invoice_amount' => 'decimal:2',
            'owing_before' => 'decimal:2',
            'payment_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'owing_after' => 'decimal:2',
        ];
    }

    public function customerReceipt(): BelongsTo
    {
        return $this->belongsTo(CustomerReceipt::class);
    }

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
    }
}
