<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissionDefinitions = [
            // Dasbor
            ['module' => 'dashboard', 'action' => 'view', 'name' => 'Lihat Dasbor Operasional'],

            // Permintaan (Inquiries)
            ['module' => 'inquiries', 'action' => 'view', 'name' => 'Lihat Permintaan Layanan'],
            ['module' => 'inquiries', 'action' => 'update', 'name' => 'Ubah Status & Tinjau Permintaan'],
            ['module' => 'inquiries', 'action' => 'reopen', 'name' => 'Buka Kembali Permintaan Selesai/Ditutup'],

            // Pelanggan (Customers)
            ['module' => 'customers', 'action' => 'view', 'name' => 'Lihat Data Pelanggan'],
            ['module' => 'customers', 'action' => 'create', 'name' => 'Tambah Profil Pelanggan'],
            ['module' => 'customers', 'action' => 'update', 'name' => 'Ubah & Tautkan Profil Pelanggan'],

            // Penawaran (Quotations)
            ['module' => 'quotations', 'action' => 'view', 'name' => 'Lihat Penawaran'],
            ['module' => 'quotations', 'action' => 'create', 'name' => 'Buat Penawaran'],
            ['module' => 'quotations', 'action' => 'update', 'name' => 'Ubah Status & Revisi Penawaran'],
            ['module' => 'quotations', 'action' => 'export', 'name' => 'Unduh PDF Penawaran'],
            ['module' => 'quotations', 'action' => 'convert', 'name' => 'Konversi Penawaran ke Pesanan'],

            // Pesanan (Orders)
            ['module' => 'orders', 'action' => 'view', 'name' => 'Lihat Pesanan'],
            ['module' => 'orders', 'action' => 'create', 'name' => 'Buat Pesanan'],
            ['module' => 'orders', 'action' => 'update', 'name' => 'Perbarui Pesanan & Tahap Alur Kerja'],

            // Pembayaran (Payments)
            ['module' => 'payments', 'action' => 'view', 'name' => 'Lihat Riwayat Pembayaran'],
            ['module' => 'payments', 'action' => 'create', 'name' => 'Catat Pembayaran Manual'],
            ['module' => 'payments', 'action' => 'update', 'name' => 'Koreksi Catatan Pembayaran'],
            ['module' => 'payments', 'action' => 'delete', 'name' => 'Hapus Catatan Pembayaran'],

            // Katalog Layanan & Form Builder
            ['module' => 'services', 'action' => 'view', 'name' => 'Lihat Layanan & Formulir'],
            ['module' => 'services', 'action' => 'create', 'name' => 'Tambah Layanan & Pertanyaan Formulir'],
            ['module' => 'services', 'action' => 'update', 'name' => 'Ubah Layanan, Harga, & Formulir'],
            ['module' => 'services', 'action' => 'delete', 'name' => 'Nonaktifkan/Hapus Layanan'],

            // Alur Kerja (Workflows)
            ['module' => 'workflows', 'action' => 'view', 'name' => 'Lihat Alur Kerja Layanan'],
            ['module' => 'workflows', 'action' => 'create', 'name' => 'Buat Versi Alur Kerja Baru'],
            ['module' => 'workflows', 'action' => 'update', 'name' => 'Atur Tahapan Alur Kerja'],

            // Portofolio & Produk Digital
            ['module' => 'portfolios', 'action' => 'view', 'name' => 'Lihat Portofolio'],
            ['module' => 'portfolios', 'action' => 'create', 'name' => 'Tambah Item Portofolio'],
            ['module' => 'portfolios', 'action' => 'update', 'name' => 'Ubah Item Portofolio'],
            ['module' => 'portfolios', 'action' => 'delete', 'name' => 'Hapus Item Portofolio'],

            ['module' => 'digital_products', 'action' => 'view', 'name' => 'Lihat Produk Digital'],
            ['module' => 'digital_products', 'action' => 'create', 'name' => 'Tambah Produk Digital'],
            ['module' => 'digital_products', 'action' => 'update', 'name' => 'Ubah Produk Digital & Tautan'],
            ['module' => 'digital_products', 'action' => 'delete', 'name' => 'Hapus Produk Digital'],

            // Blog & Artikel SEO
            ['module' => 'blog', 'action' => 'view', 'name' => 'Lihat Daftar & Detail Artikel Blog'],
            ['module' => 'blog', 'action' => 'create', 'name' => 'Buat Artikel Blog Baru'],
            ['module' => 'blog', 'action' => 'update', 'name' => 'Ubah Artikel Blog & Slot Iklan Produk'],
            ['module' => 'blog', 'action' => 'delete', 'name' => 'Hapus Artikel Blog'],

            // Pengguna, Peran, & Pengaturan Sistem
            ['module' => 'users', 'action' => 'view', 'name' => 'Lihat Daftar Pengguna Internal'],
            ['module' => 'users', 'action' => 'create', 'name' => 'Tambah Pengguna Internal'],
            ['module' => 'users', 'action' => 'update', 'name' => 'Ubah Pengguna & Role'],
            ['module' => 'users', 'action' => 'delete', 'name' => 'Nonaktifkan/Hapus Pengguna'],

            ['module' => 'roles', 'action' => 'view', 'name' => 'Lihat Role & Permission'],
            ['module' => 'roles', 'action' => 'create', 'name' => 'Buat Role Baru'],
            ['module' => 'roles', 'action' => 'update', 'name' => 'Atur Permission Role'],
            ['module' => 'roles', 'action' => 'delete', 'name' => 'Hapus Role Kustom'],

            ['module' => 'settings', 'action' => 'view', 'name' => 'Lihat Pengaturan Situs'],
            ['module' => 'settings', 'action' => 'update', 'name' => 'Ubah Pengaturan & Kontak Studio'],
        ];

        $allPermissionIds = [];
        foreach ($permissionDefinitions as $item) {
            $permission = Permission::updateOrCreate(
                ['module' => $item['module'], 'action' => $item['action']],
                ['name' => $item['name']]
            );
            $allPermissionIds[] = $permission->id;
        }

        $superAdminRole = Role::updateOrCreate(
            ['slug' => 'super-admin'],
            [
                'name' => 'Super Admin',
                'description' => 'Akses penuh seluruh modul dan pengaturan sistem Raffaw Studio.',
                'is_system_role' => true,
            ]
        );
        $superAdminRole->permissions()->sync($allPermissionIds);

        $staffAllowedModules = ['dashboard', 'inquiries', 'customers', 'quotations', 'orders', 'payments'];
        $staffPermissionIds = Permission::whereIn('module', $staffAllowedModules)
            ->whereIn('action', ['view', 'create', 'update', 'export', 'convert'])
            ->pluck('id')
            ->all();

        $staffRole = Role::updateOrCreate(
            ['slug' => 'staf-operasional'],
            [
                'name' => 'Staf Operasional',
                'description' => 'Pengelolaan harian permintaan, pelanggan, penawaran, pesanan, dan pembayaran.',
                'is_system_role' => false,
            ]
        );
        $staffRole->permissions()->sync($staffPermissionIds);

        $ownerEmail = (string) env('OWNER_INITIAL_EMAIL', 'owner@raffawstudio.local');
        $ownerInitialPassword = (string) env('OWNER_INITIAL_PASSWORD', 'RaffawOwner#2026');

        $owner = User::firstOrCreate(
            ['email' => $ownerEmail],
            [
                'name' => 'Owner Studio',
                'password' => $ownerInitialPassword,
                'status' => 'active',
                'is_super_admin' => true,
                'email_verified_at' => now(),
            ]
        );

        if (! $owner->is_super_admin || $owner->status !== 'active') {
            $owner->forceFill([
                'status' => 'active',
                'is_super_admin' => true,
            ])->save();
        }

        $owner->roles()->syncWithoutDetaching([$superAdminRole->id]);
    }
}