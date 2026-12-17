<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobWorkOrderItem extends Model
{
    protected $fillable = [
        'job_work_order_id',
        'sales_order_item_id',
        'catalog_item_id',
        'item_type',
        'supplied_by',
        'sort_order',
        'item_code',
        'item_description',
        'qty',
        'unit',
        'unit_price',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'qty' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function jobWorkOrder(): BelongsTo
    {
        return $this->belongsTo(JobWorkOrder::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }
}
