<?php

namespace App\Livewire\Admin\Vehicles;

use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\VehicleOdometerLog;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Master Kendaraan / Unit')]
class VehicleIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';
    public string $customerFilter = '';

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $customer_id = '';
    public string $end_user_client = '';
    public string $plate_number = '';
    public string $brand = '';
    public string $model = '';
    public ?string $year = null;
    public string $color = '';
    public string $chassis_number = '';
    public string $engine_number = '';
    public int $last_odometer = 0;
    public string $driver_name = '';
    public string $driver_phone = '';
    public string $notes = '';
    public bool $is_active = true;

    public bool $showOdoModal = false;
    public ?int $odoVehicleId = null;
    public int $newOdometer = 0;
    public string $newOdometerDate = '';
    public string $newOdometerNotes = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCustomerFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $vehicle = Vehicle::query()->findOrFail($id);
        $this->editingId = $vehicle->id;
        $this->customer_id = (string) $vehicle->customer_id;
        $this->end_user_client = (string) $vehicle->end_user_client;
        $this->plate_number = $vehicle->plate_number;
        $this->brand = $vehicle->brand;
        $this->model = $vehicle->model;
        $this->year = $vehicle->year ? (string) $vehicle->year : null;
        $this->color = (string) $vehicle->color;
        $this->chassis_number = (string) $vehicle->chassis_number;
        $this->engine_number = (string) $vehicle->engine_number;
        $this->last_odometer = (int) $vehicle->last_odometer;
        $this->driver_name = (string) $vehicle->driver_name;
        $this->driver_phone = (string) $vehicle->driver_phone;
        $this->notes = (string) $vehicle->notes;
        $this->is_active = (bool) $vehicle->is_active;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->plate_number = strtoupper(trim($this->plate_number));

        $validated = $this->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'end_user_client' => ['nullable', 'string', 'max:150'],
            'plate_number' => ['required', 'string', 'max:25', Rule::unique('vehicles', 'plate_number')->ignore($this->editingId)],
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1950', 'max:' . (date('Y') + 1)],
            'color' => ['nullable', 'string', 'max:50'],
            'chassis_number' => ['nullable', 'string', 'max:100'],
            'engine_number' => ['nullable', 'string', 'max:100'],
            'last_odometer' => ['required', 'integer', 'min:0'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'driver_phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ], [
            'customer_id.required' => 'Pemilik kendaraan wajib dipilih.',
            'plate_number.required' => 'Nomor Polisi wajib diisi.',
            'plate_number.unique' => 'Nomor Polisi sudah terdaftar.',
            'brand.required' => 'Merk kendaraan wajib diisi.',
            'model.required' => 'Tipe / Model kendaraan wajib diisi.',
        ]);

        if ($this->editingId) {
            $vehicle = Vehicle::query()->findOrFail($this->editingId);
            $oldOdo = (int) $vehicle->last_odometer;
            $vehicle->update($validated);
            if ((int) $validated['last_odometer'] !== $oldOdo && (int) $validated['last_odometer'] > 0) {
                $vehicle->odometerLogs()->create([
                    'odometer' => (int) $validated['last_odometer'],
                    'recorded_at' => now()->toDateString(),
                    'source_type' => 'manual',
                    'notes' => 'Pembaruan data master kendaraan',
                ]);
            }
            session()->flash('success', 'Data kendaraan berhasil diperbarui.');
        } else {
            $vehicle = Vehicle::query()->create($validated);
            if ((int) $validated['last_odometer'] > 0) {
                $vehicle->odometerLogs()->create([
                    'odometer' => (int) $validated['last_odometer'],
                    'recorded_at' => now()->toDateString(),
                    'source_type' => 'initial',
                    'notes' => 'Registrasi awal kendaraan',
                ]);
            }
            session()->flash('success', 'Kendaraan baru berhasil ditambahkan.');
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function openOdometerHistory(int $id): void
    {
        $vehicle = Vehicle::query()->findOrFail($id);
        $this->odoVehicleId = $vehicle->id;
        $this->newOdometer = (int) $vehicle->last_odometer;
        $this->newOdometerDate = now()->toDateString();
        $this->newOdometerNotes = '';
        $this->resetValidation();
        $this->showOdoModal = true;
    }

    public function addOdometerLog(): void
    {
        if (! $this->odoVehicleId) {
            return;
        }

        $this->validate([
            'newOdometer' => ['required', 'integer', 'min:0'],
            'newOdometerDate' => ['required', 'date'],
            'newOdometerNotes' => ['nullable', 'string', 'max:255'],
        ]);

        $vehicle = Vehicle::query()->findOrFail($this->odoVehicleId);
        VehicleOdometerLog::query()->create([
            'vehicle_id' => $vehicle->id,
            'odometer' => $this->newOdometer,
            'recorded_at' => $this->newOdometerDate,
            'source_type' => 'manual',
            'notes' => $this->newOdometerNotes ?: 'Pencatatan ODO manual',
        ]);

        if ($this->newOdometer >= (int) $vehicle->last_odometer) {
            $vehicle->update(['last_odometer' => $this->newOdometer]);
        }

        $this->newOdometerNotes = '';
        session()->flash('success', 'Riwayat KM/ODO berhasil ditambahkan.');
    }

    public function delete(int $id): void
    {
        $vehicle = Vehicle::query()->withCount(['salesOrders', 'workOrders', 'salesInvoices'])->findOrFail($id);
        if ($vehicle->sales_orders_count > 0 || $vehicle->work_orders_count > 0 || $vehicle->sales_invoices_count > 0) {
            session()->flash('error', 'Kendaraan tidak dapat dihapus karena memiliki riwayat transaksi.');

            return;
        }

        $vehicle->delete();
        session()->flash('success', 'Kendaraan berhasil dihapus.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->customer_id = '';
        $this->end_user_client = '';
        $this->plate_number = '';
        $this->brand = '';
        $this->model = '';
        $this->year = null;
        $this->color = '';
        $this->chassis_number = '';
        $this->engine_number = '';
        $this->last_odometer = 0;
        $this->driver_name = '';
        $this->driver_phone = '';
        $this->notes = '';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render(): View
    {
        $vehicles = Vehicle::query()
            ->with('customer')
            ->search($this->search)
            ->when($this->customerFilter !== '', fn ($q) => $q->where('customer_id', $this->customerFilter))
            ->orderBy('plate_number')
            ->paginate(12);

        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $odoVehicle = $this->odoVehicleId
            ? Vehicle::query()->with(['customer', 'odometerLogs'])->find($this->odoVehicleId)
            : null;

        return view('livewire.admin.vehicles.vehicle-index', [
            'vehicles' => $vehicles,
            'customers' => $customers,
            'odoVehicle' => $odoVehicle,
        ]);
    }
}
