<?php

namespace App\Livewire\Admin\Customers;

use App\Models\Customer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Master Pelanggan')]
class CustomerIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';
    public string $typeFilter = '';

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $code = '';
    public string $name = '';
    public string $customer_type = 'company';
    public string $address = '';
    public string $pic_name = '';
    public string $phone = '';
    public string $fax = '';
    public string $email = '';
    public string $default_terms = '1/30 n/30';
    public string $npwp = '';
    public string $notes = '';
    public ?string $existingLogoPath = null;
    public $logoUpload = null;
    public bool $is_active = true;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $nextNumber = Customer::withTrashed()->count() + 1;
        $this->code = 'CUST-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $customer = Customer::query()->findOrFail($id);
        $this->editingId = $customer->id;
        $this->code = $customer->code;
        $this->name = $customer->name;
        $this->customer_type = $customer->customer_type;
        $this->address = (string) $customer->address;
        $this->pic_name = (string) $customer->pic_name;
        $this->phone = (string) $customer->phone;
        $this->fax = (string) $customer->fax;
        $this->email = (string) $customer->email;
        $this->default_terms = (string) $customer->default_terms;
        $this->npwp = (string) $customer->npwp;
        $this->notes = (string) $customer->notes;
        $this->existingLogoPath = $customer->logo_path;
        $this->logoUpload = null;
        $this->is_active = (bool) $customer->is_active;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('customers', 'code')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:200'],
            'customer_type' => ['required', Rule::in(['company', 'individual'])],
            'address' => ['nullable', 'string'],
            'pic_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'fax' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'default_terms' => ['required', 'string', 'max:50'],
            'npwp' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
            'logoUpload' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['boolean'],
        ], [
            'code.required' => 'Kode pelanggan wajib diisi.',
            'code.unique' => 'Kode pelanggan sudah terdaftar.',
            'name.required' => 'Nama pelanggan / perusahaan wajib diisi.',
            'logoUpload.image' => 'Logo pelanggan harus berupa file gambar (PNG/JPG).',
            'logoUpload.max' => 'Ukuran logo pelanggan maksimal 2 MB.',
        ]);

        unset($validated['logoUpload']);
        $logoPath = $this->existingLogoPath;

        if ($this->logoUpload) {
            if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $this->logoUpload->store('customer-logos', 'public');
        }

        $validated['logo_path'] = $logoPath;

        if ($this->editingId) {
            Customer::query()->findOrFail($this->editingId)->update($validated);
            session()->flash('success', 'Data pelanggan berhasil diperbarui.');
        } else {
            Customer::query()->create($validated);
            session()->flash('success', 'Pelanggan baru berhasil ditambahkan.');
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function removeLogo(): void
    {
        if ($this->existingLogoPath && Storage::disk('public')->exists($this->existingLogoPath)) {
            Storage::disk('public')->delete($this->existingLogoPath);
        }

        $this->existingLogoPath = null;
        $this->logoUpload = null;

        if ($this->editingId) {
            Customer::query()->whereKey($this->editingId)->update(['logo_path' => null]);
        }
    }

    public function delete(int $id): void
    {
        $customer = Customer::query()->withCount(['vehicles', 'salesOrders', 'workOrders', 'salesInvoices'])->findOrFail($id);

        if ($customer->vehicles_count > 0 || $customer->sales_orders_count > 0 || $customer->work_orders_count > 0 || $customer->sales_invoices_count > 0) {
            session()->flash('error', 'Pelanggan tidak dapat dihapus karena memiliki kendaraan atau dokumen transaksi terkait.');

            return;
        }

        $customer->delete();
        session()->flash('success', 'Pelanggan berhasil dihapus.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->code = '';
        $this->name = '';
        $this->customer_type = 'company';
        $this->address = '';
        $this->pic_name = '';
        $this->phone = '';
        $this->fax = '';
        $this->email = '';
        $this->default_terms = '1/30 n/30';
        $this->npwp = '';
        $this->notes = '';
        $this->existingLogoPath = null;
        $this->logoUpload = null;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render(): View
    {
        $customers = Customer::query()
            ->withCount('vehicles')
            ->search($this->search)
            ->when($this->typeFilter !== '', fn ($q) => $q->where('customer_type', $this->typeFilter))
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.admin.customers.customer-index', [
            'customers' => $customers,
        ]);
    }
}
