<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import AdminDesktopLayout from '../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    portfolios: {
        type: Array,
        required: true,
    },
    digitalProducts: {
        type: Array,
        required: true,
    },
    initialTab: {
        type: String,
        default: 'portfolios',
    },
    portfolioCategories: {
        type: Array,
        default: () => ['Pengembangan Sistem', 'Desain Grafis', 'Percetakan'],
    },
    portfolioLiveStatuses: {
        type: Array,
        default: () => [
            { value: 'none', label: 'Tidak Ada / Karya Non-Web' },
            { value: 'live', label: 'Live Website Klien' },
            { value: 'demo', label: 'Live Demo Studio' },
            { value: 'internal', label: 'Sistem Internal / Privat' },
        ],
    },
});

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();

const authUser = computed(() => page.props.auth?.user ?? null);
const permissions = computed(() => page.props.auth?.permissions ?? []);

const hasPermission = (permissionKey) => {
    if (authUser.value?.is_super_admin || permissions.value.includes('*')) {
        return true;
    }

    return permissions.value.includes(permissionKey);
};

const canCreatePortfolio = computed(() => hasPermission('portfolios.create'));
const canUpdatePortfolio = computed(() => hasPermission('portfolios.update'));
const canDeletePortfolio = computed(() => hasPermission('portfolios.delete'));

const canCreateDigital = computed(() => hasPermission('digital_products.create'));
const canUpdateDigital = computed(() => hasPermission('digital_products.update'));
const canDeleteDigital = computed(() => hasPermission('digital_products.delete'));

const flashStatus = computed(() => page.props.flash?.status ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);
const serverErrors = computed(() => page.props.errors ?? {});

const firstServerError = computed(() => {
    const keys = Object.keys(serverErrors.value);
    return keys.length > 0 ? serverErrors.value[keys[0]] : null;
});

const activeTab = ref(
    ['portfolios', 'digital-products'].includes(props.initialTab)
        ? props.initialTab
        : 'portfolios'
);

watch(
    () => props.initialTab,
    (nextTab) => {
        if (['portfolios', 'digital-products'].includes(nextTab)) {
            activeTab.value = nextTab;
        }
    }
);

const searchQuery = ref('');
const selectedCategory = ref('Semua');

const categoryFilters = computed(() => ['Semua', ...props.portfolioCategories]);

const filteredPortfolios = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.portfolios.filter((item) => {
        const matchCategory =
            selectedCategory.value === 'Semua' || item.category === selectedCategory.value;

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
            (item.description || '').toLowerCase().includes(query) ||
            (item.live_domain || '').toLowerCase().includes(query) ||
            (item.live_status_label || '').toLowerCase().includes(query)
        );
    });
});

const filteredDigitalProducts = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();
    if (!query) {
        return props.digitalProducts;
    }

    return props.digitalProducts.filter((product) => {
        return (
            product.name.toLowerCase().includes(query) ||
            product.code.toLowerCase().includes(query) ||
            product.category.toLowerCase().includes(query) ||
            (product.format_label || '').toLowerCase().includes(query) ||
            (product.external_url || '').toLowerCase().includes(query)
        );
    });
});

// --- Portfolio Create / Edit Form State ---
const showPortfolioForm = ref(false);
const editingPortfolioId = ref(null);
const isSubmittingPortfolio = ref(false);

const portfolioForm = ref({
    title: '',
    category: props.portfolioCategories[0] ?? 'Pengembangan Sistem',
    client_type: '',
    project_year: new Date().getFullYear(),
    sort_order: '',
    description: '',
    live_status: 'none',
    live_url: '',
    is_featured: false,
    is_published: true,
    cover_image: null,
    existing_cover_url: null,
});

const portfolioRequiresLiveUrl = computed(() =>
    ['live', 'demo'].includes(portfolioForm.value.live_status)
);

const liveStatusBadgeClass = (status) => {
    if (status === 'live') {
        return 'border-deep-black bg-surface text-on-surface';
    }
    if (status === 'demo') {
        return 'border-outline bg-surface-container text-on-surface';
    }

    return 'border-dashed border-outline bg-surface text-secondary';
};

const openCreatePortfolio = () => {
    activeTab.value = 'portfolios';
    editingPortfolioId.value = null;
    portfolioForm.value = {
        title: '',
        category: props.portfolioCategories[0] ?? 'Pengembangan Sistem',
        client_type: '',
        project_year: new Date().getFullYear(),
        sort_order: props.portfolios.length + 1,
        description: '',
        live_status: 'none',
        live_url: '',
        is_featured: false,
        is_published: true,
        cover_image: null,
        existing_cover_url: null,
    };
    showPortfolioForm.value = true;
};

const openEditPortfolio = (item) => {
    activeTab.value = 'portfolios';
    editingPortfolioId.value = item.id;
    portfolioForm.value = {
        title: item.title,
        category: item.category,
        client_type: item.client_type ?? '',
        project_year: item.project_year ?? new Date().getFullYear(),
        sort_order: item.sort_order ?? 1,
        description: item.description ?? '',
        live_status: item.live_status ?? 'none',
        live_url: item.live_url ?? '',
        is_featured: Boolean(item.is_featured),
        is_published: Boolean(item.is_published),
        cover_image: null,
        existing_cover_url: item.cover_url ?? null,
    };
    showPortfolioForm.value = true;
};

const handlePortfolioFileChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    portfolioForm.value.cover_image = file;
};

const submitPortfolioForm = () => {
    if (isSubmittingPortfolio.value) {
        return;
    }

    isSubmittingPortfolio.value = true;

    const payload = {
        title: portfolioForm.value.title,
        category: portfolioForm.value.category,
        client_type: portfolioForm.value.client_type || null,
        project_year:
            portfolioForm.value.project_year === '' || portfolioForm.value.project_year === null
                ? null
                : Number(portfolioForm.value.project_year),
        sort_order:
            portfolioForm.value.sort_order === '' || portfolioForm.value.sort_order === null
                ? null
                : Number(portfolioForm.value.sort_order),
        description: portfolioForm.value.description || null,
        live_status: portfolioForm.value.live_status || 'none',
        live_url: portfolioRequiresLiveUrl.value
            ? (portfolioForm.value.live_url || '').trim() || null
            : null,
        is_featured: portfolioForm.value.is_featured ? 1 : 0,
        is_published: portfolioForm.value.is_published ? 1 : 0,
        cover_image: portfolioForm.value.cover_image,
    };

    const targetUrl = editingPortfolioId.value
        ? `/admin/portfolios/${editingPortfolioId.value}`
        : '/admin/portfolios';

    router.post(targetUrl, payload, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showPortfolioForm.value = false;
            editingPortfolioId.value = null;
        },
        onFinish: () => {
            isSubmittingPortfolio.value = false;
        },
    });
};

const togglePortfolioPublish = (item) => {
    if (!canUpdatePortfolio.value) {
        return;
    }

    router.patch(
        `/admin/portfolios/${item.id}/toggle-publish`,
        {},
        { preserveScroll: true }
    );
};

const deletePortfolio = (item) => {
    if (!canDeletePortfolio.value) {
        return;
    }

    if (!window.confirm(`Hapus karya portofolio "${item.title}" secara permanen?`)) {
        return;
    }

    router.delete(`/admin/portfolios/${item.id}`, {
        preserveScroll: true,
    });
};

// --- Digital Product Create / Edit Form State ---
const showDigitalForm = ref(false);
const editingDigitalId = ref(null);
const isSubmittingDigital = ref(false);

const digitalForm = ref({
    code: '',
    name: '',
    category: 'Kit Desain',
    format_label: '',
    price_amount: '',
    price_label: '',
    sort_order: '',
    description: '',
    is_published: true,
    features: [''],
    external_url: '',
    external_label: 'Beli di Lynk.id',
    thumbnail: null,
    existing_thumbnail_url: null,
});

const openCreateDigital = () => {
    activeTab.value = 'digital-products';
    editingDigitalId.value = null;
    digitalForm.value = {
        code: '',
        name: '',
        category: 'Kit Desain',
        format_label: '',
        price_amount: '',
        price_label: '',
        sort_order: props.digitalProducts.length + 1,
        description: '',
        is_published: true,
        features: [''],
        external_url: '',
        external_label: 'Beli di Lynk.id',
        thumbnail: null,
        existing_thumbnail_url: null,
    };
    showDigitalForm.value = true;
};

const openEditDigital = (product) => {
    activeTab.value = 'digital-products';
    editingDigitalId.value = product.id;
    digitalForm.value = {
        code: product.code,
        name: product.name,
        category: product.category,
        format_label: product.format_label ?? '',
        price_amount: product.price_amount ?? '',
        price_label: product.price_label ?? '',
        sort_order: product.sort_order ?? 1,
        description: product.description ?? '',
        is_published: Boolean(product.is_published),
        features:
            Array.isArray(product.features) && product.features.length > 0
                ? [...product.features]
                : [''],
        external_url: product.external_url ?? '',
        external_label: product.external_label || 'Beli di Lynk.id',
        thumbnail: null,
        existing_thumbnail_url: product.thumbnail_url ?? null,
    };
    showDigitalForm.value = true;
};

const addDigitalFeatureRow = () => {
    digitalForm.value.features.push('');
};

const removeDigitalFeatureRow = (index) => {
    if (digitalForm.value.features.length === 1) {
        digitalForm.value.features[0] = '';
        return;
    }

    digitalForm.value.features.splice(index, 1);
};

const handleDigitalFileChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    digitalForm.value.thumbnail = file;
};

const submitDigitalForm = () => {
    if (isSubmittingDigital.value) {
        return;
    }

    isSubmittingDigital.value = true;

    const cleanFeatures = digitalForm.value.features
        .map((f) => f.trim())
        .filter((f) => f !== '');

    const payload = {
        code: digitalForm.value.code.trim() || null,
        name: digitalForm.value.name,
        category: digitalForm.value.category,
        format_label: digitalForm.value.format_label || null,
        description: digitalForm.value.description || null,
        price_amount:
            digitalForm.value.price_amount === '' || digitalForm.value.price_amount === null
                ? null
                : Number(digitalForm.value.price_amount),
        price_label: digitalForm.value.price_label || null,
        sort_order:
            digitalForm.value.sort_order === '' || digitalForm.value.sort_order === null
                ? null
                : Number(digitalForm.value.sort_order),
        is_published: digitalForm.value.is_published ? 1 : 0,
        features: cleanFeatures,
        external_url: digitalForm.value.external_url,
        external_label: digitalForm.value.external_label || 'Beli di Lynk.id',
        thumbnail: digitalForm.value.thumbnail,
    };

    const targetUrl = editingDigitalId.value
        ? `/admin/digital-products/${editingDigitalId.value}`
        : '/admin/digital-products';

    router.post(targetUrl, payload, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showDigitalForm.value = false;
            editingDigitalId.value = null;
        },
        onFinish: () => {
            isSubmittingDigital.value = false;
        },
    });
};

const toggleDigitalPublish = (product) => {
    if (!canUpdateDigital.value) {
        return;
    }

    router.patch(
        `/admin/digital-products/${product.id}/toggle-publish`,
        {},
        { preserveScroll: true }
    );
};

const deleteDigitalProduct = (product) => {
    if (!canDeleteDigital.value) {
        return;
    }

    if (!window.confirm(`Hapus produk digital "${product.name}" secara permanen?`)) {
        return;
    }

    router.delete(`/admin/digital-products/${product.id}`, {
        preserveScroll: true,
    });
};

const formatDisplayUrl = (url) => {
    if (!url) {
        return '—';
    }

    return url.replace(/^https?:\/\/(www\.)?/i, '');
};

const handleTopAddAction = () => {
    if (activeTab.value === 'digital-products' && canCreateDigital.value) {
        openCreateDigital();
        return;
    }

    if (canCreatePortfolio.value) {
        openCreatePortfolio();
        return;
    }

    if (canCreateDigital.value) {
        openCreateDigital();
    }
};
</script>

<template>
    <Head title="Manajemen Portofolio & Produk Digital" />

    <component :is="isMobileLayout ? AdminMobileLayout : AdminDesktopLayout">
        <div class="flex flex-col gap-6">
            <!-- Module Header & Top Controls -->
            <div class="flex flex-col gap-4">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Etalase &amp; Katalog Publik
                        </span>
                        <h1 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface mt-0.5 text-balance">
                            Manajemen Portofolio &amp; Produk Digital
                        </h1>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
                        <div class="relative flex-1 sm:w-72">
                            <span
                                class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                                aria-hidden="true"
                            >
                                search
                            </span>
                            <input
                                v-model="searchQuery"
                                type="search"
                                placeholder="Cari karya portofolio atau produk digital..."
                                aria-label="Cari portofolio atau produk digital"
                                class="w-full bg-surface text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                            >
                        </div>

                        <button
                            v-if="canCreatePortfolio || canCreateDigital"
                            type="button"
                            class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                            @click="handleTopAddAction"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
                            <span>
                                {{
                                    activeTab === 'digital-products'
                                        ? 'Tambah Produk Digital'
                                        : 'Tambah Karya Portofolio'
                                }}
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Tab Switcher -->
                <div
                    role="tablist"
                    aria-label="Bagian Konten Publik"
                    class="flex items-center gap-6 border-b border-border overflow-x-auto"
                >
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'portfolios'"
                        class="pb-2.5 border-b-2 font-label text-label-md whitespace-nowrap transition-colors duration-state-change"
                        :class="
                            activeTab === 'portfolios'
                                ? 'border-primary text-on-surface'
                                : 'border-transparent text-muted hover:text-on-surface'
                        "
                        @click="activeTab = 'portfolios'"
                    >
                        Portofolio Karya ({{ portfolios.length }})
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'digital-products'"
                        class="pb-2.5 border-b-2 font-label text-label-md whitespace-nowrap transition-colors duration-state-change"
                        :class="
                            activeTab === 'digital-products'
                                ? 'border-primary text-on-surface'
                                : 'border-transparent text-muted hover:text-on-surface'
                        "
                        @click="activeTab = 'digital-products'"
                    >
                        Produk Digital &amp; Tautan Eksternal ({{ digitalProducts.length }})
                    </button>
                </div>
            </div>

            <!-- Flash / Validation Status -->
            <div
                v-if="flashStatus || flashError || firstServerError"
                class="border border-deep-black bg-surface rounded-sm p-3.5 flex items-center justify-between gap-3"
                role="status"
            >
                <span class="font-body text-body-sm text-on-surface">
                    {{ flashStatus || flashError || firstServerError }}
                </span>
                <span class="font-mono text-label-sm text-muted uppercase">Status</span>
            </div>

            <!-- ================================================================ -->
            <!-- SECTION 1: PORTFOLIO MANAGEMENT (POR-01)                         -->
            <!-- ================================================================ -->
            <section v-if="activeTab === 'portfolios'" class="flex flex-col gap-5">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-on-surface" aria-hidden="true">
                            photo_library
                        </span>
                        <h2 class="font-headline text-headline-sm text-on-surface">
                            Karya Portofolio Terpublikasi &amp; Draf
                        </h2>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        <button
                            v-for="category in categoryFilters"
                            :key="category"
                            type="button"
                            class="px-3 py-1.5 rounded-sm font-label text-label-sm transition-colors duration-state-change"
                            :class="
                                selectedCategory === category
                                    ? 'bg-primary text-on-primary'
                                    : 'border border-border bg-surface text-secondary hover:bg-surface-container'
                            "
                            @click="selectedCategory = category"
                        >
                            {{ category }}
                        </button>
                    </div>
                </div>

                <!-- Create / Edit Portfolio Panel -->
                <form
                    v-if="showPortfolioForm && (canCreatePortfolio || canUpdatePortfolio)"
                    class="border-2 border-primary bg-surface rounded-sm p-5 flex flex-col gap-4"
                    @submit.prevent="submitPortfolioForm"
                >
                    <div class="flex items-center justify-between pb-3 border-b border-border">
                        <div class="flex flex-col">
                            <span class="font-mono text-label-sm text-muted uppercase">
                                {{ editingPortfolioId ? 'Sunting Portofolio' : 'Portofolio Baru' }}
                            </span>
                            <h3 class="font-title text-title-lg text-on-surface">
                                {{ editingPortfolioId ? 'Edit Detail Karya Portofolio' : 'Tambah Karya Portofolio' }}
                            </h3>
                        </div>
                        <button
                            type="button"
                            class="font-label text-label-sm text-muted hover:text-on-surface"
                            @click="showPortfolioForm = false"
                        >
                            Tutup
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="md:col-span-2 flex flex-col gap-1.5">
                            <label for="portfolio-title" class="font-label text-label-sm text-muted uppercase">
                                Judul Karya
                            </label>
                            <input
                                id="portfolio-title"
                                v-model="portfolioForm.title"
                                type="text"
                                required
                                placeholder="Contoh: Portal Inventaris Cabang Terpadu"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="portfolio-category" class="font-label text-label-sm text-muted uppercase">
                                Kategori Layanan
                            </label>
                            <select
                                id="portfolio-category"
                                v-model="portfolioForm.category"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                                <option
                                    v-for="cat in portfolioCategories"
                                    :key="cat"
                                    :value="cat"
                                >
                                    {{ cat }}
                                </option>
                            </select>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="portfolio-client-type" class="font-label text-label-sm text-muted uppercase">
                                Segmen Klien (Opsional)
                            </label>
                            <input
                                id="portfolio-client-type"
                                v-model="portfolioForm.client_type"
                                type="text"
                                placeholder="Perusahaan / Sekolah / UMKM"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="portfolio-year" class="font-label text-label-sm text-muted uppercase">
                                Tahun Proyek
                            </label>
                            <input
                                id="portfolio-year"
                                v-model="portfolioForm.project_year"
                                type="number"
                                min="2000"
                                max="2100"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface tabular-nums focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="portfolio-sort" class="font-label text-label-sm text-muted uppercase">
                                Urutan Tampil
                            </label>
                            <input
                                id="portfolio-sort"
                                v-model="portfolioForm.sort_order"
                                type="number"
                                min="1"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface tabular-nums focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <div class="md:col-span-2 flex flex-col gap-1.5">
                            <label for="portfolio-cover" class="font-label text-label-sm text-muted uppercase">
                                Gambar Sampul (JPG/PNG/WEBP, Maks. 5 MB)
                            </label>
                            <input
                                id="portfolio-cover"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="bg-surface-container border border-border rounded-sm px-3 py-1.5 font-body text-body-sm text-on-surface file:mr-3 file:border-0 file:bg-primary file:text-on-primary file:px-2.5 file:py-1 file:rounded-xs file:font-label file:text-label-sm"
                                @change="handlePortfolioFileChange"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="portfolio-live-status" class="font-label text-label-sm text-muted uppercase">
                                Status Website / Live
                            </label>
                            <select
                                id="portfolio-live-status"
                                v-model="portfolioForm.live_status"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                                <option
                                    v-for="option in portfolioLiveStatuses"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <div class="md:col-span-1 lg:col-span-3 flex flex-col gap-1.5">
                            <label for="portfolio-live-url" class="font-label text-label-sm text-muted uppercase">
                                Tautan Website Live / Demo
                            </label>
                            <template v-if="portfolioRequiresLiveUrl">
                                <input
                                    id="portfolio-live-url"
                                    v-model="portfolioForm.live_url"
                                    type="url"
                                    required
                                    :placeholder="
                                        portfolioForm.live_status === 'demo'
                                            ? 'https://demo.raffawstudio.id/nama-proyek'
                                            : 'https://website-klien.co.id'
                                    "
                                    class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                                <p v-if="serverErrors.live_url" class="font-body text-body-sm text-on-surface underline">
                                    {{ serverErrors.live_url }}
                                </p>
                                <p v-else class="font-body text-body-sm text-muted">
                                    Gunakan alamat lengkap dengan http:// atau https://. Tautan akan tampil di halaman publik sebagai bukti karya aktif.
                                </p>
                            </template>
                            <div
                                v-else
                                class="border border-dashed border-border bg-surface-container rounded-sm px-3 py-2 font-body text-body-sm text-muted"
                            >
                                <template v-if="portfolioForm.live_status === 'internal'">
                                    Proyek berstatus Sistem Internal / Privat tidak menyimpan URL publik agar keamanan sistem klien tetap terjaga.
                                </template>
                                <template v-else>
                                    Pilih Live Website Klien atau Live Demo Studio jika proyek ini memiliki website aktif yang dapat dikunjungi pengunjung.
                                </template>
                            </div>
                        </div>

                        <div class="md:col-span-4 flex flex-col gap-1.5">
                            <label for="portfolio-description" class="font-label text-label-sm text-muted uppercase">
                                Ringkasan Studi Kasus / Deskripsi Karya
                            </label>
                            <textarea
                                id="portfolio-description"
                                v-model="portfolioForm.description"
                                rows="2"
                                placeholder="Jelaskan ruang lingkup solusi, hasil, atau spesifikasi produksi..."
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4 pt-2 border-t border-border">
                        <div class="flex flex-wrap items-center gap-6">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input
                                    v-model="portfolioForm.is_featured"
                                    type="checkbox"
                                    class="rounded-xs border-border text-primary focus:ring-primary"
                                >
                                <span class="font-label text-label-sm text-on-surface">
                                    Tandai sebagai Karya Unggulan
                                </span>
                            </label>

                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input
                                    v-model="portfolioForm.is_published"
                                    type="checkbox"
                                    class="rounded-xs border-border text-primary focus:ring-primary"
                                >
                                <span class="font-label text-label-sm text-on-surface">
                                    Terbitkan di Website Publik
                                </span>
                            </label>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="px-3.5 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-container"
                                @click="showPortfolioForm = false"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="isSubmittingPortfolio"
                                class="px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50"
                            >
                                {{
                                    isSubmittingPortfolio
                                        ? 'Menyimpan...'
                                        : editingPortfolioId
                                            ? 'Simpan Perubahan'
                                            : 'Simpan Karya'
                                }}
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Empty State -->
                <div
                    v-if="filteredPortfolios.length === 0"
                    class="border border-dashed border-border bg-surface rounded-sm p-8 text-center flex flex-col items-center gap-2"
                >
                    <span class="font-title text-title-md text-on-surface">Belum ada karya portofolio</span>
                    <p class="font-body text-body-sm text-muted max-w-md">
                        Tidak ada karya portofolio yang cocok dengan filter kategori atau kata kunci pencarian saat ini.
                    </p>
                </div>

                <!-- 4-Column Portfolio Cards Grid -->
                <div
                    v-else
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 items-stretch"
                >
                    <article
                        v-for="item in filteredPortfolios"
                        :key="item.id"
                        class="bg-surface border border-border rounded-sm overflow-hidden flex flex-col justify-between"
                    >
                        <div>
                            <div class="aspect-[4/3] bg-surface-container border-b border-border overflow-hidden flex items-center justify-center">
                                <img
                                    v-if="item.cover_url"
                                    :src="item.cover_url"
                                    :alt="item.title"
                                    class="w-full h-full object-cover"
                                >
                                <div
                                    v-else
                                    class="w-full h-full flex flex-col items-center justify-center gap-1.5 text-muted p-4 text-center"
                                >
                                    <span class="material-symbols-outlined text-[28px]" aria-hidden="true">
                                        photo_library
                                    </span>
                                    <span class="font-mono text-label-sm uppercase">
                                        {{ item.category }}
                                    </span>
                                </div>
                            </div>

                            <div class="p-4 flex flex-col gap-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span
                                        v-if="item.is_published"
                                        class="px-2 py-0.5 bg-surface-inverse text-on-surface-inverse rounded-xs font-label text-label-sm"
                                    >
                                        Terbit
                                    </span>
                                    <span
                                        v-else
                                        class="px-2 py-0.5 border border-outline border-dashed bg-surface rounded-xs font-label text-label-sm text-muted"
                                    >
                                        Draf
                                    </span>

                                    <span class="font-mono text-label-sm text-muted">
                                        {{ item.is_featured ? 'Unggulan' : 'Reguler' }}
                                    </span>
                                </div>

                                <h3 class="font-title text-title-md text-on-surface">
                                    {{ item.title }}
                                </h3>

                                <p class="font-body text-body-sm text-muted">
                                    {{ item.category }}
                                    <template v-if="item.client_type">
                                        • {{ item.client_type }}
                                    </template>
                                    <template v-else-if="item.project_year">
                                        • {{ item.project_year }}
                                    </template>
                                </p>

                                <div
                                    v-if="item.live_status_label"
                                    class="pt-1 flex flex-wrap items-center gap-2"
                                >
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 px-2 py-0.5 border rounded-xs font-label text-label-sm shrink-0',
                                            liveStatusBadgeClass(item.live_status),
                                        ]"
                                    >
                                        <span
                                            v-if="item.live_status === 'live'"
                                            class="w-1.5 h-1.5 rounded-full bg-deep-black"
                                            aria-hidden="true"
                                        />
                                        <span>{{ item.live_status_label }}</span>
                                    </span>

                                    <a
                                        v-if="item.safe_live_url && ['live', 'demo'].includes(item.live_status)"
                                        :href="item.safe_live_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 font-mono text-label-sm text-secondary hover:text-on-surface hover:underline min-w-0"
                                    >
                                        <span class="truncate">{{ item.live_domain || formatDisplayUrl(item.safe_live_url) }}</span>
                                        <span class="material-symbols-outlined text-[13px] shrink-0" aria-hidden="true">
                                            open_in_new
                                        </span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="px-4 py-3 border-t border-border bg-surface-container flex items-center justify-between gap-2">
                            <button
                                v-if="canUpdatePortfolio"
                                type="button"
                                class="font-label text-label-sm text-on-surface hover:underline"
                                @click="openEditPortfolio(item)"
                            >
                                Edit Detail
                            </button>
                            <span v-else class="font-mono text-label-sm text-muted">
                                #{{ item.sort_order }}
                            </span>

                            <div class="flex items-center gap-3">
                                <button
                                    v-if="canUpdatePortfolio"
                                    type="button"
                                    class="font-label text-label-sm"
                                    :class="
                                        item.is_published
                                            ? 'text-muted hover:text-on-surface'
                                            : 'text-on-surface hover:underline'
                                    "
                                    @click="togglePortfolioPublish(item)"
                                >
                                    {{ item.is_published ? 'Sembunyikan' : 'Terbitkan' }}
                                </button>

                                <button
                                    v-if="canDeletePortfolio"
                                    type="button"
                                    aria-label="Hapus karya"
                                    class="text-muted hover:text-on-surface"
                                    @click="deletePortfolio(item)"
                                >
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">
                                        delete
                                    </span>
                                </button>
                            </div>
                        </div>
                    </article>
                </div>
            </section>

            <!-- ================================================================ -->
            <!-- SECTION 2: DIGITAL PRODUCT MANAGEMENT (DGP-01)                   -->
            <!-- ================================================================ -->
            <section
                v-if="activeTab === 'digital-products'"
                class="bg-surface border border-border rounded-sm overflow-hidden"
            >
                <div class="px-6 py-4 border-b border-border bg-surface-container flex flex-wrap items-center justify-between gap-4">
                    <div class="flex flex-col gap-0.5">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px] text-on-surface" aria-hidden="true">
                                inventory_2
                            </span>
                            <h2 class="font-title text-title-lg text-on-surface">
                                Katalog Produk Digital (Tautan Marketplace Eksternal)
                            </h2>
                        </div>
                        <p class="font-body text-body-sm text-muted">
                            Pembelian produk digital diarahkan ke halaman eksternal (Lynk.id) tanpa checkout internal.
                        </p>
                    </div>

                    <button
                        v-if="canCreateDigital"
                        type="button"
                        class="inline-flex items-center gap-1.5 border border-primary bg-surface text-on-surface rounded-sm px-3 py-1.5 font-label text-label-md hover:bg-surface-inverse hover:text-on-surface-inverse transition-colors duration-state-change"
                        @click="openCreateDigital"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
                        <span>Tambah Produk Digital</span>
                    </button>
                </div>

                <!-- Create / Edit Digital Product Panel -->
                <form
                    v-if="showDigitalForm && (canCreateDigital || canUpdateDigital)"
                    class="p-6 border-b border-border bg-surface flex flex-col gap-4"
                    @submit.prevent="submitDigitalForm"
                >
                    <div class="flex items-center justify-between pb-3 border-b border-border">
                        <div class="flex flex-col">
                            <span class="font-mono text-label-sm text-muted uppercase">
                                {{ editingDigitalId ? 'Sunting Produk Digital' : 'Produk Digital Baru' }}
                            </span>
                            <h3 class="font-title text-title-lg text-on-surface">
                                {{ editingDigitalId ? 'Edit Detail Produk Digital' : 'Tambah Produk Digital & Tautan Eksternal' }}
                            </h3>
                        </div>
                        <button
                            type="button"
                            class="font-label text-label-sm text-muted hover:text-on-surface"
                            @click="showDigitalForm = false"
                        >
                            Tutup
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <label for="digital-code" class="font-label text-label-sm text-muted uppercase">
                                Kode Produk {{ editingDigitalId ? '' : '(Otomatis jika kosong)' }}
                            </label>
                            <input
                                id="digital-code"
                                v-model="digitalForm.code"
                                type="text"
                                :required="Boolean(editingDigitalId)"
                                placeholder="DIG-004"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface uppercase focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <div class="md:col-span-2 flex flex-col gap-1.5">
                            <label for="digital-name" class="font-label text-label-sm text-muted uppercase">
                                Nama Produk Digital
                            </label>
                            <input
                                id="digital-name"
                                v-model="digitalForm.name"
                                type="text"
                                required
                                placeholder="Contoh: Kit Identitas Merek Minimalis — Vol. 03"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="digital-category" class="font-label text-label-sm text-muted uppercase">
                                Kategori Produk
                            </label>
                            <input
                                id="digital-category"
                                v-model="digitalForm.category"
                                type="text"
                                required
                                placeholder="Kit Desain / Dokumen Bisnis"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="digital-format" class="font-label text-label-sm text-muted uppercase">
                                Format / Paket File
                            </label>
                            <input
                                id="digital-format"
                                v-model="digitalForm.format_label"
                                type="text"
                                placeholder="Format Figma & PDF"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="digital-price" class="font-label text-label-sm text-muted uppercase">
                                Harga Nominal (IDR)
                            </label>
                            <input
                                id="digital-price"
                                v-model="digitalForm.price_amount"
                                type="number"
                                min="0"
                                placeholder="149000"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface tabular-nums focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="digital-price-label" class="font-label text-label-sm text-muted uppercase">
                                Label Harga Kustom (Opsional)
                            </label>
                            <input
                                id="digital-price-label"
                                v-model="digitalForm.price_label"
                                type="text"
                                placeholder="Kosongkan untuk format Rp otomatis"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="digital-thumbnail" class="font-label text-label-sm text-muted uppercase">
                                Thumbnail Produk (Opsional)
                            </label>
                            <input
                                id="digital-thumbnail"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="bg-surface-container border border-border rounded-sm px-3 py-1.5 font-body text-body-sm text-on-surface file:mr-3 file:border-0 file:bg-primary file:text-on-primary file:px-2.5 file:py-1 file:rounded-xs file:font-label file:text-label-sm"
                                @change="handleDigitalFileChange"
                            >
                        </div>

                        <div class="md:col-span-3 flex flex-col gap-1.5">
                            <label for="digital-external-url" class="font-label text-label-sm text-muted uppercase">
                                Tautan Pembelian Eksternal (Lynk.id / Marketplace Resmi)
                            </label>
                            <input
                                id="digital-external-url"
                                v-model="digitalForm.external_url"
                                type="url"
                                required
                                placeholder="https://lynk.id/raffawstudio/nama-produk"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="digital-external-label" class="font-label text-label-sm text-muted uppercase">
                                Label Tombol Eksternal
                            </label>
                            <input
                                id="digital-external-label"
                                v-model="digitalForm.external_label"
                                type="text"
                                placeholder="Beli di Lynk.id"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <div class="md:col-span-4 flex flex-col gap-1.5">
                            <label for="digital-description" class="font-label text-label-sm text-muted uppercase">
                                Deskripsi Singkat Produk Digital
                            </label>
                            <textarea
                                id="digital-description"
                                v-model="digitalForm.description"
                                rows="2"
                                placeholder="Jelaskan kegunaan dan isi paket produk digital..."
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            />
                        </div>

                        <!-- Dynamic Features List -->
                        <div class="md:col-span-4 flex flex-col gap-2">
                            <div class="flex items-center justify-between">
                                <span class="font-label text-label-sm text-muted uppercase">
                                    Daftar Fitur / Isi Paket Produk
                                </span>
                                <button
                                    type="button"
                                    class="font-label text-label-sm text-on-surface hover:underline"
                                    @click="addDigitalFeatureRow"
                                >
                                    + Tambah Baris Fitur
                                </button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                <div
                                    v-for="(feature, idx) in digitalForm.features"
                                    :key="idx"
                                    class="flex items-center gap-2"
                                >
                                    <input
                                        v-model="digitalForm.features[idx]"
                                        type="text"
                                        :placeholder="`Fitur ${idx + 1}`"
                                        class="flex-1 bg-surface-container border border-border rounded-sm px-3 py-1.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                    >
                                    <button
                                        type="button"
                                        aria-label="Hapus fitur"
                                        class="p-1.5 border border-border bg-surface rounded-xs text-muted hover:text-on-surface"
                                        @click="removeDigitalFeatureRow(idx)"
                                    >
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4 pt-3 border-t border-border">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input
                                v-model="digitalForm.is_published"
                                type="checkbox"
                                class="rounded-xs border-border text-primary focus:ring-primary"
                            >
                            <span class="font-label text-label-sm text-on-surface">
                                Tampilkan Produk di Katalog Publik
                            </span>
                        </label>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="px-3.5 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-container"
                                @click="showDigitalForm = false"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="isSubmittingDigital"
                                class="px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50"
                            >
                                {{
                                    isSubmittingDigital
                                        ? 'Menyimpan...'
                                        : editingDigitalId
                                            ? 'Simpan Perubahan'
                                            : 'Simpan Produk Digital'
                                }}
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Digital Products Table -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-border bg-surface text-muted font-label text-label-sm uppercase">
                                <th class="py-3 px-5">Produk Digital</th>
                                <th class="py-3 px-4">Kategori</th>
                                <th class="py-3 px-4 text-right">Harga</th>
                                <th class="py-3 px-4">Tautan Marketplace Eksternal</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border font-body text-body-sm">
                            <tr v-if="filteredDigitalProducts.length === 0">
                                <td colspan="6" class="py-8 px-5 text-center text-muted">
                                    Belum ada produk digital yang sesuai dengan kata kunci pencarian.
                                </td>
                            </tr>
                            <tr
                                v-for="product in filteredDigitalProducts"
                                :key="product.id"
                                class="hover:bg-surface-container"
                            >
                                <td class="py-3.5 px-5">
                                    <div class="flex items-center gap-3">
                                        <img
                                            v-if="product.thumbnail_url"
                                            :src="product.thumbnail_url"
                                            :alt="product.name"
                                            class="w-12 h-9 object-cover rounded-xs border border-border shrink-0"
                                        >
                                        <div
                                            v-else
                                            class="w-12 h-9 rounded-xs border border-border bg-surface-container flex items-center justify-center text-muted shrink-0"
                                        >
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">
                                                inventory_2
                                            </span>
                                        </div>

                                        <div class="flex flex-col">
                                            <span class="font-title text-title-md text-on-surface">
                                                {{ product.name }}
                                            </span>
                                            <span class="font-mono text-label-sm text-muted">
                                                {{ product.code }}
                                                <template v-if="product.format_label">
                                                    • {{ product.format_label }}
                                                </template>
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 text-secondary">
                                    {{ product.category }}
                                </td>

                                <td class="py-3.5 px-4 text-right font-mono text-mono-sm tabular-nums text-on-surface">
                                    {{ product.formatted_price }}
                                </td>

                                <td class="py-3.5 px-4 font-mono text-mono-sm text-secondary">
                                    <a
                                        v-if="product.external_url"
                                        :href="product.external_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 hover:text-on-surface hover:underline"
                                    >
                                        <span>{{ formatDisplayUrl(product.external_url) }}</span>
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">
                                            open_in_new
                                        </span>
                                    </a>
                                    <span v-else>—</span>
                                </td>

                                <td class="py-3.5 px-4">
                                    <span
                                        v-if="product.is_published"
                                        class="px-2 py-0.5 bg-surface-inverse text-on-surface-inverse rounded-xs font-label text-label-sm"
                                    >
                                        Aktif
                                    </span>
                                    <span
                                        v-else
                                        class="px-2 py-0.5 border border-outline border-dashed bg-surface rounded-xs font-label text-label-sm text-muted"
                                    >
                                        Nonaktif
                                    </span>
                                </td>

                                <td class="py-3.5 px-5 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button
                                            v-if="canUpdateDigital"
                                            type="button"
                                            class="px-2.5 py-1 border border-border bg-surface rounded-xs font-label text-label-sm text-on-surface hover:bg-surface-inverse hover:text-on-surface-inverse"
                                            @click="openEditDigital(product)"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            v-if="canUpdateDigital"
                                            type="button"
                                            class="px-2.5 py-1 border border-border bg-surface rounded-xs font-label text-label-sm text-muted hover:text-on-surface"
                                            @click="toggleDigitalPublish(product)"
                                        >
                                            {{ product.is_published ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                        <button
                                            v-if="canDeleteDigital"
                                            type="button"
                                            aria-label="Hapus produk digital"
                                            class="p-1 border border-border bg-surface rounded-xs text-muted hover:text-on-surface"
                                            @click="deleteDigitalProduct(product)"
                                        >
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">
                                                delete
                                            </span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </component>
</template>