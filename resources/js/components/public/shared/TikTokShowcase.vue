<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});

const extractTiktokVideoId = (url) => {
    const match = String(url || '').match(/\/(?:video|v|embed\/v2|player\/v1)\/(\d+)/i);
    return match?.[1] || '';
};

const isDirectVideoFile = (url) => /\.(mp4|webm|ogg)(\?.*)?$/i.test(String(url || '').trim());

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
            const url = typeof item === 'string' ? item.trim() : String(item?.url || item?.video_url || '').trim();
            if (!url) {
                return null;
            }

            const title =
                typeof item === 'object' && item !== null
                    ? String(item.title || item.caption || '').trim()
                    : '';

            const directVideo = isDirectVideoFile(url);
            const videoId =
                (typeof item === 'object' && item !== null ? String(item.video_id || '').trim() : '') ||
                extractTiktokVideoId(url);

            if (!directVideo && !videoId) {
                return null;
            }

            return {
                key: `${videoId || 'direct'}-${index}`,
                url,
                title: title || `Video Studio #${index + 1}`,
                isDirectVideo: directVideo,
                embedUrl: directVideo
                    ? url
                    : `https://www.tiktok.com/player/v1/${videoId}?autoplay=1&mute=1&loop=1&controls=1&rel=0`,
            };
        })
        .filter(Boolean);
});

const tiktokProfileUrl = computed(() => String(siteSettings.value.tiktok_url || '').trim());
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
                    v-for="video in videos"
                    :key="video.key"
                    class="bg-surface border border-border rounded-sm overflow-hidden flex flex-col justify-between"
                >
                    <div class="relative aspect-[9/16] w-full bg-deep-black border-b border-border overflow-hidden">
                        <video
                            v-if="video.isDirectVideo"
                            :src="video.embedUrl"
                            class="w-full h-full object-cover"
                            autoplay
                            muted
                            loop
                            playsinline
                            controls
                        />
                        <iframe
                            v-else
                            :src="video.embedUrl"
                            :title="video.title"
                            class="w-full h-full border-0"
                            allow="autoplay; fullscreen; encrypted-media; picture-in-picture"
                            loading="lazy"
                            referrerpolicy="strict-origin-when-cross-origin"
                        />
                    </div>

                    <div class="p-4 flex items-center justify-between gap-3 bg-surface">
                        <p class="font-title text-title-sm lg:text-title-md text-on-surface line-clamp-1">
                            {{ video.title }}
                        </p>
                        <a
                            :href="video.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 font-label text-label-sm text-secondary hover:text-on-surface shrink-0"
                        >
                            <span>TikTok</span>
                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">open_in_new</span>
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>