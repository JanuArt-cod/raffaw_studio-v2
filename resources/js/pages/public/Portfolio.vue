<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import PublicDesktopLayout from '../../layouts/public/PublicDesktopLayout.vue';
import PublicMobileLayout from '../../layouts/public/PublicMobileLayout.vue';

const props = defineProps({
    portfolios: {
        type: Array,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    selectedCategory: {
        type: String,
        default: 'Semua',
    },
});

const { isMobileLayout } = useViewportLayout(1024);

const activeCategory = ref(props.selectedCategory || 'Semua');
const searchQuery = ref('');
const onlyLiveDemo = ref(false);
const inspectedPortfolio = ref(null);
const failedImages = ref({});
const enabledLiveFrames = ref({});

const categoryTabs = computed(() => ['Semua', ...props.categories]);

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

const liveDemoCount = computed(
    () => props.portfolios.filter((item) => isExternalLive(item)).length
);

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

    return 'border border-border text-muted';
};

const filteredPortfolios = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.portfolios.filter((item) => {
        const matchCategory =
            activeCategory.value === 'Semua' || item.category === activeCategory.value;

        if (!matchCategory) {
            return false;
        }

        if (onlyLiveDemo.value && !isExternalLive(item)) {
            return false;
        }

        if (!query) {
            return true;
        }

        return (
            item.title.toLowerCase().includes(query) ||
            item.category.toLowerCase().includes(query) ||
            (item.client_type || '').toLowerCase().includes(query) ||
            (item.description || '').toLowerCase().includes(query) ||
            getLiveDomain(item).toLowerCase().includes(query) ||
            getLiveStatusLabel(item).toLowerCase().includes(query)
        );
    });
});

const resetFilters = () => {
    activeCategory.value = 'Semua';
    searchQuery.value = '';
    onlyLiveDemo.value = false;
};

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
    <Head title="Portofolio Karya — Raffaw Studio" />

    <component :is="isMobileLayout ? PublicMobileLayout : PublicDesktopLayout">
        <!-- ================================================================ -->
        <!-- PUBLIC MOBILE VIEW                                               -->
        <!-- ================================================================ -->
        <div v-if="isMobileLayout" class="flex flex-col">
            <section class="px-5 pt-6 pb-5 border-b border-border bg-surface flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Galeri
                    </span>
                    <h1 class="font-display text-display-md-mobile text-on-surface">
                        Portofolio.
                    </h1>
                    <p class="font-body text-body-sm text-secondary">
                        Karya terpublikasi lintas kategori percetakan, desain grafis, dan sistem web.
                    </p>
                </div>

                <div class="relative">
                    <span
                        class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                        aria-hidden="true"
                    >
                        search
                    </span>
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Cari proyek, domain, atau kategori..."
                        aria-label="Cari proyek portofolio"
                        class="w-full min-h-[44px] bg-surface-container text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-2 font-body text-body-md focus:bg-surface focus:border-primary focus:outline-none"
                    >
                </div>

                <div
                    role="tablist"
                    aria-label="Filter Kategori Portofolio"
                    class="flex items-center gap-2 overflow-x-auto pb-1"
                >
                    <button
                        v-for="cat in categoryTabs"
                        :key="cat"
                        type="button"
                        role="tab"
                        :aria-selected="activeCategory === cat"
                        class="min-h-[36px] px-3.5 rounded-sm font-label text-label-sm whitespace-nowrap transition-colors duration-state-change"
                        :class="
                            activeCategory === cat
                                ? 'bg-primary text-on-primary'
                                : 'bg-surface border border-border text-on-surface'
                        "
                        @click="activeCategory = cat"
                    >
                        {{ cat === 'Semua' ? `Semua (${portfolios.length})` : cat }}
                    </button>

                    <button
                        v-if="liveDemoCount > 0"
                        type="button"
                        :aria-pressed="onlyLiveDemo"
                        class="min-h-[36px] px-3.5 rounded-sm font-mono text-label-sm whitespace-nowrap inline-flex items-center gap-1.5 transition-colors duration-state-change shrink-0"
                        :class="
                            onlyLiveDemo
                                ? 'bg-pure-black text-pure-white border border-pure-black'
                                : 'bg-surface border border-deep-black text-on-surface'
                        "
                        @click="onlyLiveDemo = !onlyLiveDemo"
                    >
                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">language</span>
                        <span>Live &amp; Demo ({{ liveDemoCount }})</span>
                    </button>
                </div>
            </section>

            <section class="px-5 py-7 border-b border-border bg-surface-container flex flex-col gap-4">
                <div
                    v-if="filteredPortfolios.length === 0"
                    class="bg-surface border border-dashed border-border rounded-sm p-8 text-center flex flex-col items-center gap-3"
                >
                    <span class="font-title text-title-md text-on-surface">Karya tidak ditemukan</span>
                    <p class="font-body text-body-sm text-muted">
                        Belum ada karya portofolio yang sesuai dengan filter pencarian saat ini.
                    </p>
                    <button
                        v-if="activeCategory !== 'Semua' || searchQuery || onlyLiveDemo"
                        type="button"
                        class="min-h-[40px] px-4 border border-deep-black rounded-sm bg-surface font-label text-label-sm text-on-surface"
                        @click="resetFilters"
                    >
                        Tampilkan Semua Karya
                    </button>
                </div>

                <article
                    v-for="item in filteredPortfolios"
                    :key="item.id"
                    class="group raffaw-card-hover bg-surface rounded-sm overflow-hidden flex flex-col"
                    :class="item.is_featured || isExternalLive(item) ? 'border border-deep-black' : 'border border-border'"
                >
                    <!-- Mini Browser Frame Header -->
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
                                class="px-1.5 py-0.5 rounded-xs border border-border bg-surface-container font-mono text-[10px] text-secondary hover:border-deep-black hover:text-on-surface"
                                :title="showLiveIframe(item, `m-${item.id}`) ? 'Tampilkan gambar sampul' : 'Tampilkan live website'"
                                @click.stop="togglePreviewMode(`m-${item.id}`)"
                            >
                                {{ showLiveIframe(item, `m-${item.id}`) ? 'Sampul' : 'Live' }}
                            </button>
                            <span
                                class="px-2 py-0.5 rounded-xs font-mono text-[10px] uppercase tracking-wider shrink-0"
                                :class="liveStatusBadgeClass(item.live_status)"
                            >
                                {{ getLiveStatusLabel(item) }}
                            </span>
                        </div>
                    </div>

                    <div class="relative raffaw-img-frame aspect-[4/3] border-b border-border bg-surface-container overflow-hidden flex items-center justify-center">
                        <img
                            v-if="hasValidImage(item.cover_url, `m-${item.id}`)"
                            :src="item.cover_url"
                            :alt="item.title"
                            :class="[
                                'absolute inset-0 z-0 w-full h-full object-cover grayscale',
                                isExternalLive(item) ? 'object-top' : '',
                            ]"
                            @error="markImageFailed(`m-${item.id}`)"
                        >
                        <div
                            v-else
                            class="z-0 w-full h-full flex flex-col items-center justify-center gap-1.5 text-muted p-4 text-center"
                        >
                            <span class="material-symbols-outlined text-[28px]" aria-hidden="true">
                                {{ isExternalLive(item) ? 'language' : 'photo_library' }}
                            </span>
                            <span class="font-mono text-label-sm uppercase">
                                {{ getLiveDomain(item) || item.category }}
                            </span>
                        </div>

                        <iframe
                            v-if="showLiveIframe(item, `m-${item.id}`)"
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
                            class="absolute inset-0 z-10 cursor-pointer bg-transparent focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary"
                            @click="inspectedPortfolio = item"
                        />
                    </div>

                    <div class="p-4 flex flex-col gap-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-mono-sm text-muted">
                                {{ item.category }}
                                <template v-if="item.project_year"> • {{ item.project_year }}</template>
                            </span>
                            <span
                                class="px-2 py-0.5 rounded-xs font-label text-label-sm shrink-0"
                                :class="
                                    item.live_status === 'internal'
                                        ? liveStatusBadgeClass('internal')
                                        : item.is_featured
                                            ? 'border border-deep-black text-on-surface'
                                            : 'border border-border text-muted'
                                "
                            >
                                {{
                                    item.live_status === 'internal'
                                        ? getLiveStatusLabel(item) || 'Sistem Internal'
                                        : item.is_featured
                                            ? 'Pilihan'
                                            : 'Karya Studio'
                                }}
                            </span>
                        </div>

                        <button
                            type="button"
                            class="text-left hover:underline"
                            @click="inspectedPortfolio = item"
                        >
                            <h2 class="font-headline text-title-lg text-on-surface">
                                {{ item.title }}
                            </h2>
                        </button>

                        <p v-if="item.description" class="font-body text-body-sm text-secondary line-clamp-3">
                            {{ item.description }}
                        </p>

                        <div class="pt-3 mt-1 border-t border-border flex flex-wrap items-center justify-between gap-2">
                            <span class="font-label text-label-sm text-muted">
                                {{ item.client_type ? `Segmen: ${item.client_type}` : item.category }}
                            </span>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 min-h-[40px] px-3 rounded-sm font-label text-label-sm"
                                    :class="
                                        isExternalLive(item)
                                            ? 'border border-border bg-surface text-on-surface'
                                            : 'bg-primary text-on-primary'
                                    "
                                    @click="inspectedPortfolio = item"
                                >
                                    <span>Ringkasan</span>
                                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">
                                        arrow_outward
                                    </span>
                                </button>
                                <a
                                    v-if="isExternalLive(item)"
                                    :href="getSafeLiveUrl(item)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 min-h-[40px] px-3 bg-primary text-on-primary rounded-sm font-label text-label-sm"
                                >
                                    <span>Kunjungi Website</span>
                                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">
                                        open_in_new
                                    </span>
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            </section>

            <section class="px-5 py-8 bg-surface-inverse text-on-surface-inverse flex flex-col gap-3">
                <h2 class="font-headline text-headline-lg-mobile text-pure-white">
                    Ingin Hasil Serupa untuk Proyek Anda?
                </h2>
                <p class="font-body text-body-sm text-light-gray">
                    Ajukan kebutuhan cetak, desain grafis, atau sistem web Anda bersama Raffaw Studio.
                </p>
                <Link
                    href="/ajukan"
                    class="w-full min-h-[48px] inline-flex items-center justify-center gap-2 bg-pure-white text-pure-black rounded-sm px-5 py-3 font-label text-label-lg mt-1"
                >
                    <span>Ajukan Layanan</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </Link>
            </section>
        </div>

        <!-- ================================================================ -->
        <!-- PUBLIC DESKTOP VIEW                                              -->
        <!-- ================================================================ -->
        <div v-else class="flex flex-col">
            <section class="border-b border-border bg-surface">
                <div class="max-w-7xl mx-auto px-8 py-14 flex flex-col gap-8">
                    <div class="grid grid-cols-12 gap-8 items-end">
                        <div class="col-span-8 flex flex-col gap-3">
                            <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                                Galeri.
                            </span>
                            <h1 class="font-display text-display-lg text-on-surface text-balance">
                                Portofolio.
                            </h1>
                            <p class="font-body text-body-md text-secondary max-w-2xl">
                                Kurasi proyek terpilih pada bidang pengembangan sistem web, perancangan identitas visual, dan produksi cetak untuk bisnis serta institusi.
                            </p>
                        </div>

                        <div class="col-span-4 flex flex-col gap-2">
                            <label for="desktop-portfolio-search" class="font-label text-label-sm text-muted uppercase">
                                Cari
                            </label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                                    aria-hidden="true"
                                >
                                    search
                                </span>
                                <input
                                    id="desktop-portfolio-search"
                                    v-model="searchQuery"
                                    type="search"
                                    placeholder="Judul karya, domain, segmen klien..."
                                    class="w-full bg-surface-container border border-border rounded-sm pl-9 pr-3 py-2.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4 pt-2 border-t border-border">
                        <div
                            role="tablist"
                            aria-label="Filter Kategori Portofolio Desktop"
                            class="flex flex-wrap items-center gap-2"
                        >
                            <button
                                v-for="cat in categoryTabs"
                                :key="cat"
                                type="button"
                                role="tab"
                                :aria-selected="activeCategory === cat"
                                class="px-4 py-2 rounded-sm font-label text-label-md transition-colors duration-state-change"
                                :class="
                                    activeCategory === cat
                                        ? 'bg-primary text-on-primary'
                                        : 'border border-border bg-surface text-on-surface hover:bg-surface-container'
                                "
                                @click="activeCategory = cat"
                            >
                                {{ cat === 'Semua' ? `Semua Karya (${portfolios.length})` : cat }}
                            </button>
                        </div>

                        <button
                            v-if="liveDemoCount > 0"
                            type="button"
                            :aria-pressed="onlyLiveDemo"
                            class="px-4 py-2 rounded-sm font-mono text-label-sm inline-flex items-center gap-1.5 transition-colors duration-state-change shrink-0"
                            :class="
                                onlyLiveDemo
                                    ? 'bg-pure-black text-pure-white border border-pure-black'
                                    : 'border border-deep-black bg-surface text-on-surface hover:bg-surface-container'
                            "
                            @click="onlyLiveDemo = !onlyLiveDemo"
                        >
                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">language</span>
                            <span>Hanya Live &amp; Demo ({{ liveDemoCount }})</span>
                        </button>
                    </div>
                </div>
            </section>

            <section class="bg-surface-container border-b border-border">
                <div class="max-w-7xl mx-auto px-8 py-12">
                    <div
                        v-if="filteredPortfolios.length === 0"
                        class="border border-dashed border-border bg-surface rounded-sm p-12 text-center flex flex-col items-center gap-3"
                    >
                        <span class="font-title text-title-lg text-on-surface">
                            Tidak ada karya portofolio yang cocok
                        </span>
                        <p class="font-body text-body-sm text-muted">
                            Silakan pilih kategori lain atau bersihkan kata kunci pencarian.
                        </p>
                        <button
                            v-if="activeCategory !== 'Semua' || searchQuery || onlyLiveDemo"
                            type="button"
                            class="mt-1 px-4 py-2 border border-deep-black rounded-sm bg-surface font-label text-label-sm text-on-surface hover:bg-surface-container"
                            @click="resetFilters"
                        >
                            Tampilkan Semua Karya
                        </button>
                    </div>

                    <div v-else class="grid grid-cols-3 gap-6 items-stretch">
                        <article
                            v-for="item in filteredPortfolios"
                            :key="item.id"
                            class="group raffaw-card-hover bg-surface rounded-sm overflow-hidden flex flex-col justify-between"
                            :class="item.is_featured || isExternalLive(item) ? 'border border-deep-black' : 'border border-border'"
                        >
                            <div>
                                <!-- Mini Browser Header bila berstatus Live / Live Demo -->
                                <div
                                    v-if="isExternalLive(item)"
                                    class="px-3.5 py-2 border-b border-border bg-surface flex items-center justify-between gap-2"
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
                                            class="px-1.5 py-0.5 rounded-xs border border-border bg-surface-container font-mono text-[10px] text-secondary hover:border-deep-black hover:text-on-surface"
                                            :title="showLiveIframe(item, `d-${item.id}`) ? 'Tampilkan gambar sampul' : 'Tampilkan live website'"
                                            @click.stop="togglePreviewMode(`d-${item.id}`)"
                                        >
                                            {{ showLiveIframe(item, `d-${item.id}`) ? 'Sampul' : 'Live' }}
                                        </button>
                                        <span
                                            class="px-2 py-0.5 rounded-xs font-mono text-[10px] uppercase tracking-wider shrink-0"
                                            :class="liveStatusBadgeClass(item.live_status)"
                                        >
                                            {{ getLiveStatusLabel(item) }}
                                        </span>
                                    </div>
                                </div>

                                <div class="relative raffaw-img-frame aspect-[4/3] border-b border-border bg-surface-container overflow-hidden flex items-center justify-center">
                                    <img
                                        v-if="hasValidImage(item.cover_url, `d-${item.id}`)"
                                        :src="item.cover_url"
                                        :alt="item.title"
                                        :class="[
                                            'absolute inset-0 z-0 w-full h-full object-cover grayscale',
                                            isExternalLive(item) ? 'object-top' : '',
                                        ]"
                                        @error="markImageFailed(`d-${item.id}`)"
                                    >
                                    <div
                                        v-else
                                        class="z-0 w-full h-full flex flex-col items-center justify-center gap-2 text-muted p-6 text-center"
                                    >
                                        <span class="material-symbols-outlined text-[32px]" aria-hidden="true">
                                            {{ isExternalLive(item) ? 'language' : 'photo_library' }}
                                        </span>
                                        <span class="font-mono text-label-sm uppercase">
                                            {{ getLiveDomain(item) || item.category }}
                                        </span>
                                    </div>

                                    <iframe
                                        v-if="showLiveIframe(item, `d-${item.id}`)"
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
                                        class="absolute inset-0 z-10 cursor-pointer bg-transparent focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary"
                                        @click="inspectedPortfolio = item"
                                    >
                                        <span
                                            class="raffaw-img-badge absolute bottom-3 right-3 inline-flex items-center gap-1 bg-pure-black text-pure-white px-2.5 py-1 rounded-xs font-mono text-label-sm uppercase tracking-wider"
                                        >
                                            <span>Pratinjau</span>
                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">arrow_outward</span>
                                        </span>
                                    </button>

                                    <span
                                        v-if="!isExternalLive(item) && item.live_status === 'internal'"
                                        class="absolute top-3 right-3 z-20 px-2 py-0.5 rounded-xs font-mono text-[10px] uppercase tracking-wider pointer-events-none"
                                        :class="liveStatusBadgeClass('internal')"
                                    >
                                        {{ getLiveStatusLabel(item) || 'Sistem Internal' }}
                                    </span>
                                </div>

                                <div class="p-6 flex flex-col gap-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono text-mono-sm text-muted">
                                            {{ item.category }}
                                            <template v-if="item.project_year"> • {{ item.project_year }}</template>
                                        </span>
                                        <span
                                            class="px-2.5 py-0.5 rounded-xs font-label text-label-sm shrink-0"
                                            :class="
                                                item.is_featured
                                                    ? 'bg-surface-inverse text-on-surface-inverse'
                                                    : 'border border-border text-muted'
                                            "
                                        >
                                            {{ item.is_featured ? 'Pilihan' : 'Karya Studio' }}
                                        </span>
                                    </div>

                                    <button
                                        type="button"
                                        class="text-left hover:underline"
                                        @click="inspectedPortfolio = item"
                                    >
                                        <h2 class="font-title text-title-lg text-on-surface">
                                            {{ item.title }}
                                        </h2>
                                    </button>

                                    <p v-if="item.description" class="font-body text-body-sm text-secondary line-clamp-3">
                                        {{ item.description }}
                                    </p>
                                </div>
                            </div>

                            <div class="px-6 py-4 border-t border-border bg-surface flex items-center justify-between gap-3">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 font-label text-label-md text-on-surface hover:underline"
                                    @click="inspectedPortfolio = item"
                                >
                                    <span>{{ isExternalLive(item) ? 'Detail' : 'Lihat' }}</span>
                                    <span class="material-symbols-outlined text-[16px] raffaw-icon-shift-diagonal" aria-hidden="true">
                                        arrow_outward
                                    </span>
                                </button>

                                <a
                                    v-if="isExternalLive(item)"
                                    :href="getSafeLiveUrl(item)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary transition-colors duration-state-change shrink-0"
                                >
                                    <span>Kunjungi Website</span>
                                    <span class="material-symbols-outlined text-[14px] raffaw-icon-shift-diagonal" aria-hidden="true">
                                        open_in_new
                                    </span>
                                </a>
                                <span v-else class="font-label text-label-sm text-muted truncate">
                                    {{ item.client_type ? `Segmen: ${item.client_type}` : item.category }}
                                </span>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="bg-surface-inverse text-on-surface-inverse">
                <div class="max-w-7xl mx-auto px-8 py-14 flex items-center justify-between gap-8">
                    <div class="flex flex-col gap-2 max-w-2xl">
                        <span class="font-mono text-mono-sm text-light-gray uppercase tracking-widest">
                            Mulai Proyek Anda
                        </span>
                        <h2 class="font-headline text-headline-lg text-pure-white">
                            Ingin Hasil Serupa untuk Proyek Anda?
                        </h2>
                        <p class="font-body text-body-md text-light-gray">
                            Ajukan kebutuhan percetakan, desain grafis, atau pengembangan sistem web bersama tim Raffaw Studio.
                        </p>
                    </div>

                    <Link
                        href="/ajukan"
                        class="group inline-flex items-center gap-2 bg-pure-white text-pure-black rounded-sm px-6 py-3.5 font-label text-label-lg hover:bg-light-gray transition-colors duration-state-change shrink-0"
                    >
                        <span>Ajukan Layanan</span>
                        <span class="material-symbols-outlined text-[18px] raffaw-icon-shift" aria-hidden="true">arrow_forward</span>
                    </Link>
                </div>
            </section>
        </div>

        <!-- Case Study Detail Modal (Gambar Sampul Utuh + Deskripsi + Tombol Tertarik) -->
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
                    <div class="shrink-0 sticky top-0 z-10 px-6 py-4 border-b border-border bg-surface-container flex items-center justify-between gap-4">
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
                            class="font-label text-label-sm text-on-surface hover:underline shrink-0"
                            @click="inspectedPortfolio = null"
                        >
                            Tutup
                        </button>
                    </div>

                    <!-- Mini Browser Header di dalam modal untuk Live / Demo -->
                    <div
                        v-if="isExternalLive(inspectedPortfolio)"
                        class="shrink-0 px-4 py-2 border-b border-border bg-surface flex items-center justify-between gap-2"
                    >
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="flex items-center gap-1 shrink-0" aria-hidden="true">
                                <span class="w-1.5 h-1.5 rounded-full bg-pure-black" />
                                <span class="w-1.5 h-1.5 rounded-full bg-pure-black/45" />
                                <span class="w-1.5 h-1.5 rounded-full border border-outline" />
                            </span>
                            <span class="font-mono text-mono-sm text-secondary truncate ml-1">
                                {{ getLiveDomain(inspectedPortfolio) }}
                            </span>
                        </div>
                    </div>

                    <!-- Gambar Sampul Utuh -->
                    <div
                        v-if="hasValidImage(inspectedPortfolio.cover_url, `modal-${inspectedPortfolio.id}`)"
                        class="shrink-0 w-full aspect-[16/9] border-b border-border bg-surface-container flex items-center justify-center overflow-hidden p-2"
                    >
                        <img
                            :src="inspectedPortfolio.cover_url"
                            :alt="`Sampul ${inspectedPortfolio.title}`"
                            class="w-full h-full object-contain"
                            @error="markImageFailed(`modal-${inspectedPortfolio.id}`)"
                        >
                    </div>

                    <div class="shrink-0 p-6 flex flex-col gap-4">
                        <div class="flex flex-col gap-1">
                            <span v-if="inspectedPortfolio.client_type" class="font-label text-label-sm text-muted uppercase">
                                Segmen Klien: {{ inspectedPortfolio.client_type }}
                            </span>
                            <h3 class="font-headline text-headline-sm text-on-surface">
                                {{ inspectedPortfolio.title }}
                            </h3>
                        </div>

                        <p class="font-body text-body-md text-secondary whitespace-pre-line">
                            {{ inspectedPortfolio.description || 'Studi kasus pengerjaan proyek terpadu oleh Raffaw Studio.' }}
                        </p>

                        <div
                            v-if="inspectedPortfolio.live_status === 'internal'"
                            class="border border-dashed border-outline bg-surface-container rounded-sm px-4 py-3 flex items-start gap-2.5"
                        >
                            <span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5" aria-hidden="true">lock</span>
                            <p class="font-body text-body-sm text-secondary">
                                Sistem internal atau privat klien. Tautan akses langsung tidak dipublikasikan demi menjaga keamanan data.
                            </p>
                        </div>

                        <div class="pt-4 border-t border-border flex flex-wrap items-center justify-end gap-3">
                            <button
                                type="button"
                                class="px-4 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-container"
                                @click="inspectedPortfolio = null"
                            >
                                Tutup
                            </button>
                            <a
                                v-if="isExternalLive(inspectedPortfolio)"
                                :href="getSafeLiveUrl(inspectedPortfolio)"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-4 py-2 border border-deep-black bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-container"
                            >
                                <span>Kunjungi Website</span>
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                            </a>
                            <Link
                                href="/ajukan"
                                class="group inline-flex items-center gap-1.5 px-5 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary"
                            >
                                <span>Tertarik</span>
                                <span class="material-symbols-outlined text-[16px] raffaw-icon-shift" aria-hidden="true">arrow_forward</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </component>
</template>