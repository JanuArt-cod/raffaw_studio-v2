<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminUserRoleController extends Controller
{
    public function index(): Response
    {
        $users = User::query()
            ->with('roles:id,name,slug,is_system_role')
            ->orderByDesc('is_super_admin')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'is_super_admin' => (bool) $user->is_super_admin,
                'role_id' => $user->roles->first()?->id,
                'roles' => $user->roles->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'slug' => $role->slug,
                    'is_system_role' => (bool) $role->is_system_role,
                ])->values()->all(),
            ])
            ->values()
            ->all();

        $roles = Role::query()
            ->with('permissions:id,module,action,name')
            ->withCount('users')
            ->orderByDesc('is_system_role')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'is_system_role' => (bool) $role->is_system_role,
                'users_count' => (int) $role->users_count,
                'permission_ids' => $role->permissions->pluck('id')->values()->all(),
            ])
            ->values()
            ->all();

        $moduleLabels = [
            'dashboard' => 'Dasbor Operasional',
            'inquiries' => 'Permintaan Layanan',
            'customers' => 'Data Pelanggan',
            'quotations' => 'Penawaran Harga & PDF',
            'orders' => 'Pesanan & Tahapan',
            'payments' => 'Pembayaran & Penagihan',
            'services' => 'Layanan & Form Builder',
            'workflows' => 'Alur Kerja Berversi',
            'portfolios' => 'Portofolio Karya',
            'digital_products' => 'Produk Digital',
            'users' => 'Pengguna Internal',
            'roles' => 'Role & Permission',
            'settings' => 'Pengaturan Studio',
        ];

        $permissionsByModule = Permission::query()
            ->orderBy('id')
            ->get()
            ->groupBy('module');

        $permissionGroups = [];
        foreach ($moduleLabels as $moduleKey => $moduleLabel) {
            if (! $permissionsByModule->has($moduleKey)) {
                continue;
            }

            $permissionGroups[] = [
                'module' => $moduleKey,
                'label' => $moduleLabel,
                'permissions' => $permissionsByModule->get($moduleKey)->map(fn (Permission $permission): array => [
                    'id' => $permission->id,
                    'module' => $permission->module,
                    'action' => $permission->action,
                    'name' => $permission->name,
                ])->values()->all(),
            ];
        }

        return Inertia::render('admin/UsersRoles', [
            'users' => $users,
            'roles' => $roles,
            'permissionGroups' => $permissionGroups,
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar pada akun lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'role_id.required' => 'Peran pengguna wajib dipilih.',
            'role_id.exists' => 'Peran yang dipilih tidak valid.',
        ]);

        $selectedRole = Role::findOrFail($validated['role_id']);

        if (($selectedRole->is_system_role || $selectedRole->slug === 'super-admin') && ! $request->user()->isSuperAdmin()) {
            throw ValidationException::withMessages([
                'role_id' => 'Hanya Super Admin yang dapat menetapkan peran Super Admin.',
            ]);
        }

        DB::transaction(function () use ($validated, $selectedRole): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => Str::lower(trim($validated['email'])),
                'password' => $validated['password'],
                'status' => $validated['status'],
                'is_super_admin' => $selectedRole->slug === 'super-admin',
                'email_verified_at' => now(),
            ]);

            $user->roles()->sync([$selectedRole->id]);
        });

        return back()->with('status', 'Akun pengguna baru berhasil ditambahkan.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        if ($user->is_super_admin && ! $request->user()->isSuperAdmin()) {
            throw ValidationException::withMessages([
                'role_id' => 'Hanya Super Admin yang dapat memperbarui akun Super Admin.',
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'role_id.required' => 'Peran pengguna wajib dipilih.',
        ]);

        if ($user->is_super_admin) {
            if ($validated['status'] !== 'active') {
                throw ValidationException::withMessages([
                    'status' => 'Akun Super Admin Utama tidak dapat dinonaktifkan.',
                ]);
            }

            $selectedRole = Role::findOrFail($validated['role_id']);
            if ($selectedRole->slug !== 'super-admin') {
                throw ValidationException::withMessages([
                    'role_id' => 'Peran Super Admin Utama terkunci dan tidak dapat diturunkan.',
                ]);
            }
        }

        if ($user->id === $request->user()->id && $validated['status'] !== 'active') {
            throw ValidationException::withMessages([
                'status' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        $selectedRole = Role::findOrFail($validated['role_id']);

        if (($selectedRole->is_system_role || $selectedRole->slug === 'super-admin') && ! $request->user()->isSuperAdmin()) {
            throw ValidationException::withMessages([
                'role_id' => 'Hanya Super Admin yang dapat menetapkan peran Super Admin.',
            ]);
        }

        DB::transaction(function () use ($user, $validated, $selectedRole): void {
            $payload = [
                'name' => $validated['name'],
                'email' => Str::lower(trim($validated['email'])),
                'status' => $validated['status'],
                'is_super_admin' => $user->is_super_admin || $selectedRole->slug === 'super-admin',
            ];

            if (! empty($validated['password'])) {
                $payload['password'] = $validated['password'];
            }

            $user->update($payload);
            $user->roles()->sync([$selectedRole->id]);
        });

        return back()->with('status', 'Data pengguna berhasil diperbarui.');
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', Rule::exists('permissions', 'id')],
        ], [
            'name.required' => 'Nama peran wajib diisi.',
        ]);

        $baseSlug = Str::slug($validated['name']);
        if ($baseSlug === '' || $baseSlug === 'super-admin') {
            $baseSlug = 'peran-kustom';
        }

        $slug = $baseSlug;
        $counter = 2;
        while (Role::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        DB::transaction(function () use ($validated, $slug): void {
            $role = Role::create([
                'name' => trim($validated['name']),
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'is_system_role' => false,
            ]);

            $role->permissions()->sync($validated['permission_ids'] ?? []);
        });

        return back()->with('status', 'Peran baru berhasil dibuat.');
    }

    public function updateRole(Request $request, Role $role): RedirectResponse
    {
        if ($role->is_system_role || $role->slug === 'super-admin') {
            throw ValidationException::withMessages([
                'role' => 'Izin peran Super Admin terkunci penuh dan tidak dapat diubah.',
            ]);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'permission_ids' => ['present', 'array'],
            'permission_ids.*' => ['integer', Rule::exists('permissions', 'id')],
        ], [
            'name.required' => 'Nama peran wajib diisi.',
        ]);

        DB::transaction(function () use ($role, $validated): void {
            $updates = [];
            if (array_key_exists('name', $validated)) {
                $updates['name'] = trim($validated['name']);
            }
            if (array_key_exists('description', $validated)) {
                $updates['description'] = $validated['description'];
            }

            if ($updates !== []) {
                $role->update($updates);
            }

            $role->permissions()->sync($validated['permission_ids']);
        });

        return back()->with('status', 'Matriks izin peran berhasil disimpan.');
    }

    public function destroyRole(Role $role): RedirectResponse
    {
        if ($role->is_system_role || $role->slug === 'super-admin') {
            throw ValidationException::withMessages([
                'role' => 'Peran sistem Super Admin tidak dapat dihapus.',
            ]);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Peran masih digunakan oleh akun pengguna aktif/terdaftar. Pindahkan pengguna terlebih dahulu.',
            ]);
        }

        $role->delete();

        return back()->with('status', 'Peran berhasil dihapus.');
    }
}