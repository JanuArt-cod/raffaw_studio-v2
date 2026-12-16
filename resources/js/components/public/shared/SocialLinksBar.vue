<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    variant: {
        type: String,
        default: 'light', // 'light' | 'dark' | 'card'
    },
    showLabels: {
        type: Boolean,
        default: true,
    },
});

const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});

const socialItems = computed(() => {
    const list = [];

    if (siteSettings.value.tiktok_url) {
        list.push({
            key: 'tiktok',
            label: 'TikTok',
            handle: '@raffawstudio',
            url: siteSettings.value.tiktok_url,
        });
    }

    if (siteSettings.value.instagram_url) {
        list.push({
            key: 'instagram',
            label: 'Instagram',
            handle: '@raffawstudio',
            url: siteSettings.value.instagram_url,
        });
    }

    if (siteSettings.value.youtube_url) {
        list.push({
            key: 'youtube',
            label: 'YouTube',
            handle: 'Raffaw Studio',
            url: siteSettings.value.youtube_url,
        });
    }

    if (siteSettings.value.linkedin_url) {
        list.push({
            key: 'linkedin',
            label: 'LinkedIn',
            handle: 'Raffaw Studio',
            url: siteSettings.value.linkedin_url,
        });
    }

    if (siteSettings.value.digital_store_url) {
        list.push({
            key: 'store',
            label: 'Lynk.id',
            handle: 'Produk Digital',
            url: siteSettings.value.digital_store_url,
        });
    }

    return list;
});

const itemClass = computed(() => {
    if (props.variant === 'dark') {
        return 'border border-dark-gray bg-deep-black text-pure-white hover:border-pure-white';
    }
    if (props.variant === 'card') {
        return 'border border-border bg-surface-container text-on-surface hover:border-primary hover:bg-surface';
    }

    return 'border border-border bg-surface text-on-surface hover:border-primary hover:bg-surface-container';
});
</script>

<template>
    <div v-if="socialItems.length > 0" class="flex flex-wrap items-center gap-2">
        <a
            v-for="item in socialItems"
            :key="item.key"
            :href="item.url"
            target="_blank"
            rel="noopener noreferrer"
            :aria-label="item.label"
            class="inline-flex items-center gap-2 rounded-sm px-3 py-2 font-label text-label-sm transition-colors duration-state-change"
            :class="itemClass"
        >
            <!-- TikTok SVG -->
            <svg
                v-if="item.key === 'tiktok'"
                class="w-4 h-4 shrink-0 fill-current"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1Z" />
            </svg>

            <!-- Instagram SVG -->
            <svg
                v-else-if="item.key === 'instagram'"
                class="w-4 h-4 shrink-0 fill-none stroke-current"
                stroke-width="2"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <rect x="2" y="2" width="20" height="20" rx="5" ry="5" />
                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                <line x1="17.5" y1="6.5" x2="17.51" y2="6.5" />
            </svg>

            <!-- YouTube SVG -->
            <svg
                v-else-if="item.key === 'youtube'"
                class="w-4 h-4 shrink-0 fill-current"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path d="M23.5 6.19a3.02 3.02 0 0 0-2.12-2.14C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.38.55A3.02 3.02 0 0 0 .5 6.19 31.6 31.6 0 0 0 0 12a31.6 31.6 0 0 0 .5 5.81 3.02 3.02 0 0 0 2.12 2.14c1.88.55 9.38.55 9.38.55s7.5 0 9.38-.55a3.02 3.02 0 0 0 2.12-2.14A31.6 31.6 0 0 0 24 12a31.6 31.6 0 0 0-.5-5.81ZM9.75 15.02V8.98L15.5 12l-5.75 3.02Z" />
            </svg>

            <!-- LinkedIn SVG -->
            <svg
                v-else-if="item.key === 'linkedin'"
                class="w-4 h-4 shrink-0 fill-current"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path d="M19 3A2 2 0 0 1 21 5V19A2 2 0 0 1 19 21H5A2 2 0 0 1 3 19V5A2 2 0 0 1 5 3H19M18.5 18.5V13.2A3.26 3.26 0 0 0 15.24 9.94C14.39 9.94 13.4 10.46 12.92 11.24V10.13H10.13V18.5H12.92V13.57C12.92 12.8 13.54 12.17 14.31 12.17A1.4 1.4 0 0 1 15.71 13.57V18.5H18.5M6.88 8.56A1.68 1.68 0 0 0 8.56 6.88C8.56 5.95 7.81 5.19 6.88 5.19A1.69 1.69 0 0 0 5.19 6.88C5.19 7.81 5.95 8.56 6.88 8.56M8.27 18.5V10.13H5.5V18.5H8.27Z" />
            </svg>

            <!-- Store / Lynk.id SVG -->
            <svg
                v-else
                class="w-4 h-4 shrink-0 fill-none stroke-current"
                stroke-width="2"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
                <line x1="3" y1="6" x2="21" y2="6" />
                <path d="M16 10a4 4 0 0 1-8 0" />
            </svg>

            <span v-if="showLabels">{{ item.label }}</span>
        </a>
    </div>
</template>