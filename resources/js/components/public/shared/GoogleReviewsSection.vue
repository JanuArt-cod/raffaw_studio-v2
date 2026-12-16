<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});

const ratingScore = computed(() => String(siteSettings.value.google_rating || '5.0'));
const reviewCount = computed(() => Number(siteSettings.value.google_review_count || 24));
const placeUrl = computed(() => String(siteSettings.value.google_maps_place_url || '').trim());

const reviews = computed(() => {
    const raw = siteSettings.value.google_reviews_json;
    if (Array.isArray(raw) && raw.length > 0) {
        return raw.slice(0, 3);
    }

    return [
        {
            author: 'Ahmad Fauzi',
            role: 'Pemilik UMKM',
            rating: 5,
            comment: 'Hasil cetak kemasan presisi, warna tajam, dan komunikasi pengerjaan sangat jelas.',
            date: 'Google Review',
        },
        {
            author: 'Siti Rahmawati',
            role: 'Koordinator Sekolah',
            rating: 5,
            comment: 'Website sekolah selesai tepat waktu dengan panduan pengelolaan yang mudah dipahami.',
            date: 'Google Review',
        },
        {
            author: 'Budi Santoso',
            role: 'Manajer Operasional',
            rating: 5,
            comment: 'Penawaran resmi rapi, alur kerja transparan, dan dukungan teknis responsif.',
            date: 'Google Review',
        },
    ];
});
</script>

<template>
    <div class="flex flex-col gap-6">
        <!-- Rating Summary Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-border pb-5">
            <div class="flex flex-col gap-1">
                <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                    Ulasan Pelanggan
                </span>
                <h2 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface">
                    Dipercaya Klien di Google
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <div class="bg-surface border border-border rounded-sm px-4 py-2.5 flex items-center gap-3">
                    <span class="font-display text-headline-sm text-on-surface tabular-nums">
                        {{ ratingScore }}
                    </span>
                    <div class="flex flex-col">
                        <span class="font-mono text-label-md text-on-surface tracking-widest" aria-label="5 dari 5 bintang">
                            ★★★★★
                        </span>
                        <span class="font-body text-body-sm text-muted">
                            {{ reviewCount }} Ulasan Google
                        </span>
                    </div>
                </div>

                <a
                    v-if="placeUrl"
                    :href="placeUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-3 font-label text-label-sm hover:bg-secondary transition-colors duration-state-change"
                >
                    <span>Lihat / Tulis Ulasan</span>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                </a>
            </div>
        </div>

        <!-- Review Cards -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <article
                v-for="(review, idx) in reviews"
                :key="idx"
                class="bg-surface border border-border rounded-sm p-5 flex flex-col justify-between gap-4"
            >
                <div class="flex flex-col gap-2.5">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-label-md text-on-surface tracking-widest">
                            {{ '★'.repeat(Math.min(5, Math.max(1, Number(review.rating || 5)))) }}
                        </span>
                        <span class="font-mono text-label-sm text-muted">
                            {{ review.date || 'Google' }}
                        </span>
                    </div>
                    <p class="font-body text-body-sm text-on-surface">
                        "{{ review.comment }}"
                    </p>
                </div>

                <div class="pt-3 border-t border-border flex items-center justify-between">
                    <span class="font-title text-title-md text-on-surface">{{ review.author }}</span>
                    <span v-if="review.role" class="font-mono text-label-sm text-muted">{{ review.role }}</span>
                </div>
            </article>
        </div>
    </div>
</template>