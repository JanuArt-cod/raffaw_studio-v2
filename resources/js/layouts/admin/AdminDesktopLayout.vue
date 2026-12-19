<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useAdminPwa } from '../../composables/useAdminPwa';
import { usePageMotion } from '../../composables/usePageMotion';

const page = usePage();
const currentUrl = computed(() => page.url.split('?')[0]);
const searchQuery = ref('');
const { canInstall, promptInstall, clearAdminPwaCache } = useAdminPwa();

const mainContentRef = ref(null);
usePageMotion(mainContentRef);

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

const currentDateDesktop = computed(() =>
    new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date())
);

const handleGlobalSearch = () => {
    const query = searchQuery.value.trim();
    if (!query) {
        return;
    }

    const upper = query.toUpperCase();
    if (upper.startsWith('INQ')) {
        router.get('/admin/inquiries', { search: query });
        return;
    }

    if (upper.startsWith('QTN') || upper.startsWith('QUO')) {
        router.get('/admin/quotations', { search: query });
        return;
    }

    router.get('/admin/orders', { search: query });
};

const handleLogout = async () => {
    await clearAdminPwaCache();
    router.post('/admin/logout');
};

const navigationGroups = computed(() => {
    const rawGroups = [
        {
            title: 'Operasional',
            items: [
                { label: 'Dasbor', icon: 'dashboard', href: '/admin', implemented: true, permission: 'dashboard.view' },
                { label: 'Permintaan', icon: 'inbox', href: '/admin/inquiries', implemented: true, permission: 'inquiries.view' },
                { label: 'Pelanggan', icon: 'groups', href: '/admin/customers', implemented: true, permission: 'customers.view' },
                { label: 'Penawaran', icon: 'request_quote', href: '/admin/quotations', implemented: true, permission: 'quotations.view' },
                { label: 'Pesanan', icon: 'assignment', href: '/admin/orders', implemented: true, permission: 'orders.view' },
                { label: 'Pembayaran', icon: 'payments', href: '/admin/payments', implemented: true, permission: 'orders.view' },
            ],
        },
        {
            title: 'Katalog & Alur',
            items: [
                { label: 'Layanan', icon: 'design_services', href: '/admin/services', implemented: true, permission: 'services.view' },
                { label: 'Form Builder', icon: 'dynamic_form', href: '/admin/services#form-builder', implemented: true, permission: 'services.view' },
                { label: 'Alur Kerja', icon: 'account_tree', href: '/admin/workflows', implemented: true, permission: 'workflows.view' },
                { label: 'Portofolio', icon: 'photo_library', href: '/admin/portfolios', implemented: true, permission: 'portfolios.view' },
                { label: 'Produk Digital', icon: 'inventory_2', href: '/admin/digital-products', implemented: true, permission: 'digital_products.view' },
                { label: 'Blog & Artikel', icon: 'article', href: '/admin/blog', implemented: true, permission: 'blog.view' },
            ],
        },
        {
            title: 'Sistem',
            items: [
                { label: 'Pengguna & Peran', icon: 'admin_panel_settings', href: '/admin/users-roles', implemented: true, permission: 'users.view' },
                { label: 'Pengaturan', icon: 'settings', href: '/admin/settings', implemented: true, permission: 'settings.view' },
            ],
        },
    ];

    return rawGroups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => hasPermission(item.permission)),
        }))
        .filter((group) => group.items.length > 0);
});

const isActive = (item) => {
    if (!item.implemented || item.href.includes('#')) {
        return false;
    }

    if (item.href === '/admin') {
        return currentUrl.value === '/admin';
    }

    if (item.href.includes('?')) {
        const [itemPath, itemQuery] = item.href.split('?');
        return currentUrl.value === itemPath && page.url.includes(itemQuery);
    }

    if (item.href === '/admin/orders' && page.url.includes('payment_status=')) {
        return false;
    }

    return currentUrl.value === item.href || currentUrl.value.startsWith(`${item.href}/`);
};
</script>

<template>
    <div class="relative h-screen h-dvh overflow-hidden flex bg-surface-container text-on-surface">
        <!-- PERSISTENT ADMIN SIDEBAR NAVIGATION (TERKUNCI) -->
        <aside class="w-64 shrink-0 h-full bg-surface-inverse text-on-surface-inverse border-r border-dark-gray flex flex-col justify-between">
            <!-- Sidebar Brand -->
            <div class="h-16 shrink-0 px-5 border-b border-dark-gray flex items-center gap-3">
                <div class="w-8 h-8 bg-pure-white text-pure-black flex items-center justify-center font-display text-title-md">
                    R
                </div>
                <div class="flex flex-col">
                    <span class="font-display text-label-md tracking-wider text-pure-white uppercase">
                        RAFFAW STUDIO
                    </span>
                    <span class="font-mono text-label-sm text-light-gray">
                        Admin Workspace
                    </span>
                </div>
            </div>

            <!-- Grouped Sidebar Nav -->
            <nav aria-label="Navigasi Admin" class="admin-sidebar-scroll flex-1 min-h-0 overflow-y-auto px-3 py-3 flex flex-col gap-4">
                <div
                    v-for="group in navigationGroups"
                    :key="group.title"
                    class="flex flex-col gap-0.5"
                >
                    <span class="px-3 py-1 font-mono text-label-sm text-gray uppercase tracking-wider">
                        {{ group.title }}
                    </span>

                    <template v-for="item in group.items" :key="item.label">
                        <Link
                            v-if="item.implemented"
                            :href="item.href"
                            :aria-current="isActive(item) ? 'page' : undefined"
                            :class="[
                                'flex items-center justify-between gap-2 px-3 py-2 rounded-sm font-label text-label-md transition-colors duration-state-change',
                                isActive(item)
                                    ? 'bg-pure-white text-pure-black'
                                    : 'text-light-gray hover:bg-dark-gray hover:text-pure-white',
                            ]"
                        >
                            <span class="flex items-center gap-3">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">
                                    {{ item.icon }}
                                </span>
                                <span>{{ item.label }}</span>
                            </span>
                            <span
                                v-if="item.badge"
                                class="px-1.5 py-0.5 bg-dark-gray text-pure-white rounded-xs font-mono text-label-sm tabular-nums"
                            >
                                {{ item.badge }}
                            </span>
                        </Link>

                        <a
                            v-else
                            :href="item.href"
                            class="flex items-center justify-between gap-2 px-3 py-2 rounded-sm text-light-gray hover:bg-dark-gray hover:text-pure-white font-label text-label-md transition-colors duration-state-change"
                        >
                            <span class="flex items-center gap-3">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">
                                    {{ item.icon }}
                                </span>
                                <span>{{ item.label }}</span>
                            </span>
                            <span
                                v-if="item.badge"
                                class="px-1.5 py-0.5 bg-dark-gray text-pure-white rounded-xs font-mono text-label-sm tabular-nums"
                            >
                                {{ item.badge }}
                            </span>
                        </a>
                    </template>
                </div>
            </nav>

            <!-- Sidebar User Profile Footer -->
            <div class="px-4 py-3.5 shrink-0 border-t border-dark-gray flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-dark-gray text-pure-white flex items-center justify-center font-label text-label-sm shrink-0">
                        {{ userInitials }}
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="font-label text-label-sm text-pure-white truncate">{{ userName }}</span>
                        <span class="font-mono text-label-sm text-gray truncate">{{ userRoleLabel }}</span>
                    </div>
                </div>
                <button
                    type="button"
                    aria-label="Keluar"
                    title="Keluar dari Admin"
                    class="w-8 h-8 inline-flex items-center justify-center rounded-xs text-light-gray hover:bg-dark-gray hover:text-pure-white transition-colors duration-state-change shrink-0"
                    @click="handleLogout"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
                </button>
            </div>
        </aside>

        <!-- MAIN CONTENT WORKSPACE -->
        <div class="flex-1 min-w-0 h-full flex flex-col overflow-hidden">
            <!-- TOP NAVIGATION BAR (TERKUNCI) -->
            <header class="shrink-0 z-20 h-16 bg-surface border-b border-border px-8 flex items-center justify-between gap-gutter-lg">
                <div class="flex items-center gap-gutter-md flex-1">
                    <div class="relative w-full max-w-md">
                        <span
                            class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                            aria-hidden="true"
                        >
                            search
                        </span>
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari nomor referensi, pelanggan, atau pesanan..."
                            aria-label="Pencarian global admin"
                            class="w-full bg-surface-container text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-1.5 font-body text-body-sm focus:bg-surface focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                            @keydown.enter.prevent="handleGlobalSearch"
                        >
                    </div>
                </div>

                <div class="flex items-center gap-gutter-md shrink-0">
                    <button
                        v-if="canInstall"
                        type="button"
                        class="inline-flex items-center gap-1.5 bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-label text-label-md hover:border-deep-black transition-colors duration-state-change whitespace-nowrap"
                        @click="promptInstall"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">install_desktop</span>
                        <span>Pasang Aplikasi</span>
                    </button>
                    <span class="font-mono text-mono-sm text-muted whitespace-nowrap">{{ currentDateDesktop }}</span>
                    <Link
                        href="/admin/quotations/create"
                        class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-gutter-md py-2 font-label text-label-md hover:bg-secondary transition-colors duration-state-change whitespace-nowrap"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
                        <span>Buat Penawaran</span>
                    </Link>
                </div>
            </header>

            <!-- HANYA AREA CONTENT YANG SCROLL (BLOCK FLOW AGAR TABEL TIDAK TERGENCET) -->
            <main
                ref="mainContentRef"
                scroll-region
                class="relative admin-desktop-main flex-1 min-h-0 overflow-y-auto overflow-x-hidden px-8 pt-7 pb-12 space-y-6"
            >
                <slot />
            </main>
        </div>
    </div>
</template>