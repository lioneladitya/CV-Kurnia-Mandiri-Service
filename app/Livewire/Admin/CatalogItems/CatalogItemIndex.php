<?php

namespace App\Livewire\Admin\CatalogItems;

use App\Enums\ItemCategory;
use App\Models\CatalogItem;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Katalog Jasa & Sparepart')]
class CatalogItemIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';
    public string $categoryFilter = '';

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $code = '';
    public string $name = '';
    public string $category = 'sparepart';
    public string $unit = 'PCS';
    public string $default_price = '0';
    public bool $requires_serial_number = false;
    public bool $is_active = true;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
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
        $item = CatalogItem::query()->findOrFail($id);
        $this->editingId = $item->id;
        $this->code = $item->code;
        $this->name = $item->name;
        $this->category = $item->category->value;
        $this->unit = $item->unit;
        $this->default_price = (string) $item->default_price;
        $this->requires_serial_number = (bool) $item->requires_serial_number;
        $this->is_active = (bool) $item->is_active;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->code = strtoupper(trim($this->code));

        $validated = $this->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('catalog_items', 'code')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in([ItemCategory::Jasa->value, ItemCategory::Sparepart->value])],
            'unit' => ['required', 'string', 'max:30'],
            'default_price' => ['required', 'numeric', 'min:0'],
            'requires_serial_number' => ['boolean'],
            'is_active' => ['boolean'],
        ], [
            'code.required' => 'Kode item wajib diisi.',
            'code.unique' => 'Kode item sudah digunakan.',
            'name.required' => 'Nama / deskripsi item wajib diisi.',
        ]);

        if ($this->editingId) {
            CatalogItem::query()->findOrFail($this->editingId)->update($validated);
            session()->flash('success', 'Item katalog berhasil diperbarui.');
        } else {
            CatalogItem::query()->create($validated);
            session()->flash('success', 'Item katalog baru berhasil ditambahkan.');
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        CatalogItem::query()->findOrFail($id)->delete();
        session()->flash('success', 'Item katalog berhasil dihapus.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->code = '';
        $this->name = '';
        $this->category = ItemCategory::Sparepart->value;
        $this->unit = 'PCS';
        $this->default_price = '0';
        $this->requires_serial_number = false;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render(): View
    {
        $items = CatalogItem::query()
            ->search($this->search)
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter))
            ->orderBy('category')
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.catalog-items.catalog-item-index', [
            'items' => $items,
            'categories' => ItemCategory::cases(),
        ]);
    }
}
