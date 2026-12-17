<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobWorkOrder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillingDossierController extends Controller
{
    public function download(JobWorkOrder $jobWorkOrder, string $slot): StreamedResponse
    {
        $column = match ($slot) {
            'wo_original' => 'wo_original_file_path',
            'wo_stamped' => 'wo_stamped_file_path',
            'service_receipt' => 'service_receipt_file_path',
            default => abort(404),
        };

        $path = $jobWorkOrder->{$column};
        if (! $path || ! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        $safeNumber = str_replace(['/', '\\', ' '], '-', $jobWorkOrder->wo_number);
        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';
        $filename = "{$slot}-{$safeNumber}.{$ext}";

        return Storage::disk('public')->response($path, $filename);
    }
}
