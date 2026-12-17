<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class LandingService extends Model
{
    protected $fillable = [
        'title',
        'description',
        'icon_or_image',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function hasUploadedImage(): bool
    {
        if (! $this->icon_or_image) {
            return false;
        }

        return str_starts_with($this->icon_or_image, 'images/')
            || str_contains($this->icon_or_image, '/');
    }

    public function imageUrl(): ?string
    {
        if (! $this->hasUploadedImage()) {
            return null;
        }

        if (str_starts_with((string) $this->icon_or_image, 'images/')) {
            return asset($this->icon_or_image);
        }

        if ($this->exists && Storage::disk('public')->exists((string) $this->icon_or_image)) {
            return route('landing.media', ['type' => 'service', 'id' => $this->id]) . '?v=' . ($this->updated_at?->timestamp ?? 1);
        }

        return null;
    }
}
