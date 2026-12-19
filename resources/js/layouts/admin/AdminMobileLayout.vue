<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useAdminPwa } from '../../composables/useAdminPwa';

const page = usePage();
const currentUrl = computed(() => page.url.split('?')[0]);
const { canInstall, promptInstall, clearAdminPwaCache } = useAdminPwa();

const isLoggingOut = ref(false);
const authUser = computed(() => page.props.auth?.user ?? null);

const userInitials = computed(() => {
    const name = authUser.value?.name || 'Owner Studio';
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return 'SA';
    }

    return parts
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() || '')
        .join('');
});

const currentDateMobile = computed(() =>
    new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
    }).format(new Date())
);

const handleLogout = async () => {
    if (isLoggingOut.value) {
        return;
    }

    isLoggingOut.value = true;
    await clearAdminPwaCache();
    router.post('/admin/logout', {}, {
        onFinish: () => {
            isLoggingOut.value = false;
        },
    });
};

const bottomNavItems = [
    { label: 'Beranda', icon: 'home', href: '/admin', matchPrefixes: ['/admin'] },
    { label: 'Permintaan', icon: 'inbox', href: '/admin/inquiries', matchPrefixes: ['/admin/inquiries'] },
    { label: 'Pesanan', icon: 'assignment', href: '/admin/orders', matchPrefixes: ['/admin/orders', '/admin/quotations'] },
    { label: 'Pelanggan', icon: 'groups', href: '/admin/customers', matchPrefixes: ['/admin/customers'] },
    {
        label: 'Lainnya',
        icon: 'more_horiz',
        href: '/admin/more',
        matchPrefixes: [
            '/admin/more',
            '/admin/payments',
            '/admin/services',
            '/admin/workflows',
            '/admin/portfolios',
            '/admin/digital-products',
            '/admin/users-roles',
            '/admin/settings',
        ],
    },
];

const isActive = (item) => {
    if (item.href === '/admin') {
        return currentUrl.value === '/admin';
    }

    return item.matchPrefixes.some(
        (prefix) => currentUrl.value === prefix || currentUrl.value.startsWith(`${prefix}/`)
    );
};
</script>

<template>
    <div class="relative h-screen h-dvh overflow-hidden flex flex-col bg-surface-container text-on-surface">
        <!-- STICKY PWA TOP BAR -->
        <header class="shrink-0 z-20 h-14 bg-surface border-b border-border px-4 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 bg-primary text-on-primary flex items-center justify-center font-display text-label-md">
                    R
                </div>
                <div class="flex flex-col">
                    <span class="font-display text-label-md tracking-wider text-on-surface uppercase">
                        RAFFAW STUDIO
                    </span>
                    <span class="font-mono text-label-sm text-muted">
                        Admin PWA
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button
                    v-if="canInstall"
                    type="button"
                    aria-label="Pasang Aplikasi Admin"
                    class="inline-flex items-center gap-1 px-2.5 py-1 bg-primary text-on-primary rounded-xs font-label text-label-sm hover:bg-secondary transition-colors duration-state-change"
                    @click="promptInstall"
                >
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">install_mobile</span>
                    <span>Pasang</span>
                </button>
                <span class="font-mono text-label-sm text-muted tabular-nums">{{ currentDateMobile }}</span>
                <div class="w-8 h-8 rounded-full bg-surface-inverse text-on-surface-inverse flex items-center justify-center font-label text-label-sm">
                    {{ userInitials }}
                </div>
                <button
                    type="button"
                    aria-label="Keluar"
                    title="Keluar dari Admin"
                    :disabled="isLoggingOut"
                    class="w-8 h-8 inline-flex items-center justify-center border border-border rounded-xs text-secondary hover:text-on-surface hover:border-deep-black disabled:opacity-50 transition-colors duration-state-change"
                    @click="handleLogout"
                >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">logout</span>
                </button>
            </div>
        </header>

        <!-- MAIN CONTENT (AREA SCROLL UTAMA) -->
        <main scroll-region class="relative flex-1 min-h-0 overflow-y-auto overflow-x-hidden px-4 pt-5 pb-6 flex flex-col gap-6">
            <slot />
        </main>

        <!-- FIXED PWA BOTTOM NAVIGATION (5 Tabs) -->
        <nav
            aria-label="Navigasi Utama PWA"
            class="shrink-0 z-30 h-16 bg-surface border-t border-border grid grid-cols-5"
        >
            <Link
                v-for="item in bottomNavItems"
                :key="item.href"
                :href="item.href"
                :aria-current="isActive(item) ? 'page' : undefined"
                :class="[
                    'flex flex-col items-center justify-center gap-0.5 transition-colors duration-state-change',
                    isActive(item)
                        ? 'text-on-surface border-t-2 border-primary'
                        : 'text-muted hover:text-on-surface',
                ]"
            >
                <span
                    class="material-symbols-outlined text-[20px]"
                    :style="isActive(item) ? { fontVariationSettings: '\'FILL\' 1' } : undefined"
                    aria-hidden="true"
                >
                    {{ item.icon }}
                </span>
                <span class="font-label text-label-sm">{{ item.label }}</span>
            </Link>
        </nav>
    </div>
</template>