<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class LandingGallery extends Model
{
    protected $fillable = [
        'title',
        'category',
        'image_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        if (str_starts_with($this->image_path, 'images/')) {
            return asset($this->image_path);
        }

        if ($this->exists && Storage::disk('public')->exists($this->image_path)) {
            return route('landing.media', ['type' => 'gallery', 'id' => $this->id]) . '?v=' . ($this->updated_at?->timestamp ?? 1);
        }

        return null;
    }
}
