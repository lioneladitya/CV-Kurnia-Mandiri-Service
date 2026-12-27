<?php

namespace App\Models;

use App\Enums\ReceiptPaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerReceipt extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'form_number',
        'customer_id',
        'received_from',
        'bank_account_id',
        'created_by',
        'payment_date',
        'cheque_date',
        'cheque_number',
        'cheque_amount',
        'currency',
        'rate',
        'total_owing',
        'total_discount',
        'total_payment',
        'overpay',
        'terbilang',
        'memo',
        'regards_name',
        'payment_status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'cheque_date' => 'date',
            'cheque_amount' => 'decimal:2',
            'rate' => 'decimal:4',
            'total_owing' => 'decimal:2',
            'total_discount' => 'decimal:2',
            'total_payment' => 'decimal:2',
            'overpay' => 'decimal:2',
            'payment_status' => ReceiptPaymentStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    public function isPaid(): bool
    {
        return $this->payment_status === ReceiptPaymentStatus::Paid;
    }

    public function isPending(): bool
    {
        return $this->payment_status === ReceiptPaymentStatus::Pending;
    }

    public function getTerbilangRupiahAttribute(): string
    {
        $text = trim((string) $this->terbilang);
        if ($text === '') {
            return '';
        }

        if (preg_match('/\brupiah$/i', $text) === 1) {
            return $text;
        }

        return $text . ' rupiah';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CustomerReceiptItem::class)->orderBy('id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . mb_strtolower($term) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->whereRaw('LOWER(form_number) LIKE ?', [$like])
                ->orWhereRaw('LOWER(received_from) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(cheque_number, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(memo, \'\')) LIKE ?', [$like])
                ->orWhereHas('customer', fn (Builder $cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$like]))
                ->orWhereHas('items', fn (Builder $iq) => $iq->whereRaw('LOWER(invoice_number_snapshot) LIKE ?', [$like]));
        });
    }
}
