<?php

namespace App\Livewire\Admin\Settings;

use App\Models\BankAccount;
use App\Models\ServiceAdvisor;
use App\Models\WorkshopSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Pengaturan Bengkel & Bank')]
class WorkshopSettings extends Component
{
    use WithFileUploads;

    public string $activeTab = 'profile';

    // Workshop Profile
    public string $name = '';
    public string $tagline = '';
    public string $address = '';
    public string $city = '';
    public string $phone = '';
    public string $email = '';
    public string $npwp = '';
    public string $default_currency = 'IDR';
    public string $default_tax_percent = '11';
    public string $default_terms = '1/30 n/30';
    public string $default_prepared_by = '';
    public string $default_approved_by = '';
    public string $pdf_footer_note = '';
    public ?string $existingLogoPath = null;
    public $logo = null;

    // Bank Account Modal
    public bool $showBankModal = false;
    public ?int $editingBankId = null;
    public string $account_code = '';
    public string $bank_name = '';
    public string $account_number = '';
    public string $account_holder = '';
    public string $branch = '';
    public bool $bank_is_default = false;
    public bool $bank_is_active = true;

    // Service Advisor Modal
    public bool $showSaModal = false;
    public ?int $editingSaId = null;
    public string $sa_code = '';
    public string $sa_name = '';
    public string $sa_phone = '';
    public string $sa_email = '';
    public bool $sa_is_active = true;

    public function mount(): void
    {
        $setting = WorkshopSetting::current();
        $this->name = (string) $setting->name;
        $this->tagline = (string) $setting->tagline;
        $this->address = (string) $setting->address;
        $this->city = (string) $setting->city;
        $this->phone = (string) $setting->phone;
        $this->email = (string) $setting->email;
        $this->npwp = (string) $setting->npwp;
        $this->default_currency = (string) ($setting->default_currency ?: 'IDR');
        $this->default_tax_percent = (string) ($setting->default_tax_percent ?? '11');
        $this->default_terms = (string) ($setting->default_terms ?: '1/30 n/30');
        $this->default_prepared_by = (string) $setting->default_prepared_by;
        $this->default_approved_by = (string) $setting->default_approved_by;
        $this->pdf_footer_note = (string) $setting->pdf_footer_note;
        $this->existingLogoPath = $setting->logo_path;
    }

    public function saveProfile(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'npwp' => ['nullable', 'string', 'max:50'],
            'default_currency' => ['required', 'string', 'max:10'],
            'default_tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'default_terms' => ['required', 'string', 'max:50'],
            'default_prepared_by' => ['nullable', 'string', 'max:100'],
            'default_approved_by' => ['nullable', 'string', 'max:100'],
            'pdf_footer_note' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        unset($validated['logo']);

        $setting = WorkshopSetting::query()->first();

        if ($this->logo) {
            if ($setting?->logo_path && Storage::disk('public')->exists($setting->logo_path)) {
                Storage::disk('public')->delete($setting->logo_path);
            }
            $validated['logo_path'] = $this->logo->store('workshop', 'public');
            $this->existingLogoPath = $validated['logo_path'];
            $this->logo = null;
        }

        if ($setting) {
            $setting->update($validated);
        } else {
            WorkshopSetting::query()->create($validated);
        }

        session()->flash('success', 'Profil bengkel berhasil disimpan.');
    }

    public function openCreateBank(): void
    {
        $this->editingBankId = null;
        $this->account_code = '';
        $this->bank_name = '';
        $this->account_number = '';
        $this->account_holder = '';
        $this->branch = '';
        $this->bank_is_default = false;
        $this->bank_is_active = true;
        $this->resetValidation();
        $this->showBankModal = true;
    }

    public function openEditBank(int $id): void
    {
        $bank = BankAccount::query()->findOrFail($id);
        $this->editingBankId = $bank->id;
        $this->account_code = (string) $bank->account_code;
        $this->bank_name = $bank->bank_name;
        $this->account_number = $bank->account_number;
        $this->account_holder = $bank->account_holder;
        $this->branch = (string) $bank->branch;
        $this->bank_is_default = (bool) $bank->is_default;
        $this->bank_is_active = (bool) $bank->is_active;
        $this->resetValidation();
        $this->showBankModal = true;
    }

    public function saveBank(): void
    {
        $this->validate([
            'account_code' => ['nullable', 'string', 'max:50'],
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_holder' => ['required', 'string', 'max:150'],
            'branch' => ['nullable', 'string', 'max:100'],
            'bank_is_default' => ['boolean'],
            'bank_is_active' => ['boolean'],
        ]);

        DB::transaction(function (): void {
            if ($this->bank_is_default) {
                BankAccount::query()->update(['is_default' => false]);
            }

            $payload = [
                'account_code' => $this->account_code ?: null,
                'bank_name' => $this->bank_name,
                'account_number' => $this->account_number,
                'account_holder' => $this->account_holder,
                'branch' => $this->branch ?: null,
                'is_default' => $this->bank_is_default,
                'is_active' => $this->bank_is_active,
            ];

            if ($this->editingBankId) {
                BankAccount::query()->findOrFail($this->editingBankId)->update($payload);
            } else {
                BankAccount::query()->create($payload);
            }
        });

        $this->showBankModal = false;
        session()->flash('success', 'Data rekening bank berhasil disimpan.');
    }

    public function deleteBank(int $id): void
    {
        $bank = BankAccount::query()->withCount('customerReceipts')->findOrFail($id);
        if ($bank->customer_receipts_count > 0) {
            session()->flash('error', 'Rekening bank tidak dapat dihapus karena sudah digunakan pada kuitansi pembayaran.');

            return;
        }

        $bank->delete();
        session()->flash('success', 'Rekening bank berhasil dihapus.');
    }

    public function openCreateSa(): void
    {
        $this->editingSaId = null;
        $next = ServiceAdvisor::query()->count() + 1;
        $this->sa_code = 'SA-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
        $this->sa_name = '';
        $this->sa_phone = '';
        $this->sa_email = '';
        $this->sa_is_active = true;
        $this->resetValidation();
        $this->showSaModal = true;
    }

    public function openEditSa(int $id): void
    {
        $sa = ServiceAdvisor::query()->findOrFail($id);
        $this->editingSaId = $sa->id;
        $this->sa_code = $sa->code;
        $this->sa_name = $sa->name;
        $this->sa_phone = (string) $sa->phone;
        $this->sa_email = (string) $sa->email;
        $this->sa_is_active = (bool) $sa->is_active;
        $this->resetValidation();
        $this->showSaModal = true;
    }

    public function saveSa(): void
    {
        $this->validate([
            'sa_code' => ['required', 'string', 'max:30', Rule::unique('service_advisors', 'code')->ignore($this->editingSaId)],
            'sa_name' => ['required', 'string', 'max:150'],
            'sa_phone' => ['nullable', 'string', 'max:50'],
            'sa_email' => ['nullable', 'email', 'max:150'],
            'sa_is_active' => ['boolean'],
        ]);

        $payload = [
            'code' => strtoupper(trim($this->sa_code)),
            'name' => $this->sa_name,
            'phone' => $this->sa_phone ?: null,
            'email' => $this->sa_email ?: null,
            'is_active' => $this->sa_is_active,
        ];

        if ($this->editingSaId) {
            ServiceAdvisor::query()->findOrFail($this->editingSaId)->update($payload);
        } else {
            ServiceAdvisor::query()->create($payload);
        }

        $this->showSaModal = false;
        session()->flash('success', 'Data Service Advisor berhasil disimpan.');
    }

    public function deleteSa(int $id): void
    {
        $sa = ServiceAdvisor::query()->withCount(['salesOrders', 'workOrders', 'salesInvoices'])->findOrFail($id);
        if ($sa->sales_orders_count > 0 || $sa->work_orders_count > 0 || $sa->sales_invoices_count > 0) {
            session()->flash('error', 'Service Advisor tidak dapat dihapus karena terkait dengan dokumen transaksi.');

            return;
        }

        $sa->delete();
        session()->flash('success', 'Service Advisor berhasil dihapus.');
    }

    public function render(): View
    {
        $logoUrl = null;
        if ($this->existingLogoPath && Storage::disk('public')->exists($this->existingLogoPath)) {
            $logoUrl = route('admin.settings.logo', ['v' => md5($this->existingLogoPath)]);
        } elseif (is_file(public_path('images/kms-logo.png'))) {
            $logoUrl = asset('images/kms-logo.png');
        }

        $banksCount = BankAccount::query()->count();
        $advisorsCount = ServiceAdvisor::query()->count();

        $banks = $this->activeTab === 'banks'
            ? BankAccount::query()->orderByDesc('is_default')->orderBy('bank_name')->get()
            : collect();

        $advisors = $this->activeTab === 'advisors'
            ? ServiceAdvisor::query()->orderBy('name')->get()
            : collect();

        return view('livewire.admin.settings.workshop-settings', [
            'banks' => $banks,
            'advisors' => $advisors,
            'banksCount' => $banksCount,
            'advisorsCount' => $advisorsCount,
            'logoUrl' => $logoUrl,
        ]);
    }
}
