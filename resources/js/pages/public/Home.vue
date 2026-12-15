<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import PublicDesktopLayout from '../../layouts/public/PublicDesktopLayout.vue';
import PublicMobileLayout from '../../layouts/public/PublicMobileLayout.vue';
import PublicMobileHome from '../../components/public/home/PublicMobileHome.vue';

const props = defineProps({
    serviceCategories: {
        type: Array,
        default: () => [],
    },
    featuredPortfolios: {
        type: Array,
        default: () => [],
    },
    featuredDigitalProducts: {
        type: Array,
        default: () => [],
    },
});

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});

const totalActiveServices = computed(() =>
    props.serviceCategories.reduce((sum, cat) => sum + (cat.services?.length ?? 0), 0)
);

const workflowSteps = [
    {
        number: '01',
        title: 'Pengajuan Layanan',
        description: 'Pilih satu layanan sesuai kebutuhan dan lengkapi spesifikasi awal melalui formulir tanpa perlu login.',
    },
    {
        number: '02',
        title: 'Peninjauan & Penawaran',
        description: 'Tim meninjau detail kebutuhan, menghubungi via WhatsApp, dan menerbitkan penawaran harga resmi (PDF).',
    },
    {
        number: '03',
        title: 'Produksi / Pengembangan',
        description: 'Pesanan diproses bertahap mengikuti alur kerja spesifik layanan dengan pencatatan progres terstruktur.',
    },
    {
        number: '04',
        title: 'Serah Terima & Selesai',
        description: 'Hasil pekerjaan diverifikasi bersama klien hingga penyelesaian administrasi dan serah terima akhir.',
    },
];

const pricingBadgeClass = (mode) => {
    if (mode === 'fixed') {
        return 'bg-surface-inverse text-on-surface-inverse';
    }
    if (mode === 'starting_from') {
        return 'border border-outline bg-surface-container text-on-surface';
    }

    return 'border border-dashed border-outline bg-surface text-secondary';
};
</script>

<template>
    <Head :title="`${siteSettings.studio_name || 'Raffaw Studio'} — Creative & Digital Solutions`" />

    <PublicMobileLayout v-if="isMobileLayout">
        <PublicMobileHome
            :service-categories="serviceCategories"
            :featured-portfolios="featuredPortfolios"
            :featured-digital-products="featuredDigitalProducts"
        />
    </PublicMobileLayout>

    <PublicDesktopLayout v-else>
        <!-- 1. HERO SECTION -->
        <section class="border-b border-border bg-surface">
            <div class="max-w-7xl mx-auto px-12 py-20 grid grid-cols-12 gap-10 items-center">
                <div class="col-span-7 flex flex-col gap-6">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        One Stop Creative &amp; Digital Solutions
                    </span>
                    <h1 class="font-display text-display-lg text-on-surface text-balance">
                        Menyatukan Percetakan, Desain Grafis, &amp; Sistem Digital.
                    </h1>
                    <p class="font-body text-body-md text-secondary max-w-2xl text-pretty">
                        {{ siteSettings.studio_name || 'Raffaw Studio' }} membantu individu, UMKM, sekolah, perusahaan, dan organisasi menyelesaikan kebutuhan visual maupun perangkat lunak web dalam satu alur kerja yang presisi.
                    </p>
                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        <Link
                            href="/ajukan"
                            class="inline-flex items-center justify-center gap-2 bg-primary text-on-primary rounded-sm px-6 py-3.5 font-label text-label-lg hover:bg-secondary transition-colors duration-state-change"
                        >
                            <span>Ajukan Layanan Sekarang</span>
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                        </Link>
                        <Link
                            href="/layanan"
                            class="inline-flex items-center justify-center border border-border bg-surface text-on-surface rounded-sm px-6 py-3.5 font-label text-label-lg hover:bg-surface-container transition-colors duration-state-change"
                        >
                            Lihat Katalog Layanan
                        </Link>
                    </div>
                </div>

                <div class="col-span-5 bg-surface-container border border-border rounded-sm p-8 flex flex-col gap-6">
                    <div class="flex items-center justify-between border-b border-border pb-4">
                        <span class="font-mono text-mono-sm text-muted uppercase">Ringkasan Studio</span>
                        <span class="px-2.5 py-0.5 bg-surface-inverse text-on-surface-inverse font-mono text-label-sm">
                            AKTIF
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-surface border border-border rounded-sm p-4">
                            <span class="font-label text-label-sm text-muted uppercase">Pilar Layanan</span>
                            <p class="font-headline text-headline-sm text-on-surface tabular-nums mt-1">
                                {{ serviceCategories.length }} Kategori
                            </p>
                        </div>
                        <div class="bg-surface border border-border rounded-sm p-4">
                            <span class="font-label text-label-sm text-muted uppercase">Layanan Tersedia</span>
                            <p class="font-headline text-headline-sm text-on-surface tabular-nums mt-1">
                                {{ totalActiveServices }} Layanan
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 font-body text-body-sm text-secondary border-t border-border pt-4">
                        <span class="font-label text-label-sm text-on-surface uppercase">Operasional Resmi</span>
                        <p>{{ siteSettings.operational_hours || 'Senin – Sabtu, 09.00 – 17.00 WIB' }}</p>
                        <p class="font-mono text-mono-sm text-muted">{{ siteSettings.whatsapp_number || '' }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. SERVICE CATEGORIES & FEATURED SERVICES -->
        <section class="border-b border-border bg-surface-container">
            <div class="max-w-7xl mx-auto px-12 py-16 flex flex-col gap-10">
                <div class="flex items-end justify-between gap-6 border-b border-border pb-5">
                    <div class="flex flex-col gap-1.5">
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Katalog Layanan
                        </span>
                        <h2 class="font-headline text-headline-lg text-on-surface">
                            Empat Pilar Layanan Utama
                        </h2>
                    </div>
                    <Link
                        href="/layanan"
                        class="inline-flex items-center gap-1.5 font-label text-label-lg text-on-surface underline"
                    >
                        <span>Lihat Semua Layanan</span>
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                    </Link>
                </div>

                <div class="flex flex-col gap-8">
                    <div
                        v-for="(category, idx) in serviceCategories"
                        :key="category.id"
                        class="bg-surface border border-border rounded-sm p-6 flex flex-col gap-5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-border pb-4">
                            <div class="flex items-center gap-3">
                                <span class="font-mono text-mono-sm text-muted">
                                    {{ String(idx + 1).padStart(2, '0') }}
                                </span>
                                <h3 class="font-headline text-headline-sm text-on-surface">
                                    {{ category.name }}
                                </h3>
                            </div>
                            <Link
                                :href="`/layanan?category=${category.slug}`"
                                class="font-label text-label-md text-on-surface underline"
                            >
                                Lihat Kategori {{ category.name }} →
                            </Link>
                        </div>

                        <div class="grid grid-cols-3 gap-5">
                            <article
                                v-for="service in category.services.slice(0, 3)"
                                :key="service.id"
                                class="bg-surface-container border border-border rounded-sm p-5 flex flex-col justify-between gap-4"
                            >
                                <div class="flex flex-col gap-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono text-mono-sm text-muted">{{ service.code }}</span>
                                        <span
                                            class="px-2 py-0.5 rounded-xs font-label text-label-sm"
                                            :class="pricingBadgeClass(service.pricing_mode)"
                                        >
                                            {{ service.pricing_mode_label }}
                                        </span>
                                    </div>
                                    <h4 class="font-title text-title-md text-on-surface">
                                        {{ service.name }}
                                    </h4>
                                    <p v-if="service.summary" class="font-body text-body-sm text-secondary">
                                        {{ service.summary }}
                                    </p>
                                </div>

                                <div class="flex flex-col gap-3 pt-3 border-t border-border">
                                    <span class="font-headline text-title-md text-on-surface tabular-nums">
                                        {{ service.formatted_price }}
                                    </span>
                                    <div class="grid grid-cols-2 gap-2">
                                        <Link
                                            :href="`/layanan/${service.slug}`"
                                            class="inline-flex items-center justify-center border border-border bg-surface text-on-surface rounded-sm px-3 py-2 font-label text-label-sm hover:bg-surface-container"
                                        >
                                            Detail
                                        </Link>
                                        <Link
                                            :href="`/ajukan?service=${service.slug}`"
                                            class="inline-flex items-center justify-center bg-primary text-on-primary rounded-sm px-3 py-2 font-label text-label-sm hover:bg-secondary"
                                        >
                                            Ajukan
                                        </Link>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. WORKFLOW STEPS -->
        <section class="border-b border-border bg-surface">
            <div class="max-w-7xl mx-auto px-12 py-16 flex flex-col gap-8">
                <div class="flex flex-col gap-1.5">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Cara Kerja
                    </span>
                    <h2 class="font-headline text-headline-lg text-on-surface">
                        Alur Pengajuan Hingga Serah Terima
                    </h2>
                </div>

                <div class="grid grid-cols-4 gap-6">
                    <article
                        v-for="item in workflowSteps"
                        :key="item.number"
                        class="bg-surface-container border border-border rounded-sm p-6 flex flex-col gap-3"
                    >
                        <span class="font-display text-headline-sm text-on-surface">{{ item.number }}</span>
                        <h3 class="font-title text-title-md text-on-surface">{{ item.title }}</h3>
                        <p class="font-body text-body-sm text-secondary">{{ item.description }}</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- 4. FEATURED PORTFOLIOS -->
        <section v-if="featuredPortfolios.length > 0" class="border-b border-border bg-surface-container">
            <div class="max-w-7xl mx-auto px-12 py-16 flex flex-col gap-8">
                <div class="flex items-end justify-between gap-6 border-b border-border pb-5">
                    <div class="flex flex-col gap-1.5">
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Rekam Karya
                        </span>
                        <h2 class="font-headline text-headline-lg text-on-surface">
                            Portofolio Proyek Terpilih
                        </h2>
                    </div>
                    <Link
                        href="/portofolio"
                        class="inline-flex items-center gap-1.5 font-label text-label-lg text-on-surface underline"
                    >
                        <span>Lihat Semua Portofolio</span>
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                    </Link>
                </div>

                <div class="grid grid-cols-3 gap-6">
                    <article
                        v-for="item in featuredPortfolios.slice(0, 3)"
                        :key="item.id"
                        class="bg-surface border border-border rounded-sm overflow-hidden flex flex-col justify-between"
                    >
                        <div>
                            <div class="aspect-[4/3] border-b border-border bg-surface-container overflow-hidden flex items-center justify-center">
                                <img
                                    v-if="item.cover_url"
                                    :src="item.cover_url"
                                    :alt="item.title"
                                    class="w-full h-full object-cover grayscale"
                                >
                                <span v-else class="font-mono text-label-sm text-muted uppercase">
                                    {{ item.category }}
                                </span>
                            </div>
                            <div class="p-6 flex flex-col gap-2">
                                <span class="font-mono text-mono-sm text-muted">
                                    {{ item.category }}
                                    <template v-if="item.project_year"> • {{ item.project_year }}</template>
                                </span>
                                <h3 class="font-title text-title-lg text-on-surface">{{ item.title }}</h3>
                                <p v-if="item.description" class="font-body text-body-sm text-secondary">
                                    {{ item.description }}
                                </p>
                            </div>
                        </div>
                        <div class="px-6 py-3.5 border-t border-border flex items-center justify-between">
                            <span class="font-label text-label-sm text-muted">
                                {{ item.client_type || item.category }}
                            </span>
                            <Link href="/portofolio" class="font-label text-label-sm text-on-surface underline">
                                Galeri →
                            </Link>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- 5. FEATURED DIGITAL PRODUCTS -->
        <section v-if="featuredDigitalProducts.length > 0" class="border-b border-border bg-surface">
            <div class="max-w-7xl mx-auto px-12 py-16 flex flex-col gap-8">
                <div class="flex items-end justify-between gap-6 border-b border-border pb-5">
                    <div class="flex flex-col gap-1.5">
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Produk Digital
                        </span>
                        <h2 class="font-headline text-headline-lg text-on-surface">
                            Aset &amp; Templat Digital Resmi
                        </h2>
                    </div>
                    <Link
                        href="/produk-digital"
                        class="inline-flex items-center gap-1.5 font-label text-label-lg text-on-surface underline"
                    >
                        <span>Lihat Semua Produk Digital</span>
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                    </Link>
                </div>

                <div class="grid grid-cols-3 gap-6">
                    <article
                        v-for="product in featuredDigitalProducts.slice(0, 3)"
                        :key="product.id"
                        class="bg-surface-container border border-border rounded-sm p-6 flex flex-col justify-between gap-4"
                    >
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-mono-sm text-muted">{{ product.code }}</span>
                                <span class="px-2 py-0.5 border border-deep-black rounded-xs font-label text-label-sm text-on-surface">
                                    {{ product.external_platform || 'Lynk.id' }}
                                </span>
                            </div>
                            <h3 class="font-title text-title-lg text-on-surface">{{ product.name }}</h3>
                            <p v-if="product.description" class="font-body text-body-sm text-secondary">
                                {{ product.description }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-3 pt-4 border-t border-border">
                            <span class="font-headline text-title-lg text-on-surface tabular-nums">
                                {{ product.formatted_price }}
                            </span>
                            <a
                                v-if="product.external_url"
                                :href="product.external_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2.5 font-label text-label-md hover:bg-secondary"
                            >
                                <span>{{ product.external_label || 'Beli di Lynk.id' }}</span>
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                            </a>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- 6. ABOUT STUDIO BRIEF -->
        <section class="border-b border-border bg-surface-container">
            <div class="max-w-7xl mx-auto px-12 py-16 grid grid-cols-12 gap-8 items-center">
                <div class="col-span-8 flex flex-col gap-3">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Profil Singkat
                    </span>
                    <h2 class="font-headline text-headline-lg text-on-surface">
                        Mitra Kreatif &amp; Digital yang Terstruktur.
                    </h2>
                    <p class="font-body text-body-md text-secondary max-w-2xl">
                        Setiap layanan dirancang dengan alur kerja terdokumentasi, transparansi biaya, dan pendampingan teknis yang jelas sejak tahap konsultasi awal.
                    </p>
                </div>
                <div class="col-span-4 flex justify-end">
                    <Link
                        href="/tentang-kami"
                        class="inline-flex items-center gap-2 border border-primary bg-surface text-on-surface rounded-sm px-6 py-3 font-label text-label-lg hover:bg-surface-inverse hover:text-on-surface-inverse transition-colors duration-state-change"
                    >
                        <span>Tentang {{ siteSettings.studio_name || 'Raffaw Studio' }}</span>
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                    </Link>
                </div>
            </div>
        </section>

        <!-- 7. FINAL CALL TO ACTION -->
        <section class="bg-surface-inverse text-on-surface-inverse">
            <div class="max-w-7xl mx-auto px-12 py-16 flex items-center justify-between gap-8">
                <div class="flex flex-col gap-2 max-w-2xl">
                    <span class="font-mono text-mono-sm text-light-gray uppercase tracking-widest">
                        Mulai Pengajuan
                    </span>
                    <h2 class="font-headline text-headline-lg text-pure-white">
                        Siap Mendiskusikan Kebutuhan Proyek Anda?
                    </h2>
                    <p class="font-body text-body-md text-light-gray">
                        Kirim spesifikasi layanan untuk memperoleh nomor referensi resmi, atau hubungi tim kami melalui kanal kontak resmi.
                    </p>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <Link
                        href="/kontak"
                        class="inline-flex items-center justify-center border border-dark-gray text-pure-white rounded-sm px-5 py-3.5 font-label text-label-lg hover:border-pure-white"
                    >
                        Kontak Resmi
                    </Link>
                    <Link
                        href="/ajukan"
                        class="inline-flex items-center justify-center gap-2 bg-pure-white text-pure-black rounded-sm px-6 py-3.5 font-label text-label-lg hover:bg-light-gray"
                    >
                        <span>Ajukan Layanan</span>
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                    </Link>
                </div>
            </div>
        </section>
    </PublicDesktopLayout>
</template>