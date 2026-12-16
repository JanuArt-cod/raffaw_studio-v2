<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import PublicDesktopLayout from '../../layouts/public/PublicDesktopLayout.vue';
import PublicMobileLayout from '../../layouts/public/PublicMobileLayout.vue';

defineProps({
    serviceCategoriesCount: {
        type: Number,
        default: 0,
    },
    activeServicesCount: {
        type: Number,
        default: 0,
    },
    publishedPortfoliosCount: {
        type: Number,
        default: 0,
    },
});

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();

const siteSettings = computed(() => page.props.siteSettings ?? {});

const studioAddress = computed(
    () => siteSettings.value.studio_address || siteSettings.value.address || 'Indonesia'
);

const studioWhatsapp = computed(
    () => siteSettings.value.whatsapp_number || siteSettings.value.whatsapp || '—'
);

const studioEmail = computed(
    () => siteSettings.value.submission_email || siteSettings.value.email || '—'
);

const missions = [
    'Menghadirkan layanan percetakan dan desain grafis berstandar tinggi dengan ketepatan spesifikasi produksi.',
    'Membangun dan memelihara sistem web yang andal, terstruktur, aman, dan mudah dikelola oleh tim internal.',
    'Menyediakan aset dan produk digital siap pakai untuk mempercepat digitalisasi pelaku UMKM, sekolah, dan organisasi.',
    'Menjaga alur komunikasi proyek yang sederhana, transparan, dan responsif sejak pengajuan hingga serah terima.',
];

const values = [
    {
        icon: 'workspace_premium',
        title: 'Profesionalisme',
        description: 'Standar kerja terukur, dokumen penawaran jelas, dan komitmen ketepatan waktu pengerjaan.',
    },
    {
        icon: 'palette',
        title: 'Kreativitas',
        description: 'Pendekatan visual yang bersih, editorial, dan selaras dengan karakter identitas setiap klien.',
    },
    {
        icon: 'handshake',
        title: 'Kepercayaan',
        description: 'Transparansi tahapan pekerjaan, rincian biaya yang jujur, serta dokumentasi administrasi yang rapi.',
    },
    {
        icon: 'layers_clear',
        title: 'Kesederhanaan',
        description: 'Proses pengajuan layanan yang ringkas tanpa kerumitan berlapis bagi pelanggan.',
    },
    {
        icon: 'memory',
        title: 'Kapabilitas Teknologi',
        description: 'Penerapan arsitektur perangkat lunak modern untuk solusi digital yang berkelanjutan.',
    },
];

const clientSegments = [
    'Individu',
    'UMKM',
    'Sekolah & Pendidikan',
    'Perusahaan',
    'Organisasi',
];
</script>

<template>
    <Head title="Tentang Kami — Raffaw Studio" />

    <component :is="isMobileLayout ? PublicMobileLayout : PublicDesktopLayout">
        <div class="flex flex-col">
            <!-- 1. Hero / Studio Introduction -->
            <section data-motion-section class="border-b border-border bg-surface">
                <div class="max-w-7xl mx-auto px-5 lg:px-8 py-8 lg:py-16 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-8 flex flex-col gap-3">
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Tentang {{ siteSettings.studio_name || 'Raffaw Studio' }}
                        </span>
                        <h1 class="font-display text-display-md-mobile lg:text-display-lg text-on-surface text-balance">
                            Menyatukan Cetak, Desain, dan Sistem Digital.
                        </h1>
                        <p class="font-body text-body-md text-secondary max-w-2xl text-pretty">
                            <strong>One Stop Creative &amp; Digital Solutions</strong> — mitra kreatif dan teknologi terpadu bagi individu, UMKM, sekolah, perusahaan, dan organisasi.
                        </p>
                    </div>

                    <div class="lg:col-span-4 grid grid-cols-3 lg:grid-cols-1 gap-3">
                        <div
                            data-motion-stagger
                            class="raffaw-stagger-item bg-surface-container border border-border rounded-sm p-4 transition-colors duration-200 hover:border-deep-black"
                        >
                            <span class="font-mono text-label-sm text-muted uppercase">Bidang Layanan</span>
                            <p class="font-headline text-headline-sm text-on-surface tabular-nums mt-0.5">
                                {{ serviceCategoriesCount }} Kategori
                            </p>
                        </div>
                        <div
                            data-motion-stagger
                            class="raffaw-stagger-item bg-surface-container border border-border rounded-sm p-4 transition-colors duration-200 hover:border-deep-black"
                        >
                            <span class="font-mono text-label-sm text-muted uppercase">Layanan Aktif</span>
                            <p class="font-headline text-headline-sm text-on-surface tabular-nums mt-0.5">
                                {{ activeServicesCount }} Layanan
                            </p>
                        </div>
                        <div
                            data-motion-stagger
                            class="raffaw-stagger-item bg-surface-container border border-border rounded-sm p-4 transition-colors duration-200 hover:border-deep-black"
                        >
                            <span class="font-mono text-label-sm text-muted uppercase">Portofolio Terbit</span>
                            <p class="font-headline text-headline-sm text-on-surface tabular-nums mt-0.5">
                                {{ publishedPortfoliosCount }} Karya
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. Brand Story & Vision / Mission -->
            <section data-motion-section class="border-b border-border bg-surface-container">
                <div class="max-w-7xl mx-auto px-5 lg:px-8 py-10 lg:py-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <div class="lg:col-span-5 flex flex-col gap-4">
                        <div>
                            <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                                Latar Belakang
                            </span>
                            <h2 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface mt-1">
                                Satu Mitra untuk Kebutuhan Visual &amp; Sistem.
                            </h2>
                        </div>

                        <p class="font-body text-body-md text-on-surface text-pretty">
                            {{ siteSettings.studio_name || 'Raffaw Studio' }} hadir untuk menjawab kebutuhan pelaku usaha dan institusi yang ingin menyelesaikan kebutuhan desain, produksi cetak, hingga pengembangan aplikasi web secara terpadu dalam satu alur kerja yang terukur.
                        </p>

                        <div
                            data-motion-stagger
                            class="raffaw-stagger-item bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm p-6 flex flex-col gap-2 mt-2"
                        >
                            <span class="font-mono text-mono-sm text-light-gray uppercase">Visi Studio</span>
                            <p class="font-title text-title-lg text-pure-white">
                                Menjadi mitra solusi kreatif dan digital terpadu yang tepercaya, presisi, dan relevan bagi pertumbuhan bisnis serta institusi di Indonesia.
                            </p>
                        </div>
                    </div>

                    <div
                        data-motion-stagger
                        class="raffaw-stagger-item lg:col-span-7 bg-surface border border-border rounded-sm p-6 lg:p-8 flex flex-col gap-4"
                    >
                        <div>
                            <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                                Arah Kerja
                            </span>
                            <h2 class="font-headline text-headline-sm text-on-surface mt-1">
                                Misi {{ siteSettings.studio_name || 'Raffaw Studio' }}
                            </h2>
                        </div>

                        <ol class="divide-y divide-border">
                            <li
                                v-for="(mission, idx) in missions"
                                :key="idx"
                                data-motion-stagger
                                class="raffaw-stagger-item py-3.5 first:pt-0 last:pb-0 flex items-start gap-3.5"
                            >
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                    {{ String(idx + 1).padStart(2, '0') }}
                                </span>
                                <span class="font-body text-body-md text-secondary">
                                    {{ mission }}
                                </span>
                            </li>
                        </ol>
                    </div>
                </div>
            </section>

            <!-- 3. Business Values -->
            <section data-motion-section class="border-b border-border bg-surface">
                <div class="max-w-7xl mx-auto px-5 lg:px-8 py-10 lg:py-14 flex flex-col gap-6">
                    <div>
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Nilai Bisnis
                        </span>
                        <h2 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface mt-1">
                            Prinsip Kerja Kami
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                        <article
                            v-for="val in values"
                            :key="val.title"
                            data-motion-stagger
                            class="raffaw-stagger-item bg-surface-container border border-border rounded-sm p-5 flex flex-col gap-2.5 transition-all duration-300 hover:border-deep-black hover:bg-surface hover:-translate-y-0.5"
                        >
                            <span class="material-symbols-outlined text-[22px] text-on-surface" aria-hidden="true">
                                {{ val.icon }}
                            </span>
                            <h3 class="font-title text-title-md text-on-surface">
                                {{ val.title }}
                            </h3>
                            <p class="font-body text-body-sm text-secondary">
                                {{ val.description }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- 4. Official Studio Identity & Audience -->
            <section data-motion-section class="bg-surface-container">
                <div class="max-w-7xl mx-auto px-5 lg:px-8 py-10 lg:py-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <div class="lg:col-span-7 flex flex-col gap-4">
                        <div>
                            <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                                Identitas
                            </span>
                            <h2 class="font-headline text-headline-sm text-on-surface mt-1">
                                Informasi Operasional
                            </h2>
                        </div>

                        <dl
                            data-motion-stagger
                            class="raffaw-stagger-item divide-y divide-border border border-border rounded-sm bg-surface px-5"
                        >
                            <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                                <dt class="font-label text-label-sm text-muted uppercase">Nama Studio</dt>
                                <dd class="font-body text-body-md text-on-surface font-medium">
                                    {{ siteSettings.studio_name || 'Raffaw Studio' }}
                                </dd>
                            </div>
                            <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                                <dt class="font-label text-label-sm text-muted uppercase">Alamat Studio</dt>
                                <dd class="font-body text-body-sm text-secondary sm:text-right max-w-md">
                                    {{ studioAddress }}
                                </dd>
                            </div>
                            <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                                <dt class="font-label text-label-sm text-muted uppercase">Jam Operasional</dt>
                                <dd class="font-mono text-mono-sm text-secondary">
                                    {{ siteSettings.operational_hours || 'Senin – Jumat, 09.00 – 14.00 WIB' }}
                                </dd>
                            </div>
                            <div class="py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                                <dt class="font-label text-label-sm text-muted uppercase">Kontak</dt>
                                <dd class="font-mono text-mono-sm text-secondary">
                                    {{ studioWhatsapp }} • {{ studioEmail }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div
                        data-motion-stagger
                        class="raffaw-stagger-item lg:col-span-5 bg-surface border border-border rounded-sm p-6 flex flex-col gap-5"
                    >
                        <div class="flex flex-col gap-2">
                            <span class="font-mono text-mono-sm text-muted uppercase">Segmen Pelanggan</span>
                            <h3 class="font-title text-title-lg text-on-surface">
                                Pihak yang Kami Layani
                            </h3>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <span
                                    v-for="segment in clientSegments"
                                    :key="segment"
                                    class="px-3 py-1.5 border border-border bg-surface-container rounded-sm font-label text-label-sm text-on-surface transition-colors duration-200 hover:border-deep-black"
                                >
                                    {{ segment }}
                                </span>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-border flex flex-col gap-2.5">
                            <Link
                                href="/ajukan"
                                class="group w-full min-h-[48px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary rounded-sm px-5 py-3 font-label text-label-lg hover:bg-secondary transition-colors duration-state-change"
                            >
                                <span>Konsultasikan</span>
                                <span
                                    class="material-symbols-outlined text-[18px] transition-transform duration-200 group-hover:translate-x-1"
                                    aria-hidden="true"
                                >
                                    arrow_forward
                                </span>
                            </Link>
                            <Link
                                href="/kontak"
                                class="w-full min-h-[44px] inline-flex items-center justify-center border border-border bg-surface text-on-surface rounded-sm px-4 py-2.5 font-label text-label-md hover:bg-surface-container transition-colors duration-state-change"
                            >
                                Hubungi Kami
                            </Link>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </component>
</template>