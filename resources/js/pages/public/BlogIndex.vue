<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import PublicDesktopLayout from '../../layouts/public/PublicDesktopLayout.vue';
import PublicMobileLayout from '../../layouts/public/PublicMobileLayout.vue';

const props = defineProps({
    posts: {
        type: Array,
        default: () => [],
    },
    featuredPost: {
        type: Object,
        default: null,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    selectedCategory: {
        type: String,
        default: 'Semua',
    },
    initialSearch: {
        type: String,
        default: '',
    },
});

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});

const activeCategory = ref(props.selectedCategory || 'Semua');
const searchQuery = ref(props.initialSearch || '');
const failedImages = ref({});

const categoryTabs = computed(() => ['Semua', ...props.categories]);

const filteredPosts = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.posts.filter((post) => {
        const matchCategory =
            activeCategory.value === 'Semua' || post.category === activeCategory.value;

        if (!matchCategory) {
            return false;
        }

        if (!query) {
            return true;
        }

        return (
            post.title.toLowerCase().includes(query) ||
            post.category.toLowerCase().includes(query) ||
            (post.excerpt || '').toLowerCase().includes(query)
        );
    });
});

const handleImageError = (postId) => {
    failedImages.value = {
        ...failedImages.value,
        [postId]: true,
    };
};

const resetFilters = () => {
    activeCategory.value = 'Semua';
    searchQuery.value = '';
};

const formatViews = (count) => new Intl.NumberFormat('id-ID').format(Number(count || 0));
</script>

<template>
    <Head>
        <title>Blog &amp; Wawasan Kreatif Digital — {{ siteSettings.studio_name || 'Raffaw Studio' }}</title>
        <meta
            name="description"
            content="Artikel panduan percetakan kemasan, desain identitas merek, pengembangan website, dan solusi digital praktis untuk UMKM, sekolah, dan institusi."
        >
    </Head>

    <component :is="isMobileLayout ? PublicMobileLayout : PublicDesktopLayout">
        <div class="max-w-7xl mx-auto px-5 lg:px-8 py-8 lg:py-16 flex flex-col gap-8 lg:gap-10">
            <!-- 1. HERO / HEADER EDITORIAL -->
            <section
                data-motion-section
                class="border-b border-border pb-6 lg:pb-8 flex flex-col lg:flex-row lg:items-end justify-between gap-6"
            >
                <div class="flex flex-col gap-2 max-w-2xl">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Jurnal &amp; Panduan Praktis • {{ siteSettings.studio_name || 'Raffaw Studio' }}
                    </span>
                    <h1 class="font-display text-display-md-mobile lg:text-display-lg text-on-surface text-balance">
                        Wawasan Cetak, Desain, &amp; Sistem Digital.
                    </h1>
                    <p class="font-body text-body-md text-secondary text-pretty">
                        Catatan teknis, studi kasus, dan panduan langkah demi langkah untuk membantu pelaku UMKM, lembaga pendidikan, dan perusahaan mengambil keputusan visual maupun teknologi yang tepat.
                    </p>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="border border-border bg-surface-container rounded-sm px-4 py-3">
                        <span class="font-mono text-mono-sm text-muted uppercase block">
                            Arsip Publikasi
                        </span>
                        <span class="font-headline text-headline-sm text-on-surface tabular-nums">
                            {{ posts.length }} Artikel
                        </span>
                    </div>
                </div>
            </section>

            <!-- 2. ARTIKEL SOROTAN (FEATURED POST) -->
            <section
                v-if="featuredPost && activeCategory === 'Semua' && searchQuery.trim() === ''"
                data-motion-section
                aria-label="Artikel Sorotan"
            >
                <article class="bg-surface border border-deep-black rounded-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12">
                    <div class="lg:col-span-5 aspect-[16/10] lg:aspect-auto border-b lg:border-b-0 lg:border-r border-border bg-surface-container overflow-hidden flex items-center justify-center min-h-[220px]">
                        <img
                            v-if="featuredPost.cover_image_url && !failedImages[featuredPost.id]"
                            :src="featuredPost.cover_image_url"
                            :alt="featuredPost.cover_alt_text"
                            class="w-full h-full object-cover grayscale"
                            @error="handleImageError(featuredPost.id)"
                        >
                        <div v-else class="p-8 flex flex-col items-center justify-center gap-2 text-center text-muted">
                            <span class="material-symbols-outlined text-[32px]" aria-hidden="true">
                                auto_stories
                            </span>
                            <span class="font-mono text-mono-sm uppercase tracking-wider">
                                {{ featuredPost.category }}
                            </span>
                        </div>
                    </div>

                    <div class="lg:col-span-7 p-6 lg:p-10 flex flex-col justify-between gap-6">
                        <div class="flex flex-col gap-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 bg-surface-inverse text-on-surface-inverse font-mono text-label-sm uppercase rounded-xs">
                                    Artikel Pilihan
                                </span>
                                <span class="font-mono text-mono-sm text-muted">
                                    {{ featuredPost.category }}
                                </span>
                                <span class="font-mono text-mono-sm text-muted">•</span>
                                <span class="font-mono text-mono-sm text-muted tabular-nums">
                                    {{ featuredPost.reading_time_minutes }} menit baca
                                </span>
                            </div>

                            <h2 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface text-balance">
                                <Link
                                    :href="`/blog/${featuredPost.slug}`"
                                    class="hover:underline"
                                >
                                    {{ featuredPost.title }}
                                </Link>
                            </h2>

                            <p class="font-body text-body-md text-secondary line-clamp-3">
                                {{ featuredPost.excerpt }}
                            </p>
                        </div>

                        <div class="pt-4 border-t border-border flex flex-wrap items-center justify-between gap-4">
                            <div class="flex items-center gap-2 font-mono text-mono-sm text-muted">
                                <span>{{ featuredPost.author_name }}</span>
                                <span>•</span>
                                <span>{{ featuredPost.published_at_label }}</span>
                            </div>

                            <Link
                                :href="`/blog/${featuredPost.slug}`"
                                class="group min-h-[44px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary rounded-sm px-5 py-2.5 font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                            >
                                <span>Baca Selengkapnya</span>
                                <span
                                    class="material-symbols-outlined text-[18px] transition-transform duration-200 group-hover:translate-x-1"
                                    aria-hidden="true"
                                >
                                    arrow_forward
                                </span>
                            </Link>
                        </div>
                    </div>
                </article>
            </section>

            <!-- 3. FILTER KATEGORI & PENCARIAN -->
            <section
                data-motion-section
                aria-label="Filter Artikel Blog"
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
                        placeholder="Cari topik, panduan, kategori..."
                        aria-label="Cari artikel blog"
                        class="w-full min-h-[40px] pl-9 pr-3 py-2 border border-border bg-surface text-on-surface rounded-sm font-body text-body-sm focus:border-deep-black focus:outline-none"
                    >
                </div>
            </section>

            <!-- 4. DAFTAR ARTIKEL BLOG -->
            <section data-motion-section aria-label="Daftar Artikel Blog">
                <div
                    v-if="filteredPosts.length > 0"
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch"
                >
                    <article
                        v-for="post in filteredPosts"
                        :key="`${activeCategory}-${post.id}`"
                        data-motion-stagger
                        class="group bg-surface border border-border rounded-sm overflow-hidden flex flex-col justify-between transition-all duration-200 hover:border-deep-black hover:-translate-y-0.5"
                    >
                        <div>
                            <Link
                                :href="`/blog/${post.slug}`"
                                class="block aspect-[16/9] border-b border-border bg-surface-container overflow-hidden relative flex items-center justify-center"
                            >
                                <img
                                    v-if="post.cover_image_url && !failedImages[post.id]"
                                    :src="post.cover_image_url"
                                    :alt="post.cover_alt_text"
                                    class="w-full h-full object-cover grayscale transition-transform duration-500 ease-out group-hover:scale-[1.04]"
                                    @error="handleImageError(post.id)"
                                >
                                <div v-else class="p-6 flex flex-col items-center justify-center gap-1.5 text-muted text-center">
                                    <span class="material-symbols-outlined text-[26px]" aria-hidden="true">
                                        article
                                    </span>
                                    <span class="font-mono text-mono-sm uppercase">
                                        {{ post.category }}
                                    </span>
                                </div>
                            </Link>

                            <div class="p-5 lg:p-6 flex flex-col gap-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-mono-sm text-muted">
                                        {{ post.category }}
                                    </span>
                                    <span class="font-mono text-mono-sm text-muted tabular-nums">
                                        {{ post.reading_time_minutes }} mnt baca
                                    </span>
                                </div>

                                <h2 class="font-title text-title-lg text-on-surface line-clamp-2">
                                    <Link
                                        :href="`/blog/${post.slug}`"
                                        class="group-hover:underline"
                                    >
                                        {{ post.title }}
                                    </Link>
                                </h2>

                                <p class="font-body text-body-sm text-secondary line-clamp-3">
                                    {{ post.excerpt }}
                                </p>
                            </div>
                        </div>

                        <div class="px-5 lg:px-6 py-3.5 border-t border-border bg-surface-container flex items-center justify-between gap-2">
                            <span class="font-mono text-label-sm text-muted tabular-nums">
                                {{ post.published_at_label }} • {{ formatViews(post.views_count) }}x dibaca
                            </span>

                            <Link
                                :href="`/blog/${post.slug}`"
                                class="inline-flex items-center gap-1 font-label text-label-md text-on-surface hover:underline"
                            >
                                <span>Baca</span>
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">
                                    arrow_forward
                                </span>
                            </Link>
                        </div>
                    </article>
                </div>

                <div
                    v-else
                    class="border border-border bg-surface-container rounded-sm p-10 text-center flex flex-col items-center gap-3"
                >
                    <span class="material-symbols-outlined text-[32px] text-muted" aria-hidden="true">
                        article
                    </span>
                    <h2 class="font-title text-title-lg text-on-surface">
                        Artikel Tidak Ditemukan
                    </h2>
                    <p class="font-body text-body-sm text-secondary max-w-md">
                        Tidak ada artikel yang sesuai dengan kata kunci atau kategori yang dipilih saat ini.
                    </p>
                    <button
                        v-if="activeCategory !== 'Semua' || searchQuery !== ''"
                        type="button"
                        class="mt-2 min-h-[42px] px-4 py-2 border border-deep-black bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-inverse hover:text-on-surface-inverse"
                        @click="resetFilters"
                    >
                        Tampilkan Semua
                    </button>
                </div>
            </section>
        </div>
    </component>
</template>