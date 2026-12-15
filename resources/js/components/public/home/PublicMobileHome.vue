<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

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

const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});

const workflowSteps = [
    { step: '01', title: 'Ajukan Kebutuhan', desc: 'Pilih satu layanan dan isi spesifikasi singkat.' },
    { step: '02', title: 'Peninjauan & Penawaran', desc: 'Tim meninjau kebutuhan dan mengirim penawaran resmi.' },
    { step: '03', title: 'Produksi Terukur', desc: 'Pengerjaan bertahap sesuai alur layanan.' },
    { step: '04', title: 'Serah Terima', desc: 'Verifikasi hasil akhir dan pelunasan transaksi.' },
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
    <div class="flex flex-col">
        <!-- 1. MOBILE HERO SECTION -->
        <section class="px-5 pt-7 pb-8 border-b border-border bg-surface flex flex-col gap-5">
            <div class="flex flex-col gap-2">
                <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                    One Stop Creative &amp; Digital
                </span>
                <h1 class="font-display text-display-lg-mobile text-on-surface text-balance">
                    Solusi Cetak, Desain Grafis, &amp; Sistem Digital.
                </h1>
                <p class="font-body text-body-md text-secondary">
                    Mitra kreatif dan teknologi terpadu untuk individu, UMKM, sekolah, perusahaan, dan organisasi.
                </p>
            </div>

            <div class="flex flex-col gap-2.5">
                <Link
                    href="/ajukan"
                    class="w-full min-h-[48px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary rounded-sm px-5 py-3 font-label text-label-lg"
                >
                    <span>Ajukan Layanan Sekarang</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </Link>
                <Link
                    href="/layanan"
                    class="w-full min-h-[44px] inline-flex items-center justify-center border border-border bg-surface text-on-surface rounded-sm px-5 py-2.5 font-label text-label-md"
                >
                    Jelajahi Katalog Layanan
                </Link>
            </div>
        </section>

        <!-- 2. DYNAMIC SERVICE CATEGORIES -->
        <section
            v-for="(category, idx) in serviceCategories"
            :key="category.id"
            class="px-5 py-7 border-b border-border flex flex-col gap-4"
            :class="idx % 2 === 0 ? 'bg-surface-container' : 'bg-surface'"
        >
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="font-mono text-mono-sm text-muted uppercase">
                        Kategori {{ String(idx + 1).padStart(2, '0') }}
                    </span>
                    <h2 class="font-headline text-headline-lg-mobile text-on-surface">
                        {{ category.name }}
                    </h2>
                </div>
                <Link
                    :href="`/layanan?category=${category.slug}`"
                    class="font-label text-label-sm text-on-surface underline shrink-0"
                >
                    Semua
                </Link>
            </div>

            <div class="flex flex-col gap-3">
                <article
                    v-for="service in category.services.slice(0, 2)"
                    :key="service.id"
                    class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-mono text-mono-sm text-muted">{{ service.code }}</span>
                            <h3 class="font-title text-title-md text-on-surface mt-0.5">
                                {{ service.name }}
                            </h3>
                        </div>
                        <span
                            class="px-2 py-0.5 rounded-xs font-label text-label-sm shrink-0"
                            :class="pricingBadgeClass(service.pricing_mode)"
                        >
                            {{ service.pricing_mode_label }}
                        </span>
                    </div>

                    <p v-if="service.summary" class="font-body text-body-sm text-secondary">
                        {{ service.summary }}
                    </p>

                    <p class="font-headline text-title-lg text-on-surface tabular-nums">
                        {{ service.formatted_price }}
                    </p>

                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-border">
                        <Link
                            :href="`/layanan/${service.slug}`"
                            class="min-h-[44px] inline-flex items-center justify-center bg-surface text-on-surface border border-border rounded-sm font-label text-label-md"
                        >
                            Detail
                        </Link>
                        <Link
                            :href="`/ajukan?service=${service.slug}`"
                            class="min-h-[44px] inline-flex items-center justify-center bg-primary text-on-primary rounded-sm font-label text-label-md"
                        >
                            Ajukan
                        </Link>
                    </div>
                </article>
            </div>
        </section>

        <!-- 3. WORKFLOW STEPS -->
        <section class="px-5 py-8 border-b border-border bg-surface flex flex-col gap-4">
            <div>
                <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">Alur Kerja</span>
                <h2 class="font-headline text-headline-lg-mobile text-on-surface mt-1">
                    4 Tahap Pengerjaan
                </h2>
            </div>

            <div class="grid grid-cols-1 gap-3">
                <div
                    v-for="item in workflowSteps"
                    :key="item.step"
                    class="bg-surface-container border border-border rounded-sm p-4 flex items-start gap-3"
                >
                    <span class="font-mono text-mono-sm text-on-surface font-semibold">{{ item.step }}</span>
                    <div class="flex flex-col gap-0.5">
                        <h3 class="font-title text-title-md text-on-surface">{{ item.title }}</h3>
                        <p class="font-body text-body-sm text-secondary">{{ item.desc }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. FEATURED PORTFOLIOS -->
        <section
            v-if="featuredPortfolios.length > 0"
            class="px-5 py-8 border-b border-border bg-surface-container flex flex-col gap-4"
        >
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="font-mono text-mono-sm text-muted uppercase">Portofolio</span>
                    <h2 class="font-headline text-headline-lg-mobile text-on-surface">
                        Karya Terpilih
                    </h2>
                </div>
                <Link href="/portofolio" class="font-label text-label-sm text-on-surface underline">
                    Lihat Semua
                </Link>
            </div>

            <div class="flex flex-col gap-3">
                <article
                    v-for="item in featuredPortfolios.slice(0, 2)"
                    :key="item.id"
                    class="bg-surface border border-border rounded-sm overflow-hidden flex flex-col"
                >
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
                    <div class="p-4 flex flex-col gap-1.5">
                        <span class="font-mono text-mono-sm text-muted">
                            {{ item.category }}<template v-if="item.project_year"> • {{ item.project_year }}</template>
                        </span>
                        <h3 class="font-title text-title-md text-on-surface">{{ item.title }}</h3>
                    </div>
                </article>
            </div>
        </section>

        <!-- 5. FEATURED DIGITAL PRODUCTS -->
        <section
            v-if="featuredDigitalProducts.length > 0"
            class="px-5 py-8 border-b border-border bg-surface flex flex-col gap-4"
        >
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="font-mono text-mono-sm text-muted uppercase">Produk Digital</span>
                    <h2 class="font-headline text-headline-lg-mobile text-on-surface">
                        Aset Siap Pakai
                    </h2>
                </div>
                <Link href="/produk-digital" class="font-label text-label-sm text-on-surface underline">
                    Lihat Semua
                </Link>
            </div>

            <div class="flex flex-col gap-3">
                <article
                    v-for="product in featuredDigitalProducts.slice(0, 2)"
                    :key="product.id"
                    class="bg-surface-container border border-border rounded-sm p-4 flex flex-col gap-2.5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-mono-sm text-muted">{{ product.code }}</span>
                        <span class="font-headline text-title-md text-on-surface tabular-nums">
                            {{ product.formatted_price }}
                        </span>
                    </div>
                    <h3 class="font-title text-title-md text-on-surface">{{ product.name }}</h3>
                    <a
                        v-if="product.external_url"
                        :href="product.external_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="min-h-[40px] inline-flex items-center justify-center gap-1 bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-md mt-1"
                    >
                        <span>{{ product.external_label || 'Beli di Lynk.id' }}</span>
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                    </a>
                </article>
            </div>
        </section>

        <!-- 6. CLOSING CTA -->
        <section class="px-5 py-9 bg-surface-inverse text-on-surface-inverse flex flex-col gap-3">
            <span class="font-mono text-mono-sm text-light-gray uppercase tracking-widest">
                {{ siteSettings.studio_name || 'Raffaw Studio' }}
            </span>
            <h2 class="font-headline text-headline-lg-mobile text-pure-white">
                Mulai Konsultasi Proyek Anda Hari Ini.
            </h2>
            <p class="font-body text-body-sm text-light-gray">
                Ajukan permintaan layanan tanpa membuat akun, atau hubungi tim kami melalui halaman kontak resmi.
            </p>
            <div class="flex flex-col gap-2 pt-2">
                <Link
                    href="/ajukan"
                    class="w-full min-h-[48px] inline-flex items-center justify-center bg-pure-white text-pure-black rounded-sm px-5 py-3 font-label text-label-lg"
                >
                    Ajukan Layanan
                </Link>
                <Link
                    href="/kontak"
                    class="w-full min-h-[44px] inline-flex items-center justify-center border border-dark-gray text-pure-white rounded-sm px-5 py-2.5 font-label text-label-md"
                >
                    Hubungi Kontak Resmi
                </Link>
            </div>
        </section>
    </div>
</template>