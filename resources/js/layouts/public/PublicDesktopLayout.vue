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

const navItems = [
    { label: 'Home', href: '/' },
    { label: 'About', href: '/tentang-kami' },
    { label: 'Services', href: '/layanan' },
    { label: 'Portfolio', href: '/portofolio' },
    { label: 'e-Commerce', href: '/produk-digital' },
    { label: 'Track Status', href: '/cek-status' },
    { label: 'Contact', href: '/kontak' },
    { label: 'Blog', href: '/blog' },
];

const serviceFooterLinks = [
    { label: 'Percetakan', href: '/layanan?category=percetakan' },
    { label: 'Desain Grafis', href: '/layanan?category=desain-grafis' },
    { label: 'Pengelolaan Sistem', href: '/layanan?category=pengelolaan-sistem' },
    { label: 'Pengembangan Sistem', href: '/layanan?category=pengembangan-sistem' },
];

const isActive = (href) => {
    if (href === '/') {
        return currentUrl.value === '/';
    }

    return currentUrl.value === href || currentUrl.value.startsWith(`${href}/`);
};

const socialLinks = computed(() => {
    const items = [];
    if (siteSettings.value.instagram_url) {
        items.push({
            key: 'instagram',
            label: 'Instagram',
            url: siteSettings.value.instagram_url,
        });
    }
    if (siteSettings.value.linkedin_url) {
        items.push({
            key: 'linkedin',
            label: 'LinkedIn',
            url: siteSettings.value.linkedin_url,
        });
    }
    if (siteSettings.value.digital_products_store_url) {
        items.push({
            key: 'store',
            label: 'Toko Digital',
            url: siteSettings.value.digital_products_store_url,
        });
    }

    return items;
});
</script>

<template>
    <div class="raffaw-public-shell min-h-screen flex flex-col bg-surface text-on-surface">
        <!-- RUNNING TEXT MARQUEE -->
        <RunningTextBanner />

        <!-- STICKY DESKTOP HEADER -->
        <header class="sticky top-0 z-30 bg-surface/95 backdrop-blur-xs border-b border-border transition-colors duration-state-change">
            <div class="max-w-7xl mx-auto px-12 h-20 flex items-center justify-between gap-gutter-lg">
                <!-- Brand Identity -->
                <Link href="/" class="group flex items-center gap-3">
                    <div class="w-9 h-9 bg-primary text-on-primary flex items-center justify-center font-display text-title-lg transition-transform duration-200 group-hover:scale-105">
                        R
                    </div>
                    <div class="flex flex-col">
                        <span class="font-display text-title-md tracking-wider text-on-surface uppercase">
                            {{ siteSettings.studio_name || 'RAFFAW STUDIO' }}
                        </span>
                        <span class="font-label text-label-sm text-muted">
                            {{ siteSettings.studio_tagline || 'One Stop Creative & Digital Solutions' }}
                        </span>
                    </div>
                </Link>

                <!-- Primary Navigation -->
                <nav aria-label="Navigasi Utama" class="flex items-center gap-gutter-lg">
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        :aria-current="isActive(item.href) ? 'page' : undefined"
                        :class="[
                            'relative py-2 font-label text-label-lg transition-colors duration-state-change ease-state-change',
                            isActive(item.href)
                                ? 'text-on-surface after:scale-x-100'
                                : 'text-secondary hover:text-on-surface after:scale-x-0 hover:after:scale-x-100',
                            'after:content-[\'\'] after:absolute after:left-0 after:right-0 after:bottom-0 after:h-[2px] after:bg-primary after:origin-left after:transition-transform after:duration-200',
                        ]"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <!-- Primary CTA -->
                <div class="flex items-center gap-gutter-md">
                    <Link
                        href="/ajukan"
                        class="group inline-flex items-center justify-center gap-gutter-sm bg-primary text-on-primary rounded-sm px-5 py-2.5 font-label text-label-lg transition-all duration-150 hover:bg-secondary active:scale-[0.99]"
                    >
                        <span>Ajukan Layanan</span>
                        <span
                            class="material-symbols-outlined text-[18px] raffaw-icon-shift"
                            aria-hidden="true"
                        >
                            arrow_forward
                        </span>
                    </Link>
                </div>
            </div>
        </header>

        <!-- MAIN CONTENT SLOT WITH PAGE ROUTE TRANSITION -->
        <main ref="mainRef" class="flex-1 flex flex-col">
            <Transition name="raffaw-page" mode="out-in">
                <div :key="currentUrl" class="flex-1 flex flex-col">
                    <slot />
                </div>
            </Transition>
        </main>

        <!-- PREMIUM MONOCHROME FOOTER -->
        <footer class="bg-pure-black text-pure-white border-t border-dark-gray">
            <div class="max-w-7xl mx-auto px-12 py-16">
                <div class="grid grid-cols-12 gap-gutter-xl pb-12 border-b border-dark-gray">
                    <!-- Studio Info -->
                    <div class="col-span-12 lg:col-span-4 flex flex-col gap-gutter-md">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 bg-pure-white text-pure-black flex items-center justify-center font-display text-title-md">
                                R
                            </div>
                            <span class="font-display text-title-md tracking-wider uppercase">
                                {{ siteSettings.studio_name || 'RAFFAW STUDIO' }}
                            </span>
                        </div>
                        <p class="font-body text-body-sm text-light-gray max-w-sm">
                            {{ siteSettings.studio_tagline || 'One Stop Creative & Digital Solutions' }}. Percetakan, desain grafis, sistem web, dan produk digital siap pakai.
                        </p>
                        <div v-if="socialLinks.length > 0" class="flex flex-wrap items-center gap-2 pt-1">
                            <a
                                v-for="social in socialLinks"
                                :key="social.key"
                                :href="social.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-dark-gray rounded-sm font-label text-label-sm text-light-gray hover:text-pure-white hover:border-pure-white transition-colors duration-state-change"
                            >
                                <span>{{ social.label }}</span>
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">open_in_new</span>
                            </a>
                        </div>
                    </div>

                    <!-- Navigation Links -->
                    <div class="col-span-6 lg:col-span-2 flex flex-col gap-gutter-sm">
                        <span class="font-mono text-mono-sm text-gray uppercase tracking-wider mb-1">
                            Navigasi
                        </span>
                        <Link
                            v-for="item in navItems"
                            :key="item.href"
                            :href="item.href"
                            class="font-body text-body-sm text-light-gray hover:text-pure-white transition-colors duration-state-change"
                        >
                            {{ item.label }}
                        </Link>
                    </div>

                    <!-- Service Categories -->
                    <div class="col-span-6 lg:col-span-3 flex flex-col gap-gutter-sm">
                        <span class="font-mono text-mono-sm text-gray uppercase tracking-wider mb-1">
                            Kategori Layanan
                        </span>
                        <Link
                            v-for="srv in serviceFooterLinks"
                            :key="srv.href"
                            :href="srv.href"
                            class="font-body text-body-sm text-light-gray hover:text-pure-white transition-colors duration-state-change"
                        >
                            {{ srv.label }}
                        </Link>
                    </div>

                    <!-- Official Contact -->
                    <div class="col-span-12 lg:col-span-3 flex flex-col gap-gutter-sm">
                        <span class="font-mono text-mono-sm text-gray uppercase tracking-wider mb-1">
                            Kontak Resmi
                        </span>
                        <p class="font-mono text-mono-sm text-pure-white">
                            WhatsApp: {{ siteSettings.whatsapp_number || '—' }}
                        </p>
                        <p class="font-body text-body-sm text-light-gray">
                            Email: {{ siteSettings.submission_email || '—' }}
                        </p>
                        <p class="font-body text-body-sm text-gray">
                            {{ siteSettings.studio_address || 'Indonesia' }}
                        </p>
                    </div>
                </div>

                <div class="pt-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 font-mono text-mono-sm text-gray">
                    <span>
                        © {{ new Date().getFullYear() }} {{ siteSettings.studio_name || 'Raffaw Studio' }}. Seluruh hak cipta dilindungi.
                    </span>
                    <Link
                        href="/admin/login"
                        class="inline-flex items-center gap-1 text-light-gray hover:text-pure-white transition-colors duration-state-change"
                    >
                        <span>Admin Workspace</span>
                        <span class="material-symbols-outlined text-[15px] raffaw-icon-shift" aria-hidden="true">
                            arrow_forward
                        </span>
                    </Link>
                </div>
            </div>
        </footer>
    </div>
</template>