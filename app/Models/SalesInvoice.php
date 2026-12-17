<?php

namespace App\Models;

use App\Enums\InvoicePaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesInvoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'invoice_date',
        'due_date',
        'sales_order_id',
        'job_work_order_id',
        'work_order_id',
        'customer_id',
        'vehicle_id',
        'service_advisor_id',
        'created_by',
        'po_wo_number',
        'terms',
        'fob',
        'ship_via',
        'ship_date',
        'bill_to',
        'ship_to',
        'currency',
        'vehicle_plate_snapshot',
        'vehicle_description_snapshot',
        'odometer',
        'subtotal',
        'discount_type',
        'discount_rate',
        'discount_amount',
        'tax_total',
        'freight',
        'total_invoice',
        'paid_amount',
        'discount_settled',
        'owing_amount',
        'terbilang',
        'notes',
        'prepared_by',
        'approved_by',
        'shipped_by',
        'received_by',
        'payment_status',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'ship_date' => 'date',
            'odometer' => 'integer',
            'subtotal' => 'decimal:2',
            'discount_rate' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'freight' => 'decimal:2',
            'total_invoice' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'discount_settled' => 'decimal:2',
            'owing_amount' => 'decimal:2',
            'payment_status' => InvoicePaymentStatus::class,
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function jobWorkOrder(): BelongsTo
    {
        return $this->belongsTo(JobWorkOrder::class);
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function serviceAdvisor(): BelongsTo
    {
        return $this->belongsTo(ServiceAdvisor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesInvoiceItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function receiptItems(): HasMany
    {
        return $this->hasMany(CustomerReceiptItem::class);
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && (float) $this->owing_amount > 0
            && $this->due_date->isPast();
    }

    public function canEdit(): bool
    {
        return ! $this->receiptItems()
            ->whereHas('customerReceipt', fn (Builder $q) => $q->whereNull('deleted_at'))
            ->exists();
    }

    public function canDelete(): bool
    {
        return ! $this->receiptItems()
            ->whereHas('customerReceipt', fn (Builder $q) => $q->whereNull('deleted_at'))
            ->exists();
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . mb_strtolower($term) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->whereRaw('LOWER(invoice_number) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(po_wo_number, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(vehicle_plate_snapshot) LIKE ?', [$like])
                ->orWhereHas('customer', fn (Builder $cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$like]));
        });
    }
}
