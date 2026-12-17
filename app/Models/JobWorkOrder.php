<?php

namespace App\Models;

use App\Enums\JobWorkOrderStatus;
use App\Enums\WorkOrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobWorkOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'wo_number',
        'wo_category',
        'request_date',
        'estimated_completion_date',
        'sales_order_id',
        'customer_id',
        'vehicle_id',
        'service_advisor_id',
        'created_by',
        'vehicle_plate_snapshot',
        'vehicle_description_snapshot',
        'settled_km',
        'remark',
        'revised_remark',
        'approved_by_client',
        'approved_at',
        'executed_by_client',
        'executed_by_phone',
        'vendor_name',
        'vendor_cp_name',
        'vendor_cp_phone',
        'vendor_address',
        'service_total',
        'sparepart_total',
        'grand_total',
        'terbilang',
        'notes',
        'wo_original_file_path',
        'wo_stamped_file_path',
        'service_receipt_file_path',
        'checklist_wo_stamped',
        'checklist_bank_statement',
        'checklist_service_receipt',
        'checklist_serial_numbers',
        'checklist_billing_name',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'estimated_completion_date' => 'date',
            'approved_at' => 'datetime',
            'settled_km' => 'integer',
            'service_total' => 'decimal:2',
            'sparepart_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'checklist_wo_stamped' => 'boolean',
            'checklist_bank_statement' => 'boolean',
            'checklist_service_receipt' => 'boolean',
            'checklist_serial_numbers' => 'boolean',
            'checklist_billing_name' => 'boolean',
            'status' => JobWorkOrderStatus::class,
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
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
        return $this->hasMany(JobWorkOrderItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function serviceItems(): HasMany
    {
        return $this->items()->where('item_type', 'jasa');
    }

    public function sparepartItems(): HasMany
    {
        return $this->items()->where('item_type', '!=', 'jasa');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'job_work_order_id');
    }

    public function activeWorkOrder(): HasOne
    {
        return $this->hasOne(WorkOrder::class, 'job_work_order_id')
            ->where('status', '!=', WorkOrderStatus::Cancelled->value)
            ->latestOfMany();
    }

    public function salesInvoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class, 'job_work_order_id');
    }

    public function canEdit(): bool
    {
        return $this->status !== JobWorkOrderStatus::Cancelled
            && ! $this->workOrders()->where('status', '!=', WorkOrderStatus::Cancelled->value)->exists()
            && ! $this->salesInvoices()->exists();
    }

    public function canConvertToWorkOrder(): bool
    {
        return in_array($this->status, [JobWorkOrderStatus::Approved, JobWorkOrderStatus::InProgress, JobWorkOrderStatus::Completed], true)
            && ! $this->workOrders()->where('status', '!=', WorkOrderStatus::Cancelled->value)->exists();
    }

    public function canConvertToInvoice(): bool
    {
        return in_array($this->status, [JobWorkOrderStatus::Approved, JobWorkOrderStatus::InProgress, JobWorkOrderStatus::Completed], true)
            && ! $this->salesInvoices()->exists();
    }

    public function canConvertToSalesOrder(): bool
    {
        return $this->status !== JobWorkOrderStatus::Cancelled
            && $this->sales_order_id === null;
    }

    public function canDelete(): bool
    {
        return ! $this->workOrders()->exists()
            && ! $this->salesInvoices()->exists();
    }

    public function checklistCompletedCount(): int
    {
        $flags = [
            $this->checklist_wo_stamped,
            $this->checklist_bank_statement,
            $this->checklist_service_receipt,
            $this->checklist_serial_numbers,
            $this->checklist_billing_name,
        ];

        return count(array_filter($flags));
    }

    public function isBillingReady(): bool
    {
        return $this->checklist_wo_stamped
            && $this->checklist_bank_statement
            && $this->checklist_service_receipt
            && $this->checklist_billing_name;
    }

    public static function defaultNotes(): string
    {
        return implode("\n", [
            '1. Setiap Work Order (WO) yang menjadi lampiran tagihan WAJIB di stampel dan tandatangan & nama pada kolom Vendor dan melampirkan pernyataan No. rekening Bank',
            '2. Setiap pekerjaan bengkel harus sesuai Work Order (WO), jika ada tambahan baru harus konfirmasi ke PIC Klien.',
            '3. Untuk kelengkapan tagihan harap melampirkan tanda terima service yang di tanda tangani & diberi nama oleh customer dan Pihak bengkel.',
            '4. Jika penggantian ban atau accu harap mencantumkan nomer seri lama dan yang baru dari ban atau accu tsb.',
            '5. Setiap tagihan harus sesuai nama perusahaan klien (Kwitansi, Faktur Service/Invoice, Faktur Pajak, dll).',
        ]);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . mb_strtolower($term) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->whereRaw('LOWER(wo_number) LIKE ?', [$like])
                ->orWhereRaw('LOWER(vehicle_plate_snapshot) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(remark, \'\')) LIKE ?', [$like])
                ->orWhereHas('customer', fn (Builder $cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$like]));
        });
    }
}
