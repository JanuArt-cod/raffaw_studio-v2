<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import PublicDesktopLayout from '../../layouts/public/PublicDesktopLayout.vue';
import PublicMobileLayout from '../../layouts/public/PublicMobileLayout.vue';

const props = defineProps({
    serviceCategories: {
        type: Array,
        required: true,
    },
    selectedCategory: {
        type: String,
        default: '',
    },
});

const { isMobileLayout } = useViewportLayout(1024);

const activeCategorySlug = ref(props.selectedCategory || 'semua');
const searchQuery = ref('');

const totalServicesCount = computed(() =>
    props.serviceCategories.reduce(
        (total, category) => total + (category.services?.length ?? 0),
        0
    )
);

const filteredCategories = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.serviceCategories
        .filter((category) => {
            if (activeCategorySlug.value === 'semua' || activeCategorySlug.value === '') {
                return true;
            }

            return category.slug === activeCategorySlug.value;
        })
        .map((category) => {
            const matchedServices = (category.services ?? []).filter((service) => {
                if (!query) {
                    return true;
                }

                return (
                    service.name.toLowerCase().includes(query) ||
                    service.code.toLowerCase().includes(query) ||
                    (service.summary || '').toLowerCase().includes(query) ||
                    category.name.toLowerCase().includes(query)
                );
            });

            return {
                ...category,
                services: matchedServices,
            };
        })
        .filter((category) => category.services.length > 0);
});

const pricingBadgeClass = (mode) => {
    if (mode === 'fixed') {
        return 'bg-surface-inverse text-on-surface-inverse';
    }

    if (mode === 'starting_from') {
        return 'border border-outline bg-surface-container text-on-surface';
    }

    return 'border border-dashed border-outline bg-surface text-secondary';
};
</script>

<template>
    <Head title="Katalog Layanan — Raffaw Studio" />

    <component :is="isMobileLayout ? PublicMobileLayout : PublicDesktopLayout">
        <!-- ================================================================ -->
        <!-- PUBLIC MOBILE VIEW                                               -->
        <!-- ================================================================ -->
        <div v-if="isMobileLayout" class="flex flex-col">
            <section data-motion-section class="px-5 pt-6 pb-5 border-b border-border bg-surface flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Katalog
                    </span>
                    <h1 class="font-display text-display-md-mobile text-on-surface">
                        Solusi Kreatif &amp; Digital Terpadu.
                    </h1>
                    <p class="font-body text-body-sm text-secondary">
                        Pilih satu layanan sesuai kebutuhan Anda untuk melihat rincian cakupan atau langsung mengajukan permintaan.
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
                        placeholder="Cari layanan atau kode..."
                        aria-label="Cari layanan"
                        class="w-full min-h-[44px] bg-surface-container text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-2 font-body text-body-md focus:bg-surface focus:border-primary focus:outline-none"
                    >
                </div>

                <div
                    role="tablist"
                    aria-label="Filter Kategori Layanan"
                    class="flex items-center gap-2 overflow-x-auto pb-1"
                >
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeCategorySlug === 'semua'"
                        class="min-h-[36px] px-3.5 rounded-sm font-label text-label-sm whitespace-nowrap transition-colors duration-state-change"
                        :class="
                            activeCategorySlug === 'semua'
                                ? 'bg-primary text-on-primary'
                                : 'bg-surface border border-border text-on-surface'
                        "
                        @click="activeCategorySlug = 'semua'"
                    >
                        Semua ({{ totalServicesCount }})
                    </button>
                    <button
                        v-for="category in serviceCategories"
                        :key="category.id"
                        type="button"
                        role="tab"
                        :aria-selected="activeCategorySlug === category.slug"
                        class="min-h-[36px] px-3.5 rounded-sm font-label text-label-sm whitespace-nowrap transition-colors duration-state-change"
                        :class="
                            activeCategorySlug === category.slug
                                ? 'bg-primary text-on-primary'
                                : 'bg-surface border border-border text-on-surface'
                        "
                        @click="activeCategorySlug = category.slug"
                    >
                        {{ category.name }}
                    </button>
                </div>
            </section>

            <div
                v-if="filteredCategories.length === 0"
                data-motion-section
                class="px-5 py-12 text-center flex flex-col items-center gap-2 bg-surface-container border-b border-border"
            >
                <span class="font-title text-title-md text-on-surface">Layanan tidak ditemukan</span>
                <p class="font-body text-body-sm text-muted">
                    Ubah kata kunci pencarian atau pilih kategori layanan lainnya.
                </p>
            </div>

            <section
                v-for="(category, idx) in filteredCategories"
                :key="category.id"
                data-motion-section
                class="px-5 py-7 border-b border-border flex flex-col gap-4"
                :class="idx % 2 === 0 ? 'bg-surface-container' : 'bg-surface'"
            >
                <div class="flex flex-col gap-1">
                    <span class="font-mono text-mono-sm text-muted uppercase">
                        Kategori {{ String(idx + 1).padStart(2, '0') }}
                    </span>
                    <h2 class="font-headline text-headline-lg-mobile text-on-surface">
                        {{ category.name }}
                    </h2>
                    <p v-if="category.description" class="font-body text-body-sm text-secondary">
                        {{ category.description }}
                    </p>
                </div>

                <div class="flex flex-col gap-3">
                    <article
                        v-for="service in category.services"
                        :key="service.id"
                        data-motion-stagger
                        class="raffaw-stagger-item bg-surface border border-border rounded-sm p-4 flex flex-col gap-3 transition-colors duration-200 hover:border-deep-black"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="font-mono text-mono-sm text-muted">{{ service.code }}</span>
                                <h3 class="font-title text-title-md text-on-surface mt-0.5">
                                    {{ service.name }}
                                </h3>
                            </div>
                            <span
                                class="px-2 py-0.5 rounded-xs font-label text-label-sm shrink-0"
                                :class="pricingBadgeClass(service.pricing_mode)"
                            >
                                {{ service.pricing_mode_label }}
                            </span>
                        </div>

                        <p v-if="service.summary" class="font-body text-body-sm text-secondary">
                            {{ service.summary }}
                        </p>

                        <p class="font-headline text-title-lg text-on-surface tabular-nums">
                            {{ service.formatted_price }}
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
        </div>

        <!-- ================================================================ -->
        <!-- PUBLIC DESKTOP VIEW                                              -->
        <!-- ================================================================ -->
        <div v-else class="flex flex-col">
            <section data-motion-section class="border-b border-border bg-surface">
                <div class="max-w-7xl mx-auto px-8 py-14 flex flex-col gap-8">
                    <div class="grid grid-cols-12 gap-8 items-end">
                        <div class="col-span-8 flex flex-col gap-3">
                            <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                                Katalog Service
                            </span>
                            <h1 class="font-display text-display-lg text-on-surface text-balance">
                                Services.
                            </h1>
                            <p class="font-body text-body-md text-secondary max-w-2xl">
                                Setiap pengajuan difokuskan pada satu layanan spesifik agar estimasi biaya, alur kerja, dan dokumen penawaran tersusun presisi.
                            </p>
                        </div>

                        <div class="col-span-4 flex flex-col gap-2">
                            <label for="desktop-service-search" class="font-label text-label-sm text-muted uppercase">
                                Cari Layanan
                            </label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                                    aria-hidden="true"
                                >
                                    search
                                </span>
                                <input
                                    id="desktop-service-search"
                                    v-model="searchQuery"
                                    type="search"
                                    placeholder="Nama layanan, kode, atau kategori..."
                                    class="w-full bg-surface-container border border-border rounded-sm pl-9 pr-3 py-2.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                            </div>
                        </div>
                    </div>

                    <div
                        role="tablist"
                        aria-label="Filter Kategori Layanan Desktop"
                        class="flex flex-wrap items-center gap-2 pt-2 border-t border-border"
                    >
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeCategorySlug === 'semua'"
                            class="px-4 py-2 rounded-sm font-label text-label-md transition-colors duration-state-change"
                            :class="
                                activeCategorySlug === 'semua'
                                    ? 'bg-primary text-on-primary'
                                    : 'border border-border bg-surface text-on-surface hover:bg-surface-container'
                            "
                            @click="activeCategorySlug = 'semua'"
                        >
                            Semua Kategori ({{ totalServicesCount }})
                        </button>

                        <button
                            v-for="category in serviceCategories"
                            :key="category.id"
                            type="button"
                            role="tab"
                            :aria-selected="activeCategorySlug === category.slug"
                            class="px-4 py-2 rounded-sm font-label text-label-md transition-colors duration-state-change"
                            :class="
                                activeCategorySlug === category.slug
                                    ? 'bg-primary text-on-primary'
                                    : 'border border-border bg-surface text-on-surface hover:bg-surface-container'
                            "
                            @click="activeCategorySlug = category.slug"
                        >
                            {{ category.name }} ({{ category.services?.length ?? 0 }})
                        </button>
                    </div>
                </div>
            </section>

            <div
                v-if="filteredCategories.length === 0"
                data-motion-section
                class="max-w-7xl mx-auto w-full px-8 py-16"
            >
                <div class="border border-dashed border-border bg-surface-container rounded-sm p-10 text-center flex flex-col items-center gap-2">
                    <span class="font-title text-title-lg text-on-surface">
                        Tidak ada layanan yang sesuai dengan filter saat ini
                    </span>
                    <p class="font-body text-body-sm text-muted">
                        Silakan atur ulang pencarian atau pilih tab Semua Kategori.
                    </p>
                </div>
            </div>

            <section
                v-for="(category, idx) in filteredCategories"
                :key="category.id"
                data-motion-section
                class="border-b border-border"
                :class="idx % 2 === 0 ? 'bg-surface-container' : 'bg-surface'"
            >
                <div class="max-w-7xl mx-auto px-8 py-12 flex flex-col gap-6">
                    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-4">
                        <div class="flex flex-col gap-1">
                            <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                                Kategori {{ String(idx + 1).padStart(2, '0') }}
                            </span>
                            <h2 class="font-headline text-headline-lg text-on-surface">
                                {{ category.name }}
                            </h2>
                        </div>
                        <p v-if="category.description" class="font-body text-body-sm text-secondary max-w-xl">
                            {{ category.description }}
                        </p>
                    </div>

                    <div class="grid grid-cols-3 gap-6 items-stretch">
                        <article
                            v-for="service in category.services"
                            :key="service.id"
                            data-motion-stagger
                            class="raffaw-stagger-item group bg-surface border border-border rounded-sm p-6 flex flex-col justify-between gap-5 transition-all duration-300 hover:border-deep-black hover:-translate-y-0.5"
                        >
                            <div class="flex flex-col gap-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-mono-sm text-muted">
                                        {{ service.code }}
                                    </span>
                                    <span
                                        class="px-2.5 py-0.5 rounded-xs font-label text-label-sm"
                                        :class="pricingBadgeClass(service.pricing_mode)"
                                    >
                                        {{ service.pricing_mode_label }}
                                    </span>
                                </div>

                                <h3 class="font-title text-title-lg text-on-surface">
                                    {{ service.name }}
                                </h3>

                                <p v-if="service.summary" class="font-body text-body-sm text-secondary">
                                    {{ service.summary }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-4 pt-4 border-t border-border">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-label text-label-sm text-muted uppercase">
                                        Estimasi Biaya
                                    </span>
                                    <span class="font-headline text-title-lg text-on-surface tabular-nums">
                                        {{ service.formatted_price }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-2 gap-2.5">
                                    <Link
                                        :href="`/layanan/${service.slug}`"
                                        class="inline-flex items-center justify-center border border-border bg-surface text-on-surface rounded-sm px-3.5 py-2 font-label text-label-md hover:bg-surface-container transition-colors duration-state-change"
                                    >
                                        Detail Layanan
                                    </Link>
                                    <Link
                                        :href="`/ajukan?service=${service.slug}`"
                                        class="inline-flex items-center justify-center bg-primary text-on-primary rounded-sm px-3.5 py-2 font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                                    >
                                        Ajukan
                                    </Link>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
        </div>
    </component>
</template>