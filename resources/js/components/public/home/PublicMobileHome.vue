<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import TikTokShowcase from '../shared/TikTokShowcase.vue';

const props = defineProps({
    serviceCategories: {
        type: Array,
        default: () => [],
    },
    featuredServices: {
        type: Array,
        default: () => [],
    },
    featuredPortfolios: {
        type: Array,
        default: () => [],
    },
    liveWebsites: {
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
const failedImages = ref({});
const enabledLiveFrames = ref({});
const inspectedPortfolio = ref(null);

const liveWebsiteIds = computed(
    () => new Set(props.liveWebsites.map((item) => item?.id).filter((id) => id != null))
);

const displayedPortfolios = computed(() =>
    props.featuredPortfolios
        .filter((item) => !liveWebsiteIds.value.has(item?.id))
        .slice(0, 3)
);

const pillarIcons = {
    percetakan: 'print',
    'desain-grafis': 'draw',
    'pengelolaan-sistem': 'dns',
    'pengembangan-sistem': 'terminal',
};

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

const getSafeLiveUrl = (item) => {
    if (item?.live_status !== 'live' && item?.live_status !== 'demo') {
        return '';
    }

    const raw = String(item?.safe_live_url || item?.live_url || '').trim();
    if (!raw) {
        return '';
    }

    try {
        const parsed = new URL(raw);
        return parsed.protocol === 'http:' || parsed.protocol === 'https:'
            ? parsed.href
            : '';
    } catch {
        return '';
    }
};

const isExternalLive = (item) => Boolean(getSafeLiveUrl(item));

const getLiveDomain = (item) => {
    if (item?.live_domain) {
        return item.live_domain;
    }

    const url = getSafeLiveUrl(item);
    if (!url) {
        return '';
    }

    try {
        return new URL(url).hostname.replace(/^www\./i, '');
    } catch {
        return '';
    }
};

const getLiveStatusLabel = (item) => {
    if (item?.live_status_label) {
        return item.live_status_label;
    }
    if (item?.live_status === 'live') {
        return 'Live';
    }
    if (item?.live_status === 'demo') {
        return 'Live Demo';
    }
    if (item?.live_status === 'internal') {
        return 'Sistem Internal';
    }

    return '';
};

const showLiveIframe = (item, key) =>
    isExternalLive(item) && Boolean(enabledLiveFrames.value[key]);

const togglePreviewMode = (key) => {
    enabledLiveFrames.value = {
        ...enabledLiveFrames.value,
        [key]: !enabledLiveFrames.value[key],
    };
};

const liveStatusBadgeClass = (status) => {
    if (status === 'live') {
        return 'bg-pure-black text-pure-white border border-pure-black';
    }
    if (status === 'demo') {
        return 'bg-surface text-on-surface border border-deep-black';
    }
    if (status === 'internal') {
        return 'bg-surface-container text-secondary border border-dashed border-outline';
    }

    return 'bg-surface text-muted border border-border';
};

const getProductImageUrl = (product) => product?.cover_url || product?.thumbnail_url || '';

const markImageFailed = (key) => {
    failedImages.value = {
        ...failedImages.value,
        [key]: true,
    };
};

const hasValidImage = (url, key) => Boolean(url) && !failedImages.value[key];

const handleKeydown = (event) => {
    if (event.key === 'Escape' && inspectedPortfolio.value) {
        inspectedPortfolio.value = null;
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
});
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

    <!-- 4. VERTICAL PORTFOLIO PRESENTATION (LIVE PREVIEW + MODAL DETAIL) -->
    <section v-if="displayedPortfolios.length > 0" class="px-5 py-8 border-b border-border bg-surface-container flex flex-col gap-5">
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
            <article
                v-for="item in displayedPortfolios"
                :key="item.id"
                class="bg-surface rounded-sm overflow-hidden flex flex-col"
                :class="isExternalLive(item) ? 'border border-deep-black' : 'border border-border'"
            >
                <!-- Mini Browser Header bila berstatus Live / Live Demo -->
                <div
                    v-if="isExternalLive(item)"
                    class="px-3 py-2 border-b border-border bg-surface flex items-center justify-between gap-2"
                >
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="flex items-center gap-1 shrink-0" aria-hidden="true">
                            <span class="w-1.5 h-1.5 rounded-full bg-pure-black" />
                            <span class="w-1.5 h-1.5 rounded-full bg-pure-black/45" />
                            <span class="w-1.5 h-1.5 rounded-full border border-outline" />
                        </span>
                        <span class="font-mono text-[11px] text-secondary truncate ml-1">
                            {{ getLiveDomain(item) || 'website-aktif' }}
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button
                            type="button"
                            class="px-1.5 py-0.5 rounded-xs border border-border bg-surface-container font-mono text-[10px] text-secondary"
                            :title="showLiveIframe(item, `m-portfolio-${item.id}`) ? 'Tampilkan gambar sampul' : 'Tampilkan live website'"
                            @click.stop="togglePreviewMode(`m-portfolio-${item.id}`)"
                        >
                            {{ showLiveIframe(item, `m-portfolio-${item.id}`) ? 'Sampul' : 'Live' }}
                        </button>
                        <span
                            class="px-1.5 py-0.5 rounded-xs font-mono text-[10px] uppercase tracking-wider"
                            :class="liveStatusBadgeClass(item.live_status)"
                        >
                            {{ getLiveStatusLabel(item) }}
                        </span>
                    </div>
                </div>

                <!-- Area Preview: Sampul Default + Opt-In Live iframe -->
                <div class="relative aspect-[4/3] w-full bg-surface-container border-b border-border overflow-hidden flex items-center justify-center">
                    <img
                        v-if="hasValidImage(item.cover_url, `m-portfolio-${item.id}`)"
                        :src="item.cover_url"
                        :alt="item.title"
                        :class="[
                            'absolute inset-0 z-0 w-full h-full object-cover grayscale',
                            isExternalLive(item) ? 'object-top' : '',
                        ]"
                        @error="markImageFailed(`m-portfolio-${item.id}`)"
                    >
                    <div
                        v-else
                        class="z-0 flex flex-col items-center justify-center gap-1.5 text-muted p-4 text-center"
                    >
                        <span class="material-symbols-outlined text-[24px]" aria-hidden="true">
                            {{ isExternalLive(item) ? 'language' : 'photo_library' }}
                        </span>
                        <span class="font-mono text-mono-sm uppercase">
                            {{ getLiveDomain(item) || item.category }}
                        </span>
                    </div>

                    <iframe
                        v-if="showLiveIframe(item, `m-portfolio-${item.id}`)"
                        :src="getSafeLiveUrl(item)"
                        :title="`Pratinjau langsung ${item.title}`"
                        loading="lazy"
                        referrerpolicy="no-referrer"
                        sandbox="allow-scripts allow-same-origin"
                        tabindex="-1"
                        aria-hidden="true"
                        class="absolute top-0 left-0 z-[1] border-0 pointer-events-none grayscale"
                        style="width: 400%; height: 400%; transform: scale(0.25); transform-origin: top left;"
                    />

                    <button
                        type="button"
                        :aria-label="`Lihat detail ${item.title}`"
                        class="absolute inset-0 z-10 cursor-pointer bg-transparent"
                        @click="inspectedPortfolio = item"
                    />

                    <span
                        v-if="!isExternalLive(item) && item.live_status === 'internal'"
                        class="absolute top-3 right-3 z-20 px-2 py-0.5 rounded-xs font-mono text-[10px] uppercase tracking-wider pointer-events-none"
                        :class="liveStatusBadgeClass('internal')"
                    >
                        {{ getLiveStatusLabel(item) || 'Sistem Internal' }}
                    </span>
                </div>

                <div class="p-4 flex flex-col gap-1.5">
                    <span class="font-mono text-mono-sm text-muted">
                        {{ item.category }}{{ (item.client_segment || item.client_type) ? ` • ${item.client_segment || item.client_type}` : '' }}
                    </span>
                    <button
                        type="button"
                        class="text-left"
                        @click="inspectedPortfolio = item"
                    >
                        <h3 class="font-title text-title-md text-on-surface">{{ item.title }}</h3>
                    </button>
                    <p v-if="item.summary || item.description" class="font-body text-body-sm text-secondary line-clamp-2 mt-0.5">
                        {{ item.summary || item.description }}
                    </p>
                </div>

                <div class="px-4 py-3 border-t border-border bg-surface flex items-center justify-between gap-2">
                    <button
                        type="button"
                        class="min-h-[40px] inline-flex items-center gap-1 font-label text-label-sm text-on-surface"
                        @click="inspectedPortfolio = item"
                    >
                        <span>Lihat Detail</span>
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">arrow_forward</span>
                    </button>
                    <a
                        v-if="isExternalLive(item)"
                        :href="getSafeLiveUrl(item)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="min-h-[40px] inline-flex items-center gap-1 px-3 bg-primary text-on-primary rounded-sm font-label text-label-sm shrink-0"
                    >
                        <span>Kunjungi Website</span>
                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">open_in_new</span>
                    </a>
                </div>
            </article>
        </div>
    </section>

    <!-- 4B. LIVE WEBSITE & DEMO AKTIF (OTOMATIS TERSEMBUNYI JIKA KOSONG) -->
    <section v-if="liveWebsites.length > 0" class="px-5 py-8 border-b border-border bg-surface flex flex-col gap-5">
        <div>
            <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">Live Showcase</span>
            <h2 class="font-headline text-headline-lg-mobile text-on-surface mt-1">
                Live Website &amp; Demo Aktif
            </h2>
            <p class="font-body text-body-sm text-secondary mt-1">
                Website klien dan prototipe aktif yang dapat langsung dikunjungi.
            </p>
        </div>

        <div class="flex flex-col gap-4">
            <article
                v-for="site in liveWebsites"
                :key="`m-live-${site.id}`"
                class="bg-surface-container border border-deep-black rounded-sm overflow-hidden flex flex-col"
            >
                <div class="px-3 py-2 border-b border-border bg-surface flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="flex items-center gap-1 shrink-0" aria-hidden="true">
                            <span class="w-1.5 h-1.5 rounded-full bg-pure-black" />
                            <span class="w-1.5 h-1.5 rounded-full bg-pure-black/40" />
                            <span class="w-1.5 h-1.5 rounded-full border border-outline" />
                        </span>
                        <span class="font-mono text-[11px] text-on-surface truncate ml-1">
                            {{ getLiveDomain(site) || site.slug }}
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button
                            type="button"
                            class="px-1.5 py-0.5 rounded-xs border border-border bg-surface-container font-mono text-[10px] text-secondary"
                            :title="showLiveIframe(site, `m-live-${site.id}`) ? 'Tampilkan gambar sampul' : 'Tampilkan live website'"
                            @click.stop="togglePreviewMode(`m-live-${site.id}`)"
                        >
                            {{ showLiveIframe(site, `m-live-${site.id}`) ? 'Sampul' : 'Live' }}
                        </button>
                        <span
                            class="px-1.5 py-0.5 rounded-xs font-mono text-[10px] uppercase tracking-wider shrink-0"
                            :class="liveStatusBadgeClass(site.live_status)"
                        >
                            {{ getLiveStatusLabel(site) }}
                        </span>
                    </div>
                </div>

                <div class="relative aspect-[16/10] w-full border-b border-border bg-surface overflow-hidden flex items-center justify-center">
                    <img
                        v-if="hasValidImage(site.cover_url, `m-live-${site.id}`)"
                        :src="site.cover_url"
                        :alt="`Pratinjau website ${site.title}`"
                        class="absolute inset-0 z-0 w-full h-full object-cover object-top grayscale"
                        @error="markImageFailed(`m-live-${site.id}`)"
                    >
                    <div v-else class="z-0 flex flex-col items-center justify-center gap-1.5 text-muted p-4 text-center">
                        <span class="material-symbols-outlined text-[24px]" aria-hidden="true">language</span>
                        <span class="font-mono text-mono-sm uppercase">{{ getLiveDomain(site) || site.category }}</span>
                    </div>

                    <iframe
                        v-if="showLiveIframe(site, `m-live-${site.id}`)"
                        :src="getSafeLiveUrl(site)"
                        :title="`Pratinjau langsung ${site.title}`"
                        loading="lazy"
                        referrerpolicy="no-referrer"
                        sandbox="allow-scripts allow-same-origin"
                        tabindex="-1"
                        aria-hidden="true"
                        class="absolute top-0 left-0 z-[1] border-0 pointer-events-none grayscale"
                        style="width: 400%; height: 400%; transform: scale(0.25); transform-origin: top left;"
                    />

                    <button
                        type="button"
                        :aria-label="`Lihat detail ${site.title}`"
                        class="absolute inset-0 z-10 cursor-pointer bg-transparent"
                        @click="inspectedPortfolio = site"
                    />
                </div>

                <div class="p-4 flex flex-col gap-1">
                    <span class="font-mono text-mono-sm text-muted">
                        {{ site.category }}<template v-if="site.project_year"> • {{ site.project_year }}</template>
                    </span>
                    <button
                        type="button"
                        class="text-left"
                        @click="inspectedPortfolio = site"
                    >
                        <h3 class="font-title text-title-md text-on-surface">{{ site.title }}</h3>
                    </button>
                    <p v-if="site.summary || site.description" class="font-body text-body-sm text-secondary line-clamp-2 mt-0.5">
                        {{ site.summary || site.description }}
                    </p>
                </div>

                <div class="px-4 py-3 border-t border-border bg-surface flex items-center justify-between gap-2">
                    <button
                        type="button"
                        class="min-h-[40px] inline-flex items-center gap-1 font-label text-label-sm text-on-surface"
                        @click="inspectedPortfolio = site"
                    >
                        <span>Lihat Detail</span>
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">arrow_forward</span>
                    </button>
                    <a
                        :href="getSafeLiveUrl(site)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="min-h-[40px] inline-flex items-center gap-1.5 px-3 bg-primary text-on-primary rounded-sm font-label text-label-sm shrink-0"
                    >
                        <span>Kunjungi Website</span>
                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">open_in_new</span>
                    </a>
                </div>
            </article>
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
                        v-if="hasValidImage(getProductImageUrl(product), `m-product-${product.id}`)"
                        :src="getProductImageUrl(product)"
                        :alt="product.name"
                        class="w-20 h-20 object-cover grayscale"
                        @error="markImageFailed(`m-product-${product.id}`)"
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

    <!-- Modal Detail Portofolio Mobile -->
    <Transition name="raffaw-modal">
        <div
            v-if="inspectedPortfolio"
            class="fixed inset-0 z-50 bg-pure-black/60 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            :aria-label="inspectedPortfolio.title"
            @click.self="inspectedPortfolio = null"
        >
            <div class="raffaw-modal-dialog bg-surface border-2 border-deep-black rounded-sm max-w-2xl w-full max-h-[90vh] overflow-y-auto flex flex-col">
                <div class="shrink-0 sticky top-0 z-10 px-4 py-3.5 border-b border-border bg-surface-container flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="font-mono text-mono-sm text-muted uppercase truncate">
                            {{ inspectedPortfolio.category }}
                            <template v-if="inspectedPortfolio.project_year">
                                • {{ inspectedPortfolio.project_year }}
                            </template>
                        </span>
                        <span
                            v-if="getLiveStatusLabel(inspectedPortfolio)"
                            class="px-2 py-0.5 rounded-xs font-mono text-[10px] uppercase tracking-wider shrink-0"
                            :class="liveStatusBadgeClass(inspectedPortfolio.live_status)"
                        >
                            {{ getLiveStatusLabel(inspectedPortfolio) }}
                        </span>
                    </div>
                    <button
                        type="button"
                        class="font-label text-label-sm text-on-surface underline shrink-0"
                        @click="inspectedPortfolio = null"
                    >
                        Tutup
                    </button>
                </div>

                <div
                    v-if="isExternalLive(inspectedPortfolio)"
                    class="shrink-0 px-4 py-2 border-b border-border bg-surface flex items-center gap-1.5"
                >
                    <span class="flex items-center gap-1 shrink-0" aria-hidden="true">
                        <span class="w-1.5 h-1.5 rounded-full bg-pure-black" />
                        <span class="w-1.5 h-1.5 rounded-full bg-pure-black/45" />
                        <span class="w-1.5 h-1.5 rounded-full border border-outline" />
                    </span>
                    <span class="font-mono text-mono-sm text-secondary truncate ml-1">
                        {{ getLiveDomain(inspectedPortfolio) }}
                    </span>
                </div>

                <div
                    v-if="hasValidImage(inspectedPortfolio.cover_url, `m-modal-${inspectedPortfolio.id}`)"
                    class="shrink-0 w-full aspect-[16/9] border-b border-border bg-surface-container flex items-center justify-center overflow-hidden p-2"
                >
                    <img
                        :src="inspectedPortfolio.cover_url"
                        :alt="`Sampul ${inspectedPortfolio.title}`"
                        class="w-full h-full object-contain"
                        @error="markImageFailed(`m-modal-${inspectedPortfolio.id}`)"
                    >
                </div>

                <div class="shrink-0 p-5 flex flex-col gap-3.5">
                    <div class="flex flex-col gap-1">
                        <span
                            v-if="inspectedPortfolio.client_segment || inspectedPortfolio.client_type"
                            class="font-label text-label-sm text-muted uppercase"
                        >
                            Segmen Klien: {{ inspectedPortfolio.client_segment || inspectedPortfolio.client_type }}
                        </span>
                        <h3 class="font-headline text-title-lg text-on-surface">
                            {{ inspectedPortfolio.title }}
                        </h3>
                    </div>

                    <p class="font-body text-body-sm text-secondary whitespace-pre-line">
                        {{ inspectedPortfolio.description || inspectedPortfolio.summary || 'Studi kasus pengerjaan proyek terpadu oleh Raffaw Studio.' }}
                    </p>

                    <div
                        v-if="inspectedPortfolio.live_status === 'internal'"
                        class="border border-dashed border-outline bg-surface-container rounded-sm px-3.5 py-3 flex items-start gap-2.5"
                    >
                        <span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5" aria-hidden="true">lock</span>
                        <p class="font-body text-body-sm text-secondary">
                            Sistem internal atau privat klien. Tautan akses langsung tidak dipublikasikan demi menjaga keamanan data.
                        </p>
                    </div>

                    <div class="pt-3 border-t border-border flex flex-col gap-2">
                        <a
                            v-if="isExternalLive(inspectedPortfolio)"
                            :href="getSafeLiveUrl(inspectedPortfolio)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="w-full min-h-[44px] inline-flex items-center justify-center gap-1.5 px-4 py-2 border border-deep-black bg-surface text-on-surface rounded-sm font-label text-label-md"
                        >
                            <span>Kunjungi Website</span>
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                        </a>
                        <Link
                            href="/ajukan"
                            class="w-full min-h-[44px] inline-flex items-center justify-center gap-1.5 px-5 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md"
                        >
                            <span>Tertarik</span>
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                        </Link>
                        <button
                            type="button"
                            class="w-full min-h-[44px] px-4 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md"
                            @click="inspectedPortfolio = null"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>