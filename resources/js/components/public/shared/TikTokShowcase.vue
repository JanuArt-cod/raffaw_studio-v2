<script setup>
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});

const activeVideoKey = ref(null);
const failedThumbnails = ref({});

const extractTiktokVideoId = (url) => {
    const match = String(url || '').match(/\/(?:video|v|embed\/v2|player\/v1)\/(\d+)/i);
    return match?.[1] || '';
};

const isDirectVideoFile = (url) => /\.(mp4|webm|ogg)(\?.*)?$/i.test(String(url || '').trim());

const isSafeMediaUrl = (url) => {
    const trimmed = String(url || '').trim();
    if (!trimmed || trimmed.startsWith('//')) {
        return false;
    }

    return /^(https?:\/\/|\/)/i.test(trimmed);
};

const videos = computed(() => {
    const raw = siteSettings.value.tiktok_videos_json;
    if (!raw) {
        return [];
    }

    let parsed = [];
    if (Array.isArray(raw)) {
        parsed = raw;
    } else if (typeof raw === 'string') {
        const trimmed = raw.trim();
        if (!trimmed) {
            return [];
        }

        try {
            const decoded = JSON.parse(trimmed);
            if (Array.isArray(decoded)) {
                parsed = decoded;
            }
        } catch {
            parsed = trimmed
                .split(/\r?\n/)
                .map((line) => line.trim())
                .filter(Boolean)
                .map((url) => ({ url, title: '' }));
        }
    }

    return parsed
        .map((item, index) => {
            const isObj = typeof item === 'object' && item !== null;
            const url = isObj
                ? String(item.url || item.video_url || '').trim()
                : String(item || '').trim();

            if (!url || !isSafeMediaUrl(url)) {
                return null;
            }

            const title = isObj
                ? String(item.title || item.caption || '').trim()
                : '';

            const rawThumbnail = isObj
                ? String(item.thumbnail_url || item.cover_url || item.poster_url || '').trim()
                : '';

            const duration = isObj ? String(item.duration || '').trim() : '';
            const category = isObj ? String(item.category || '').trim() : '';

            const directVideo = isDirectVideoFile(url);
            const videoId =
                (isObj ? String(item.video_id || '').trim() : '') ||
                extractTiktokVideoId(url);

            if (!directVideo && !videoId) {
                return null;
            }

            return {
                key: `${videoId || 'direct'}-${index}`,
                url,
                title: title || `Video Studio #${index + 1}`,
                isDirectVideo: directVideo,
                thumbnailUrl: isSafeMediaUrl(rawThumbnail) ? rawThumbnail : '',
                duration,
                category,
                embedUrl: directVideo
                    ? url
                    : `https://www.tiktok.com/embed/v2/${videoId}?lang=id-ID`,
            };
        })
        .filter(Boolean);
});

const tiktokProfileUrl = computed(() => {
    const raw = String(siteSettings.value.tiktok_url || '').trim();
    return /^https?:\/\//i.test(raw) ? raw : '';
});

const activateVideo = (videoKey) => {
    activeVideoKey.value = videoKey;
};

const deactivateVideo = () => {
    activeVideoKey.value = null;
};

const handleThumbnailError = (videoKey) => {
    failedThumbnails.value = {
        ...failedThumbnails.value,
        [videoKey]: true,
    };
};

const hasVisibleThumbnail = (video) =>
    Boolean(video.thumbnailUrl) && !failedThumbnails.value[video.key];
</script>

<template>
    <section
        v-if="videos.length > 0"
        aria-label="Video Showcase TikTok"
        class="border-b border-border bg-surface-container"
    >
        <div class="max-w-7xl mx-auto px-5 lg:px-12 py-10 lg:py-20 flex flex-col gap-6 lg:gap-10">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Video Showcase
                    </span>
                    <h2 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface mt-1">
                        Cuplikan Karya &amp; Proses Studio
                    </h2>
                </div>

                <a
                    v-if="tiktokProfileUrl"
                    :href="tiktokProfileUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 font-label text-label-md lg:text-label-lg text-on-surface border-b border-primary pb-0.5 self-start sm:self-auto"
                >
                    <span>Ikuti TikTok Studio</span>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 lg:gap-6">
                <article
                    v-for="(video, index) in videos"
                    :key="video.key"
                    class="bg-surface border border-border rounded-sm overflow-hidden flex flex-col justify-between transition-all duration-200 hover:border-deep-black"
                >
                    <div class="relative aspect-[9/16] w-full bg-surface-container border-b border-border overflow-hidden">
                        <template v-if="activeVideoKey === video.key">
                            <video
                                v-if="video.isDirectVideo"
                                :src="video.embedUrl"
                                class="w-full h-full object-cover bg-deep-black"
                                autoplay
                                loop
                                playsinline
                                controls
                            />
                            <iframe
                                v-else
                                :src="video.embedUrl"
                                :title="video.title"
                                class="w-full h-full border-0 bg-deep-black"
                                allow="autoplay; fullscreen; encrypted-media; picture-in-picture"
                                referrerpolicy="strict-origin-when-cross-origin"
                                loading="lazy"
                            />
                        </template>

                        <button
                            v-else
                            type="button"
                            :aria-label="`Putar video: ${video.title}`"
                            class="group relative w-full h-full text-left cursor-pointer focus:outline-none focus:ring-2 focus:ring-deep-black focus:ring-inset block overflow-hidden"
                            @click="activateVideo(video.key)"
                        >
                            <!-- Mode Foto: jika thumbnail_url tersedia -->
                            <template v-if="hasVisibleThumbnail(video)">
                                <img
                                    :src="video.thumbnailUrl"
                                    :alt="video.title"
                                    loading="lazy"
                                    class="absolute inset-0 w-full h-full object-cover grayscale transition-transform duration-500 ease-out group-hover:scale-[1.04]"
                                    @error="handleThumbnailError(video.key)"
                                >
                                <span
                                    class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/25 to-black/35 block"
                                    aria-hidden="true"
                                />
                            </template>

                            <!-- Mode Editorial Terang: fallback tanpa thumbnail (tidak hitam polos) -->
                            <template v-else>
                                <span
                                    class="absolute inset-0 bg-surface-container block"
                                    aria-hidden="true"
                                />
                                <span
                                    class="absolute inset-0 bg-[radial-gradient(#111111_1px,transparent_1px)] [background-size:18px_18px] opacity-[0.07] block"
                                    aria-hidden="true"
                                />
                                <span
                                    class="absolute -right-4 top-1/2 -translate-y-1/2 font-display text-[140px] leading-none text-black/[0.045] select-none pointer-events-none block"
                                    aria-hidden="true"
                                >
                                    {{ String(index + 1).padStart(2, '0') }}
                                </span>
                                <span
                                    class="absolute inset-3 border border-border rounded-xs pointer-events-none transition-colors duration-200 group-hover:border-deep-black block"
                                    aria-hidden="true"
                                />
                            </template>

                            <!-- Lapisan Konten & Tombol Putar -->
                            <span class="relative z-10 w-full h-full p-6 flex flex-col justify-between">
                                <!-- Baris Atas: Urutan & Format -->
                                <span class="flex items-center justify-between gap-2">
                                    <span
                                        :class="[
                                            'font-mono text-mono-sm tracking-widest',
                                            hasVisibleThumbnail(video) ? 'text-white/90' : 'text-muted',
                                        ]"
                                    >
                                        {{ String(index + 1).padStart(2, '0') }}
                                    </span>
                                    <span
                                        :class="[
                                            'px-2 py-0.5 border rounded-xs font-mono text-mono-sm uppercase tracking-wider',
                                            hasVisibleThumbnail(video)
                                                ? 'border-white/50 bg-black/40 text-white'
                                                : 'border-border bg-surface text-on-surface',
                                        ]"
                                    >
                                        {{ video.isDirectVideo ? 'MP4' : 'TIKTOK' }}
                                    </span>
                                </span>

                                <!-- Tengah: Tombol Putar -->
                                <span class="flex flex-col items-center justify-center gap-3 text-center">
                                    <span
                                        :class="[
                                            'w-16 h-16 rounded-full flex items-center justify-center border transition-transform duration-200 group-hover:scale-105',
                                            hasVisibleThumbnail(video)
                                                ? 'bg-white text-black border-white'
                                                : 'bg-primary text-on-primary border-primary',
                                        ]"
                                    >
                                        <span class="material-symbols-outlined text-[32px] translate-x-0.5" aria-hidden="true">
                                            play_arrow
                                        </span>
                                    </span>
                                    <span
                                        :class="[
                                            'font-label text-label-sm uppercase tracking-widest px-2.5 py-1 rounded-xs',
                                            hasVisibleThumbnail(video)
                                                ? 'bg-black/45 text-white'
                                                : 'bg-surface border border-border text-on-surface',
                                        ]"
                                    >
                                        Putar Video
                                    </span>
                                </span>

                                <!-- Bawah: Metadata Asli (opsional) & Judul -->
                                <span class="flex flex-col gap-1.5">
                                    <span
                                        v-if="video.duration || video.category"
                                        :class="[
                                            'flex items-center gap-2 font-mono text-[11px] uppercase tracking-wider',
                                            hasVisibleThumbnail(video) ? 'text-white/85' : 'text-muted',
                                        ]"
                                    >
                                        <span v-if="video.duration">{{ video.duration }}</span>
                                        <span v-if="video.duration && video.category">•</span>
                                        <span v-if="video.category">{{ video.category }}</span>
                                    </span>
                                    <span
                                        :class="[
                                            'font-title text-title-md leading-snug line-clamp-2',
                                            hasVisibleThumbnail(video) ? 'text-white' : 'text-on-surface',
                                        ]"
                                    >
                                        {{ video.title }}
                                    </span>
                                    <span
                                        :class="[
                                            'font-body text-body-sm',
                                            hasVisibleThumbnail(video) ? 'text-white/75' : 'text-secondary',
                                        ]"
                                    >
                                        {{ video.isDirectVideo ? 'Klik untuk memutar video' : 'Klik untuk memuat dari TikTok' }}
                                    </span>
                                </span>
                            </span>
                        </button>
                    </div>

                    <div class="p-4 flex items-center justify-between gap-3 bg-surface">
                        <p class="font-title text-title-sm lg:text-title-md text-on-surface line-clamp-1 min-w-0">
                            {{ video.title }}
                        </p>

                        <div class="flex items-center gap-3 shrink-0">
                            <button
                                v-if="activeVideoKey === video.key"
                                type="button"
                                class="inline-flex items-center gap-0.5 font-label text-label-sm text-on-surface hover:underline cursor-pointer"
                                @click="deactivateVideo"
                            >
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">close</span>
                                <span>Tutup</span>
                            </button>

                            <a
                                :href="video.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 font-label text-label-sm text-secondary hover:text-on-surface"
                            >
                                <span>{{ video.isDirectVideo ? 'Buka' : 'TikTok' }}</span>
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">open_in_new</span>
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>