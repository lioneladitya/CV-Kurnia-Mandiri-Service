<?php

namespace App\Http\Controllers;

use App\Enums\WorkOrderStatus;
use App\Models\LandingGallery;
use App\Models\LandingService;
use App\Models\LandingSetting;
use App\Models\LandingSlider;
use App\Models\LandingTestimonial;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkshopSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): RedirectResponse|View
    {
        if (config('workshop.redirect_home_to_login', true)) {
            return Auth::check()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('login');
        }

        $landingSetting = LandingSetting::current();
        $sliders = LandingSlider::query()->active()->ordered()->get();
        $services = LandingService::query()->active()->ordered()->get();
        $testimonials = LandingTestimonial::query()->active()->orderBy('id')->get();
        $galleries = LandingGallery::query()->active()->orderBy('id')->get();

        $categories = $galleries
            ->pluck('category')
            ->filter()
            ->unique()
            ->values();

        return view('landing', [
            'setting' => WorkshopSetting::current(),
            'landingSetting' => $landingSetting,
            'sliders' => $sliders,
            'services' => $services,
            'testimonials' => $testimonials,
            'galleries' => $galleries,
            'galleryCategories' => $categories,
            'realStats' => [
                'vehiclesCount' => Vehicle::query()->where('is_active', true)->count(),
                'servicesCount' => $services->count(),
                'completedPkbCount' => WorkOrder::query()->where('status', WorkOrderStatus::Completed->value)->count(),
            ],
        ]);
    }
}
