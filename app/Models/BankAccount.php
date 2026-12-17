<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankAccount extends Model
{
    protected $fillable = [
        'account_code',
        'bank_name',
        'account_number',
        'account_holder',
        'branch',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function customerReceipts(): HasMany
    {
        return $this->hasMany(CustomerReceipt::class);
    }

    public function getDisplayLabelAttribute(): string
    {
        $prefix = $this->account_code ? "{$this->account_code} ({$this->bank_name})" : $this->bank_name;

        return trim("{$prefix} - {$this->account_number} (a.n. {$this->account_holder})");
    }

    public function getReceiptDisplayAttribute(): string
    {
        return trim(($this->account_code ?: $this->bank_name) . "\n" . $this->account_number);
    }
}
