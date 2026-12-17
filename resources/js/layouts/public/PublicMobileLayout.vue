<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import RunningTextBanner from '../../components/public/shared/RunningTextBanner.vue';
import { usePageMotion } from '../../composables/usePageMotion';

const page = usePage();
const mainRef = ref(null);
usePageMotion(mainRef);

const currentUrl = computed(() => page.url.split('?')[0]);
const siteSettings = computed(() => page.props.siteSettings ?? {});
const isMenuOpen = ref(false);

const quickNavItems = [
    { label: 'Home', href: '/' },
    { label: 'Services', href: '/layanan' },
    { label: 'Portfolio', href: '/portofolio' },
    { label: 'e-Commerce', href: '/produk-digital' },
    { label: 'Blog', href: '/blog' },
    { label: 'Track Status', href: '/cek-status' },
    { label: 'About', href: '/tentang-kami' },
    { label: 'Contact', href: '/kontak' },
];

const drawerNavItems = [
    { label: 'Home', href: '/' },
    { label: 'About Us', href: '/tentang-kami' },
    { label: 'Service Catalog', href: '/layanan' },
    { label: 'Portfolio', href: '/portofolio' },
    { label: 'Digital Products', href: '/produk-digital' },
    { label: 'Blog & Artikel', href: '/blog' },
    { label: 'Track Status', href: '/cek-status' },
    { label: 'Contact', href: '/kontak' },
];

const isActive = (href) => {
    if (href === '/') {
        return currentUrl.value === '/';
    }

    return currentUrl.value === href || currentUrl.value.startsWith(`${href}/`);
};
</script>

<template>
    <div class="raffaw-public-shell min-h-screen flex flex-col bg-surface text-on-surface w-full">
        <!-- RUNNING TEXT MARQUEE -->
        <RunningTextBanner />

        <!-- STICKY MOBILE HEADER -->
        <header class="sticky top-0 z-30 bg-surface/95 backdrop-blur-xs border-b border-border">
            <div class="px-5 h-16 flex items-center justify-between gap-3">
                <Link href="/" class="flex items-center gap-2.5">
                    <div class="w-8 h-8 bg-primary text-on-primary flex items-center justify-center font-display text-title-md">
                        R
                    </div>
                    <div class="flex flex-col">
                        <span class="font-display text-label-md tracking-wider text-on-surface uppercase">
                            {{ siteSettings.studio_name || 'RAFFAW STUDIO' }}
                        </span>
                        <span class="font-label text-label-sm text-muted">
                            Creative &amp; Digital
                        </span>
                    </div>
                </Link>

                <div class="flex items-center gap-2">
                    <Link
                        href="/ajukan"
                        class="inline-flex items-center justify-center bg-primary text-on-primary rounded-sm px-3.5 min-h-[40px] font-label text-label-md active:scale-[0.98] transition-transform duration-100"
                    >
                        Ajukan
                    </Link>
                    <button
                        type="button"
                        :aria-expanded="isMenuOpen"
                        aria-label="Buka menu navigasi"
                        class="inline-flex items-center justify-center w-10 h-10 bg-surface text-on-surface border border-border rounded-sm active:bg-surface-container transition-colors duration-100"
                        @click="isMenuOpen = !isMenuOpen"
                    >
                        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">
                            {{ isMenuOpen ? 'close' : 'menu' }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Collapsible Mobile Menu Drawer -->
            <Transition name="raffaw-drawer">
                <div
                    v-if="isMenuOpen"
                    class="px-5 py-4 border-t border-border bg-surface flex flex-col gap-3"
                >
                    <nav aria-label="Menu Lengkap Mobile" class="flex flex-col divide-y divide-border border border-border rounded-sm">
                        <Link
                            v-for="item in drawerNavItems"
                            :key="item.href"
                            :href="item.href"
                            :class="[
                                'px-4 py-3 font-label text-label-lg flex items-center justify-between transition-colors duration-100',
                                isActive(item.href)
                                    ? 'bg-surface-container text-on-surface'
                                    : 'bg-surface text-secondary',
                            ]"
                            @click="isMenuOpen = false"
                        >
                            <span>{{ item.label }}</span>
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                        </Link>
                    </nav>
                    <Link
                        href="/ajukan"
                        class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary rounded-sm px-4 py-2.5 font-label text-label-lg"
                        @click="isMenuOpen = false"
                    >
                        <span>Ajukan Layanan Sekarang</span>
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                    </Link>
                </div>
            </Transition>

            <!-- Compact Mobile Quick-Nav Strip -->
            <nav
                aria-label="Navigasi Mobile"
                class="px-5 py-2.5 border-t border-border bg-surface-container flex items-center gap-4 overflow-x-auto"
            >
                <Link
                    v-for="item in quickNavItems"
                    :key="item.href"
                    :href="item.href"
                    :aria-current="isActive(item.href) ? 'page' : undefined"
                    :class="[
                        'font-label text-label-md whitespace-nowrap transition-colors duration-100',
                        isActive(item.href)
                            ? 'text-on-surface border-b-2 border-primary pb-0.5'
                            : 'text-muted',
                    ]"
                >
                    {{ item.label }}
                </Link>
            </nav>
        </header>

        <!-- MAIN CONTENT AREA WITH PAGE TRANSITION -->
        <main ref="mainRef" class="flex-1 flex flex-col">
            <Transition name="raffaw-page" mode="out-in">
                <div :key="currentUrl" class="flex-1 flex flex-col">
                    <slot />
                </div>
            </Transition>
        </main>

        <!-- DEDICATED MOBILE FOOTER -->
        <footer class="bg-pure-black text-pure-white px-5 py-8 border-t border-dark-gray flex flex-col gap-6">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 bg-pure-white text-pure-black flex items-center justify-center font-display text-title-md">
                    R
                </div>
                <span class="font-display text-title-md tracking-wider uppercase">
                    {{ siteSettings.studio_name || 'RAFFAW STUDIO' }}
                </span>
            </div>
            <div class="grid grid-cols-2 gap-4 font-body text-body-sm text-light-gray">
                <div class="flex flex-col gap-2">
                    <Link href="/">Beranda</Link>
                    <Link href="/tentang-kami">Tentang Kami</Link>
                    <Link href="/layanan">Katalog Layanan</Link>
                </div>
                <div class="flex flex-col gap-2">
                    <Link href="/portofolio">Portofolio</Link>
                    <Link href="/produk-digital">Produk Digital</Link>
                    <Link href="/kontak">Kontak</Link>
                </div>
            </div>
            <div class="pt-4 border-t border-dark-gray flex flex-col gap-1 font-mono text-mono-sm text-gray">
                <span>WhatsApp: {{ siteSettings.whatsapp_number || '—' }}</span>
                <span>Email: {{ siteSettings.submission_email || '—' }}</span>
                <span class="pt-2">
                    © {{ new Date().getFullYear() }} {{ siteSettings.studio_name || 'Raffaw Studio' }}
                </span>
            </div>
        </footer>
    </div>
</template>