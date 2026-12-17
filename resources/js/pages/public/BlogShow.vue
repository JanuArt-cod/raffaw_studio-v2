<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import PublicDesktopLayout from '../../layouts/public/PublicDesktopLayout.vue';
import PublicMobileLayout from '../../layouts/public/PublicMobileLayout.vue';

const props = defineProps({
    post: {
        type: Object,
        required: true,
    },
    seo: {
        type: Object,
        required: true,
    },
    inArticleAds: {
        type: Array,
        default: () => [],
    },
    bottomCardAds: {
        type: Array,
        default: () => [],
    },
    relatedPosts: {
        type: Array,
        default: () => [],
    },
});

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});

const coverFailed = ref(false);
const copiedShare = ref(false);

// Parser konten artikel berbasis blok yang aman (tanpa raw v-html)
const contentBlocks = computed(() => {
    const raw = String(props.post.content || '').trim();
    if (!raw) {
        return [];
    }

    const chunks = raw
        .split(/\r?\n\s*\r?\n/)
        .map((block) => block.trim())
        .filter(Boolean);

    return chunks.map((block, index) => {
        if (block.startsWith('### ')) {
            return {
                id: `b-${index}`,
                type: 'h3',
                text: block.replace(/^###\s+/, '').trim(),
            };
        }

        if (block.startsWith('## ')) {
            return {
                id: `b-${index}`,
                type: 'h2',
                text: block.replace(/^##\s+/, '').trim(),
            };
        }

        const lines = block
            .split(/\r?\n/)
            .map((line) => line.trim())
            .filter(Boolean);

        if (lines.length > 0 && lines.every((line) => /^[-*]\s+/.test(line))) {
            return {
                id: `b-${index}`,
                type: 'ul',
                items: lines.map((line) => line.replace(/^[-*]\s+/, '').trim()),
            };
        }

        if (lines.length > 0 && lines.every((line) => /^\d+\.\s+/.test(line))) {
            return {
                id: `b-${index}`,
                type: 'ol',
                items: lines.map((line) => line.replace(/^\d+\.\s+/, '').trim()),
            };
        }

        if (lines.length > 0 && lines.every((line) => /^>\s?/.test(line))) {
            return {
                id: `b-${index}`,
                type: 'quote',
                text: lines.map((line) => line.replace(/^>\s?/, '').trim()).join(' '),
            };
        }

        return {
            id: `b-${index}`,
            type: 'p',
            text: lines.join(' '),
        };
    });
});

// Posisi penyisipan banner iklan tengah artikel (in_article)
const midArticleInsertIndex = computed(() => {
    const total = contentBlocks.value.length;
    if (total <= 1) {
        return 0;
    }
    return Math.max(1, Math.floor(total / 2)) - 1;
});

const keywordTags = computed(() =>
    String(props.post.focus_keywords || '')
        .split(',')
        .map((item) => item.trim())
        .filter(Boolean)
);

const structuredDataJson = computed(() =>
    JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'BlogPosting',
        headline: props.seo.title || props.post.title,
        description: props.seo.description || props.post.excerpt,
        image: props.seo.og_image ? [props.seo.og_image] : undefined,
        datePublished: props.post.published_at_iso || undefined,
        dateModified: props.post.updated_at_iso || props.post.published_at_iso || undefined,
        author: {
            '@type': 'Person',
            name: props.post.author_name || 'Tim Editorial Raffaw Studio',
        },
        publisher: {
            '@type': 'Organization',
            name: siteSettings.value.studio_name || 'Raffaw Studio',
        },
        mainEntityOfPage: {
            '@type': 'WebPage',
            '@id': props.seo.canonical_url,
        },
    })
);

const copyArticleLink = async () => {
    const targetUrl =
        props.seo.canonical_url ||
        (typeof window !== 'undefined' ? window.location.href : '');
    if (!targetUrl || typeof navigator === 'undefined' || !navigator.clipboard) {
        return;
    }

    try {
        await navigator.clipboard.writeText(targetUrl);
        copiedShare.value = true;
        window.setTimeout(() => {
            copiedShare.value = false;
        }, 2500);
    } catch {
        // Abaikan jika browser membatasi clipboard
    }
};

const formatViews = (count) => new Intl.NumberFormat('id-ID').format(Number(count || 0));
</script>

<template>
    <Head>
        <title>{{ seo.title }}</title>
        <meta v-if="seo.description" name="description" :content="seo.description">
        <meta v-if="seo.keywords" name="keywords" :content="seo.keywords">
        <meta property="og:type" content="article">
        <meta property="og:title" :content="seo.title">
        <meta v-if="seo.description" property="og:description" :content="seo.description">
        <meta v-if="seo.og_image" property="og:image" :content="seo.og_image">
        <link v-if="seo.canonical_url" rel="canonical" :href="seo.canonical_url">
    </Head>

    <component :is="isMobileLayout ? PublicMobileLayout : PublicDesktopLayout">
        <!-- JSON-LD Structured Data untuk Mesin Pencari -->
        <component :is="'script'" type="application/ld+json">
            {{ structuredDataJson }}
        </component>

        <article class="max-w-4xl mx-auto px-5 lg:px-8 py-8 lg:py-14 flex flex-col gap-8">
            <!-- BREADCRUMB & NAVIGASI KEMBALI -->
            <nav aria-label="Breadcrumb Artikel" class="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-4">
                <div class="flex items-center gap-2 font-mono text-mono-sm text-muted">
                    <Link href="/blog" class="text-on-surface hover:underline">
                        Blog
                    </Link>
                    <span>/</span>
                    <Link
                        :href="`/blog?category=${encodeURIComponent(post.category)}`"
                        class="hover:text-on-surface hover:underline"
                    >
                        {{ post.category }}
                    </Link>
                </div>

                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-border bg-surface text-on-surface rounded-xs font-label text-label-sm hover:border-deep-black transition-colors"
                    @click="copyArticleLink"
                >
                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">
                        {{ copiedShare ? 'check' : 'share' }}
                    </span>
                    <span>{{ copiedShare ? 'Tautan Disalin' : 'Bagikan Artikel' }}</span>
                </button>
            </nav>

            <!-- HEADER ARTIKEL -->
            <header class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 bg-surface-container border border-border rounded-xs font-label text-label-sm text-on-surface">
                        {{ post.category }}
                    </span>
                    <span class="font-mono text-mono-sm text-muted">•</span>
                    <span class="font-mono text-mono-sm text-muted">
                        {{ post.published_at_label }}
                    </span>
                    <span class="font-mono text-mono-sm text-muted">•</span>
                    <span class="font-mono text-mono-sm text-muted tabular-nums">
                        {{ post.reading_time_minutes }} menit baca
                    </span>
                    <span class="font-mono text-mono-sm text-muted">•</span>
                    <span class="font-mono text-mono-sm text-muted tabular-nums">
                        {{ formatViews(post.views_count) }}x dibaca
                    </span>
                </div>

                <h1 class="font-display text-display-md-mobile lg:text-display-lg text-on-surface text-balance">
                    {{ post.title }}
                </h1>

                <p v-if="post.excerpt" class="font-body text-body-lg text-secondary text-pretty">
                    {{ post.excerpt }}
                </p>

                <div class="pt-2 flex items-center gap-2.5 font-mono text-mono-sm text-muted">
                    <span>Ditulis oleh <strong class="text-on-surface font-medium">{{ post.author_name }}</strong></span>
                </div>
            </header>

            <!-- GAMBAR SAMPUL ARTIKEL -->
            <figure
                v-if="post.cover_image_url && !coverFailed"
                class="border border-deep-black rounded-sm overflow-hidden bg-surface-container"
            >
                <img
                    :src="post.cover_image_url"
                    :alt="post.cover_alt_text"
                    class="w-full max-h-[440px] object-cover grayscale"
                    @error="coverFailed = true"
                >
            </figure>

            <!-- ISI ARTIKEL + SLOT IKLAN TENGAH ARTIKEL (IN-ARTICLE ADS) -->
            <div class="flex flex-col gap-6">
                <template v-for="(block, index) in contentBlocks" :key="block.id">
                    <h2
                        v-if="block.type === 'h2'"
                        class="font-headline text-headline-md lg:text-headline-lg text-on-surface pt-3"
                    >
                        {{ block.text }}
                    </h2>

                    <h3
                        v-else-if="block.type === 'h3'"
                        class="font-title text-title-lg text-on-surface pt-2"
                    >
                        {{ block.text }}
                    </h3>

                    <ul
                        v-else-if="block.type === 'ul'"
                        class="list-disc pl-6 flex flex-col gap-2 font-body text-body-md lg:text-body-lg text-on-surface leading-relaxed"
                    >
                        <li v-for="(item, itemIdx) in block.items" :key="itemIdx">
                            {{ item }}
                        </li>
                    </ul>

                    <ol
                        v-else-if="block.type === 'ol'"
                        class="list-decimal pl-6 flex flex-col gap-2 font-body text-body-md lg:text-body-lg text-on-surface leading-relaxed"
                    >
                        <li v-for="(item, itemIdx) in block.items" :key="itemIdx">
                            {{ item }}
                        </li>
                    </ol>

                    <blockquote
                        v-else-if="block.type === 'quote'"
                        class="border-l-4 border-deep-black bg-surface-container px-5 py-4 font-body text-body-md text-on-surface italic"
                    >
                        {{ block.text }}
                    </blockquote>

                    <p
                        v-else
                        class="font-body text-body-md lg:text-body-lg text-on-surface leading-relaxed text-pretty"
                    >
                        {{ block.text }}
                    </p>

                    <!-- SLOT IKLAN TENGAH ARTIKEL (IN_ARTICLE) -->
                    <aside
                        v-if="inArticleAds.length > 0 && index === midArticleInsertIndex"
                        aria-label="Rekomendasi Terkait Artikel"
                        class="my-2 flex flex-col gap-3"
                    >
                        <div
                            v-for="ad in inArticleAds"
                            :key="ad.id"
                            class="border border-deep-black bg-surface-container rounded-sm p-5 lg:p-6 flex flex-col md:flex-row md:items-center justify-between gap-5"
                        >
                            <div class="flex items-start gap-4">
                                <div
                                    v-if="ad.image_url"
                                    class="w-20 h-20 shrink-0 border border-border bg-surface rounded-xs overflow-hidden hidden sm:block"
                                >
                                    <img
                                        :src="ad.image_url"
                                        :alt="ad.item_name"
                                        class="w-full h-full object-cover grayscale"
                                    >
                                </div>

                                <div class="flex flex-col gap-1.5">
                                    <span class="font-mono text-label-sm text-muted uppercase tracking-wider">
                                        {{ ad.badge }}
                                    </span>
                                    <h3 class="font-title text-title-lg text-on-surface">
                                        {{ ad.headline }}
                                    </h3>
                                    <p v-if="ad.description" class="font-body text-body-sm text-secondary line-clamp-2 max-w-xl">
                                        {{ ad.description }}
                                    </p>
                                    <span class="font-mono text-mono-sm text-on-surface font-semibold tabular-nums pt-0.5">
                                        {{ ad.price_label }}
                                    </span>
                                </div>
                            </div>

                            <div class="shrink-0">
                                <a
                                    v-if="ad.is_external"
                                    :href="ad.cta_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="w-full md:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary rounded-sm px-5 py-2.5 font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                                >
                                    <span>{{ ad.cta_label }}</span>
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                                </a>

                                <Link
                                    v-else
                                    :href="ad.cta_url"
                                    class="w-full md:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary rounded-sm px-5 py-2.5 font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                                >
                                    <span>{{ ad.cta_label }}</span>
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                                </Link>
                            </div>
                        </div>
                    </aside>
                </template>
            </div>

            <!-- KATA KUNCI TOPIK -->
            <div
                v-if="keywordTags.length > 0"
                class="pt-4 border-t border-border flex flex-wrap items-center gap-2"
            >
                <span class="font-mono text-label-sm text-muted uppercase">Topik:</span>
                <span
                    v-for="tag in keywordTags"
                    :key="tag"
                    class="px-2.5 py-1 bg-surface-container border border-border rounded-xs font-mono text-label-sm text-secondary"
                >
                    #{{ tag }}
                </span>
            </div>

            <!-- SLOT IKLAN AKHIR ARTIKEL (BOTTOM CARD PROMOTIONS) -->
            <section
                v-if="bottomCardAds.length > 0"
                aria-label="Solusi Produk dan Layanan Terkait"
                class="border-t border-border pt-6 flex flex-col gap-4"
            >
                <div class="flex flex-col gap-1">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Langkah Berikutnya
                    </span>
                    <h2 class="font-headline text-headline-md text-on-surface">
                        Produk &amp; Layanan yang Membantu Kebutuhan Anda
                    </h2>
                </div>

                <div class="grid grid-cols-1 gap-4">
                    <div
                        v-for="ad in bottomCardAds"
                        :key="ad.id"
                        class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm p-6 lg:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6"
                    >
                        <div class="flex flex-col gap-2 max-w-2xl">
                            <span class="font-mono text-label-sm text-light-gray uppercase tracking-widest">
                                {{ ad.badge }}
                            </span>
                            <h3 class="font-headline text-headline-lg-mobile lg:text-headline-md text-pure-white">
                                {{ ad.headline }}
                            </h3>
                            <p v-if="ad.description" class="font-body text-body-sm lg:text-body-md text-light-gray line-clamp-2">
                                {{ ad.description }}
                            </p>
                            <span class="font-mono text-mono-sm text-pure-white tabular-nums pt-1">
                                {{ ad.item_name }} • {{ ad.price_label }}
                            </span>
                        </div>

                        <div class="shrink-0">
                            <a
                                v-if="ad.is_external"
                                :href="ad.cta_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-full lg:w-auto min-h-[48px] inline-flex items-center justify-center gap-2 bg-pure-white text-pure-black rounded-sm px-6 py-3 font-label text-label-lg hover:bg-light-gray transition-colors duration-state-change"
                            >
                                <span>{{ ad.cta_label }}</span>
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">open_in_new</span>
                            </a>

                            <Link
                                v-else
                                :href="ad.cta_url"
                                class="w-full lg:w-auto min-h-[48px] inline-flex items-center justify-center gap-2 bg-pure-white text-pure-black rounded-sm px-6 py-3 font-label text-label-lg hover:bg-light-gray transition-colors duration-state-change"
                            >
                                <span>{{ ad.cta_label }}</span>
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ARTIKEL TERKAIT (INTERNAL LINKING SEO) -->
            <section
                v-if="relatedPosts.length > 0"
                aria-label="Artikel Terkait Lainnya"
                class="border-t border-border pt-8 flex flex-col gap-5"
            >
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Bacaan Lanjutan
                        </span>
                        <h2 class="font-headline text-headline-md text-on-surface mt-1">
                            Artikel Terkait Lainnya
                        </h2>
                    </div>

                    <Link
                        href="/blog"
                        class="font-label text-label-md text-on-surface underline"
                    >
                        Semua Artikel
                    </Link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-stretch">
                    <article
                        v-for="item in relatedPosts"
                        :key="item.id"
                        class="bg-surface border border-border rounded-sm p-4 flex flex-col justify-between gap-3 hover:border-deep-black transition-colors"
                    >
                        <div class="flex flex-col gap-1.5">
                            <span class="font-mono text-label-sm text-muted">
                                {{ item.category }} • {{ item.reading_time_minutes }} mnt
                            </span>
                            <h3 class="font-title text-title-md text-on-surface line-clamp-2">
                                <Link :href="`/blog/${item.slug}`" class="hover:underline">
                                    {{ item.title }}
                                </Link>
                            </h3>
                        </div>

                        <Link
                            :href="`/blog/${item.slug}`"
                            class="inline-flex items-center gap-1 font-label text-label-sm text-on-surface hover:underline pt-2 border-t border-border"
                        >
                            <span>Baca Artikel</span>
                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">arrow_forward</span>
                        </Link>
                    </article>
                </div>
            </section>
        </article>
    </component>
</template>