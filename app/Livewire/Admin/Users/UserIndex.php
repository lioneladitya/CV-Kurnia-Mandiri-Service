<?php

namespace App\Livewire\Admin\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Manajemen User')]
class UserIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public string $roleFilter = '';
    public string $statusFilter = '';
    public ?string $feedbackSuccess = null;
    public ?string $feedbackError = null;

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $role = 'service_advisor';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $is_active = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Hanya Administrator yang dapat mengelola akun pengguna.');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorizeAdmin();
        $this->resetForm();
        $this->resetValidation();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->authorizeAdmin();
        $this->resetValidation();

        $user = User::query()->findOrFail($id);

        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = (string) ($user->phone ?? '');
        $this->role = $user->role->value;
        $this->password = '';
        $this->password_confirmation = '';
        $this->is_active = (bool) $user->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorizeAdmin();
        $this->feedbackSuccess = null;
        $this->feedbackError = null;

        $isCreate = $this->editingId === null;

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->editingId)],
            'phone' => ['nullable', 'string', 'max:50'],
            'role' => ['required', Rule::in([UserRole::Admin->value, UserRole::ServiceAdvisor->value])],
            'password' => $isCreate
                ? ['required', 'string', 'min:6', 'confirmed']
                : ['nullable', 'string', 'min:6', 'confirmed'],
            'is_active' => ['boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'role.required' => 'Role wajib dipilih.',
            'password.required' => 'Kata sandi wajib diisi untuk user baru.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if (! $isCreate) {
            $user = User::query()->findOrFail($this->editingId);

            if ($user->id === auth()->id() && ! $this->is_active) {
                $this->feedbackError = 'Akun yang sedang Anda gunakan tidak dapat dinonaktifkan.';
                $this->showModal = false;

                return;
            }

            if ($user->id === auth()->id() && $this->role !== UserRole::Admin->value) {
                $this->feedbackError = 'Anda tidak dapat menurunkan role akun yang sedang digunakan.';
                $this->showModal = false;

                return;
            }

            if (
                $user->isAdmin()
                && $user->is_active
                && ($this->role !== UserRole::Admin->value || ! $this->is_active)
                && ! $this->hasOtherActiveAdmin($user->id)
            ) {
                $this->feedbackError = 'Tidak dapat menonaktifkan atau mengubah role Administrator aktif terakhir.';
                $this->showModal = false;

                return;
            }

            $payload = [
                'name' => trim($validated['name']),
                'email' => mb_strtolower(trim($validated['email'])),
                'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
                'role' => $validated['role'],
                'is_active' => (bool) $validated['is_active'],
            ];

            if (trim($this->password) !== '') {
                $payload['password'] = $this->password;
            }

            DB::transaction(function () use ($user, $payload): void {
                $user->update($payload);

                if (! $payload['is_active']) {
                    $this->purgeUserSessions($user->id);
                }
            });

            $this->showModal = false;
            $this->resetForm();
            $this->feedbackSuccess = "Data user {$payload['name']} berhasil diperbarui.";

            return;
        }

        $created = User::query()->create([
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'role' => $validated['role'],
            'password' => $this->password,
            'is_active' => (bool) $validated['is_active'],
        ]);

        $this->showModal = false;
        $this->resetForm();
        $this->feedbackSuccess = "User baru {$created->name} berhasil ditambahkan.";
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeAdmin();
        $this->feedbackSuccess = null;
        $this->feedbackError = null;

        $user = User::query()->findOrFail($id);

        if ($user->id === auth()->id()) {
            $this->feedbackError = 'Akun yang sedang Anda gunakan tidak dapat dinonaktifkan.';

            return;
        }

        if ($user->isAdmin() && $user->is_active && ! $this->hasOtherActiveAdmin($user->id)) {
            $this->feedbackError = 'Tidak dapat menonaktifkan Administrator aktif terakhir di sistem.';

            return;
        }

        $nextState = ! $user->is_active;

        DB::transaction(function () use ($user, $nextState): void {
            $user->update(['is_active' => $nextState]);

            if (! $nextState) {
                $this->purgeUserSessions($user->id);
            }
        });

        $statusText = $nextState ? 'diaktifkan' : 'dinonaktifkan';
        $this->feedbackSuccess = "Akun {$user->name} berhasil {$statusText}.";
    }

    public function delete(int $id): void
    {
        $this->authorizeAdmin();
        $this->feedbackSuccess = null;
        $this->feedbackError = null;

        $user = User::query()->findOrFail($id);

        if ($user->id === auth()->id()) {
            $this->feedbackError = 'Akun yang sedang digunakan untuk login tidak dapat dihapus.';

            return;
        }

        if ($user->isAdmin() && ! $this->hasOtherActiveAdmin($user->id)) {
            $this->feedbackError = 'Tidak dapat menghapus Administrator aktif terakhir di sistem.';

            return;
        }

        $userName = $user->name;

        DB::transaction(function () use ($user): void {
            $this->purgeUserSessions($user->id);
            $user->delete();
        });

        $this->feedbackSuccess = "Akun {$userName} berhasil dihapus.";
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Hanya Administrator yang dapat mengelola akun pengguna.');
    }

    private function hasOtherActiveAdmin(int $excludeUserId): bool
    {
        return User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->where('id', '!=', $excludeUserId)
            ->exists();
    }

    private function purgeUserSessions(int $userId): void
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $userId)->delete();
        }
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->email = '';
        $this->phone = '';
        $this->role = UserRole::ServiceAdvisor->value;
        $this->password = '';
        $this->password_confirmation = '';
        $this->is_active = true;
    }

    public function render(): View
    {
        $search = trim($this->search);
        $like = '%' . mb_strtolower($search) . '%';

        $users = User::query()
            ->when($search !== '', function ($query) use ($like) {
                $query->where(function ($sub) use ($like) {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(phone, '')) LIKE ?", [$like]);
                });
            })
            ->when($this->roleFilter !== '', fn ($q) => $q->where('role', $this->roleFilter))
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(12);

        $activeAdminCount = User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->count();

        return view('livewire.admin.users.user-index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'activeAdminCount' => $activeAdminCount,
        ]);
    }
}
