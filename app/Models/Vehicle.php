<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_id',
        'end_user_client',
        'plate_number',
        'brand',
        'model',
        'year',
        'color',
        'chassis_number',
        'engine_number',
        'last_odometer',
        'driver_name',
        'driver_phone',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'last_odometer' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function odometerLogs(): HasMany
    {
        return $this->hasMany(VehicleOdometerLog::class)->orderByDesc('recorded_at')->orderByDesc('id');
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function salesInvoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class);
    }

    public function getFullDescriptionAttribute(): string
    {
        $parts = array_filter([
            $this->brand,
            $this->model,
            $this->year ? (string) $this->year : null,
            $this->color,
        ]);

        return trim($this->plate_number . ' - ' . implode(' ', $parts));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . mb_strtolower($term) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->whereRaw('LOWER(plate_number) LIKE ?', [$like])
                ->orWhereRaw('LOWER(brand) LIKE ?', [$like])
                ->orWhereRaw('LOWER(model) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(chassis_number, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(end_user_client, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(driver_name, \'\')) LIKE ?', [$like])
                ->orWhereHas('customer', fn (Builder $cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$like]));
        });
    }
}
