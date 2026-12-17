<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import { useAdminPwa } from '../../composables/useAdminPwa';
import AdminMobileLayout from '../../layouts/admin/AdminMobileLayout.vue';
import AdminDesktopLayout from '../../layouts/admin/AdminDesktopLayout.vue';

const { isMobileLayout } = useViewportLayout(1024);
const { clearAdminPwaCache } = useAdminPwa();
const page = usePage();

const authUser = computed(() => page.props.auth?.user ?? null);
const permissions = computed(() => page.props.auth?.permissions ?? []);

const hasPermission = (permissionKey) => {
    if (!permissionKey) {
        return true;
    }

    if (authUser.value?.is_super_admin || permissions.value.includes('*')) {
        return true;
    }

    return permissions.value.includes(permissionKey);
};

const userName = computed(() => authUser.value?.name || 'Owner Studio');
const userEmail = computed(() => authUser.value?.email || '');
const userRoleLabel = computed(() => {
    if (authUser.value?.is_super_admin) {
        return 'Super Admin';
    }

    return authUser.value?.roles?.[0]?.name || 'Tim Internal';
});
const userInitials = computed(() => {
    const parts = userName.value.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return 'SA';
    }

    return parts
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() || '')
        .join('');
});

const moduleGroups = computed(() => {
    const groups = [
        {
            title: 'Operasional',
            items: [
                {
                    title: 'Penawaran Harga',
                    subtitle: 'Buat quotation, revisi & unduh PDF',
                    icon: 'request_quote',
                    href: '/admin/quotations',
                    implemented: true,
                    permission: 'quotations.view',
                },
                {
                    label: 'Pembayaran',
                    description: 'Riwayat kas masuk, tagihan belum lunas & catat cicilan/pelunasan',
                    icon: 'payments',
                    href: '/admin/payments',
                    permission: 'orders.view',
                },
            ],
        },
        {
            title: 'Katalog & Alur',
            items: [
                {
                    title: 'Layanan & Harga',
                    subtitle: 'Kategori, layanan aktif & mode harga',
                    icon: 'design_services',
                    href: '/admin/services',
                    implemented: true,
                    permission: 'services.view',
                },
                {
                    title: 'Dynamic Form Builder',
                    subtitle: 'Pertanyaan formulir per layanan',
                    icon: 'dynamic_form',
                    href: '/admin/services#form-builder',
                    implemented: true,
                    permission: 'services.view',
                },
                {
                    title: 'Alur Kerja (Workflow)',
                    subtitle: 'Tahapan produksi & versioning',
                    icon: 'account_tree',
                    href: '/admin/workflows',
                    implemented: true,
                    permission: 'workflows.view',
                },
                {
                    title: 'Portofolio',
                    subtitle: 'Kurasi karya studi kasus studio',
                    icon: 'photo_library',
                    href: '/admin/portfolios',
                    implemented: true,
                    permission: 'portfolios.view',
                },
                {
                    title: 'Produk Digital',
                    subtitle: 'Katalog produk & tautan Lynk.id',
                    icon: 'inventory_2',
                    href: '/admin/digital-products',
                    implemented: true,
                    permission: 'digital_products.view',
                },
                {
                    title: 'Blog & Artikel',
                    subtitle: 'Artikel SEO & slot iklan produk/layanan',
                    icon: 'article',
                    href: '/admin/blog',
                    implemented: true,
                    permission: 'blog.view',
                },
            ],
        },
        {
            title: 'Sistem',
            items: [
                {
                    title: 'Pengguna & Peran',
                    subtitle: 'Kelola staf aktif & matriks izin',
                    icon: 'admin_panel_settings',
                    href: '/admin/users-roles',
                    implemented: true,
                    permission: 'users.view',
                },
                {
                    title: 'Pengaturan Studio',
                    subtitle: 'Kontak, email & tautan eksternal',
                    icon: 'settings',
                    href: '/admin/settings',
                    implemented: true,
                    permission: 'settings.view',
                },
            ],
        },
    ];

    return groups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => hasPermission(item.permission)),
        }))
        .filter((group) => group.items.length > 0);
});

const handleLogout = async () => {
    await clearAdminPwaCache();
    router.post('/admin/logout');
};
</script>

<template>
    <Head title="Menu Modul Lainnya" />

    <component :is="isMobileLayout ? AdminMobileLayout : AdminDesktopLayout">
        <div class="flex flex-col gap-6 max-w-2xl">
            <!-- Account Profile Card -->
            <section class="bg-surface-inverse text-on-surface-inverse rounded-sm p-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-11 h-11 rounded-full bg-dark-gray text-pure-white flex items-center justify-center font-label text-label-lg shrink-0">
                        {{ userInitials }}
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="font-title text-title-md text-pure-white truncate">
                            {{ userName }}
                        </span>
                        <span class="font-mono text-label-sm text-light-gray truncate">
                            {{ userRoleLabel }} • {{ userEmail }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- Module Groups -->
            <section
                v-for="group in moduleGroups"
                :key="group.title"
                class="flex flex-col gap-2"
            >
                <span class="font-mono text-label-sm text-muted uppercase tracking-wider px-1">
                    {{ group.title }}
                </span>

                <div class="bg-surface border border-border rounded-sm divide-y divide-border">
                    <template v-for="item in group.items" :key="item.title">
                        <Link
                            v-if="item.implemented"
                            :href="item.href"
                            class="p-4 flex items-center justify-between gap-3 hover:bg-surface-container transition-colors duration-state-change"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="material-symbols-outlined text-[20px] text-on-surface shrink-0" aria-hidden="true">
                                    {{ item.icon }}
                                </span>
                                <div class="flex flex-col min-w-0">
                                    <span class="font-title text-title-md text-on-surface truncate">
                                        {{ item.title }}
                                    </span>
                                    <span class="font-body text-body-sm text-muted truncate">
                                        {{ item.subtitle }}
                                    </span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined text-[20px] text-muted shrink-0" aria-hidden="true">
                                chevron_right
                            </span>
                        </Link>

                        <a
                            v-else
                            :href="item.href"
                            class="p-4 flex items-center justify-between gap-3 hover:bg-surface-container transition-colors duration-state-change"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="material-symbols-outlined text-[20px] text-on-surface shrink-0" aria-hidden="true">
                                    {{ item.icon }}
                                </span>
                                <div class="flex flex-col min-w-0">
                                    <span class="font-title text-title-md text-on-surface truncate">
                                        {{ item.title }}
                                    </span>
                                    <span class="font-body text-body-sm text-muted truncate">
                                        {{ item.subtitle }}
                                    </span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined text-[20px] text-muted shrink-0" aria-hidden="true">
                                chevron_right
                            </span>
                        </a>
                    </template>
                </div>
            </section>

            <!-- Logout Button -->
            <button
                type="button"
                class="w-full border border-outline bg-surface text-on-surface rounded-sm py-3 px-4 font-label text-label-md flex items-center justify-center gap-2 hover:bg-surface-inverse hover:text-on-surface-inverse transition-colors duration-state-change"
                @click="handleLogout"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
                <span>Keluar dari Workspace</span>
            </button>
        </div>
    </component>
</template>