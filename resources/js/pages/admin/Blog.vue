<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import AdminDesktopLayout from '../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    posts: {
        type: Array,
        default: () => [],
    },
    digitalProducts: {
        type: Array,
        default: () => [],
    },
    services: {
        type: Array,
        default: () => [],
    },
    blogCategories: {
        type: Array,
        default: () => [],
    },
});

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();

const authUser = computed(() => page.props.auth?.user ?? null);
const permissions = computed(() => page.props.auth?.permissions ?? []);
const flashStatus = computed(() => page.props.flash?.status ?? null);

const can = (permission) =>
    Boolean(authUser.value?.is_super_admin) || permissions.value.includes(permission);

// Filter & Pencarian Daftar Artikel
const searchQuery = ref('');
const statusFilter = ref('all'); // all | published | draft | featured
const categoryFilter = ref('all');

const publishedCount = computed(() => props.posts.filter((p) => p.is_published).length);
const draftCount = computed(() => props.posts.filter((p) => !p.is_published).length);
const totalViews = computed(() =>
    props.posts.reduce((sum, post) => sum + Number(post.views_count || 0), 0)
);
const totalAdSlots = computed(() =>
    props.posts.reduce((sum, post) => sum + (post.promotions?.length || 0), 0)
);

const filteredPosts = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.posts.filter((post) => {
        if (statusFilter.value === 'published' && !post.is_published) {
            return false;
        }
        if (statusFilter.value === 'draft' && post.is_published) {
            return false;
        }
        if (statusFilter.value === 'featured' && !post.is_featured) {
            return false;
        }
        if (categoryFilter.value !== 'all' && post.category !== categoryFilter.value) {
            return false;
        }

        if (!query) {
            return true;
        }

        return (
            post.title.toLowerCase().includes(query) ||
            post.slug.toLowerCase().includes(query) ||
            post.category.toLowerCase().includes(query) ||
            (post.focus_keywords || '').toLowerCase().includes(query)
        );
    });
});

// State Drawer Editor Artikel
const isEditorOpen = ref(false);
const editingPost = ref(null);
const activeEditorTab = ref('content'); // content | ads | seo
const coverPreviewUrl = ref(null);
const coverInputRef = ref(null);

const form = useForm({
    title: '',
    slug: '',
    category: props.blogCategories[0] || 'Tips Bisnis & UMKM',
    excerpt: '',
    content: '',
    cover_image: null,
    remove_cover_image: false,
    cover_alt_text: '',
    meta_title: '',
    meta_description: '',
    focus_keywords: '',
    is_featured: false,
    is_published: false,
    published_at: '',
    promotions: [],
});

const estimatedReadingMinutes = computed(() => {
    const clean = String(form.content || '')
        .replace(/<[^>]*>/g, ' ')
        .trim();
    if (!clean) {
        return 1;
    }
    const words = clean.split(/\s+/).filter(Boolean).length;
    return Math.max(1, Math.ceil(words / 200));
});

const previewSlug = computed(() => {
    const raw = String(form.slug || form.title || 'judul-artikel').trim().toLowerCase();
    const normalized = raw
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    return normalized || 'artikel-raffaw-studio';
});

const serpPreviewTitle = computed(() => {
    const custom = String(form.meta_title || '').trim();
    if (custom) {
        return custom;
    }
    const title = String(form.title || '').trim();
    return title ? `${title} — Raffaw Studio` : 'Judul Artikel Blog — Raffaw Studio';
});

const serpPreviewDescription = computed(() => {
    const custom = String(form.meta_description || '').trim();
    if (custom) {
        return custom;
    }
    const excerpt = String(form.excerpt || '').trim();
    if (excerpt) {
        return excerpt;
    }
    const body = String(form.content || '')
        .replace(/[#>*_-]+/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
    return body ? body.slice(0, 160) : 'Ringkasan artikel dan panduan solusi kreatif & digital dari Raffaw Studio.';
});

const resetEditorForm = () => {
    form.reset();
    form.clearErrors();
    form.title = '';
    form.slug = '';
    form.category = props.blogCategories[0] || 'Tips Bisnis & UMKM';
    form.excerpt = '';
    form.content = '';
    form.cover_image = null;
    form.remove_cover_image = false;
    form.cover_alt_text = '';
    form.meta_title = '';
    form.meta_description = '';
    form.focus_keywords = '';
    form.is_featured = false;
    form.is_published = false;
    form.published_at = '';
    form.promotions = [];
    coverPreviewUrl.value = null;
    if (coverInputRef.value) {
        coverInputRef.value.value = '';
    }
};

const openCreateModal = () => {
    if (!can('blog.create')) {
        return;
    }
    editingPost.value = null;
    activeEditorTab.value = 'content';
    resetEditorForm();
    isEditorOpen.value = true;
};

const openEditModal = (post) => {
    if (!can('blog.update')) {
        return;
    }
    editingPost.value = post;
    activeEditorTab.value = 'content';
    form.clearErrors();

    form.title = post.title || '';
    form.slug = post.slug || '';
    form.category = post.category || props.blogCategories[0] || 'Tips Bisnis & UMKM';
    form.excerpt = post.excerpt || '';
    form.content = post.content || '';
    form.cover_image = null;
    form.remove_cover_image = false;
    form.cover_alt_text = post.cover_alt_text || '';
    form.meta_title = post.meta_title || '';
    form.meta_description = post.meta_description || '';
    form.focus_keywords = post.focus_keywords || '';
    form.is_featured = Boolean(post.is_featured);
    form.is_published = Boolean(post.is_published);
    form.published_at = post.published_at || '';
    form.promotions = (post.promotions || []).map((promo, index) => ({
        promotable_type: promo.promotable_type || 'digital_product',
        digital_product_id: promo.digital_product_id ? Number(promo.digital_product_id) : '',
        service_id: promo.service_id ? Number(promo.service_id) : '',
        placement: promo.placement || 'in_article',
        headline_override: promo.headline_override || '',
        cta_label_override: promo.cta_label_override || '',
        sort_order: Number(promo.sort_order || index + 1),
    }));

    coverPreviewUrl.value = post.cover_image_url || null;
    if (coverInputRef.value) {
        coverInputRef.value.value = '';
    }
    isEditorOpen.value = true;
};

const closeEditorModal = () => {
    if (form.processing) {
        return;
    }
    isEditorOpen.value = false;
    editingPost.value = null;
};

const handleCoverChange = (event) => {
    const file = event.target.files?.[0] || null;
    form.cover_image = file;
    if (file) {
        form.remove_cover_image = false;
        coverPreviewUrl.value = URL.createObjectURL(file);
    }
};

const handleRemoveCover = () => {
    form.cover_image = null;
    form.remove_cover_image = true;
    coverPreviewUrl.value = null;
    if (coverInputRef.value) {
        coverInputRef.value.value = '';
    }
};

// Manajemen Slot Iklan Produk Digital & Layanan
const addPromotionSlot = () => {
    if (form.promotions.length >= 6) {
        return;
    }
    const defaultProductId = props.digitalProducts[0]?.id ?? '';
    const defaultServiceId = props.services[0]?.id ?? '';
    const hasDigital = Boolean(defaultProductId);

    form.promotions.push({
        promotable_type: hasDigital ? 'digital_product' : 'service',
        digital_product_id: hasDigital ? defaultProductId : '',
        service_id: hasDigital ? '' : defaultServiceId,
        placement: form.promotions.length === 0 ? 'in_article' : 'bottom_card',
        headline_override: '',
        cta_label_override: '',
        sort_order: form.promotions.length + 1,
    });
};

const removePromotionSlot = (index) => {
    form.promotions.splice(index, 1);
    form.promotions.forEach((item, idx) => {
        item.sort_order = idx + 1;
    });
};

const handlePromotionTypeChange = (promo) => {
    if (promo.promotable_type === 'digital_product') {
        promo.service_id = '';
        if (!promo.digital_product_id && props.digitalProducts[0]) {
            promo.digital_product_id = props.digitalProducts[0].id;
        }
    } else {
        promo.digital_product_id = '';
        if (!promo.service_id && props.services[0]) {
            promo.service_id = props.services[0].id;
        }
    }
};

const getPromoPreviewInfo = (promo) => {
    if (promo.promotable_type === 'digital_product') {
        const product = props.digitalProducts.find(
            (item) => Number(item.id) === Number(promo.digital_product_id)
        );
        if (!product) {
            return {
                badge: 'PRODUK DIGITAL',
                title: promo.headline_override || 'Pilih produk digital...',
                price: '—',
                cta: promo.cta_label_override || 'Dapatkan Produk Digital',
                available: false,
            };
        }
        return {
            badge: `PRODUK DIGITAL • ${product.category.toUpperCase()}`,
            title: promo.headline_override.trim() || product.name,
            price: product.formatted_price,
            cta: promo.cta_label_override.trim() || 'Dapatkan Produk Digital',
            available: product.is_published,
        };
    }

    const service = props.services.find(
        (item) => Number(item.id) === Number(promo.service_id)
    );
    if (!service) {
        return {
            badge: 'LAYANAN STUDIO',
            title: promo.headline_override || 'Pilih layanan studio...',
            price: '—',
            cta: promo.cta_label_override || 'Ajukan Layanan Ini',
            available: false,
        };
    }
    return {
        badge: `LAYANAN STUDIO • ${service.category_name.toUpperCase()}`,
        title: promo.headline_override.trim() || service.name,
        price: service.formatted_price,
        cta: promo.cta_label_override.trim() || 'Ajukan Layanan Ini',
        available: service.is_active,
    };
};

const submitForm = () => {
    const endpoint = editingPost.value
        ? `/admin/blog/${editingPost.value.id}`
        : '/admin/blog';

    form.transform((data) => ({
        ...data,
        is_featured: data.is_featured ? 1 : 0,
        is_published: data.is_published ? 1 : 0,
        remove_cover_image: data.remove_cover_image ? 1 : 0,
        promotions: (data.promotions || []).map((promo, idx) => ({
            promotable_type: promo.promotable_type,
            digital_product_id:
                promo.promotable_type === 'digital_product' && promo.digital_product_id
                    ? Number(promo.digital_product_id)
                    : null,
            service_id:
                promo.promotable_type === 'service' && promo.service_id
                    ? Number(promo.service_id)
                    : null,
            placement: promo.placement,
            headline_override: String(promo.headline_override || '').trim() || null,
            cta_label_override: String(promo.cta_label_override || '').trim() || null,
            sort_order: Number(promo.sort_order || idx + 1),
        })),
    })).post(endpoint, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            isEditorOpen.value = false;
            editingPost.value = null;
            resetEditorForm();
        },
        onError: (errors) => {
            const keys = Object.keys(errors);
            if (keys.some((k) => k.startsWith('promotions'))) {
                activeEditorTab.value = 'ads';
            } else if (
                keys.some((k) => ['meta_title', 'meta_description', 'focus_keywords'].includes(k))
            ) {
                activeEditorTab.value = 'seo';
            } else {
                activeEditorTab.value = 'content';
            }
        },
    });
};

// Toggle Publish & Konfirmasi Hapus
const togglingPostId = ref(null);
const togglePublish = (post) => {
    if (!can('blog.update') || togglingPostId.value === post.id) {
        return;
    }
    togglingPostId.value = post.id;
    router.patch(
        `/admin/blog/${post.id}/toggle-publish`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                togglingPostId.value = null;
            },
        }
    );
};

const postToDelete = ref(null);
const isDeleting = ref(false);

const confirmDelete = (post) => {
    if (!can('blog.delete')) {
        return;
    }
    postToDelete.value = post;
};

const executeDelete = () => {
    if (!postToDelete.value || isDeleting.value) {
        return;
    }
    isDeleting.value = true;
    router.delete(`/admin/blog/${postToDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            postToDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};

const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value || 0));
</script>

<template>
    <Head title="Kelola Blog & Iklan Produk — Admin Raffaw Studio" />

    <component :is="isMobileLayout ? AdminMobileLayout : AdminDesktopLayout">
        <div class="flex flex-col gap-6">
            <!-- HEADER HALAMAN -->
            <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-border pb-5">
                <div class="flex flex-col gap-1">
                    <span class="font-mono text-label-sm text-muted uppercase tracking-wider">
                        Katalog, Konten SEO &amp; Monetisasi
                    </span>
                    <h1 class="font-headline text-headline-md lg:text-headline-lg text-on-surface">
                        Blog &amp; Slot Iklan Produk
                    </h1>
                    <p class="font-body text-body-sm text-secondary max-w-2xl">
                        Kelola artikel edukasi untuk mendatangkan pengunjung organik sekaligus menyematkan banner promosi Produk Digital maupun Layanan Studio di dalam bacaan.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a
                        href="/blog"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 bg-surface text-on-surface border border-border rounded-sm font-label text-label-md hover:border-deep-black transition-colors duration-state-change"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">open_in_new</span>
                        <span>Lihat Blog Publik</span>
                    </a>

                    <button
                        v-if="can('blog.create')"
                        type="button"
                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                        @click="openCreateModal"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                        <span>Tulis Artikel Baru</span>
                    </button>
                </div>
            </header>

            <!-- NOTIFIKASI FLASH STATUS -->
            <div
                v-if="flashStatus"
                role="status"
                class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm px-4 py-3 flex items-center justify-between gap-3"
            >
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[18px] text-pure-white" aria-hidden="true">
                        check_circle
                    </span>
                    <span class="font-body text-body-sm text-pure-white">{{ flashStatus }}</span>
                </div>
            </div>

            <!-- RINGKASAN STATISTIK BLOG & SLOT IKLAN -->
            <section aria-label="Ringkasan Statistik Blog" class="grid grid-cols-2 lg:grid-cols-4 gap-3 lg:gap-4">
                <div class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-1">
                    <span class="font-mono text-label-sm text-muted uppercase">Total Artikel</span>
                    <p class="font-headline text-headline-md text-on-surface tabular-nums">
                        {{ formatNumber(posts.length) }}
                    </p>
                    <span class="font-body text-body-sm text-secondary">
                        {{ publishedCount }} terbit • {{ draftCount }} draf
                    </span>
                </div>

                <div class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-1">
                    <span class="font-mono text-label-sm text-muted uppercase">Artikel Terbit</span>
                    <p class="font-headline text-headline-md text-on-surface tabular-nums">
                        {{ formatNumber(publishedCount) }}
                    </p>
                    <span class="font-body text-body-sm text-secondary">
                        Terindeks di halaman /blog
                    </span>
                </div>

                <div class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-1">
                    <span class="font-mono text-label-sm text-muted uppercase">Total Pembaca</span>
                    <p class="font-headline text-headline-md text-on-surface tabular-nums">
                        {{ formatNumber(totalViews) }}
                    </p>
                    <span class="font-body text-body-sm text-secondary">
                        Akumulasi tayangan artikel
                    </span>
                </div>

                <div class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-1">
                    <span class="font-mono text-label-sm text-muted uppercase">Slot Iklan Aktif</span>
                    <p class="font-headline text-headline-md text-on-surface tabular-nums">
                        {{ formatNumber(totalAdSlots) }}
                    </p>
                    <span class="font-body text-body-sm text-secondary">
                        Banner produk &amp; layanan
                    </span>
                </div>
            </section>

            <!-- FILTER & PENCARIAN -->
            <section class="bg-surface border border-border rounded-sm p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        v-for="tab in [
                            { key: 'all', label: `Semua (${posts.length})` },
                            { key: 'published', label: `Terbit (${publishedCount})` },
                            { key: 'draft', label: `Draf (${draftCount})` },
                            { key: 'featured', label: 'Unggulan' },
                        ]"
                        :key="tab.key"
                        type="button"
                        :class="[
                            'min-h-[38px] px-3 py-1.5 rounded-sm font-label text-label-sm border transition-colors duration-state-change',
                            statusFilter === tab.key
                                ? 'bg-primary text-on-primary border-primary'
                                : 'bg-surface-container text-secondary border-border hover:text-on-surface hover:border-deep-black',
                        ]"
                        @click="statusFilter = tab.key"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    <select
                        v-model="categoryFilter"
                        aria-label="Filter kategori artikel"
                        class="min-h-[40px] bg-surface-container border border-border rounded-sm px-3 py-1.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                    >
                        <option value="all">Semua Kategori</option>
                        <option v-for="cat in blogCategories" :key="cat" :value="cat">
                            {{ cat }}
                        </option>
                    </select>

                    <div class="relative min-w-[240px]">
                        <span
                            class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                            aria-hidden="true"
                        >
                            search
                        </span>
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari judul, slug, kata kunci..."
                            aria-label="Cari artikel blog"
                            class="w-full min-h-[40px] bg-surface-container border border-border rounded-sm pl-9 pr-3 py-1.5 font-body text-body-sm text-on-surface placeholder:text-outline-variant focus:bg-surface focus:border-primary focus:outline-none"
                        >
                    </div>
                </div>
            </section>

            <!-- DAFTAR ARTIKEL BLOG -->
            <section v-if="filteredPosts.length === 0" class="bg-surface border border-border rounded-sm p-10 text-center flex flex-col items-center gap-3">
                <span class="material-symbols-outlined text-[36px] text-muted" aria-hidden="true">article</span>
                <div class="flex flex-col gap-1">
                    <h2 class="font-title text-title-md text-on-surface">Belum ada artikel yang cocok</h2>
                    <p class="font-body text-body-sm text-secondary max-w-md">
                        Ubah filter pencarian atau mulai tulis artikel baru untuk menarik trafik organik dan mempromosikan produk digital maupun layanan studio.
                    </p>
                </div>
                <button
                    v-if="can('blog.create')"
                    type="button"
                    class="mt-1 inline-flex items-center gap-1.5 min-h-[44px] px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary"
                    @click="openCreateModal"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                    <span>Tulis Artikel Pertama</span>
                </button>
            </section>

            <!-- TAMPILAN DESKTOP (TABEL TERSTRUKTUR) -->
            <section v-else-if="!isMobileLayout" class="bg-surface border border-border rounded-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-border bg-surface-container font-mono text-label-sm text-muted uppercase">
                                <th class="py-3 px-4">Artikel &amp; SEO</th>
                                <th class="py-3 px-4">Kategori &amp; Status</th>
                                <th class="py-3 px-4">Slot Iklan Produk/Layanan</th>
                                <th class="py-3 px-4 text-right">Performa</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="post in filteredPosts"
                                :key="post.id"
                                class="hover:bg-surface-container/60 transition-colors duration-state-change align-top"
                            >
                                <!-- Kolom Artikel -->
                                <td class="py-4 px-4 max-w-md">
                                    <div class="flex items-start gap-3">
                                        <div class="w-20 h-14 shrink-0 border border-border bg-surface-container rounded-xs overflow-hidden flex items-center justify-center">
                                            <img
                                                v-if="post.cover_image_url"
                                                :src="post.cover_image_url"
                                                :alt="post.cover_alt_text || post.title"
                                                class="w-full h-full object-cover grayscale"
                                            >
                                            <span v-else class="material-symbols-outlined text-[20px] text-muted" aria-hidden="true">
                                                image
                                            </span>
                                        </div>

                                        <div class="flex flex-col gap-1 min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span
                                                    v-if="post.is_featured"
                                                    class="px-1.5 py-0.5 bg-surface-inverse text-on-surface-inverse font-mono text-[10px] uppercase rounded-xs"
                                                >
                                                    Unggulan
                                                </span>
                                                <span class="font-mono text-label-sm text-muted truncate">
                                                    /blog/{{ post.slug }}
                                                </span>
                                            </div>
                                            <h2 class="font-title text-title-md text-on-surface line-clamp-2">
                                                {{ post.title }}
                                            </h2>
                                            <p v-if="post.excerpt" class="font-body text-body-sm text-secondary line-clamp-1">
                                                {{ post.excerpt }}
                                            </p>
                                            <span v-if="post.focus_keywords" class="font-mono text-[11px] text-muted">
                                                KW: {{ post.focus_keywords }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Kolom Kategori & Status -->
                                <td class="py-4 px-4">
                                    <div class="flex flex-col items-start gap-1.5">
                                        <span class="px-2 py-0.5 bg-surface-container border border-border rounded-xs font-label text-label-sm text-on-surface">
                                            {{ post.category }}
                                        </span>

                                        <span
                                            :class="[
                                                'inline-flex items-center gap-1 px-2 py-0.5 rounded-xs font-mono text-label-sm uppercase border',
                                                post.is_published
                                                    ? 'bg-primary text-on-primary border-primary'
                                                    : 'bg-surface text-secondary border-border',
                                            ]"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full" :class="post.is_published ? 'bg-pure-white' : 'bg-muted'" />
                                            {{ post.is_published ? 'Terbit' : 'Draf' }}
                                        </span>

                                        <span class="font-mono text-label-sm text-muted">
                                            {{ post.published_at_label }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Kolom Slot Iklan -->
                                <td class="py-4 px-4 max-w-xs">
                                    <div v-if="post.promotions && post.promotions.length > 0" class="flex flex-col gap-1.5">
                                        <div
                                            v-for="promo in post.promotions"
                                            :key="promo.id"
                                            class="border border-border bg-surface-container rounded-xs px-2.5 py-1.5 flex flex-col gap-0.5"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-mono text-[10px] uppercase text-muted">
                                                    {{ promo.promotable_type === 'digital_product' ? 'Produk Digital' : 'Layanan' }}
                                                    • {{ promo.placement === 'in_article' ? 'Tengah' : 'Akhir' }}
                                                </span>
                                                <span
                                                    v-if="!promo.target_available"
                                                    class="font-mono text-[10px] text-on-surface underline"
                                                >
                                                    Nonaktif
                                                </span>
                                            </div>
                                            <span class="font-label text-label-sm text-on-surface truncate">
                                                {{ promo.target_name }}
                                            </span>
                                        </div>
                                    </div>
                                    <span v-else class="font-body text-body-sm text-muted italic">
                                        Belum ada slot iklan
                                    </span>
                                </td>

                                <!-- Kolom Performa -->
                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    <div class="flex flex-col items-end gap-1">
                                        <span class="font-mono text-mono-sm text-on-surface font-semibold tabular-nums">
                                            {{ formatNumber(post.views_count) }} tayangan
                                        </span>
                                        <span class="font-mono text-label-sm text-muted tabular-nums">
                                            ~{{ post.reading_time_minutes }} mnt baca
                                        </span>
                                        <span class="font-body text-body-sm text-secondary">
                                            Oleh {{ post.author_name }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Kolom Aksi -->
                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a
                                            v-if="post.is_published"
                                            :href="`/blog/${post.slug}`"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            title="Buka artikel di tab baru"
                                            class="p-2 border border-border bg-surface text-on-surface rounded-xs hover:border-deep-black transition-colors"
                                        >
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">visibility</span>
                                        </a>

                                        <button
                                            v-if="can('blog.update')"
                                            type="button"
                                            class="px-2.5 py-1.5 border border-border bg-surface text-on-surface rounded-xs font-label text-label-sm hover:border-deep-black transition-colors"
                                            @click="openEditModal(post)"
                                        >
                                            Edit
                                        </button>

                                        <button
                                            v-if="can('blog.update')"
                                            type="button"
                                            :disabled="togglingPostId === post.id"
                                            class="px-2.5 py-1.5 border border-border bg-surface-container text-on-surface rounded-xs font-label text-label-sm hover:border-deep-black transition-colors disabled:opacity-50"
                                            @click="togglePublish(post)"
                                        >
                                            {{ post.is_published ? 'Jadikan Draf' : 'Terbitkan' }}
                                        </button>

                                        <button
                                            v-if="can('blog.delete')"
                                            type="button"
                                            aria-label="Hapus artikel"
                                            title="Hapus artikel"
                                            class="p-1.5 border border-border bg-surface text-secondary rounded-xs hover:border-deep-black hover:text-on-surface transition-colors"
                                            @click="confirmDelete(post)"
                                        >
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- TAMPILAN ADMIN MOBILE PWA (KARTU SENTUH) -->
            <section v-else class="flex flex-col gap-3">
                <article
                    v-for="post in filteredPosts"
                    :key="post.id"
                    class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                :class="[
                                    'px-2 py-0.5 rounded-xs font-mono text-label-sm uppercase border',
                                    post.is_published
                                        ? 'bg-primary text-on-primary border-primary'
                                        : 'bg-surface-container text-secondary border-border',
                                ]"
                            >
                                {{ post.is_published ? 'Terbit' : 'Draf' }}
                            </span>
                            <span class="px-2 py-0.5 bg-surface-container border border-border rounded-xs font-label text-label-sm text-on-surface">
                                {{ post.category }}
                            </span>
                            <span
                                v-if="post.is_featured"
                                class="px-2 py-0.5 bg-surface-inverse text-on-surface-inverse rounded-xs font-mono text-[10px] uppercase"
                            >
                                Unggulan
                            </span>
                        </div>
                        <span class="font-mono text-label-sm text-muted tabular-nums">
                            {{ formatNumber(post.views_count) }}x dibaca
                        </span>
                    </div>

                    <div class="flex items-start gap-3">
                        <div
                            v-if="post.cover_image_url"
                            class="w-16 h-16 shrink-0 border border-border bg-surface-container rounded-xs overflow-hidden"
                        >
                            <img
                                :src="post.cover_image_url"
                                :alt="post.cover_alt_text || post.title"
                                class="w-full h-full object-cover grayscale"
                            >
                        </div>
                        <div class="flex flex-col gap-1 min-w-0">
                            <h2 class="font-title text-title-md text-on-surface">
                                {{ post.title }}
                            </h2>
                            <span class="font-mono text-label-sm text-muted truncate">
                                /blog/{{ post.slug }} • ~{{ post.reading_time_minutes }} mnt
                            </span>
                        </div>
                    </div>

                    <!-- Ringkasan Slot Iklan pada Kartu Mobile -->
                    <div class="border-t border-border pt-2.5 flex flex-col gap-1.5">
                        <span class="font-mono text-[11px] text-muted uppercase">
                            Slot Iklan Produk/Layanan ({{ post.promotions?.length || 0 }})
                        </span>
                        <div v-if="post.promotions && post.promotions.length > 0" class="flex flex-wrap gap-1.5">
                            <span
                                v-for="promo in post.promotions"
                                :key="promo.id"
                                class="px-2 py-1 bg-surface-container border border-border rounded-xs font-label text-label-sm text-on-surface"
                            >
                                {{ promo.promotable_type === 'digital_product' ? 'Produk' : 'Layanan' }}:
                                {{ promo.target_name }}
                            </span>
                        </div>
                        <span v-else class="font-body text-body-sm text-muted">
                            Belum ada produk atau layanan yang diiklankan.
                        </span>
                    </div>

                    <!-- Tombol Aksi Sentuh Mobile -->
                    <div class="border-t border-border pt-3 grid grid-cols-3 gap-2">
                        <button
                            v-if="can('blog.update')"
                            type="button"
                            class="min-h-[44px] px-3 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-sm"
                            @click="openEditModal(post)"
                        >
                            Edit
                        </button>
                        <button
                            v-if="can('blog.update')"
                            type="button"
                            :disabled="togglingPostId === post.id"
                            class="min-h-[44px] px-3 py-2 border border-border bg-surface-container text-on-surface rounded-sm font-label text-label-sm disabled:opacity-50"
                            @click="togglePublish(post)"
                        >
                            {{ post.is_published ? 'Drafkan' : 'Terbitkan' }}
                        </button>
                        <button
                            v-if="can('blog.delete')"
                            type="button"
                            class="min-h-[44px] px-3 py-2 border border-border bg-surface text-secondary rounded-sm font-label text-label-sm"
                            @click="confirmDelete(post)"
                        >
                            Hapus
                        </button>
                    </div>
                </article>
            </section>
        </div>

        <!-- DRAWER / MODAL EDITOR ARTIKEL, SLOT IKLAN & SEO -->
        <div
            v-if="isEditorOpen"
            role="dialog"
            aria-modal="true"
            :aria-label="editingPost ? 'Edit Artikel Blog' : 'Tulis Artikel Blog Baru'"
            class="fixed inset-0 z-50 bg-pure-black/60 flex justify-end"
        >
            <div class="w-full max-w-4xl bg-surface h-full flex flex-col border-l border-deep-black overflow-hidden">
                <!-- Header Drawer -->
                <div class="shrink-0 px-5 lg:px-6 py-4 border-b border-border bg-surface flex items-center justify-between gap-3">
                    <div class="flex flex-col">
                        <span class="font-mono text-label-sm text-muted uppercase">
                            {{ editingPost ? `Sunting Artikel #${editingPost.id}` : 'Artikel Blog Baru' }}
                        </span>
                        <h2 class="font-title text-title-lg text-on-surface">
                            {{ editingPost ? editingPost.title : 'Tulis Artikel & Pasang Iklan Produk' }}
                        </h2>
                    </div>

                    <button
                        type="button"
                        aria-label="Tutup editor"
                        class="w-10 h-10 border border-border rounded-sm flex items-center justify-center text-on-surface hover:border-deep-black"
                        @click="closeEditorModal"
                    >
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                    </button>
                </div>

                <!-- Tab Navigasi Bagian Editor -->
                <div class="shrink-0 px-5 lg:px-6 border-b border-border bg-surface-container flex items-center gap-2 overflow-x-auto">
                    <button
                        v-for="tab in [
                            { key: 'content', icon: 'edit_note', label: '1. Konten & Sampul' },
                            { key: 'ads', icon: 'campaign', label: `2. Slot Iklan Produk (${form.promotions.length}/6)` },
                            { key: 'seo', icon: 'travel_explore', label: '3. Optimasi SEO' },
                        ]"
                        :key="tab.key"
                        type="button"
                        :class="[
                            'min-h-[44px] px-3.5 py-2.5 font-label text-label-md border-b-2 whitespace-nowrap inline-flex items-center gap-1.5 transition-colors',
                            activeEditorTab === tab.key
                                ? 'border-primary text-on-surface'
                                : 'border-transparent text-muted hover:text-on-surface',
                        ]"
                        @click="activeEditorTab = tab.key"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ tab.icon }}</span>
                        <span>{{ tab.label }}</span>
                    </button>
                </div>

                <!-- Body Form Scrollable -->
                <form class="flex-1 min-h-0 flex flex-col overflow-hidden" @submit.prevent="submitForm">
                    <div class="flex-1 min-h-0 overflow-y-auto p-5 lg:p-6 flex flex-col gap-5">
                        <!-- TAB 1: KONTEN & SAMPUL -->
                        <template v-if="activeEditorTab === 'content'">
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                                <label class="lg:col-span-8 flex flex-col gap-1.5">
                                    <span class="font-label text-label-sm text-on-surface uppercase">
                                        Judul Artikel <span class="text-on-surface">*</span>
                                    </span>
                                    <input
                                        v-model="form.title"
                                        type="text"
                                        required
                                        maxlength="200"
                                        placeholder="Contoh: Panduan Memilih Bahan Kemasan Stiker Anti Air untuk UMKM"
                                        class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-md text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                    >
                                    <span v-if="form.errors.title" class="font-body text-body-sm text-on-surface font-medium">
                                        {{ form.errors.title }}
                                    </span>
                                </label>

                                <label class="lg:col-span-4 flex flex-col gap-1.5">
                                    <span class="font-label text-label-sm text-on-surface uppercase">
                                        Kategori Artikel <span class="text-on-surface">*</span>
                                    </span>
                                    <input
                                        v-model="form.category"
                                        type="text"
                                        list="blog-category-options"
                                        required
                                        maxlength="100"
                                        placeholder="Pilih atau ketik kategori"
                                        class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                    >
                                    <datalist id="blog-category-options">
                                        <option v-for="cat in blogCategories" :key="cat" :value="cat" />
                                    </datalist>
                                    <span v-if="form.errors.category" class="font-body text-body-sm text-on-surface font-medium">
                                        {{ form.errors.category }}
                                    </span>
                                </label>
                            </div>

                            <label class="flex flex-col gap-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-label text-label-sm text-on-surface uppercase">
                                        Slug URL (Opsional — Otomatis dari Judul)
                                    </span>
                                    <span class="font-mono text-label-sm text-muted">
                                        Pratinjau: /blog/{{ previewSlug }}
                                    </span>
                                </div>
                                <input
                                    v-model="form.slug"
                                    type="text"
                                    maxlength="220"
                                    placeholder="panduan-memilih-bahan-kemasan-stiker"
                                    class="min-h-[42px] bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                                <span v-if="form.errors.slug" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ form.errors.slug }}
                                </span>
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-label text-label-sm text-on-surface uppercase">
                                    Ringkasan Singkat (Excerpt)
                                </span>
                                <textarea
                                    v-model="form.excerpt"
                                    rows="2"
                                    maxlength="1000"
                                    placeholder="Ringkasan 1–2 kalimat yang tampil pada kartu daftar artikel blog."
                                    class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                />
                                <span v-if="form.errors.excerpt" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ form.errors.excerpt }}
                                </span>
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-label text-label-sm text-on-surface uppercase">
                                        Isi Artikel Lengkap <span class="text-on-surface">*</span>
                                    </span>
                                    <span class="font-mono text-label-sm text-muted tabular-nums">
                                        Estimasi baca: ~{{ estimatedReadingMinutes }} menit
                                    </span>
                                </div>
                                <textarea
                                    v-model="form.content"
                                    rows="11"
                                    required
                                    placeholder="Tulis isi artikel edukasi di sini. Gunakan baris baru antar paragraf dan awali subjudul dengan ## Nama Subjudul. Slot iklan 'Tengah Artikel' akan otomatis disisipkan di pertengahan paragraf."
                                    class="bg-surface-container border border-border rounded-sm px-3.5 py-2.5 font-body text-body-md text-on-surface leading-relaxed focus:bg-surface focus:border-primary focus:outline-none"
                                />
                                <span v-if="form.errors.content" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ form.errors.content }}
                                </span>
                            </label>

                            <!-- Gambar Sampul & Alt Text -->
                            <div class="border border-border bg-surface-container rounded-sm p-4 flex flex-col gap-3">
                                <span class="font-mono text-label-sm text-muted uppercase">Gambar Sampul Artikel</span>

                                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                                    <div class="lg:col-span-5">
                                        <div class="aspect-[16/9] border border-border bg-surface rounded-xs overflow-hidden flex items-center justify-center">
                                            <img
                                                v-if="coverPreviewUrl"
                                                :src="coverPreviewUrl"
                                                :alt="form.cover_alt_text || form.title || 'Pratinjau sampul'"
                                                class="w-full h-full object-cover grayscale"
                                            >
                                            <div v-else class="flex flex-col items-center gap-1 text-muted p-4 text-center">
                                                <span class="material-symbols-outlined text-[24px]" aria-hidden="true">image</span>
                                                <span class="font-mono text-label-sm">Belum ada sampul (1200×630 px)</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="lg:col-span-7 flex flex-col gap-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <input
                                                ref="coverInputRef"
                                                type="file"
                                                accept="image/jpeg,image/png,image/webp"
                                                class="font-body text-body-sm text-on-surface file:mr-3 file:py-2 file:px-3 file:rounded-xs file:border file:border-border file:bg-surface file:font-label file:text-label-sm file:text-on-surface hover:file:border-deep-black"
                                                @change="handleCoverChange"
                                            >
                                            <button
                                                v-if="coverPreviewUrl"
                                                type="button"
                                                class="px-3 py-1.5 border border-border bg-surface text-secondary rounded-xs font-label text-label-sm hover:text-on-surface hover:border-deep-black"
                                                @click="handleRemoveCover"
                                            >
                                                Hapus Sampul
                                            </button>
                                        </div>
                                        <span v-if="form.errors.cover_image" class="font-body text-body-sm text-on-surface font-medium">
                                            {{ form.errors.cover_image }}
                                        </span>

                                        <label class="flex flex-col gap-1">
                                            <span class="font-label text-label-sm text-on-surface uppercase">
                                                Teks Alternatif Gambar (Alt Text SEO)
                                            </span>
                                            <input
                                                v-model="form.cover_alt_text"
                                                type="text"
                                                maxlength="200"
                                                placeholder="Deskripsi singkat gambar sampul untuk mesin pencari"
                                                class="min-h-[40px] bg-surface border border-border rounded-sm px-3 py-1.5 font-body text-body-sm text-on-surface focus:border-primary focus:outline-none"
                                            >
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Pengaturan Publikasi -->
                            <div class="border border-border bg-surface rounded-sm p-4 grid grid-cols-1 lg:grid-cols-3 gap-4 items-center">
                                <label class="flex items-start gap-2.5 cursor-pointer">
                                    <input
                                        v-model="form.is_published"
                                        type="checkbox"
                                        class="mt-1 w-4 h-4 accent-deep-black"
                                    >
                                    <span class="flex flex-col">
                                        <span class="font-label text-label-md text-on-surface">Terbitkan Artikel</span>
                                        <span class="font-body text-body-sm text-muted">Tampilkan ke pengunjung di /blog</span>
                                    </span>
                                </label>

                                <label class="flex items-start gap-2.5 cursor-pointer">
                                    <input
                                        v-model="form.is_featured"
                                        type="checkbox"
                                        class="mt-1 w-4 h-4 accent-deep-black"
                                    >
                                    <span class="flex flex-col">
                                        <span class="font-label text-label-md text-on-surface">Tandai Unggulan</span>
                                        <span class="font-body text-body-sm text-muted">Prioritaskan di bagian atas blog</span>
                                    </span>
                                </label>

                                <label class="flex flex-col gap-1">
                                    <span class="font-label text-label-sm text-on-surface uppercase">
                                        Tanggal Terbit (Opsional)
                                    </span>
                                    <input
                                        v-model="form.published_at"
                                        type="datetime-local"
                                        class="min-h-[40px] bg-surface-container border border-border rounded-sm px-3 py-1.5 font-mono text-label-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                    >
                                </label>
                            </div>
                        </template>

                        <!-- TAB 2: SLOT IKLAN PRODUK DIGITAL & LAYANAN STUDIO -->
                        <template v-else-if="activeEditorTab === 'ads'">
                            <div class="bg-surface-container border border-border rounded-sm p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex flex-col gap-1">
                                    <h3 class="font-title text-title-md text-on-surface">
                                        Iklan Produk &amp; Layanan di Dalam Artikel
                                    </h3>
                                    <p class="font-body text-body-sm text-secondary">
                                        Tambahkan hingga 6 promosi Produk Digital atau Layanan Studio yang relevan dengan topik bacaan.
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    :disabled="form.promotions.length >= 6"
                                    class="shrink-0 inline-flex items-center justify-center gap-1.5 min-h-[42px] px-3.5 py-2 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary disabled:opacity-50"
                                    @click="addPromotionSlot"
                                >
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                                    <span>Tambah Slot Iklan</span>
                                </button>
                            </div>

                            <div
                                v-if="form.promotions.length === 0"
                                class="border border-dashed border-border rounded-sm p-8 text-center flex flex-col items-center gap-2"
                            >
                                <span class="material-symbols-outlined text-[32px] text-muted" aria-hidden="true">campaign</span>
                                <p class="font-title text-title-md text-on-surface">Belum ada slot iklan pada artikel ini</p>
                                <p class="font-body text-body-sm text-secondary max-w-md">
                                    Klik tombol <strong>Tambah Slot Iklan</strong> untuk menyisipkan banner Produk Digital (tautan Lynk.id) atau Layanan Studio (formulir pengajuan) di tengah maupun akhir artikel.
                                </p>
                            </div>

                            <div v-else class="flex flex-col gap-4">
                                <div
                                    v-for="(promo, idx) in form.promotions"
                                    :key="idx"
                                    class="border border-border bg-surface rounded-sm p-4 flex flex-col gap-4"
                                >
                                    <div class="flex items-center justify-between gap-2 border-b border-border pb-2.5">
                                        <span class="font-mono text-label-sm text-on-surface uppercase font-semibold">
                                            Slot Iklan #{{ idx + 1 }}
                                        </span>
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 border border-border rounded-xs font-label text-label-sm text-secondary hover:text-on-surface hover:border-deep-black"
                                            @click="removePromotionSlot(idx)"
                                        >
                                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">delete</span>
                                            <span>Hapus Slot</span>
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
                                        <label class="flex flex-col gap-1">
                                            <span class="font-label text-label-sm text-on-surface uppercase">Jenis Item</span>
                                            <select
                                                v-model="promo.promotable_type"
                                                class="min-h-[42px] bg-surface-container border border-border rounded-sm px-3 py-1.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                                @change="handlePromotionTypeChange(promo)"
                                            >
                                                <option value="digital_product">Produk Digital (Lynk.id)</option>
                                                <option value="service">Layanan Studio (/ajukan)</option>
                                            </select>
                                        </label>

                                        <label v-if="promo.promotable_type === 'digital_product'" class="flex flex-col gap-1">
                                            <span class="font-label text-label-sm text-on-surface uppercase">
                                                Pilih Produk Digital
                                            </span>
                                            <select
                                                v-model="promo.digital_product_id"
                                                class="min-h-[42px] bg-surface-container border border-border rounded-sm px-3 py-1.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                            >
                                                <option value="">-- Pilih Produk Digital --</option>
                                                <option
                                                    v-for="product in digitalProducts"
                                                    :key="product.id"
                                                    :value="product.id"
                                                >
                                                    {{ product.code }} — {{ product.name }} ({{ product.formatted_price }})
                                                    {{ product.is_published ? '' : ' [Draf]' }}
                                                </option>
                                            </select>
                                            <span
                                                v-if="form.errors[`promotions.${idx}.digital_product_id`]"
                                                class="font-body text-body-sm text-on-surface font-medium"
                                            >
                                                {{ form.errors[`promotions.${idx}.digital_product_id`] }}
                                            </span>
                                        </label>

                                        <label v-else class="flex flex-col gap-1">
                                            <span class="font-label text-label-sm text-on-surface uppercase">
                                                Pilih Layanan Studio
                                            </span>
                                            <select
                                                v-model="promo.service_id"
                                                class="min-h-[42px] bg-surface-container border border-border rounded-sm px-3 py-1.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                            >
                                                <option value="">-- Pilih Layanan Studio --</option>
                                                <option
                                                    v-for="service in services"
                                                    :key="service.id"
                                                    :value="service.id"
                                                >
                                                    {{ service.code }} — {{ service.name }} ({{ service.formatted_price }})
                                                    {{ service.is_active ? '' : ' [Nonaktif]' }}
                                                </option>
                                            </select>
                                            <span
                                                v-if="form.errors[`promotions.${idx}.service_id`]"
                                                class="font-body text-body-sm text-on-surface font-medium"
                                            >
                                                {{ form.errors[`promotions.${idx}.service_id`] }}
                                            </span>
                                        </label>

                                        <label class="flex flex-col gap-1">
                                            <span class="font-label text-label-sm text-on-surface uppercase">
                                                Posisi Banner di Artikel
                                            </span>
                                            <select
                                                v-model="promo.placement"
                                                class="min-h-[42px] bg-surface-container border border-border rounded-sm px-3 py-1.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                            >
                                                <option value="in_article">Tengah Artikel (In-Article Banner)</option>
                                                <option value="bottom_card">Kartu Akhir Artikel (Bottom Card)</option>
                                            </select>
                                        </label>
                                    </div>

                                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
                                        <label class="flex flex-col gap-1">
                                            <span class="font-label text-label-sm text-on-surface uppercase">
                                                Judul Promo Kustom (Opsional)
                                            </span>
                                            <input
                                                v-model="promo.headline_override"
                                                type="text"
                                                maxlength="180"
                                                placeholder="Kosongkan untuk memakai nama produk/layanan asli"
                                                class="min-h-[40px] bg-surface-container border border-border rounded-sm px-3 py-1.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                            >
                                        </label>

                                        <label class="flex flex-col gap-1">
                                            <span class="font-label text-label-sm text-on-surface uppercase">
                                                Teks Tombol CTA Kustom (Opsional)
                                            </span>
                                            <input
                                                v-model="promo.cta_label_override"
                                                type="text"
                                                maxlength="80"
                                                placeholder="Contoh: Unduh Template / Konsultasi Gratis"
                                                class="min-h-[40px] bg-surface-container border border-border rounded-sm px-3 py-1.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                            >
                                        </label>
                                    </div>

                                    <!-- Pratinjau Tampilan Banner Iklan -->
                                    <div class="border border-deep-black bg-surface-container rounded-sm p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="flex flex-col gap-0.5">
                                            <span class="font-mono text-[10px] text-muted uppercase">
                                                PRATINJAU ({{ promo.placement === 'in_article' ? 'TENGAH ARTIKEL' : 'AKHIR ARTIKEL' }}) •
                                                {{ getPromoPreviewInfo(promo).badge }}
                                            </span>
                                            <p class="font-title text-title-md text-on-surface">
                                                {{ getPromoPreviewInfo(promo).title }}
                                            </p>
                                            <span class="font-mono text-label-sm text-secondary">
                                                {{ getPromoPreviewInfo(promo).price }}
                                            </span>
                                        </div>
                                        <span class="shrink-0 px-3 py-1.5 bg-primary text-on-primary rounded-xs font-label text-label-sm text-center">
                                            {{ getPromoPreviewInfo(promo).cta }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- TAB 3: OPTIMASI SEO & PRATINJAU GOOGLE SERP -->
                        <template v-else>
                            <div class="border border-deep-black bg-surface-container rounded-sm p-4 flex flex-col gap-1.5">
                                <span class="font-mono text-[11px] text-muted uppercase">
                                    Pratinjau Hasil Pencarian Google (SERP Preview)
                                </span>
                                <span class="font-mono text-label-sm text-secondary truncate">
                                    https://raffawstudio.id/blog/{{ previewSlug }}
                                </span>
                                <p class="font-title text-title-lg text-on-surface line-clamp-1">
                                    {{ serpPreviewTitle }}
                                </p>
                                <p class="font-body text-body-sm text-secondary line-clamp-2">
                                    {{ serpPreviewDescription }}
                                </p>
                            </div>

                            <label class="flex flex-col gap-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-label text-label-sm text-on-surface uppercase">
                                        Meta Title SEO (Opsional)
                                    </span>
                                    <span class="font-mono text-label-sm text-muted tabular-nums">
                                        {{ (form.meta_title || '').length }} / 60 karakter optimal
                                    </span>
                                </div>
                                <input
                                    v-model="form.meta_title"
                                    type="text"
                                    maxlength="180"
                                    placeholder="Kosongkan untuk otomatis memakai Judul Artikel"
                                    class="min-h-[42px] bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                                <span v-if="form.errors.meta_title" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ form.errors.meta_title }}
                                </span>
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-label text-label-sm text-on-surface uppercase">
                                        Meta Description SEO (Opsional)
                                    </span>
                                    <span class="font-mono text-label-sm text-muted tabular-nums">
                                        {{ (form.meta_description || '').length }} / 160 karakter optimal
                                    </span>
                                </div>
                                <textarea
                                    v-model="form.meta_description"
                                    rows="3"
                                    maxlength="320"
                                    placeholder="Deskripsi singkat yang menarik klik pembaca di halaman pencarian Google."
                                    class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                />
                                <span v-if="form.errors.meta_description" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ form.errors.meta_description }}
                                </span>
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-label text-label-sm text-on-surface uppercase">
                                    Kata Kunci Target (Focus Keywords)
                                </span>
                                <input
                                    v-model="form.focus_keywords"
                                    type="text"
                                    maxlength="255"
                                    placeholder="Contoh: cetak stiker label kemasan, jasa desain logo umkm, website sekolah"
                                    class="min-h-[42px] bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                                <span v-if="form.errors.focus_keywords" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ form.errors.focus_keywords }}
                                </span>
                            </label>
                        </template>
                    </div>

                    <!-- Footer Tombol Simpan Drawer -->
                    <div class="shrink-0 px-5 lg:px-6 py-3.5 border-t border-border bg-surface-container flex items-center justify-between gap-3">
                        <button
                            type="button"
                            :disabled="form.processing"
                            class="min-h-[44px] px-4 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md hover:border-deep-black disabled:opacity-50"
                            @click="closeEditorModal"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="min-h-[44px] px-5 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50 inline-flex items-center gap-2"
                        >
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>
                            <span>
                                {{ form.processing ? 'Menyimpan...' : (editingPost ? 'Simpan Perubahan' : 'Simpan Artikel') }}
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL KONFIRMASI HAPUS ARTIKEL -->
        <div
            v-if="postToDelete"
            role="dialog"
            aria-modal="true"
            aria-label="Konfirmasi Hapus Artikel"
            class="fixed inset-0 z-50 bg-pure-black/60 flex items-center justify-center p-4"
        >
            <div class="w-full max-w-md bg-surface border border-deep-black rounded-sm p-6 flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <span class="font-mono text-label-sm text-muted uppercase">Konfirmasi Penghapusan</span>
                    <h2 class="font-title text-title-lg text-on-surface">
                        Hapus Artikel Blog?
                    </h2>
                    <p class="font-body text-body-sm text-secondary">
                        Artikel <strong>"{{ postToDelete.title }}"</strong> beserta seluruh konfigurasi slot iklan produk/layanan di dalamnya akan dihapus permanen.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-border">
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="min-h-[42px] px-4 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md hover:border-deep-black"
                        @click="postToDelete = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="min-h-[42px] px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50"
                        @click="executeDelete"
                    >
                        {{ isDeleting ? 'Menghapus...' : 'Ya, Hapus Artikel' }}
                    </button>
                </div>
            </div>
        </div>
    </component>
</template>