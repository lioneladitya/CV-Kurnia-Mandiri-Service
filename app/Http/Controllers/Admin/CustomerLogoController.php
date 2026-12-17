<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerLogoController extends Controller
{
    public function show(Customer $customer): StreamedResponse
    {
        if (! $customer->logo_path || ! Storage::disk('public')->exists($customer->logo_path)) {
            abort(404, 'Logo pelanggan tidak ditemukan.');
        }

        return Storage::disk('public')->response($customer->logo_path);
    }
}
