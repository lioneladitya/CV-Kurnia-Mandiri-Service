<?php

namespace App\Models;

use App\Enums\JobWorkOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\WorkOrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'so_number',
        'so_date',
        'customer_id',
        'vehicle_id',
        'service_advisor_id',
        'created_by',
        'po_wo_number',
        'terms',
        'fob',
        'ship_via',
        'ship_date',
        'order_by',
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
        'estimated_freight',
        'total_order',
        'terbilang',
        'notes',
        'prepared_by',
        'approved_by',
        'approved_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'so_date' => 'date',
            'ship_date' => 'date',
            'approved_at' => 'datetime',
            'odometer' => 'integer',
            'subtotal' => 'decimal:2',
            'discount_rate' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'estimated_freight' => 'decimal:2',
            'total_order' => 'decimal:2',
            'status' => SalesOrderStatus::class,
        ];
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
        return $this->hasMany(SalesOrderItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function activeWorkOrder(): HasOne
    {
        return $this->hasOne(WorkOrder::class)
            ->where('status', '!=', WorkOrderStatus::Cancelled->value)
            ->latestOfMany();
    }

    public function salesInvoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class);
    }

    public function jobWorkOrders(): HasMany
    {
        return $this->hasMany(JobWorkOrder::class);
    }

    public function activeJobWorkOrder(): HasOne
    {
        return $this->hasOne(JobWorkOrder::class)
            ->where('status', '!=', JobWorkOrderStatus::Cancelled->value)
            ->latestOfMany();
    }

    public function canEdit(): bool
    {
        return $this->status !== SalesOrderStatus::Cancelled
            && ! $this->jobWorkOrders()->where('status', '!=', JobWorkOrderStatus::Cancelled->value)->exists()
            && ! $this->workOrders()->where('status', '!=', WorkOrderStatus::Cancelled->value)->exists()
            && ! $this->salesInvoices()->exists();
    }

    public function canConvertToJobWorkOrder(): bool
    {
        return $this->status === SalesOrderStatus::Approved
            && ! $this->jobWorkOrders()->where('status', '!=', JobWorkOrderStatus::Cancelled->value)->exists();
    }

    public function canConvertToWorkOrder(): bool
    {
        return $this->status === SalesOrderStatus::Approved
            && ! $this->workOrders()->where('status', '!=', WorkOrderStatus::Cancelled->value)->exists();
    }

    public function canConvertToInvoice(): bool
    {
        return $this->status === SalesOrderStatus::Approved
            && ! $this->salesInvoices()->exists();
    }

    public function canDelete(): bool
    {
        return ! $this->jobWorkOrders()->exists()
            && ! $this->workOrders()->exists()
            && ! $this->salesInvoices()->exists();
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . mb_strtolower($term) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->whereRaw('LOWER(so_number) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(po_wo_number, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(vehicle_plate_snapshot) LIKE ?', [$like])
                ->orWhereHas('customer', fn (Builder $cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$like]));
        });
    }
}
