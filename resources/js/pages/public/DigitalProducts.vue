<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import PublicDesktopLayout from '../../layouts/public/PublicDesktopLayout.vue';
import PublicMobileLayout from '../../layouts/public/PublicMobileLayout.vue';

const props = defineProps({
    digitalProducts: {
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
const inspectedProduct = ref(null);

const categoryTabs = computed(() => ['Semua', ...props.categories]);

const filteredProducts = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.digitalProducts.filter((product) => {
        const matchCategory =
            activeCategory.value === 'Semua' || product.category === activeCategory.value;

        if (!matchCategory) {
            return false;
        }

        if (!query) {
            return true;
        }

        return (
            product.name.toLowerCase().includes(query) ||
            product.code.toLowerCase().includes(query) ||
            product.category.toLowerCase().includes(query) ||
            (product.format_label || '').toLowerCase().includes(query) ||
            (product.description || '').toLowerCase().includes(query)
        );
    });
});
</script>

<template>
    <Head title="Produk Digital — Raffaw Studio" />

    <component :is="isMobileLayout ? PublicMobileLayout : PublicDesktopLayout">
        <!-- ================================================================ -->
        <!-- PUBLIC MOBILE VIEW                                               -->
        <!-- ================================================================ -->
        <div v-if="isMobileLayout" class="flex flex-col">
            <section class="px-5 pt-6 pb-5 border-b border-border bg-surface flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Produk Digital
                    </span>
                    <h1 class="font-display text-display-md-mobile text-on-surface">
                        Aset &amp; Templat Siap Pakai.
                    </h1>
                    <p class="font-body text-body-sm text-secondary">
                        Pembelian diproses langsung melalui marketplace eksternal resmi kami (seperti Lynk.id).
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
                        placeholder="Cari produk digital..."
                        aria-label="Cari produk digital"
                        class="w-full min-h-[44px] bg-surface-container text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-2 font-body text-body-md focus:bg-surface focus:border-primary focus:outline-none"
                    >
                </div>

                <div
                    role="tablist"
                    aria-label="Kategori Produk Digital"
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
                        {{ cat === 'Semua' ? `Semua (${digitalProducts.length})` : cat }}
                    </button>
                </div>
            </section>

            <section class="px-5 py-7 border-b border-border bg-surface-container flex flex-col gap-4">
                <div
                    v-if="filteredProducts.length === 0"
                    class="bg-surface border border-dashed border-border rounded-sm p-8 text-center flex flex-col items-center gap-2"
                >
                    <span class="font-title text-title-md text-on-surface">Produk tidak ditemukan</span>
                    <p class="font-body text-body-sm text-muted">
                        Belum ada produk digital yang cocok dengan pencarian Anda.
                    </p>
                </div>

                <article
                    v-for="product in filteredProducts"
                    :key="product.id"
                    class="bg-surface border border-border rounded-sm overflow-hidden flex flex-col"
                >
                    <div class="aspect-[4/3] border-b border-border bg-surface-container overflow-hidden flex items-center justify-center">
                        <img
                            v-if="product.thumbnail_url"
                            :src="product.thumbnail_url"
                            :alt="product.name"
                            class="w-full h-full object-cover grayscale"
                        >
                        <div
                            v-else
                            class="w-full h-full flex flex-col items-center justify-center gap-1.5 text-muted p-4 text-center"
                        >
                            <span class="material-symbols-outlined text-[28px]" aria-hidden="true">
                                inventory_2
                            </span>
                            <span class="font-mono text-label-sm uppercase">{{ product.code }}</span>
                        </div>
                    </div>

                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="font-mono text-mono-sm text-muted">
                                    {{ product.code }} • {{ product.category }}
                                </span>
                                <h2 class="font-title text-title-lg text-on-surface mt-0.5">
                                    {{ product.name }}
                                </h2>
                            </div>
                            <span class="px-2 py-0.5 border border-deep-black rounded-xs font-label text-label-sm text-on-surface shrink-0">
                                {{ product.external_platform || 'Lynk.id' }}
                            </span>
                        </div>

                        <p v-if="product.description" class="font-body text-body-sm text-secondary">
                            {{ product.description }}
                        </p>

                        <div class="p-3 bg-surface-container border border-border rounded-sm flex items-center justify-between gap-2">
                            <span class="font-label text-label-sm text-muted">
                                {{ product.format_label || 'Paket Digital' }}
                            </span>
                            <span class="font-headline text-title-md text-on-surface tabular-nums">
                                {{ product.formatted_price }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-border">
                            <button
                                type="button"
                                class="min-h-[44px] bg-surface text-on-surface border border-border rounded-sm font-label text-label-md"
                                @click="inspectedProduct = product"
                            >
                                Detail
                            </button>
                            <a
                                v-if="product.external_url"
                                :href="product.external_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="min-h-[44px] inline-flex items-center justify-center gap-1 bg-primary text-on-primary rounded-sm font-label text-label-md"
                            >
                                <span>Beli</span>
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">
                                    open_in_new
                                </span>
                            </a>
                        </div>
                    </div>
                </article>
            </section>

            <section class="px-5 py-8 bg-surface flex flex-col gap-3 border-b border-border">
                <div class="p-4 bg-surface-container border border-deep-black rounded-sm flex flex-col gap-3">
                    <h2 class="font-title text-title-md text-on-surface">
                        Butuh Penyesuaian Fitur Khusus?
                    </h2>
                    <p class="font-body text-body-sm text-secondary">
                        Ajukan layanan pengembangan kustom jika bisnis atau sekolah Anda membutuhkan modifikasi lebih lanjut.
                    </p>
                    <Link
                        href="/ajukan"
                        class="w-full min-h-[44px] inline-flex items-center justify-center bg-primary text-on-primary rounded-sm font-label text-label-md"
                    >
                        Ajukan Kustomisasi Produk
                    </Link>
                </div>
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
                                Katalog Produk Digital
                            </span>
                            <h1 class="font-display text-display-lg text-on-surface text-balance">
                                Templat, Kit Desain, &amp; Perangkat Siap Pakai.
                            </h1>
                            <p class="font-body text-body-md text-secondary max-w-2xl">
                                Aset digital resmi Raffaw Studio untuk mempercepat kebutuhan bisnis dan operasional. Seluruh transaksi diproses aman melalui tautan marketplace eksternal resmi.
                            </p>
                        </div>

                        <div class="col-span-4 flex flex-col gap-2">
                            <label for="desktop-digital-search" class="font-label text-label-sm text-muted uppercase">
                                Cari Produk Digital
                            </label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                                    aria-hidden="true"
                                >
                                    search
                                </span>
                                <input
                                    id="desktop-digital-search"
                                    v-model="searchQuery"
                                    type="search"
                                    placeholder="Nama produk, kode, atau format..."
                                    class="w-full bg-surface-container border border-border rounded-sm pl-9 pr-3 py-2.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                            </div>
                        </div>
                    </div>

                    <div
                        role="tablist"
                        aria-label="Kategori Produk Digital Desktop"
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
                            {{ cat === 'Semua' ? `Semua Produk (${digitalProducts.length})` : cat }}
                        </button>
                    </div>
                </div>
            </section>

            <section class="bg-surface-container border-b border-border">
                <div class="max-w-7xl mx-auto px-8 py-12">
                    <div
                        v-if="filteredProducts.length === 0"
                        class="border border-dashed border-border bg-surface rounded-sm p-12 text-center flex flex-col items-center gap-2"
                    >
                        <span class="font-title text-title-lg text-on-surface">
                            Produk digital tidak ditemukan
                        </span>
                        <p class="font-body text-body-sm text-muted">
                            Silakan pilih kategori lain atau atur ulang pencarian.
                        </p>
                    </div>

                    <div v-else class="grid grid-cols-3 gap-6 items-stretch">
                        <article
                            v-for="product in filteredProducts"
                            :key="product.id"
                            class="bg-surface border border-border rounded-sm overflow-hidden flex flex-col justify-between"
                        >
                            <div>
                                <div class="aspect-[4/3] border-b border-border bg-surface-container overflow-hidden flex items-center justify-center">
                                    <img
                                        v-if="product.thumbnail_url"
                                        :src="product.thumbnail_url"
                                        :alt="product.name"
                                        class="w-full h-full object-cover grayscale"
                                    >
                                    <div
                                        v-else
                                        class="w-full h-full flex flex-col items-center justify-center gap-2 text-muted p-6 text-center"
                                    >
                                        <span class="material-symbols-outlined text-[32px]" aria-hidden="true">
                                            inventory_2
                                        </span>
                                        <span class="font-mono text-label-sm uppercase">
                                            {{ product.code }} • {{ product.format_label || product.category }}
                                        </span>
                                    </div>
                                </div>

                                <div class="p-6 flex flex-col gap-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono text-mono-sm text-muted">
                                            {{ product.code }} • {{ product.category }}
                                        </span>
                                        <span class="px-2 py-0.5 border border-deep-black rounded-xs font-label text-label-sm text-on-surface">
                                            {{ product.external_platform || 'Lynk.id' }}
                                        </span>
                                    </div>

                                    <h2 class="font-title text-title-lg text-on-surface">
                                        {{ product.name }}
                                    </h2>

                                    <p v-if="product.description" class="font-body text-body-sm text-secondary">
                                        {{ product.description }}
                                    </p>

                                    <ul
                                        v-if="product.features && product.features.length > 0"
                                        class="pt-2 border-t border-border flex flex-col gap-1.5 font-body text-body-sm text-secondary"
                                    >
                                        <li
                                            v-for="(feat, idx) in product.features.slice(0, 3)"
                                            :key="idx"
                                            class="flex items-start gap-2"
                                        >
                                            <span class="font-mono text-mono-sm text-on-surface">•</span>
                                            <span>{{ feat }}</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <div class="p-6 border-t border-border bg-surface flex flex-col gap-4">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-label text-label-sm text-muted">
                                        {{ product.format_label || 'Harga Paket' }}
                                    </span>
                                    <span class="font-headline text-title-lg text-on-surface tabular-nums">
                                        {{ product.formatted_price }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-2 gap-2.5">
                                    <button
                                        type="button"
                                        class="inline-flex items-center justify-center border border-border bg-surface text-on-surface rounded-sm px-3.5 py-2 font-label text-label-md hover:bg-surface-container"
                                        @click="inspectedProduct = product"
                                    >
                                        Rincian Isi
                                    </button>
                                    <a
                                        v-if="product.external_url"
                                        :href="product.external_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center justify-center gap-1.5 bg-primary text-on-primary rounded-sm px-3.5 py-2 font-label text-label-md hover:bg-secondary"
                                    >
                                        <span>{{ product.external_label || 'Beli di Lynk.id' }}</span>
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">
                                            open_in_new
                                        </span>
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="bg-surface">
                <div class="max-w-7xl mx-auto px-8 py-12">
                    <div class="border border-deep-black bg-surface-container rounded-sm p-8 flex items-center justify-between gap-8">
                        <div class="flex flex-col gap-1.5 max-w-2xl">
                            <h2 class="font-headline text-headline-sm text-on-surface">
                                Butuh Penyesuaian Fitur atau Paket Kustom?
                            </h2>
                            <p class="font-body text-body-sm text-secondary">
                                Jika organisasi Anda membutuhkan modifikasi alur kerja atau pembuatan sistem khusus, silakan ajukan permintaan layanan kepada tim kami.
                            </p>
                        </div>

                        <Link
                            href="/ajukan"
                            class="inline-flex items-center gap-2 bg-primary text-on-primary rounded-sm px-5 py-3 font-label text-label-md hover:bg-secondary shrink-0"
                        >
                            <span>Ajukan Kustomisasi</span>
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                        </Link>
                    </div>
                </div>
            </section>
        </div>

        <!-- Digital Product Details Modal -->
        <div
            v-if="inspectedProduct"
            class="fixed inset-0 z-50 bg-pure-black/60 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            :aria-label="inspectedProduct.name"
            @click.self="inspectedProduct = null"
        >
            <div class="bg-surface border-2 border-deep-black rounded-sm max-w-xl w-full overflow-hidden flex flex-col">
                <div class="px-6 py-4 border-b border-border bg-surface-container flex items-center justify-between gap-4">
                    <span class="font-mono text-mono-sm text-muted uppercase">
                        {{ inspectedProduct.code }} • {{ inspectedProduct.category }}
                    </span>
                    <button
                        type="button"
                        class="font-label text-label-sm text-on-surface hover:underline"
                        @click="inspectedProduct = null"
                    >
                        Tutup
                    </button>
                </div>

                <div class="p-6 flex flex-col gap-4">
                    <div class="flex flex-col gap-1">
                        <h3 class="font-headline text-headline-sm text-on-surface">
                            {{ inspectedProduct.name }}
                        </h3>
                        <p class="font-mono text-mono-sm text-muted">
                            {{ inspectedProduct.format_label || 'Paket Digital' }} • {{ inspectedProduct.formatted_price }}
                        </p>
                    </div>

                    <p v-if="inspectedProduct.description" class="font-body text-body-sm text-secondary">
                        {{ inspectedProduct.description }}
                    </p>

                    <div
                        v-if="inspectedProduct.features && inspectedProduct.features.length > 0"
                        class="border border-border bg-surface-container rounded-sm p-4 flex flex-col gap-2"
                    >
                        <span class="font-label text-label-sm text-on-surface uppercase">
                            Isi &amp; Fitur Utama Paket:
                        </span>
                        <ul class="flex flex-col gap-1.5 font-body text-body-sm text-secondary">
                            <li
                                v-for="(feat, idx) in inspectedProduct.features"
                                :key="idx"
                                class="flex items-start gap-2"
                            >
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                    {{ String(idx + 1).padStart(2, '0') }}.
                                </span>
                                <span>{{ feat }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="pt-4 border-t border-border flex flex-wrap items-center justify-end gap-3">
                        <button
                            type="button"
                            class="px-4 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-container"
                            @click="inspectedProduct = null"
                        >
                            Tutup
                        </button>
                        <a
                            v-if="inspectedProduct.external_url"
                            :href="inspectedProduct.external_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 px-5 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary"
                        >
                            <span>{{ inspectedProduct.external_label || 'Beli di Lynk.id' }}</span>
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </component>
</template>