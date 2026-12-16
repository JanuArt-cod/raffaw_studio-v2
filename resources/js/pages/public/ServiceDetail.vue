<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import PublicDesktopLayout from '../../layouts/public/PublicDesktopLayout.vue';
import PublicMobileLayout from '../../layouts/public/PublicMobileLayout.vue';

const props = defineProps({
    service: {
        type: Object,
        required: true,
    },
    relatedServices: {
        type: Array,
        default: () => [],
    },
});

const { isMobileLayout } = useViewportLayout(1024);

const deliverablesList = computed(() => {
    const raw = props.service.deliverables;
    if (Array.isArray(raw)) {
        return raw.map((item) => String(item).trim()).filter((item) => item !== '');
    }

    if (typeof raw === 'string' && raw.trim() !== '') {
        return raw
            .split(/\r?\n/)
            .map((line) => line.replace(/^[-*•]\s*/, '').trim())
            .filter((line) => line !== '');
    }

    return [
        'Konsultasi kebutuhan dan peninjauan spesifikasi awal oleh tim Raffaw Studio',
        'Surat penawaran harga resmi (PDF) sesuai rincian permintaan',
        'Pelaksanaan produksi atau pengembangan bertahap dengan pemantauan status terstruktur',
    ];
});
</script>

<template>
    <Head :title="`${service.name} — Layanan Raffaw Studio`" />

    <component :is="isMobileLayout ? PublicMobileLayout : PublicDesktopLayout">
        <div class="max-w-7xl mx-auto px-5 lg:px-8 py-8 lg:py-14 flex flex-col gap-8">
            <!-- Breadcrumb -->
            <nav
                aria-label="Breadcrumb"
                data-motion-section
                class="flex flex-wrap items-center gap-2 font-mono text-mono-sm text-muted"
            >
                <Link href="/" class="hover:text-on-surface transition-colors duration-150">Beranda</Link>
                <span>/</span>
                <Link href="/layanan" class="hover:text-on-surface transition-colors duration-150">Katalog Layanan</Link>
                <template v-if="service.category">
                    <span>/</span>
                    <Link
                        :href="`/layanan?category=${service.category.slug}`"
                        class="hover:text-on-surface transition-colors duration-150"
                    >
                        {{ service.category.name }}
                    </Link>
                </template>
                <span>/</span>
                <span class="text-on-surface">{{ service.code }}</span>
            </nav>

            <!-- Main Detail Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-8 flex flex-col gap-6">
                    <div data-motion-section class="border-b border-border pb-6 flex flex-col gap-3">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="px-2.5 py-0.5 bg-surface-inverse text-on-surface-inverse rounded-xs font-mono text-mono-sm">
                                {{ service.code }}
                            </span>
                            <span
                                v-if="service.category"
                                class="px-2.5 py-0.5 border border-border bg-surface-container rounded-xs font-label text-label-sm text-on-surface"
                            >
                                {{ service.category.name }}
                            </span>
                        </div>

                        <h1 class="font-display text-display-md-mobile lg:text-display-lg text-on-surface text-balance">
                            {{ service.name }}
                        </h1>

                        <p v-if="service.description" class="font-body text-body-md text-secondary text-pretty">
                            {{ service.description }}
                        </p>
                    </div>

                    <!-- Deliverables -->
                    <section
                        data-motion-section
                        class="bg-surface border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-4"
                    >
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-on-surface" aria-hidden="true">
                                check_circle
                            </span>
                            <h2 class="font-title text-title-lg text-on-surface">
                                Cakupan &amp; Hasil Pengerjaan
                            </h2>
                        </div>

                        <ul class="divide-y divide-border">
                            <li
                                v-for="(item, idx) in deliverablesList"
                                :key="idx"
                                data-motion-stagger
                                class="raffaw-stagger-item py-3 first:pt-0 last:pb-0 flex items-start gap-3"
                            >
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                    {{ String(idx + 1).padStart(2, '0') }}
                                </span>
                                <span class="font-body text-body-sm text-secondary">
                                    {{ item }}
                                </span>
                            </li>
                        </ul>
                    </section>

                    <!-- Dynamic Form Preview -->
                    <section
                        v-if="service.form_fields && service.form_fields.length > 0"
                        data-motion-section
                        class="bg-surface-container border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-4"
                    >
                        <div class="flex flex-col gap-1">
                            <span class="font-mono text-mono-sm text-muted uppercase">
                                Informasi yang Dibutuhkan
                            </span>
                            <h2 class="font-title text-title-lg text-on-surface">
                                Pertanyaan Spesifik pada Formulir Pengajuan
                            </h2>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div
                                v-for="field in service.form_fields"
                                :key="field.id"
                                data-motion-stagger
                                class="raffaw-stagger-item bg-surface border border-border rounded-sm p-3.5 flex items-center justify-between gap-2 transition-colors duration-200 hover:border-deep-black"
                            >
                                <span class="font-body text-body-sm text-on-surface">
                                    {{ field.label }}
                                </span>
                                <span
                                    class="font-mono text-label-sm uppercase shrink-0"
                                    :class="field.is_required ? 'text-on-surface' : 'text-muted'"
                                >
                                    {{ field.is_required ? 'Wajib' : 'Opsional' }}
                                </span>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Sticky CTA Sidebar -->
                <aside
                    data-motion-section
                    class="lg:col-span-4 bg-surface border-2 border-primary rounded-sm p-6 flex flex-col gap-5 lg:sticky lg:top-24"
                >
                    <div class="flex flex-col gap-1 border-b border-border pb-4">
                        <span class="font-mono text-mono-sm text-muted uppercase">
                            Skema Biaya • {{ service.pricing_mode_label }}
                        </span>
                        <p class="font-headline text-headline-lg text-on-surface tabular-nums">
                            {{ service.formatted_price }}
                        </p>
                        <p v-if="service.estimated_duration" class="font-body text-body-sm text-muted mt-1">
                            Estimasi durasi: {{ service.estimated_duration }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-2 font-body text-body-sm text-secondary">
                        <p>
                            Pengajuan tidak memerlukan pembuatan akun pelanggan. Tim Raffaw Studio akan meninjau spesifikasi dan menghubungi Anda melalui WhatsApp.
                        </p>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <Link
                            :href="`/ajukan?service=${service.slug}`"
                            class="group w-full min-h-[48px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary rounded-sm px-5 py-3 font-label text-label-lg hover:bg-secondary transition-colors duration-state-change"
                        >
                            <span>Ajukan Layanan Ini</span>
                            <span
                                class="material-symbols-outlined text-[18px] transition-transform duration-200 group-hover:translate-x-1"
                                aria-hidden="true"
                            >
                                arrow_forward
                            </span>
                        </Link>

                        <Link
                            href="/layanan"
                            class="w-full min-h-[44px] inline-flex items-center justify-center border border-border bg-surface text-on-surface rounded-sm px-4 py-2.5 font-label text-label-md hover:bg-surface-container transition-colors duration-state-change"
                        >
                            Kembali ke Katalog
                        </Link>
                    </div>
                </aside>
            </div>

            <!-- Related Services -->
            <section
                v-if="relatedServices.length > 0"
                data-motion-section
                class="pt-8 border-t border-border flex flex-col gap-5"
            >
                <div class="flex items-center justify-between">
                    <h2 class="font-headline text-headline-sm text-on-surface">
                        Layanan Lain dalam Kategori yang Sama
                    </h2>
                    <Link href="/layanan" class="font-label text-label-md text-on-surface underline">
                        Lihat Semua
                    </Link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <article
                        v-for="item in relatedServices"
                        :key="item.id"
                        data-motion-stagger
                        class="raffaw-stagger-item group bg-surface border border-border rounded-sm p-5 flex flex-col justify-between gap-4 transition-all duration-300 hover:border-deep-black hover:-translate-y-0.5"
                    >
                        <div class="flex flex-col gap-1.5">
                            <span class="font-mono text-mono-sm text-muted">{{ item.code }}</span>
                            <h3 class="font-title text-title-md text-on-surface">{{ item.name }}</h3>
                            <p class="font-headline text-title-md text-on-surface tabular-nums mt-1">
                                {{ item.formatted_price }}
                            </p>
                        </div>

                        <Link
                            :href="`/layanan/${item.slug}`"
                            class="inline-flex items-center gap-1 font-label text-label-md text-on-surface underline"
                        >
                            <span>Lihat Detail</span>
                            <span
                                class="material-symbols-outlined text-[16px] transition-transform duration-200 group-hover:translate-x-1"
                                aria-hidden="true"
                            >
                                arrow_forward
                            </span>
                        </Link>
                    </article>
                </div>
            </section>
        </div>
    </component>
</template>