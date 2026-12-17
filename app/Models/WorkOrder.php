<?php

namespace App\Models;

use App\Enums\WorkOrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'pkb_number',
        'job_date',
        'sales_order_id',
        'job_work_order_id',
        'customer_id',
        'vehicle_id',
        'service_advisor_id',
        'created_by',
        'po_wo_number',
        'bill_to',
        'ship_to',
        'ship_via',
        'vehicle_plate_snapshot',
        'vehicle_description_snapshot',
        'odometer',
        'mechanic_notes',
        'prepared_by',
        'approved_by',
        'shipped_by',
        'received_by',
        'status',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'job_date' => 'date',
            'completed_at' => 'datetime',
            'odometer' => 'integer',
            'status' => WorkOrderStatus::class,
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
        return $this->hasMany(WorkOrderItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function salesInvoice(): HasOne
    {
        return $this->hasOne(SalesInvoice::class)->latestOfMany();
    }

    public function canEdit(): bool
    {
        return ! in_array($this->status, [WorkOrderStatus::Invoiced, WorkOrderStatus::Cancelled], true)
            && ! $this->salesInvoice()->exists();
    }

    public function canConvertToInvoice(): bool
    {
        return ! in_array($this->status, [WorkOrderStatus::Invoiced, WorkOrderStatus::Cancelled], true)
            && ! $this->salesInvoice()->exists();
    }

    public function canDelete(): bool
    {
        return ! $this->salesInvoice()->exists();
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . mb_strtolower($term) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->whereRaw('LOWER(pkb_number) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(po_wo_number, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(vehicle_plate_snapshot) LIKE ?', [$like])
                ->orWhereHas('customer', fn (Builder $cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$like]));
        });
    }
}
