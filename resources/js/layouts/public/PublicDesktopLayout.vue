<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const currentUrl = computed(() => page.url.split('?')[0]);
const siteSettings = computed(() => page.props.siteSettings ?? {});

const navItems = [
    { label: 'Beranda', href: '/' },
    { label: 'Tentang Kami', href: '/tentang-kami' },
    { label: 'Layanan', href: '/layanan' },
    { label: 'Portofolio', href: '/portofolio' },
    { label: 'Produk Digital', href: '/produk-digital' },
    { label: 'Kontak', href: '/kontak' },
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
        items.push({ label: 'Instagram', url: siteSettings.value.instagram_url });
    }
    if (siteSettings.value.linkedin_url) {
        items.push({ label: 'LinkedIn', url: siteSettings.value.linkedin_url });
    }
    if (siteSettings.value.digital_products_store_url) {
        items.push({ label: 'Lynk.id', url: siteSettings.value.digital_products_store_url });
    }

    return items;
});
</script>

<template>
    <div class="h-full overflow-hidden flex flex-col bg-surface text-on-surface">
        <!-- PUBLIC DESKTOP HEADER (TERKUNCI) -->
        <header class="shrink-0 z-30 bg-surface border-b border-border">
            <div class="max-w-7xl mx-auto px-12 h-20 flex items-center justify-between gap-gutter-lg">
                <!-- Brand Wordmark -->
                <Link
                    href="/"
                    class="flex items-center gap-3 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary"
                >
                    <div class="w-8 h-8 bg-primary text-on-primary flex items-center justify-center font-display text-title-md">
                        R
                    </div>
                    <div class="flex flex-col">
                        <span class="font-display text-label-lg tracking-wider text-on-surface uppercase">
                            {{ siteSettings.studio_name || 'RAFFAW STUDIO' }}
                        </span>
                        <span class="font-label text-label-sm text-muted">
                            Creative &amp; Digital Solutions
                        </span>
                    </div>
                </Link>

                <!-- Wide Horizontal Navigation -->
                <nav aria-label="Navigasi Utama" class="hidden lg:flex items-center gap-gutter-xl">
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        :aria-current="isActive(item.href) ? 'page' : undefined"
                        :class="[
                            'font-label text-label-lg py-1 transition-colors duration-state-change',
                            isActive(item.href)
                                ? 'text-on-surface border-b-2 border-primary'
                                : 'text-muted hover:text-on-surface',
                        ]"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <!-- Primary Header Action -->
                <div class="flex items-center gap-gutter-md">
                    <Link
                        href="/ajukan"
                        class="inline-flex items-center justify-center gap-gutter-sm bg-primary text-on-primary border border-primary rounded-sm px-gutter-lg py-2.5 font-label text-label-lg transition-colors duration-state-change ease-state-change hover:bg-secondary hover:border-secondary"
                    >
                        <span>Ajukan Layanan</span>
                    </Link>
                </div>
            </div>
        </header>

        <!-- HANYA AREA CONTENT & FOOTER YANG SCROLL -->
        <main scroll-region class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden flex flex-col">
            <div class="flex-1">
                <slot />
            </div>

            <!-- PREMIUM FOOTER -->
            <footer class="bg-pure-black text-pure-white border-t border-dark-gray">
                <div class="max-w-7xl mx-auto px-12 py-16 grid grid-cols-1 md:grid-cols-12 gap-gutter-xl">
                    <div class="md:col-span-5 flex flex-col gap-gutter-md">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 bg-pure-white text-pure-black flex items-center justify-center font-display text-title-md">
                                R
                            </div>
                            <span class="font-display text-title-md tracking-wider uppercase">
                                {{ siteSettings.studio_name || 'RAFFAW STUDIO' }}
                            </span>
                        </div>
                        <p class="font-body text-body-sm text-light-gray max-w-sm">
                            One Stop Creative &amp; Digital Solutions. Mitra tepercaya untuk percetakan, desain grafis, pengembangan sistem, dan produk digital.
                        </p>
                        <p class="font-mono text-mono-sm text-gray">
                            {{ siteSettings.studio_address || 'Indonesia' }}
                        </p>
                    </div>

                    <div class="md:col-span-2 flex flex-col gap-gutter-sm">
                        <h3 class="font-label text-label-md uppercase tracking-wider text-pure-white mb-1">Navigasi</h3>
                        <Link href="/" class="font-body text-body-sm text-light-gray hover:text-pure-white">Beranda</Link>
                        <Link href="/tentang-kami" class="font-body text-body-sm text-light-gray hover:text-pure-white">Tentang Kami</Link>
                        <Link href="/layanan" class="font-body text-body-sm text-light-gray hover:text-pure-white">Katalog Layanan</Link>
                        <Link href="/portofolio" class="font-body text-body-sm text-light-gray hover:text-pure-white">Portofolio</Link>
                        <Link href="/produk-digital" class="font-body text-body-sm text-light-gray hover:text-pure-white">Produk Digital</Link>
                        <Link href="/kontak" class="font-body text-body-sm text-light-gray hover:text-pure-white">Kontak</Link>
                    </div>

                    <div class="md:col-span-2 flex flex-col gap-gutter-sm">
                        <h3 class="font-label text-label-md uppercase tracking-wider text-pure-white mb-1">Layanan</h3>
                        <Link
                            v-for="srvLink in serviceFooterLinks"
                            :key="srvLink.href"
                            :href="srvLink.href"
                            class="font-body text-body-sm text-light-gray hover:text-pure-white"
                        >
                            {{ srvLink.label }}
                        </Link>
                        <Link href="/ajukan" class="font-body text-body-sm text-pure-white underline pt-1">
                            Ajukan Layanan
                        </Link>
                    </div>

                    <div class="md:col-span-3 flex flex-col gap-gutter-sm">
                        <h3 class="font-label text-label-md uppercase tracking-wider text-pure-white mb-1">Kontak &amp; Jam Kerja</h3>
                        <p class="font-body text-body-sm text-light-gray">
                            WhatsApp: {{ siteSettings.whatsapp_number || '—' }}
                        </p>
                        <p class="font-body text-body-sm text-light-gray break-all">
                            Email: {{ siteSettings.submission_email || '—' }}
                        </p>
                        <p class="font-body text-body-sm text-light-gray">
                            Jam Kerja: {{ siteSettings.operational_hours || 'Senin–Sabtu, 09.00–17.00 WIB' }}
                        </p>
                        <div v-if="socialLinks.length > 0" class="flex flex-wrap items-center gap-gutter-sm pt-2">
                            <a
                                v-for="soc in socialLinks"
                                :key="soc.label"
                                :href="soc.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="px-2.5 py-1 border border-dark-gray rounded-xs font-label text-label-sm text-light-gray hover:border-pure-white"
                            >
                                {{ soc.label }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="border-t border-dark-gray">
                    <div class="max-w-7xl mx-auto px-12 py-6 flex flex-col sm:flex-row items-center justify-between gap-gutter-sm">
                        <p class="font-body text-body-sm text-gray">
                            © {{ new Date().getFullYear() }} {{ siteSettings.studio_name || 'Raffaw Studio' }}. Seluruh hak cipta dilindungi.
                        </p>
                        <Link href="/ajukan" class="font-mono text-mono-sm text-light-gray hover:text-pure-white">
                            Formulir Pengajuan Layanan →
                        </Link>
                    </div>
                </div>
            </footer>
        </main>
    </div>
</template>