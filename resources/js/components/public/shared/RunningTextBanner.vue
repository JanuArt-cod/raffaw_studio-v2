<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});

const items = computed(() => {
    const raw = String(
        siteSettings.value.running_text_items ?? siteSettings.value.marquee_text ?? ''
    ).trim();

    if (!raw) {
        return [];
    }

    return raw
        .split(/\r?\n|\||;/)
        .map((item) => item.trim())
        .filter((item) => item !== '');
});

const isVisible = computed(() => {
    const enabled = siteSettings.value.running_text_enabled;
    if (enabled === false || enabled === 0 || enabled === '0' || enabled === 'false') {
        return false;
    }

    return items.value.length > 0;
});

const repeatPerHalf = computed(() => {
    if (items.value.length === 0) {
        return 1;
    }

    const totalChars = items.value.reduce((sum, text) => sum + text.length + 6, 0);
    return Math.max(3, Math.ceil(320 / Math.max(totalChars, 1)));
});

const repeatedItems = computed(() => {
    const result = [];
    for (let r = 0; r < repeatPerHalf.value; r++) {
        for (const item of items.value) {
            result.push(item);
        }
    }
    return result;
});

const animationDuration = computed(() => {
    const halfChars = repeatedItems.value.reduce((sum, text) => sum + text.length + 6, 0);
    const seconds = Math.max(24, Math.round(halfChars * 0.14));
    return `${seconds}s`;
});
</script>

<template>
    <div
        v-if="isVisible"
        role="region"
        aria-label="Informasi Berjalan Studio"
        class="raffaw-marquee-wrapper w-full overflow-hidden bg-pure-black text-pure-white border-b border-dark-gray select-none"
    >
        <div
            class="raffaw-marquee-track py-2 flex items-center whitespace-nowrap"
            :style="{ animationDuration }"
        >
            <div
                v-for="copyIndex in 2"
                :key="copyIndex"
                :aria-hidden="copyIndex === 2 ? 'true' : undefined"
                class="flex items-center shrink-0"
            >
                <span
                    v-for="(item, idx) in repeatedItems"
                    :key="`${copyIndex}-${idx}`"
                    class="inline-flex items-center gap-4 px-4 font-mono text-mono-sm uppercase tracking-wider"
                >
                    <span>{{ item }}</span>
                    <span class="text-gray" aria-hidden="true">•</span>
                </span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.raffaw-marquee-track {
    display: flex;
    width: max-content;
    animation-name: raffaw-marquee-scroll;
    animation-timing-function: linear;
    animation-iteration-count: infinite;
}

.raffaw-marquee-wrapper:hover .raffaw-marquee-track {
    animation-play-state: paused;
}

@keyframes raffaw-marquee-scroll {
    0% {
        transform: translate3d(0, 0, 0);
    }
    100% {
        transform: translate3d(-50%, 0, 0);
    }
}

@media (prefers-reduced-motion: reduce) {
    .raffaw-marquee-track {
        animation: none;
    }
}
</style>