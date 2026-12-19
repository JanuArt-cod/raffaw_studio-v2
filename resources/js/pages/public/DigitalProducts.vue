<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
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
const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});

const activeCategory = ref(props.selectedCategory || 'Semua');
const searchQuery = ref('');
const inspectedProduct = ref(null);
const failedImages = ref({});

const fallbackStoreUrl = computed(
    () =>
        siteSettings.value.digital_products_store_url ||
        siteSettings.value.digital_store_url ||
        null
);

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

const normalizeFeatures = (features) => {
    if (!Array.isArray(features)) {
        return [];
    }

    return features
        .map((item) => {
            if (typeof item === 'string') {
                return item.trim();
            }
            if (item && typeof item === 'object') {
                return String(item.label || item.name || item.title || '').trim();
            }
            return '';
        })
        .filter((text) => text !== '');
};

const resolveExternalUrl = (product) =>
    product?.external_url || fallbackStoreUrl.value || null;

const getProductImageUrl = (product) =>
    product?.cover_url || product?.thumbnail_url || '';

const handleImageError = (productId) => {
    failedImages.value = {
        ...failedImages.value,
        [productId]: true,
    };
};

const resetFilters = () => {
    activeCategory.value = 'Semua';
    searchQuery.value = '';
};
</script>

<template>
    <Head title="Produk Digital Siap Pakai — Raffaw Studio" />

    <component :is="isMobileLayout ? PublicMobileLayout : PublicDesktopLayout">
        <div class="max-w-7xl mx-auto px-5 lg:px-8 py-8 lg:py-16 flex flex-col gap-8">
            <!-- 1. HERO / HEADER -->
            <section
                data-motion-section
                class="border-b border-border pb-6 lg:pb-8 flex flex-col lg:flex-row lg:items-end justify-between gap-6"
            >
                <div class="flex flex-col gap-2 max-w-2xl">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Produk Digital • Detail Product 
                    </span>
                    <h1 class="font-display text-display-md-mobile lg:text-display-lg text-on-surface text-balance">
                         Produk Digital Siap Pakai.
                    </h1>
                    <p class="font-body text-body-md text-secondary">
                        Aset desain, dokumen bisnis, dan sistem web siap guna untuk mempercepat operasional UMKM, sekolah, dan organisasi. Pembelian diproses langsung melalui tautan mitra marketplace resmi kami.
                    </p>
                </div>

                <div class="flex items-center gap-4 shrink-0">
                    <div class="border border-border bg-surface-container rounded-sm px-4 py-3">
                        <span class="font-mono text-mono-sm text-muted uppercase block">
                            Katalog Tersedia
                        </span>
                        <span class="font-headline text-headline-sm text-on-surface tabular-nums">
                            {{ digitalProducts.length }} Produk
                        </span>
                    </div>
                    <a
                        v-if="fallbackStoreUrl"
                        :href="fallbackStoreUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="group min-h-[48px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary rounded-sm px-5 py-3 font-label text-label-md transition-colors duration-200 hover:bg-secondary"
                    >
                        <span>Etalase</span>
                        <span
                            class="material-symbols-outlined text-[18px] transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                            aria-hidden="true"
                        >
                            open_in_new
                        </span>
                    </a>
                </div>
            </section>

            <!-- 2. FILTER KATEGORI & PENCARIAN -->
            <section
                data-motion-section
                aria-label="Filter Produk Digital"
                class="bg-surface border border-border rounded-sm p-4 lg:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4"
            >
                <div class="flex items-center gap-2 overflow-x-auto pb-1 lg:pb-0">
                    <button
                        v-for="tab in categoryTabs"
                        :key="tab"
                        type="button"
                        :aria-pressed="activeCategory === tab"
                        :class="[
                            'min-h-[38px] px-3.5 py-1.5 rounded-sm border font-label text-label-md whitespace-nowrap transition-colors duration-150',
                            activeCategory === tab
                                ? 'bg-primary text-on-primary border-primary'
                                : 'bg-surface text-secondary border-border hover:border-deep-black hover:text-on-surface',
                        ]"
                        @click="activeCategory = tab"
                    >
                        {{ tab }}
                    </button>
                </div>

                <div class="relative w-full lg:w-80">
                    <span
                        class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                        aria-hidden="true"
                    >
                        search
                    </span>
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Cari nama produk, kode, format..."
                        aria-label="Cari produk digital"
                        class="w-full min-h-[40px] pl-9 pr-3 py-2 border border-border bg-surface text-on-surface rounded-sm font-body text-body-sm focus:border-deep-black focus:outline-none"
                    >
                </div>
            </section>

            <!-- 3. GRID KATALOG PRODUK DIGITAL -->
            <section data-motion-section aria-label="Daftar Produk Digital">
                <div
                    v-if="filteredProducts.length > 0"
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch"
                >
                    <article
                        v-for="product in filteredProducts"
                        :key="`${activeCategory}-${product.id}`"
                        data-motion-stagger
                        class="group bg-surface border border-border rounded-sm overflow-hidden flex flex-col justify-between transition-all duration-200 hover:border-deep-black hover:-translate-y-0.5"
                    >
                        <div>
                            <!-- Thumbnail 4:3 Monokrom -->
                            <div class="aspect-[4/3] border-b border-border bg-surface-container overflow-hidden relative flex items-center justify-center">
                                <img
                                    v-if="getProductImageUrl(product) && !failedImages[product.id]"
                                    :src="getProductImageUrl(product)"
                                    :alt="product.name"
                                    class="w-full h-full object-cover grayscale transition-transform duration-500 ease-out group-hover:scale-[1.045]"
                                    @error="handleImageError(product.id)"
                                >
                                <div
                                    v-else
                                    class="flex flex-col items-center justify-center gap-1.5 text-muted p-6 text-center"
                                >
                                    <span class="material-symbols-outlined text-[28px]" aria-hidden="true">
                                        inventory_2
                                    </span>
                                    <span class="font-mono text-mono-sm uppercase tracking-wider">
                                        {{ product.code }}
                                    </span>
                                </div>

                                <span
                                    v-if="product.is_featured"
                                    class="absolute top-3 left-3 px-2 py-0.5 bg-surface-inverse text-on-surface-inverse font-mono text-mono-sm uppercase tracking-wider rounded-xs"
                                >
                                    Unggulan
                                </span>
                            </div>

                            <!-- Informasi Utama Produk -->
                            <div class="p-5 lg:p-6 flex flex-col gap-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-mono-sm text-muted">
                                        {{ product.category }}
                                    </span>
                                    <span class="font-mono text-mono-sm text-muted">
                                        {{ product.code }}
                                    </span>
                                </div>

                                <h2 class="font-title text-title-lg text-on-surface">
                                    {{ product.name }}
                                </h2>

                                <p
                                    v-if="product.description"
                                    class="font-body text-body-sm text-secondary line-clamp-2"
                                >
                                    {{ product.description }}
                                </p>

                                <!-- Highlight Fitur Maksimal 3 Item -->
                                <ul
                                    v-if="normalizeFeatures(product.features).length > 0"
                                    class="pt-2 border-t border-border flex flex-col gap-1.5"
                                >
                                    <li
                                        v-for="(feat, idx) in normalizeFeatures(product.features).slice(0, 3)"
                                        :key="idx"
                                        class="flex items-start gap-2 font-body text-body-sm text-secondary"
                                    >
                                        <span
                                            class="material-symbols-outlined text-[16px] text-on-surface mt-0.5 shrink-0"
                                            aria-hidden="true"
                                        >
                                            check
                                        </span>
                                        <span class="line-clamp-1">{{ feat }}</span>
                                    </li>
                                </ul>

                                <div class="pt-2 flex items-baseline justify-between gap-2">
                                    <div>
                                        <span class="font-label text-label-sm text-muted uppercase block">
                                            Harga
                                        </span>
                                        <span class="font-headline text-headline-sm text-on-surface tabular-nums">
                                            {{ product.formatted_price }}
                                        </span>
                                    </div>
                                    <span
                                        v-if="product.format_label"
                                        class="px-2 py-0.5 border border-border bg-surface-container rounded-xs font-label text-label-sm text-secondary"
                                    >
                                        {{ product.format_label }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Aksi Kartu -->
                        <div class="px-5 lg:px-6 py-4 border-t border-border bg-surface-container flex items-center gap-2.5">
                            <button
                                type="button"
                                class="min-h-[42px] px-3.5 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md transition-colors duration-150 hover:border-deep-black"
                                @click="inspectedProduct = product"
                            >
                                Rincian
                            </button>
                            <a
                                v-if="resolveExternalUrl(product)"
                                :href="resolveExternalUrl(product)"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex-1 min-h-[42px] inline-flex items-center justify-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-md transition-colors duration-150 hover:bg-secondary"
                            >
                                <span>Payment</span>
                                <span
                                    class="material-symbols-outlined text-[16px] transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                    aria-hidden="true"
                                >
                                    open_in_new
                                </span>
                            </a>
                            <Link
                                v-else
                                href="/kontak"
                                class="flex-1 min-h-[42px] inline-flex items-center justify-center gap-1.5 border border-deep-black bg-surface text-on-surface rounded-sm px-4 py-2 font-label text-label-md hover:bg-surface-inverse hover:text-on-surface-inverse"
                            >
                                <span>Tanya Akses</span>
                            </Link>
                        </div>
                    </article>
                </div>

                <!-- Empty State -->
                <div
                    v-else
                    class="border border-border bg-surface-container rounded-sm p-10 text-center flex flex-col items-center gap-3"
                >
                    <span class="material-symbols-outlined text-[32px] text-muted" aria-hidden="true">
                        inventory_2
                    </span>
                    <h2 class="font-title text-title-lg text-on-surface">
                        Produk Digital Tidak Ditemukan
                    </h2>
                    <p class="font-body text-body-sm text-secondary max-w-md">
                        Tidak ada produk digital yang cocok dengan filter kategori atau kata kunci pencarian saat ini.
                    </p>
                    <button
                        v-if="activeCategory !== 'Semua' || searchQuery !== ''"
                        type="button"
                        class="mt-2 min-h-[42px] px-4 py-2 border border-deep-black bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-inverse hover:text-on-surface-inverse"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </div>
            </section>

            <!-- 4. CTA PENGEMBANGAN KUSTOM -->
            <section
                data-motion-section
                class="bg-surface-inverse text-on-surface-inverse rounded-sm p-6 lg:p-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6"
            >
                <div class="flex flex-col gap-2 max-w-2xl">
                    <span class="font-mono text-mono-sm text-light-gray uppercase tracking-widest">
                        Kebutuhan Custom
                    </span>
                    <h2 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-pure-white">
                        Butuh product yang disesuaikan secara khusus?
                    </h2>
                    <p class="font-body text-body-sm lg:text-body-md text-light-gray">
                        Tim Raffaw Studio juga melayani pembuatan sistem web Custom, integrasi alur administrasi, serta desain identitas sesuai kebutuhan instansi Anda.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <Link
                        href="/ajukan"
                        class="min-h-[48px] inline-flex items-center justify-center gap-2 bg-pure-white text-pure-black rounded-sm px-6 py-3 font-label text-label-lg hover:bg-light-gray"
                    >
                        <span>Ajukan Layanan Custom</span>
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                    </Link>
                    <Link
                        href="/layanan"
                        class="min-h-[48px] inline-flex items-center justify-center border border-light-gray text-pure-white rounded-sm px-5 py-3 font-label text-label-md hover:bg-dark-gray"
                    >
                        <span>Layanan</span>
                    </Link>
                </div>
            </section>
        </div>

        <!-- MODAL DETAIL PRODUK DIGITAL -->
        <div
            v-if="inspectedProduct"
            role="dialog"
            aria-modal="true"
            :aria-label="`Detail ${inspectedProduct.name}`"
            class="fixed inset-0 z-50 bg-pure-black/60 flex items-center justify-center p-4"
            @click.self="inspectedProduct = null"
        >
            <div class="bg-surface border border-deep-black rounded-sm max-w-2xl w-full max-h-[90vh] overflow-y-auto flex flex-col">
                <div class="px-6 py-4 border-b border-border flex items-center justify-between gap-4 sticky top-0 bg-surface z-10">
                    <div>
                        <span class="font-mono text-mono-sm text-muted">
                            {{ inspectedProduct.code }} • {{ inspectedProduct.category }}
                        </span>
                        <h3 class="font-title text-title-lg text-on-surface">
                            {{ inspectedProduct.name }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup rincian produk"
                        class="w-9 h-9 border border-border rounded-sm flex items-center justify-center text-on-surface hover:border-deep-black"
                        @click="inspectedProduct = null"
                    >
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                    </button>
                </div>

                <div class="p-6 flex flex-col gap-5">
                    <div
                        v-if="getProductImageUrl(inspectedProduct) && !failedImages[inspectedProduct.id]"
                        class="aspect-[16/9] border border-border rounded-sm overflow-hidden bg-surface-container"
                    >
                        <img
                            :src="getProductImageUrl(inspectedProduct)"
                            :alt="inspectedProduct.name"
                            class="w-full h-full object-cover grayscale"
                            @error="handleImageError(inspectedProduct.id)"
                        >
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-border pb-4">
                        <div>
                            <span class="font-label text-label-sm text-muted uppercase block">
                                Harga Produk
                            </span>
                            <span class="font-headline text-headline-md text-on-surface tabular-nums">
                                {{ inspectedProduct.formatted_price }}
                            </span>
                        </div>
                        <span
                            v-if="inspectedProduct.format_label"
                            class="px-3 py-1 border border-border bg-surface-container rounded-sm font-mono text-mono-sm text-on-surface"
                        >
                            Format: {{ inspectedProduct.format_label }}
                        </span>
                    </div>

                    <div v-if="inspectedProduct.description" class="flex flex-col gap-1.5">
                        <span class="font-label text-label-sm text-muted uppercase">Deskripsi Produk</span>
                        <p class="font-body text-body-md text-secondary whitespace-pre-line">
                            {{ inspectedProduct.description }}
                        </p>
                    </div>

                    <div
                        v-if="normalizeFeatures(inspectedProduct.features).length > 0"
                        class="flex flex-col gap-2"
                    >
                        <span class="font-label text-label-sm text-muted uppercase">
                            Fitur &amp; Kelengkapan Paket
                        </span>
                        <ul class="divide-y divide-border border border-border rounded-sm bg-surface-container">
                            <li
                                v-for="(feat, idx) in normalizeFeatures(inspectedProduct.features)"
                                :key="idx"
                                class="px-4 py-2.5 flex items-start gap-2.5 font-body text-body-sm text-on-surface"
                            >
                                <span
                                    class="material-symbols-outlined text-[18px] text-on-surface shrink-0"
                                    aria-hidden="true"
                                >
                                    check_circle
                                </span>
                                <span>{{ feat }}</span>
                            </li>
                        </ul>
                    </div>

                    <p class="font-body text-body-sm text-muted bg-surface-container border border-border rounded-sm p-3.5">
                        Transaksi dan pengunduhan berkas produk digital diproses melalui tautan mitra marketplace resmi Raffaw Studio.
                    </p>
                </div>

                <div class="px-6 py-4 border-t border-border bg-surface-container flex items-center justify-end gap-3">
                    <button
                        type="button"
                        class="min-h-[42px] px-4 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md hover:border-deep-black"
                        @click="inspectedProduct = null"
                    >
                        Tutup
                    </button>
                    <a
                        v-if="resolveExternalUrl(inspectedProduct)"
                        :href="resolveExternalUrl(inspectedProduct)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="min-h-[42px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary rounded-sm px-5 py-2 font-label text-label-md hover:bg-secondary"
                    >
                        <span>Marketplace</span>
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                    </a>
                </div>
            </div>
        </div>
    </component>
</template>