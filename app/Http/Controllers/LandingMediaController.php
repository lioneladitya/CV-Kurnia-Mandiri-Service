<?php

namespace App\Http\Controllers;

use App\Models\LandingGallery;
use App\Models\LandingService;
use App\Models\LandingSetting;
use App\Models\LandingSlider;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LandingMediaController extends Controller
{
    public function show(string $type, int $id): StreamedResponse
    {
        $path = match ($type) {
            'setting' => LandingSetting::query()->find($id)?->about_image_path,
            'slider' => LandingSlider::query()->find($id)?->image_path,
            'service' => LandingService::query()->find($id)?->icon_or_image,
            'gallery' => LandingGallery::query()->find($id)?->image_path,
            default => null,
        };

        if (! $path) {
            abort(404);
        }

        if (str_starts_with($path, 'images/') && is_file(public_path($path))) {
            return response()->stream(function () use ($path) {
                echo file_get_contents(public_path($path));
            }, 200, [
                'Content-Type' => mime_content_type(public_path($path)) ?: 'image/jpeg',
            ]);
        }

        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path);
    }
}
