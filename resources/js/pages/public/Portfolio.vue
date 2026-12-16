<script setup>
import { computed, ref } from 'vue';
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
const inspectedPortfolio = ref(null);

const categoryTabs = computed(() => ['Semua', ...props.categories]);

const filteredPortfolios = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.portfolios.filter((item) => {
        const matchCategory =
            activeCategory.value === 'Semua' || item.category === activeCategory.value;

        if (!matchCategory) {
            return false;
        }

        if (!query) {
            return true;
        }

        return (
            item.title.toLowerCase().includes(query) ||
            item.category.toLowerCase().includes(query) ||
            (item.client_type || '').toLowerCase().includes(query) ||
            (item.description || '').toLowerCase().includes(query)
        );
    });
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
                        placeholder="Cari proyek atau kategori..."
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
                </div>
            </section>

            <section class="px-5 py-7 border-b border-border bg-surface-container flex flex-col gap-4">
                <div
                    v-if="filteredPortfolios.length === 0"
                    class="bg-surface border border-dashed border-border rounded-sm p-8 text-center flex flex-col items-center gap-2"
                >
                    <span class="font-title text-title-md text-on-surface">Karya tidak ditemukan</span>
                    <p class="font-body text-body-sm text-muted">
                        Belum ada karya portofolio yang sesuai dengan filter pencarian saat ini.
                    </p>
                </div>

                <article
                    v-for="item in filteredPortfolios"
                    :key="item.id"
                    class="group raffaw-card-hover bg-surface rounded-sm overflow-hidden flex flex-col"
                    :class="item.is_featured ? 'border border-deep-black' : 'border border-border'"
                >
                    <div
                        class="raffaw-img-frame aspect-[4/3] border-b border-border bg-surface-container flex items-center justify-center cursor-pointer"
                        @click="inspectedPortfolio = item"
                    >
                        <img
                            v-if="item.cover_url"
                            :src="item.cover_url"
                            :alt="item.title"
                            class="w-full h-full object-cover grayscale"
                        >
                        <div
                            v-else
                            class="w-full h-full flex flex-col items-center justify-center gap-1.5 text-muted p-4 text-center"
                        >
                            <span class="material-symbols-outlined text-[28px]" aria-hidden="true">
                                photo_library
                            </span>
                            <span class="font-mono text-label-sm uppercase">{{ item.category }}</span>
                        </div>
                    </div>

                    <div class="p-4 flex flex-col gap-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-mono-sm text-muted">
                                {{ item.category }}
                                <template v-if="item.project_year"> • {{ item.project_year }}</template>
                            </span>
                            <span
                                class="px-2 py-0.5 rounded-xs font-label text-label-sm"
                                :class="
                                    item.is_featured
                                        ? 'border border-deep-black text-on-surface'
                                        : 'border border-border text-muted'
                                "
                            >
                                {{ item.is_featured ? 'Pilihan' : 'Karya Studio' }}
                            </span>
                        </div>

                        <h2 class="font-headline text-title-lg text-on-surface">
                            {{ item.title }}
                        </h2>

                        <p v-if="item.description" class="font-body text-body-sm text-secondary">
                            {{ item.description }}
                        </p>

                        <div class="pt-3 mt-1 border-t border-border flex items-center justify-between gap-2">
                            <span class="font-label text-label-sm text-muted">
                                {{ item.client_type ? `Segmen: ${item.client_type}` : item.category }}
                            </span>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 min-h-[40px] px-3 bg-primary text-on-primary rounded-sm font-label text-label-sm"
                                @click="inspectedPortfolio = item"
                            >
                                <span>Ringkasan</span>
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">
                                    arrow_outward
                                </span>
                            </button>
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
                                    placeholder="Judul karya, segmen klien, kategori..."
                                    class="w-full bg-surface-container border border-border rounded-sm pl-9 pr-3 py-2.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                            </div>
                        </div>
                    </div>

                    <div
                        role="tablist"
                        aria-label="Filter Kategori Portofolio Desktop"
                        class="flex flex-wrap items-center gap-2 pt-2 border-t border-border"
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
                </div>
            </section>

            <section class="bg-surface-container border-b border-border">
                <div class="max-w-7xl mx-auto px-8 py-12">
                    <div
                        v-if="filteredPortfolios.length === 0"
                        class="border border-dashed border-border bg-surface rounded-sm p-12 text-center flex flex-col items-center gap-2"
                    >
                        <span class="font-title text-title-lg text-on-surface">
                            Tidak ada karya portofolio yang cocok
                        </span>
                        <p class="font-body text-body-sm text-muted">
                            Silakan pilih kategori lain atau bersihkan kata kunci pencarian.
                        </p>
                    </div>

                    <div v-else class="grid grid-cols-3 gap-6 items-stretch">
                        <article
                            v-for="item in filteredPortfolios"
                            :key="item.id"
                            class="group raffaw-card-hover bg-surface rounded-sm overflow-hidden flex flex-col justify-between"
                            :class="item.is_featured ? 'border border-deep-black' : 'border border-border'"
                        >
                            <div>
                                <div
                                    class="raffaw-img-frame aspect-[4/3] border-b border-border bg-surface-container flex items-center justify-center cursor-pointer"
                                    @click="inspectedPortfolio = item"
                                >
                                    <img
                                        v-if="item.cover_url"
                                        :src="item.cover_url"
                                        :alt="item.title"
                                        class="w-full h-full object-cover grayscale"
                                    >
                                    <div
                                        v-else
                                        class="w-full h-full flex flex-col items-center justify-center gap-2 text-muted p-6 text-center"
                                    >
                                        <span class="material-symbols-outlined text-[32px]" aria-hidden="true">
                                            photo_library
                                        </span>
                                        <span class="font-mono text-label-sm uppercase">{{ item.category }}</span>
                                    </div>

                                    <span
                                        class="raffaw-img-badge absolute bottom-3 right-3 inline-flex items-center gap-1 bg-pure-black text-pure-white px-2.5 py-1 rounded-xs font-mono text-label-sm uppercase tracking-wider"
                                    >
                                        <span>Pratinjau</span>
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">arrow_outward</span>
                                    </span>
                                </div>

                                <div class="p-6 flex flex-col gap-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono text-mono-sm text-muted">
                                            {{ item.category }}
                                            <template v-if="item.project_year"> • {{ item.project_year }}</template>
                                        </span>
                                        <span
                                            class="px-2.5 py-0.5 rounded-xs font-label text-label-sm"
                                            :class="
                                                item.is_featured
                                                    ? 'bg-surface-inverse text-on-surface-inverse'
                                                    : 'border border-border text-muted'
                                            "
                                        >
                                            {{ item.is_featured ? 'Pilihan' : 'Karya Studio' }}
                                        </span>
                                    </div>

                                    <h2 class="font-title text-title-lg text-on-surface">
                                        {{ item.title }}
                                    </h2>

                                    <p v-if="item.description" class="font-body text-body-sm text-secondary">
                                        {{ item.description }}
                                    </p>
                                </div>
                            </div>

                            <div class="px-6 py-4 border-t border-border bg-surface flex items-center justify-between gap-3">
                                <span class="font-label text-label-sm text-muted">
                                    {{ item.client_type ? `Segmen: ${item.client_type}` : item.category }}
                                </span>

                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 font-label text-label-md text-on-surface hover:underline"
                                    @click="inspectedPortfolio = item"
                                >
                                    <span>Lihat</span>
                                    <span class="material-symbols-outlined text-[16px] raffaw-icon-shift-diagonal" aria-hidden="true">
                                        arrow_outward
                                    </span>
                                </button>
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

        <!-- Case Study Detail Modal with Transition -->
        <Transition name="raffaw-modal">
            <div
                v-if="inspectedPortfolio"
                class="fixed inset-0 z-50 bg-pure-black/60 flex items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
                :aria-label="inspectedPortfolio.title"
                @click.self="inspectedPortfolio = null"
            >
                <div class="raffaw-modal-dialog bg-surface border-2 border-deep-black rounded-sm max-w-2xl w-full overflow-hidden flex flex-col">
                    <div class="px-6 py-4 border-b border-border bg-surface-container flex items-center justify-between gap-4">
                        <span class="font-mono text-mono-sm text-muted uppercase">
                            {{ inspectedPortfolio.category }}
                            <template v-if="inspectedPortfolio.project_year">
                                • {{ inspectedPortfolio.project_year }}
                            </template>
                        </span>
                        <button
                            type="button"
                            class="font-label text-label-sm text-on-surface hover:underline"
                            @click="inspectedPortfolio = null"
                        >
                            Tutup
                        </button>
                    </div>

                    <div v-if="inspectedPortfolio.cover_url" class="aspect-[16/9] border-b border-border bg-surface-container overflow-hidden">
                        <img
                            :src="inspectedPortfolio.cover_url"
                            :alt="inspectedPortfolio.title"
                            class="w-full h-full object-cover"
                        >
                    </div>

                    <div class="p-6 flex flex-col gap-4">
                        <div class="flex flex-col gap-1">
                            <span v-if="inspectedPortfolio.client_type" class="font-label text-label-sm text-muted uppercase">
                                Segmen Klien: {{ inspectedPortfolio.client_type }}
                            </span>
                            <h3 class="font-headline text-headline-sm text-on-surface">
                                {{ inspectedPortfolio.title }}
                            </h3>
                        </div>

                        <p class="font-body text-body-md text-secondary">
                            {{ inspectedPortfolio.description || 'Studi kasus pengerjaan proyek terpadu oleh Raffaw Studio.' }}
                        </p>

                        <div class="pt-4 border-t border-border flex flex-wrap items-center justify-end gap-3">
                            <button
                                type="button"
                                class="px-4 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-container"
                                @click="inspectedPortfolio = null"
                            >
                                Tutup
                            </button>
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