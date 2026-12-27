<?php

namespace App\Livewire\Public;

use App\Enums\SalesOrderStatus;
use App\Enums\WorkOrderStatus;
use App\Models\LandingSetting;
use App\Models\SalesOrder;
use App\Models\WorkOrder;
use Illuminate\View\View;
use Livewire\Component;

class ServiceStatusChecker extends Component
{
    public string $query = '';
    public bool $hasSearched = false;

    /** @var array<int, array<string, mixed>> */
    public array $results = [];

    public function checkStatus(): void
    {
        $this->validate([
            'query' => ['required', 'string', 'min:3', 'max:60'],
        ], [
            'query.required' => 'Masukkan Nomor Polisi atau Nomor PKB / SO terlebih dahulu.',
            'query.min' => 'Minimal masukkan 3 karakter (contoh: B 9858 SCP atau PKB/26/1099).',
        ]);

        $term = trim($this->query);
        $like = '%' . mb_strtolower($term) . '%';
        $compact = '%' . mb_strtolower(str_replace([' ', '-', '/'], '', $term)) . '%';

        $matched = [];
        $seenVehicles = [];

        // 1. Prioritize active/latest PKB records
        $pkbs = WorkOrder::query()
            ->with(['vehicle', 'salesInvoice'])
            ->where('status', '!=', WorkOrderStatus::Cancelled->value)
            ->where(function ($q) use ($like, $compact) {
                $q->whereRaw('LOWER(pkb_number) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(po_wo_number, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(vehicle_plate_snapshot) LIKE ?', [$like])
                    ->orWhereRaw("REPLACE(REPLACE(LOWER(vehicle_plate_snapshot), ' ', ''), '-', '') LIKE ?", [$compact]);
            })
            ->orderByDesc('job_date')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        foreach ($pkbs as $pkb) {
            $key = $pkb->vehicle_id . ':' . $pkb->pkb_number;
            $seenVehicles[$key] = true;

            $stage = match ($pkb->status) {
                WorkOrderStatus::Open => 2,
                WorkOrderStatus::InProgress => 3,
                WorkOrderStatus::Completed, WorkOrderStatus::Invoiced => 4,
                default => 2,
            };

            $statusText = match ($pkb->status) {
                WorkOrderStatus::Open => 'Antrian Bengkel (PKB Terbit)',
                WorkOrderStatus::InProgress => 'Sedang Dikerjakan Mekanik',
                WorkOrderStatus::Completed => 'Pengerjaan Selesai',
                WorkOrderStatus::Invoiced => 'Selesai & Administrasi Faktur Terbit',
                default => $pkb->status->label(),
            };

            $matched[] = [
                'plate_number' => $pkb->vehicle_plate_snapshot,
                'vehicle_type' => trim(($pkb->vehicle?->brand ?? '') . ' ' . ($pkb->vehicle?->model ?? '')) ?: ($pkb->vehicle_description_snapshot ?: 'Unit Kendaraan'),
                'document_number' => $pkb->pkb_number . ($pkb->po_wo_number ? ' / ' . $pkb->po_wo_number : ''),
                'document_type' => 'PKB Bengkel',
                'status_label' => $statusText,
                'stage_step' => $stage,
                'updated_at_display' => $pkb->updated_at?->translatedFormat('d M Y, H:i') . ' WIB',
            ];
        }

        // 2. Fallback to Sales Order when no PKB exists
        if (count($matched) === 0) {
            $sos = SalesOrder::query()
                ->with('vehicle')
                ->where('status', '!=', SalesOrderStatus::Cancelled->value)
                ->where(function ($q) use ($like, $compact) {
                    $q->whereRaw('LOWER(so_number) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(po_wo_number, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(vehicle_plate_snapshot) LIKE ?', [$like])
                        ->orWhereRaw("REPLACE(REPLACE(LOWER(vehicle_plate_snapshot), ' ', ''), '-', '') LIKE ?", [$compact]);
                })
                ->orderByDesc('so_date')
                ->orderByDesc('id')
                ->limit(3)
                ->get();

            foreach ($sos as $so) {
                $matched[] = [
                    'plate_number' => $so->vehicle_plate_snapshot,
                    'vehicle_type' => trim(($so->vehicle?->brand ?? '') . ' ' . ($so->vehicle?->model ?? '')) ?: ($so->vehicle_description_snapshot ?: 'Unit Kendaraan'),
                    'document_number' => $so->so_number . ($so->po_wo_number ? ' / ' . $so->po_wo_number : ''),
                    'document_type' => 'Estimasi & Sales Order',
                    'status_label' => $so->status->label(),
                    'stage_step' => $so->status === SalesOrderStatus::Approved ? 2 : 1,
                    'updated_at_display' => $so->updated_at?->translatedFormat('d M Y, H:i') . ' WIB',
                ];
            }
        }

        $this->results = $matched;
        $this->hasSearched = true;
    }

    public function resetSearch(): void
    {
        $this->query = '';
        $this->results = [];
        $this->hasSearched = false;
        $this->resetValidation();
    }

    public function render(): View
    {
        $setting = LandingSetting::current();

        return view('livewire.public.service-status-checker', [
            'whatsappConsultUrl' => $setting->whatsappUrl('Halo CV. Kurnia Mandiri Service, saya ingin menanyakan status servis kendaraan dengan nomor ' . ($this->query ?: '...')),
        ]);
    }
}
