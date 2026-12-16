<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import TikTokShowcase from '../shared/TikTokShowcase.vue';

const props = defineProps({
    serviceCategories: {
        type: Array,
        default: () => [],
    },
    featuredPortfolios: {
        type: Array,
        default: () => [],
    },
    featuredDigitalProducts: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});

const pillarIcons = {
    percetakan: 'print',
    'desain-grafis': 'draw',
    'pengelolaan-sistem': 'dns',
    'pengembangan-sistem': 'terminal',
};

const featuredServices = computed(() => {
    const list = [];
    for (const category of props.serviceCategories) {
        for (const service of category.services ?? []) {
            list.push({
                ...service,
                category_name: category.name,
            });
            if (list.length >= 3) {
                return list;
            }
        }
    }

    return list;
});

const workflowSteps = [
    { step: '01', title: 'Ajukan Kebutuhan', desc: 'Pilih satu layanan dan isi spesifikasi singkat.' },
    { step: '02', title: 'Peninjauan & Penawaran', desc: 'Tim meninjau kebutuhan dan mengirim penawaran resmi.' },
    { step: '03', title: 'Produksi Terukur', desc: 'Pengerjaan bertahap sesuai alur layanan.' },
    { step: '04', title: 'Serah Terima', desc: 'Verifikasi hasil akhir dan pelunasan transaksi.' },
];

const pricingBadgeClass = (mode) => {
    if (mode === 'fixed') {
        return 'bg-surface-inverse text-on-surface-inverse';
    }
    if (mode === 'starting_from') {
        return 'border border-outline bg-surface-container text-on-surface';
    }

    return 'border border-dashed border-outline bg-surface text-secondary';
};

const handleImageError = (event) => {
    event.target.style.display = 'none';
};
</script>

<template>
    <!-- 1. MOBILE HERO COMPOSITION -->
    <section class="px-5 pt-7 pb-8 border-b border-border bg-surface flex flex-col gap-5">
        <div class="flex flex-col gap-3">
            <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                {{ siteSettings.studio_tagline || 'One Stop Creative & Digital Solutions' }}
            </span>
            <h1 class="font-display text-display-lg-mobile text-on-surface text-balance">
                Solusi Kreatif &amp; Digital dalam Satu Studio.
            </h1>
            <p class="font-body text-body-md text-secondary text-pretty">
                Percetakan, desain grafis, sistem web, dan produk digital siap pakai.
            </p>
        </div>

        <div class="flex flex-col gap-2.5">
            <Link
                href="/ajukan"
                class="w-full min-h-[48px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary border border-primary rounded-sm px-5 py-3 font-label text-label-lg"
            >
                <span>Ajukan Layanan Sekarang</span>
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
            </Link>
            <Link
                href="/layanan"
                class="w-full min-h-[48px] inline-flex items-center justify-center bg-surface text-on-surface border border-deep-black rounded-sm px-5 py-3 font-label text-label-lg"
            >
                <span>Lihat Katalog Layanan</span>
            </Link>
        </div>
    </section>

    <!-- 2. FOUR BUSINESS CATEGORIES (2x2 Compact Mobile Grid) -->
    <section class="px-5 py-8 border-b border-border bg-surface-container flex flex-col gap-5">
        <div>
            <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">Kategori Bisnis</span>
            <h2 class="font-headline text-headline-lg-mobile text-on-surface mt-1">
                Empat Pilar Layanan
            </h2>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <Link
                v-for="category in serviceCategories"
                :key="category.id"
                :href="`/layanan?category=${category.slug}`"
                class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-2.5 min-h-[128px] justify-between"
            >
                <span class="material-symbols-outlined text-[24px] text-on-surface" aria-hidden="true">
                    {{ pillarIcons[category.slug] || 'layers' }}
                </span>
                <div>
                    <h3 class="font-title text-title-md text-on-surface">{{ category.name }}</h3>
                    <p class="font-body text-body-sm text-muted mt-0.5">
                        {{ category.services?.length ?? 0 }} layanan
                    </p>
                </div>
            </Link>
        </div>
    </section>

    <!-- 3. MOBILE-SPECIFIC SERVICE CARDS -->
    <section v-if="featuredServices.length > 0" class="px-5 py-8 border-b border-border bg-surface flex flex-col gap-5">
        <div class="flex items-end justify-between gap-2">
            <div>
                <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">Layanan Unggulan</span>
                <h2 class="font-headline text-headline-lg-mobile text-on-surface mt-1">
                    Pilihan Populer
                </h2>
            </div>
            <Link href="/layanan" class="font-label text-label-md text-on-surface underline">Semua</Link>
        </div>

        <div class="flex flex-col gap-3">
            <article
                v-for="service in featuredServices"
                :key="service.id"
                class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="font-mono text-mono-sm text-muted">{{ service.category_name }}</span>
                        <h3 class="font-title text-title-md text-on-surface mt-0.5">{{ service.name }}</h3>
                    </div>
                    <span
                        :class="[
                            'px-2 py-0.5 border rounded-xs font-label text-label-sm shrink-0',
                            pricingBadgeClass(service.pricing_mode),
                        ]"
                    >
                        {{ service.pricing_mode_label }}
                    </span>
                </div>
                <p class="font-headline text-title-lg text-on-surface tabular-nums">
                    {{ service.price_display }}
                </p>
                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-border">
                    <Link
                        :href="`/layanan/${service.slug}`"
                        class="min-h-[44px] inline-flex items-center justify-center bg-surface text-on-surface border border-border rounded-sm font-label text-label-md"
                    >
                        Detail
                    </Link>
                    <Link
                        :href="`/ajukan?service=${service.slug}`"
                        class="min-h-[44px] inline-flex items-center justify-center bg-primary text-on-primary rounded-sm font-label text-label-md"
                    >
                        Ajukan
                    </Link>
                </div>
            </article>
        </div>
    </section>

    <!-- 4. VERTICAL PORTFOLIO PRESENTATION -->
    <section v-if="featuredPortfolios.length > 0" class="px-5 py-8 border-b border-border bg-surface-container flex flex-col gap-5">
        <div class="flex items-end justify-between gap-2">
            <div>
                <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">Portofolio</span>
                <h2 class="font-headline text-headline-lg-mobile text-on-surface mt-1">
                    Karya Pilihan
                </h2>
            </div>
            <Link href="/portofolio" class="font-label text-label-md text-on-surface underline">Galeri</Link>
        </div>

        <div class="flex flex-col gap-4">
            <Link
                v-for="item in featuredPortfolios"
                :key="item.id"
                href="/portofolio"
                class="bg-surface border border-border rounded-sm overflow-hidden flex flex-col"
            >
                <div class="aspect-[4/3] w-full bg-surface-container border-b border-border overflow-hidden flex items-center justify-center">
                    <img
                        v-if="item.cover_url"
                        :src="item.cover_url"
                        :alt="item.title"
                        class="w-full h-full object-cover grayscale"
                        @error="handleImageError"
                    >
                    <span v-else class="font-mono text-mono-sm text-muted uppercase">{{ item.category }}</span>
                </div>
                <div class="p-4 flex items-center justify-between gap-2">
                    <div>
                        <span class="font-mono text-mono-sm text-muted">
                            {{ item.category }}{{ item.client_segment ? ` • ${item.client_segment}` : '' }}
                        </span>
                        <h3 class="font-title text-title-md text-on-surface mt-0.5">{{ item.title }}</h3>
                    </div>
                    <span class="material-symbols-outlined text-[20px] text-on-surface shrink-0" aria-hidden="true">
                        arrow_outward
                    </span>
                </div>
            </Link>
        </div>
    </section>

    <!-- 5. TIKTOK VIDEO SHOWCASE -->
    <TikTokShowcase />

    <!-- 6. COMPACT DIGITAL PRODUCT CARDS -->
    <section v-if="featuredDigitalProducts.length > 0" class="px-5 py-8 border-b border-border bg-surface flex flex-col gap-5">
        <div class="flex items-end justify-between gap-2">
            <div>
                <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">Produk Digital</span>
                <h2 class="font-headline text-headline-lg-mobile text-on-surface mt-1">
                    Siap Pakai
                </h2>
            </div>
            <Link href="/produk-digital" class="font-label text-label-md text-on-surface underline">Semua</Link>
        </div>

        <div class="flex flex-col gap-3">
            <article
                v-for="product in featuredDigitalProducts"
                :key="product.id"
                class="bg-surface border border-border rounded-sm p-3.5 flex gap-3.5 items-center"
            >
                <div class="w-20 h-20 rounded-xs border border-border bg-surface-container overflow-hidden shrink-0 flex items-center justify-center">
                    <img
                        v-if="product.cover_url"
                        :src="product.cover_url"
                        :alt="product.name"
                        class="w-20 h-20 object-cover grayscale"
                        @error="handleImageError"
                    >
                    <span v-else class="font-mono text-mono-sm text-muted">{{ product.code }}</span>
                </div>
                <div class="flex-1 min-w-0 flex flex-col gap-1">
                    <span class="font-mono text-mono-sm text-muted">{{ product.category }}</span>
                    <h3 class="font-title text-title-md text-on-surface">{{ product.name }}</h3>
                    <div class="flex items-center justify-between gap-2 mt-1">
                        <span class="font-label text-label-md text-on-surface tabular-nums">
                            {{ product.formatted_price }}
                        </span>
                        <a
                            v-if="product.external_url || siteSettings.digital_products_store_url"
                            :href="product.external_url || siteSettings.digital_products_store_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 font-label text-label-sm text-on-surface underline"
                        >
                            <span>Marketplace</span>
                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">open_in_new</span>
                        </a>
                    </div>
                </div>
            </article>
        </div>
    </section>

    <!-- 7. HOW IT WORKS & CTA -->
    <section class="px-5 py-8 border-b border-border bg-surface-container flex flex-col gap-4">
        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">Alur Layanan</span>
        <h2 class="font-headline text-headline-lg-mobile text-on-surface">
            4 Langkah Mudah
        </h2>
        <ol class="divide-y divide-border bg-surface border border-border rounded-sm">
            <li
                v-for="item in workflowSteps"
                :key="item.step"
                class="p-3.5 flex items-start gap-3"
            >
                <span class="font-mono text-mono-sm text-on-surface font-semibold pt-0.5">{{ item.step }}</span>
                <div>
                    <p class="font-title text-title-sm text-on-surface">{{ item.title }}</p>
                    <p class="font-body text-body-sm text-secondary mt-0.5">{{ item.desc }}</p>
                </div>
            </li>
        </ol>
    </section>

    <section class="px-5 py-10 bg-surface-inverse text-on-surface-inverse flex flex-col gap-4">
        <h2 class="font-display text-display-md-mobile text-pure-white">
            Siap Memulai Proyek?
        </h2>
        <p class="font-body text-body-md text-light-gray">
            Sampaikan kebutuhan cetak, desain, atau sistem web Anda hari ini.
        </p>
        <Link
            href="/ajukan"
            class="w-full min-h-[48px] inline-flex items-center justify-center gap-2 bg-pure-white text-pure-black rounded-sm px-5 py-3 font-label text-label-lg"
        >
            <span>Ajukan Sekarang</span>
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
        </Link>
    </section>
</template>