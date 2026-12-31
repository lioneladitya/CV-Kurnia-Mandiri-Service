<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WorkshopSetting;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkshopLogoController extends Controller
{
    public function show(): BinaryFileResponse|StreamedResponse
    {
        $setting = WorkshopSetting::current();

        if ($setting->logo_path && Storage::disk('public')->exists($setting->logo_path)) {
            return Storage::disk('public')->response($setting->logo_path, null, [
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        $defaultLogo = public_path('images/kms-logo.png');
        if (is_file($defaultLogo)) {
            return response()->file($defaultLogo, [
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        abort(404, 'Logo bengkel tidak ditemukan.');
    }
}
