<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import PublicDesktopLayout from '../../layouts/public/PublicDesktopLayout.vue';
import PublicMobileLayout from '../../layouts/public/PublicMobileLayout.vue';
import PublicMobileHome from '../../components/public/home/PublicMobileHome.vue';
import TikTokShowcase from '../../components/public/shared/TikTokShowcase.vue';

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

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});
const failedImages = ref({});

const pillarIcons = {
    percetakan: 'print',
    'desain-grafis': 'draw',
    'pengelolaan-sistem': 'dns',
    'pengembangan-sistem': 'terminal',
};

const totalActiveServices = computed(() =>
    props.serviceCategories.reduce((sum, cat) => sum + (cat.services?.length ?? 0), 0)
);

const displayedPortfolios = computed(() => props.featuredPortfolios.slice(0, 3));

const isExternalLive = (item) =>
    Boolean(item?.safe_live_url) &&
    (item?.live_status === 'live' || item?.live_status === 'demo');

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

const pricingBadgeClass = (mode) => {
    if (mode === 'fixed') {
        return 'border-deep-black bg-surface text-on-surface';
    }
    if (mode === 'starting_from') {
        return 'border-outline bg-surface-container text-on-surface';
    }

    return 'border-dashed border-outline bg-surface text-secondary';
};

const advantages = [
    {
        icon: 'verified',
        title: 'Satu Pintu Cetak hingga Sistem',
        description: 'Desain grafis, percetakan, dan pengembangan web dalam satu koordinasi.',
    },
    {
        icon: 'architecture',
        title: 'Alur Kerja Terukur',
        description: 'Tahapan pengerjaan jelas dengan rincian penawaran resmi.',
    },
    {
        icon: 'support_agent',
        title: 'Komunikasi Langsung',
        description: 'Konsultasi cepat via WhatsApp dan email resmi tanpa login rumit.',
    },
];

const workflowSteps = [
    {
        step: 'LANGKAH 01',
        title: 'Ajukan Layanan',
        description: 'Pilih satu layanan dan isi formulir singkat untuk memperoleh nomor referensi.',
    },
    {
        step: 'LANGKAH 02',
        title: 'Tinjauan & Penawaran',
        description: 'Tim meninjau kebutuhan Anda dan mengirimkan penawaran resmi.',
    },
    {
        step: 'LANGKAH 03',
        title: 'Eksekusi Terjadwal',
        description: 'Pengerjaan bertahap sesuai alur layanan hingga selesai.',
    },
    {
        step: 'LANGKAH 04',
        title: 'Serah Terima',
        description: 'Verifikasi hasil akhir dan pelunasan transaksi.',
    },
];

const markImageFailed = (key) => {
    failedImages.value = {
        ...failedImages.value,
        [key]: true,
    };
};

const hasValidImage = (url, key) => Boolean(url) && !failedImages.value[key];
</script>

<template>
    <Head title="Beranda — One Stop Creative & Digital Solutions" />

    <!-- PUBLIC MOBILE LAYOUT -->
    <PublicMobileLayout v-if="isMobileLayout">
        <PublicMobileHome
            :service-categories="serviceCategories"
            :featured-services="featuredServices"
            :featured-portfolios="featuredPortfolios"
            :featured-digital-products="featuredDigitalProducts"
        />
    </PublicMobileLayout>

    <!-- PUBLIC DESKTOP LAYOUT -->
    <PublicDesktopLayout v-else>
        <!-- 1. HERO SECTION -->
        <section class="border-b border-border bg-surface">
            <div class="max-w-7xl mx-auto px-12 py-20 grid grid-cols-12 gap-gutter-xl items-center">
                <div class="col-span-12 lg:col-span-7 flex flex-col gap-gutter-lg">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        {{ siteSettings.studio_title || 'Raffaw Studio' }}
                    </span>
                    <h1 class="font-display text-display-lg text-on-surface text-balance">
                        Solusi Kreatif dan Digital dalam Satu Studio Terpadu.
                    </h1>
                    <p class="font-body text-body-lg text-secondary max-w-xl text-pretty">
                        Percetakan, desain grafis, pengembangan sistem web, dan produk digital siap pakai untuk bisnis dan instansi Anda.
                    </p>
                    <div class="flex flex-wrap items-center gap-gutter-md pt-gutter-sm">
                        <Link
                            href="/ajukan"
                            class="group inline-flex items-center justify-center gap-gutter-sm bg-primary text-on-primary border border-primary rounded-sm px-gutter-lg py-3.5 font-label text-label-lg transition-all duration-150 hover:bg-secondary active:scale-[0.99]"
                        >
                            <span>Ajukan Layanan Sekarang</span>
                            <span class="material-symbols-outlined text-[18px] raffaw-icon-shift" aria-hidden="true">arrow_forward</span>
                        </Link>
                        <Link
                            href="/layanan"
                            class="inline-flex items-center justify-center gap-gutter-sm bg-surface text-on-surface border border-deep-black rounded-sm px-gutter-lg py-3.5 font-label text-label-lg transition-colors duration-state-change ease-state-change hover:bg-surface-container"
                        >
                            <span>Jelajahi</span>
                        </Link>
                    </div>
                    <div class="pt-gutter-md border-t border-border grid grid-cols-3 gap-gutter-md">
                        <div>
                            <p class="font-headline text-headline-sm text-on-surface tabular-nums">
                                {{ serviceCategories.length || 4 }} Pilar
                            </p>
                            <p class="font-body text-body-sm text-muted">Kategori Layanan</p>
                        </div>
                        <div>
                            <p class="font-headline text-headline-sm text-on-surface tabular-nums">
                                {{ totalActiveServices }} Layanan
                            </p>
                            <p class="font-body text-body-sm text-muted">Katalog</p>
                        </div>
                        <div>
                            <p class="font-headline text-headline-sm text-on-surface tabular-nums">
                                {{ displayedPortfolios.length }} Karya
                            </p>
                            <p class="font-body text-body-sm text-muted">Portofolio</p>
                        </div>
                    </div>
                </div>

                <div class="col-span-12 lg:col-span-5">
                    <div class="raffaw-card-hover border border-deep-black rounded-sm bg-surface-container p-gutter-xl flex flex-col gap-gutter-lg">
                        <div class="flex items-center justify-between border-b border-border pb-gutter-md">
                            <span class="font-mono text-mono-sm text-muted uppercase">Studio Brief</span>
                            <span class="font-mono text-mono-sm text-on-surface">
                                {{ siteSettings.studio_name || 'RAFFAW STUDIO' }}
                            </span>
                        </div>

                        <div class="flex flex-col gap-gutter-md">
                            <div class="border border-border bg-surface rounded-sm p-gutter-md">
                                <span class="font-label text-label-sm text-muted uppercase">Hubungi</span>
                                <p class="font-mono text-mono-sm text-on-surface font-semibold mt-1">
                                    {{ siteSettings.whatsapp_number || '—' }}
                                </p>
                                <p class="font-body text-body-sm text-secondary mt-0.5">
                                    {{ siteSettings.submission_email || '—' }}
                                </p>
                            </div>

                            <div class="border border-border bg-surface rounded-sm p-gutter-md">
                                <span class="font-label text-label-sm text-muted uppercase">Lokasi</span>
                                <p class="font-body text-body-sm text-on-surface mt-1">
                                    {{ siteSettings.studio_address || 'Indonesia' }}
                                </p>
                            </div>
                        </div>

                        <div class="pt-gutter-sm border-t border-border flex items-center justify-between">
                            <span class="font-body text-body-sm text-secondary">Konsultasi &amp; Penawaran</span>
                            <Link
                                href="/kontak"
                                class="group inline-flex items-center gap-1 font-label text-label-md text-on-surface underline"
                            >
                                <span>Hubungi Studio</span>
                                <span class="material-symbols-outlined text-[16px] raffaw-icon-shift-diagonal" aria-hidden="true">arrow_outward</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. FOUR BUSINESS CATEGORIES -->
        <section class="border-b border-border bg-surface-container">
            <div class="max-w-7xl mx-auto px-12 py-20">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-gutter-lg mb-12">
                    <div>
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Kategori Bisnis
                        </span>
                        <h2 class="font-headline text-headline-lg text-on-surface mt-2">
                            Empat Layanan Utama
                        </h2>
                    </div>
                    <p class="font-body text-body-md text-secondary max-w-md">
                        Solusi terintegrasi mulai dari cetak fisik hingga sistem digital.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-gutter-lg items-stretch">
                    <article
                        v-for="category in serviceCategories"
                        :key="category.id"
                        class="group raffaw-card-hover bg-surface border border-border rounded-sm p-gutter-lg flex flex-col justify-between gap-gutter-lg"
                    >
                        <div class="flex flex-col gap-gutter-md">
                            <div class="w-11 h-11 border border-border rounded-sm flex items-center justify-center bg-surface-container transition-colors duration-200 group-hover:bg-primary group-hover:text-on-primary group-hover:border-primary">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">
                                    {{ pillarIcons[category.slug] || 'layers' }}
                                </span>
                            </div>
                            <h3 class="font-title text-title-lg text-on-surface">{{ category.name }}</h3>
                            <p class="font-body text-body-sm text-secondary line-clamp-2">
                                {{ category.description || 'Layanan profesional terstruktur sesuai kebutuhan Anda.' }}
                            </p>
                        </div>
                        <Link
                            :href="`/layanan?category=${category.slug}`"
                            class="inline-flex items-center gap-gutter-xs font-label text-label-md text-on-surface border-t border-border pt-gutter-md"
                        >
                            <span>Lihat {{ category.services?.length ?? 0 }} Layanan</span>
                            <span class="material-symbols-outlined text-[16px] raffaw-icon-shift" aria-hidden="true">arrow_forward</span>
                        </Link>
                    </article>
                </div>
            </div>
        </section>

        <!-- 3. FEATURED SERVICES -->
        <section v-if="featuredServices.length > 0" class="border-b border-border bg-surface">
            <div class="max-w-7xl mx-auto px-12 py-20">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-gutter-lg mb-12">
                    <div>
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Layanan Unggulan
                        </span>
                        <h2 class="font-headline text-headline-lg text-on-surface mt-2">
                            Pilihan Layanan Populer
                        </h2>
                    </div>
                    <Link
                        href="/layanan"
                        class="group inline-flex items-center gap-gutter-xs font-label text-label-lg text-on-surface border-b border-primary pb-1"
                    >
                        <span>Semua Katalog</span>
                        <span class="material-symbols-outlined text-[18px] raffaw-icon-shift" aria-hidden="true">arrow_forward</span>
                    </Link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-lg items-stretch">
                    <article
                        v-for="service in featuredServices"
                        :key="service.id"
                        class="raffaw-card-hover bg-surface border border-border rounded-sm p-gutter-lg flex flex-col justify-between gap-gutter-md h-full"
                    >
                        <div class="flex flex-col gap-gutter-md">
                            <header class="flex items-start justify-between gap-gutter-sm">
                                <div>
                                    <p class="font-body text-body-sm text-muted">{{ service.category_name }}</p>
                                    <h3 class="font-title text-title-lg text-on-surface mt-1">{{ service.name }}</h3>
                                </div>
                                <span
                                    :class="[
                                        'inline-flex items-center px-2 py-0.5 rounded-xs border font-label text-label-sm shrink-0',
                                        pricingBadgeClass(service.pricing_mode),
                                    ]"
                                >
                                    {{ service.pricing_mode_label }}
                                </span>
                            </header>
                            <p v-if="service.short_description" class="font-body text-body-sm text-secondary line-clamp-2">
                                {{ service.short_description }}
                            </p>
                            <div class="pt-gutter-sm">
                                <p class="font-label text-label-sm text-muted uppercase">Estimasi Biaya</p>
                                <p class="font-headline text-headline-sm text-on-surface mt-0.5 tabular-nums">
                                    {{ service.price_display }}
                                </p>
                            </div>
                        </div>
                        <footer class="pt-gutter-md border-t border-border flex items-center justify-between gap-gutter-sm">
                            <Link
                                :href="`/ajukan?service=${service.slug}`"
                                class="flex-1 inline-flex items-center justify-center bg-primary text-on-primary rounded-sm px-gutter-md py-2.5 font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                            >
                                <span>Ajukan Layanan</span>
                            </Link>
                            <Link
                                :href="`/layanan/${service.slug}`"
                                class="inline-flex items-center justify-center bg-surface text-on-surface border border-border rounded-sm px-gutter-md py-2.5 font-label text-label-md hover:border-deep-black transition-colors duration-state-change"
                            >
                                <span>Detail</span>
                            </Link>
                        </footer>
                    </article>
                </div>
            </div>
        </section>

        <!-- 4. FEATURED PORTFOLIO (GRID RAPI MAKS 3 KARTU + MINI BROWSER FRAME OPSIONAL) -->
        <section v-if="displayedPortfolios.length > 0" class="border-b border-border bg-surface-container">
            <div class="max-w-7xl mx-auto px-12 py-20">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-gutter-lg mb-12">
                    <div>
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Portofolio.
                        </span>
                        <h2 class="font-headline text-headline-lg text-on-surface mt-2">
                            Karya Terpilih Lintas Kategori
                        </h2>
                    </div>
                    <Link
                        href="/portofolio"
                        class="group inline-flex items-center gap-gutter-xs font-label text-label-lg text-on-surface border-b border-primary pb-1"
                    >
                        <span>Galeri Portofolio</span>
                        <span class="material-symbols-outlined text-[18px] raffaw-icon-shift" aria-hidden="true">arrow_forward</span>
                    </Link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-lg items-stretch">
                    <article
                        v-for="item in displayedPortfolios"
                        :key="item.id"
                        class="group raffaw-card-hover raffaw-stagger-item bg-surface border border-border rounded-sm overflow-hidden flex flex-col justify-between"
                    >
                        <div>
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
                                        {{ item.live_domain || 'website-aktif' }}
                                    </span>
                                </div>
                                <span
                                    class="px-1.5 py-0.5 rounded-xs font-mono text-[10px] uppercase tracking-wider shrink-0"
                                    :class="liveStatusBadgeClass(item.live_status)"
                                >
                                    {{ item.live_status_label }}
                                </span>
                            </div>

                            <Link
                                href="/portofolio"
                                class="block raffaw-img-frame aspect-[4/3] border-b border-border bg-surface-container flex items-center justify-center"
                            >
                                <img
                                    v-if="hasValidImage(item.cover_url, `portfolio-${item.id}`)"
                                    :src="item.cover_url"
                                    :alt="item.title"
                                    :class="[
                                        'w-full h-full object-cover grayscale',
                                        isExternalLive(item) ? 'object-top' : '',
                                    ]"
                                    @error="markImageFailed(`portfolio-${item.id}`)"
                                >
                                <div v-else class="flex flex-col items-center justify-center gap-1.5 text-muted p-4 text-center">
                                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">
                                        {{ isExternalLive(item) ? 'language' : 'photo_library' }}
                                    </span>
                                    <span class="font-mono text-mono-sm uppercase">
                                        {{ item.live_domain || item.category }}
                                    </span>
                                </div>

                                <span
                                    v-if="!isExternalLive(item) && item.live_status === 'internal'"
                                    class="absolute top-3 right-3 px-2 py-0.5 rounded-xs font-mono text-[10px] uppercase tracking-wider"
                                    :class="liveStatusBadgeClass('internal')"
                                >
                                    {{ item.live_status_label || 'Sistem Internal' }}
                                </span>

                                <span
                                    v-if="hasValidImage(item.cover_url, `portfolio-${item.id}`)"
                                    class="raffaw-img-badge absolute bottom-3 right-3 inline-flex items-center gap-1 bg-pure-black text-pure-white px-2.5 py-1 rounded-xs font-mono text-label-sm uppercase tracking-wider"
                                >
                                    <span>Detail</span>
                                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">arrow_outward</span>
                                </span>
                            </Link>

                            <div class="p-gutter-lg flex flex-col gap-gutter-xs">
                                <span class="font-mono text-mono-sm text-muted">
                                    {{ item.category }}{{ item.client_segment ? ` • ${item.client_segment}` : '' }}
                                </span>
                                <Link href="/portofolio" class="hover:underline">
                                    <h3 class="font-title text-title-lg text-on-surface mt-1">{{ item.title }}</h3>
                                </Link>
                                <p v-if="item.summary" class="font-body text-body-sm text-secondary mt-2 line-clamp-2">
                                    {{ item.summary }}
                                </p>
                            </div>
                        </div>

                        <div class="px-gutter-lg py-gutter-md border-t border-border bg-surface flex items-center justify-between gap-2">
                            <Link
                                href="/portofolio"
                                class="inline-flex items-center gap-1 font-label text-label-sm text-secondary hover:text-on-surface"
                            >
                                <span>Lihat Detail</span>
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">arrow_forward</span>
                            </Link>
                            <a
                                v-if="isExternalLive(item)"
                                :href="item.safe_live_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary transition-colors duration-state-change shrink-0"
                            >
                                <span>Kunjungi Website</span>
                                <span class="material-symbols-outlined text-[14px] raffaw-icon-shift-diagonal" aria-hidden="true">open_in_new</span>
                            </a>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- 4B. LIVE WEBSITE & DEMO AKTIF (OTOMATIS TERSEMBUNYI JIKA KOSONG) -->
        <section v-if="liveWebsites.length > 0" class="border-b border-border bg-surface">
            <div class="max-w-7xl mx-auto px-12 py-20">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-gutter-lg mb-12">
                    <div>
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Live Showcase
                        </span>
                        <h2 class="font-headline text-headline-lg text-on-surface mt-2">
                            Live Website &amp; Demo Aktif
                        </h2>
                    </div>
                    <p class="font-body text-body-md text-secondary max-w-md">
                        Website klien dan prototipe aktif yang dapat langsung dikunjungi dan ditinjau.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-gutter-lg items-stretch">
                    <article
                        v-for="site in liveWebsites"
                        :key="`live-${site.id}`"
                        class="group raffaw-card-hover bg-surface-container border border-deep-black rounded-sm overflow-hidden flex flex-col justify-between"
                    >
                        <div>
                            <!-- Mini Browser Frame Header -->
                            <div class="px-3.5 py-2.5 border-b border-border bg-surface flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="flex items-center gap-1 shrink-0" aria-hidden="true">
                                        <span class="w-2 h-2 rounded-full bg-pure-black" />
                                        <span class="w-2 h-2 rounded-full bg-pure-black/40" />
                                        <span class="w-2 h-2 rounded-full border border-outline" />
                                    </span>
                                    <span class="font-mono text-mono-sm text-on-surface truncate ml-1.5">
                                        {{ site.live_domain || site.slug }}
                                    </span>
                                </div>
                                <span
                                    class="px-2 py-0.5 rounded-xs font-mono text-[10px] uppercase tracking-wider shrink-0"
                                    :class="liveStatusBadgeClass(site.live_status)"
                                >
                                    {{ site.live_status_label }}
                                </span>
                            </div>

                            <!-- Website Preview Frame -->
                            <a
                                :href="site.safe_live_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="block raffaw-img-frame aspect-[16/10] border-b border-border bg-surface flex items-center justify-center"
                            >
                                <img
                                    v-if="hasValidImage(site.cover_url, `live-${site.id}`)"
                                    :src="site.cover_url"
                                    :alt="`Pratinjau website ${site.title}`"
                                    class="w-full h-full object-cover object-top grayscale"
                                    @error="markImageFailed(`live-${site.id}`)"
                                >
                                <div v-else class="flex flex-col items-center justify-center gap-1.5 text-muted p-6 text-center">
                                    <span class="material-symbols-outlined text-[28px]" aria-hidden="true">language</span>
                                    <span class="font-mono text-mono-sm uppercase">{{ site.live_domain || site.category }}</span>
                                </div>
                            </a>

                            <div class="p-gutter-lg flex flex-col gap-gutter-xs">
                                <span class="font-mono text-mono-sm text-muted">
                                    {{ site.category }}<template v-if="site.project_year"> • {{ site.project_year }}</template>
                                </span>
                                <h3 class="font-title text-title-lg text-on-surface mt-0.5">{{ site.title }}</h3>
                                <p v-if="site.summary" class="font-body text-body-sm text-secondary mt-1 line-clamp-2">
                                    {{ site.summary }}
                                </p>
                            </div>
                        </div>

                        <div class="px-gutter-lg py-gutter-md border-t border-border bg-surface flex items-center justify-between gap-3">
                            <span class="font-mono text-label-sm text-muted truncate">
                                {{ site.client_segment || site.live_domain }}
                            </span>
                            <a
                                :href="site.safe_live_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-3 py-2 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary transition-colors duration-state-change shrink-0"
                            >
                                <span>Kunjungi Website</span>
                                <span class="material-symbols-outlined text-[14px] raffaw-icon-shift-diagonal" aria-hidden="true">open_in_new</span>
                            </a>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- 5. TIKTOK VIDEO SHOWCASE -->
        <TikTokShowcase />

        <!-- 6. FEATURED DIGITAL PRODUCTS (ENHANCED IMAGE HOVER) -->
        <section v-if="featuredDigitalProducts.length > 0" class="border-b border-border bg-surface">
            <div class="max-w-7xl mx-auto px-12 py-20">
                <div class="grid grid-cols-12 gap-gutter-xl items-center">
                    <div class="col-span-12 lg:col-span-4 flex flex-col gap-gutter-md">
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Produk Digital
                        </span>
                        <h2 class="font-headline text-headline-lg text-on-surface">
                            Product Siap Pakai
                        </h2>
                        <p class="font-body text-body-md text-secondary">
                            Templat dan perangkat lunak siap guna yang tersedia langsung melalui mitra marketplace resmi kami.
                        </p>
                        <div class="pt-gutter-sm">
                            <Link
                                href="/produk-digital"
                                class="group inline-flex items-center gap-gutter-xs font-label text-label-lg text-on-surface border-b border-primary pb-1"
                            >
                                <span>E-Commerce</span>
                                <span class="material-symbols-outlined text-[18px] raffaw-icon-shift" aria-hidden="true">arrow_forward</span>
                            </Link>
                        </div>
                    </div>

                    <div class="col-span-12 lg:col-span-8 grid grid-cols-1 md:grid-cols-2 gap-gutter-lg">
                        <article
                            v-for="product in featuredDigitalProducts"
                            :key="product.id"
                            class="group raffaw-card-hover bg-surface-container border border-border rounded-sm overflow-hidden flex flex-col justify-between"
                        >
                            <div>
                                <div class="raffaw-img-frame aspect-[4/3] border-b border-border bg-surface flex items-center justify-center">
                                    <img
                                        v-if="hasValidImage(product.cover_url, `product-${product.id}`)"
                                        :src="product.cover_url"
                                        :alt="product.name"
                                        class="w-full h-full object-cover grayscale"
                                        @error="markImageFailed(`product-${product.id}`)"
                                    >
                                    <span v-else class="font-mono text-mono-sm text-muted uppercase">
                                        {{ product.code }}
                                    </span>
                                    <span
                                        v-if="hasValidImage(product.cover_url, `product-${product.id}`)"
                                        class="raffaw-img-badge absolute bottom-3 right-3 inline-flex items-center gap-1 bg-pure-black text-pure-white px-2.5 py-1 rounded-xs font-mono text-label-sm uppercase tracking-wider"
                                    >
                                        <span>{{ product.code }}</span>
                                    </span>
                                </div>
                                <div class="p-gutter-lg">
                                    <span class="font-mono text-mono-sm text-muted">{{ product.category }}</span>
                                    <h3 class="font-title text-title-lg text-on-surface mt-1">{{ product.name }}</h3>
                                    <p v-if="product.description" class="font-body text-body-sm text-secondary mt-2 line-clamp-2">
                                        {{ product.description }}
                                    </p>
                                    <p class="font-headline text-title-lg text-on-surface tabular-nums mt-4">
                                        {{ product.formatted_price }}
                                    </p>
                                </div>
                            </div>
                            <div class="px-gutter-lg py-gutter-md border-t border-border bg-surface flex items-center justify-between">
                                <span class="font-label text-label-sm text-muted">
                                    {{ product.format_label || 'Akses Digital' }}
                                </span>
                                <a
                                    v-if="product.external_url || siteSettings.digital_products_store_url"
                                    :href="product.external_url || siteSettings.digital_products_store_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 font-label text-label-md text-on-surface hover:underline"
                                >
                                    <span>Beli di Marketplace</span>
                                    <span class="material-symbols-outlined text-[16px] raffaw-icon-shift-diagonal" aria-hidden="true">open_in_new</span>
                                </a>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <!-- 7. WHY CHOOSE & HOW IT WORKS -->
        <section class="border-b border-border bg-surface-container">
            <div class="max-w-7xl mx-auto px-12 py-20 grid grid-cols-1 lg:grid-cols-2 gap-16">
                <div>
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">Keunggulan Kami</span>
                    <h2 class="font-headline text-headline-md text-on-surface mt-2 mb-8">
                        Mengapa Raffaw Studio
                    </h2>
                    <div class="divide-y divide-border border-t border-b border-border bg-surface">
                        <div
                            v-for="advantage in advantages"
                            :key="advantage.title"
                            class="p-gutter-lg flex items-start gap-gutter-md transition-colors duration-200 hover:bg-surface-container/60"
                        >
                            <span class="material-symbols-outlined text-[22px] text-on-surface mt-0.5" aria-hidden="true">
                                {{ advantage.icon }}
                            </span>
                            <div>
                                <h3 class="font-title text-title-md text-on-surface">{{ advantage.title }}</h3>
                                <p class="font-body text-body-sm text-secondary mt-1">{{ advantage.description }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">Proses Kerja</span>
                    <h2 class="font-headline text-headline-md text-on-surface mt-2 mb-8">
                        Cara Kerja Layanan
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
                        <div
                            v-for="item in workflowSteps"
                            :key="item.step"
                            class="raffaw-card-hover raffaw-stagger-item bg-surface border border-border rounded-sm p-gutter-lg flex flex-col gap-gutter-sm"
                        >
                            <span class="font-mono text-mono-sm text-muted">{{ item.step }}</span>
                            <h3 class="font-title text-title-md text-on-surface">{{ item.title }}</h3>
                            <p class="font-body text-body-sm text-secondary">{{ item.description }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 8. CALL TO ACTION SECTION -->
        <section class="bg-surface-inverse text-on-surface-inverse">
            <div class="max-w-7xl mx-auto px-12 py-20 flex flex-col lg:flex-row lg:items-center justify-between gap-gutter-xl">
                <div class="max-w-2xl flex flex-col gap-gutter-md">
                    <span class="font-mono text-mono-sm text-light-gray uppercase tracking-widest">
                        Konsultasi
                    </span>
                    <h2 class="font-display text-display-md text-on-surface-inverse text-balance">
                        Siap Mewujudkan Kebutuhan Kreatif &amp; Digital Anda?
                    </h2>
                    <p class="font-body text-body-lg text-light-gray">
                        Ajukan kebutuhan cetak, desain, atau sistem web Anda hari ini.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-gutter-md">
                    <Link
                        href="/ajukan"
                        class="group inline-flex items-center justify-center gap-gutter-sm bg-pure-white text-pure-black border border-pure-white rounded-sm px-gutter-xl py-4 font-label text-label-lg hover:bg-off-white transition-all duration-150 active:scale-[0.99]"
                    >
                        <span>Ajukan Layanan Sekarang</span>
                        <span class="material-symbols-outlined text-[18px] raffaw-icon-shift" aria-hidden="true">arrow_forward</span>
                    </Link>
                    <Link
                        href="/kontak"
                        class="inline-flex items-center justify-center gap-gutter-sm bg-transparent text-pure-white border border-light-gray rounded-sm px-gutter-xl py-4 font-label text-label-lg hover:bg-dark-gray transition-colors duration-state-change"
                    >
                        <span>Hubungi Kami</span>
                    </Link>
                </div>
            </div>
        </section>
    </PublicDesktopLayout>
</template>