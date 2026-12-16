<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import PublicDesktopLayout from '../../layouts/public/PublicDesktopLayout.vue';
import PublicMobileLayout from '../../layouts/public/PublicMobileLayout.vue';

const props = defineProps({
    filters: {
        type: Object,
        default: () => ({
            code: '',
            whatsapp: '',
        }),
    },
    hasSearched: {
        type: Boolean,
        default: false,
    },
    lookupError: {
        type: String,
        default: null,
    },
    result: {
        type: Object,
        default: null,
    },
});

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();
const siteSettings = computed(() => page.props.siteSettings ?? {});

const form = useForm({
    code: props.filters?.code || '',
    whatsapp: props.filters?.whatsapp || '',
});

const submitLookup = () => {
    form.transform((data) => ({
        code: String(data.code || '').trim().toUpperCase(),
        whatsapp: String(data.whatsapp || '').trim(),
    })).get('/cek-status', {
        preserveScroll: true,
    });
};

const resetLookup = () => {
    form.code = '';
    form.whatsapp = '';
    form.get('/cek-status', {
        preserveScroll: true,
    });
};

const whatsappStudioUrl = computed(() => {
    const rawWa = String(
        siteSettings.value.whatsapp_number || siteSettings.value.whatsapp || ''
    ).replace(/\D+/g, '');

    if (!rawWa) {
        return null;
    }

    const normalized = rawWa.startsWith('0') ? `62${rawWa.slice(1)}` : rawWa;
    const refText = props.result?.inquiry?.reference_number
        ? ` dengan nomor referensi ${props.result.inquiry.reference_number}`
        : '';
    const message = encodeURIComponent(
        `Halo Raffaw Studio, saya ingin menanyakan progres pengajuan layanan${refText}.`
    );

    return `https://wa.me/${normalized}?text=${message}`;
});

const inquiryStatusBadgeClass = (status) => {
    if (status === 'menjadi_pesanan') {
        return 'bg-primary text-on-primary border-primary';
    }
    if (status === 'ditutup') {
        return 'bg-surface-container text-muted border-border';
    }

    return 'bg-surface text-on-surface border-deep-black';
};

const quotationStatusBadgeClass = (status) => {
    if (status === 'disetujui') {
        return 'bg-primary text-on-primary border-primary';
    }
    if (status === 'ditolak' || status === 'kedaluwarsa') {
        return 'bg-surface-container text-muted border-border';
    }

    return 'bg-surface text-on-surface border-deep-black';
};

const orderStatusBadgeClass = (status) => {
    if (status === 'selesai') {
        return 'bg-primary text-on-primary border-primary';
    }
    if (status === 'dibatalkan') {
        return 'bg-surface-container text-muted border-border';
    }

    return 'bg-surface text-on-surface border-deep-black';
};

const paymentStatusBadgeClass = (status) => {
    if (status === 'lunas') {
        return 'bg-primary text-on-primary border-primary';
    }
    if (status === 'dibayar_sebagian') {
        return 'bg-surface-container text-on-surface border-deep-black';
    }

    return 'bg-surface text-secondary border-border';
};
</script>

<template>
    <Head title="Cek Status Pengajuan & Pesanan — Raffaw Studio" />

    <component :is="isMobileLayout ? PublicMobileLayout : PublicDesktopLayout">
        <div class="max-w-6xl mx-auto px-5 lg:px-12 py-8 lg:py-16 flex flex-col gap-8">
            <!-- Header -->
            <div class="border-b border-border pb-6 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="flex flex-col gap-2 max-w-2xl">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Pelacakan Pengajuan &amp; Pesanan
                    </span>
                    <h1 class="font-display text-display-md-mobile lg:text-display-lg text-on-surface text-balance">
                        Status Pesanan.
                    </h1>
                    <p class="font-body text-body-md text-secondary">
                        Masukkan Nomor Referensi Pengajuan (<span class="font-mono text-on-surface"> INQ-...</span>) atau Nomor Pesanan (<span class="font-mono text-on-surface"> ORD-...</span>) beserta Nomor WhatsApp pemohon untuk melihat rincian jawaban, penawaran harga, dan tahapan pengerjaan.
                    </p>
                </div>

                <Link
                    href="/ajukan"
                    class="inline-flex items-center justify-center gap-2 border border-deep-black bg-surface text-on-surface rounded-sm px-4 py-2.5 font-label text-label-md hover:bg-surface-container shrink-0"
                >
                    <span>Ajukan</span>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                </Link>
            </div>

            <!-- Lookup Form Card -->
            <section
                aria-label="Formulir Pencarian Status"
                class="bg-surface-container border border-deep-black rounded-sm p-5 lg:p-8"
            >
                <form class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-end" @submit.prevent="submitLookup">
                    <div class="lg:col-span-5 flex flex-col gap-1.5">
                        <label for="tracking-code" class="font-label text-label-md text-on-surface">
                            Nomor Pesanan <span class="text-on-surface">*</span>
                        </label>
                        <input
                            id="tracking-code"
                            v-model="form.code"
                            type="text"
                            required
                            autocomplete="off"
                            placeholder="Contoh: INQ-202612-0001 atau ORD-202612-0001"
                            class="w-full min-h-[46px] px-3.5 py-2.5 bg-surface border border-border rounded-sm font-mono text-mono-sm text-on-surface uppercase focus:outline-none focus:border-deep-black"
                        >
                    </div>

                    <div class="lg:col-span-4 flex flex-col gap-1.5">
                        <label for="tracking-whatsapp" class="font-label text-label-md text-on-surface">
                            Nomor WhatsApp <span class="text-on-surface">*</span>
                        </label>
                        <input
                            id="tracking-whatsapp"
                            v-model="form.whatsapp"
                            type="tel"
                            required
                            placeholder="Contoh: 081234567890"
                            class="w-full min-h-[46px] px-3.5 py-2.5 bg-surface border border-border rounded-sm font-mono text-mono-sm text-on-surface focus:outline-none focus:border-deep-black"
                        >
                    </div>

                    <div class="lg:col-span-3 flex items-center gap-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex-1 min-h-[46px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary border border-primary rounded-sm px-4 py-2.5 font-label text-label-lg hover:bg-secondary disabled:opacity-60"
                        >
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
                            <span>{{ form.processing ? 'Memeriksa...' : 'Cek Status' }}</span>
                        </button>
                        <button
                            v-if="hasSearched"
                            type="button"
                            class="min-h-[46px] inline-flex items-center justify-center border border-border bg-surface text-on-surface rounded-sm px-3.5 py-2.5 font-label text-label-sm hover:bg-surface-container"
                            @click="resetLookup"
                        >
                            Reset
                        </button>
                    </div>
                </form>

                <!-- Lookup Error Alert -->
                <div
                    v-if="lookupError"
                    role="alert"
                    class="mt-5 border border-deep-black bg-surface rounded-sm p-4 flex items-start gap-3"
                >
                    <span class="material-symbols-outlined text-[20px] text-on-surface mt-0.5" aria-hidden="true">
                        info
                    </span>
                    <div class="flex flex-col gap-1">
                        <p class="font-label text-label-md text-on-surface">
                            Data Belum Ditemukan
                        </p>
                        <p class="font-body text-body-sm text-secondary">
                            {{ lookupError }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Tracking Results -->
            <div v-if="result" class="flex flex-col gap-8">
                <!-- 1. INQUIRY SUMMARY & FORM ANSWERS -->
                <section class="bg-surface border border-border rounded-sm p-5 lg:p-8 flex flex-col gap-6">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-border pb-5">
                        <div class="flex flex-col gap-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                    {{ result.inquiry.reference_number }}
                                </span>
                                <span
                                    v-if="result.inquiry.customer_code"
                                    class="px-2 py-0.5 bg-surface-container border border-border rounded-xs font-mono text-label-sm text-secondary"
                                >
                                    ID Pelanggan: {{ result.inquiry.customer_code }}
                                </span>
                            </div>
                            <h2 class="font-headline text-headline-sm lg:text-headline-md text-on-surface mt-1">
                                {{ result.inquiry.service_name }}
                            </h2>
                            <p class="font-body text-body-sm text-secondary">
                                Pemohon: <strong class="text-on-surface font-medium">{{ result.inquiry.submitted_name }}</strong>
                                <span v-if="result.inquiry.submitted_organization_name">
                                    — {{ result.inquiry.submitted_organization_name }}
                                </span>
                                • Diajukan {{ result.inquiry.submitted_at }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <span
                                :class="[
                                    'inline-flex items-center px-3 py-1 rounded-xs border font-label text-label-sm uppercase tracking-wider',
                                    inquiryStatusBadgeClass(result.inquiry.status),
                                ]"
                            >
                                Status: {{ result.inquiry.status_label }}
                            </span>
                        </div>
                    </div>

                    <!-- Closed Reason if Closed -->
                    <div
                        v-if="result.inquiry.closed_reason"
                        class="border border-border bg-surface-container rounded-sm p-4"
                    >
                        <span class="font-label text-label-sm text-muted uppercase">Keterangan</span>
                        <p class="font-body text-body-sm text-on-surface mt-1">
                            {{ result.inquiry.closed_reason }}
                        </p>
                    </div>

                    <!-- Submitted Brief & Answers -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <div class="lg:col-span-7 flex flex-col gap-4">
                            <h3 class="font-title text-title-md text-on-surface">
                                Rincian Spesifikasi
                            </h3>

                            <div
                                v-if="result.inquiry.answers.length > 0"
                                class="border border-border rounded-sm divide-y divide-border"
                            >
                                <div
                                    v-for="ans in result.inquiry.answers"
                                    :key="ans.id"
                                    class="p-3.5 flex flex-col gap-1"
                                >
                                    <span class="font-label text-label-sm text-muted">
                                        {{ ans.label }}
                                    </span>
                                    <p class="font-body text-body-sm text-on-surface whitespace-pre-line">
                                        {{ ans.value }}
                                    </p>
                                </div>
                            </div>

                            <div
                                v-if="result.inquiry.message"
                                class="border border-border bg-surface-container rounded-sm p-4 flex flex-col gap-1"
                            >
                                <span class="font-label text-label-sm text-muted uppercase">Catatan Tambahan</span>
                                <p class="font-body text-body-sm text-on-surface whitespace-pre-line">
                                    {{ result.inquiry.message }}
                                </p>
                            </div>

                            <div v-if="result.inquiry.drive_url" class="flex items-center gap-2">
                                <a
                                    :href="result.inquiry.drive_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 border border-border bg-surface px-3.5 py-2 rounded-sm font-label text-label-sm text-on-surface hover:border-deep-black"
                                >
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">folder_open</span>
                                    <span>Direktori</span>
                                </a>
                            </div>
                        </div>

                        <!-- Status Timeline -->
                        <div class="lg:col-span-5 flex flex-col gap-4">
                            <h3 class="font-title text-title-md text-on-surface">
                                Status
                            </h3>

                            <div class="border border-border rounded-sm bg-surface-container p-4 flex flex-col gap-4">
                                <div
                                    v-for="hist in result.inquiry.status_histories"
                                    :key="hist.id"
                                    class="border-l-2 border-deep-black pl-3.5 flex flex-col gap-0.5"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-label text-label-sm text-on-surface font-semibold">
                                            {{ hist.status_label }}
                                        </span>
                                        <span class="font-mono text-label-sm text-muted">
                                            {{ hist.changed_at }}
                                        </span>
                                    </div>
                                    <p v-if="hist.note" class="font-body text-body-sm text-secondary">
                                        {{ hist.note }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 2. OFFICIAL QUOTATIONS -->
                <section
                    v-if="result.quotations.length > 0"
                    class="bg-surface border border-border rounded-sm p-5 lg:p-8 flex flex-col gap-6"
                >
                    <div class="border-b border-border pb-4">
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Penawaran Harga
                        </span>
                        <h2 class="font-headline text-headline-sm text-on-surface mt-1">
                            Rincian ({{ result.quotations.length }})
                        </h2>
                    </div>

                    <div class="flex flex-col gap-5">
                        <article
                            v-for="qtn in result.quotations"
                            :key="qtn.id"
                            class="border border-deep-black rounded-sm p-5 flex flex-col gap-4"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border pb-4">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-title-md text-on-surface font-semibold">
                                            {{ qtn.quotation_number }}
                                        </span>
                                        <span class="font-mono text-label-sm text-muted">
                                            (Revisi {{ qtn.revision_number }})
                                        </span>
                                    </div>
                                    <p class="font-body text-body-sm text-secondary mt-1">
                                        Terbit: {{ qtn.issued_at || '-' }}
                                        <span v-if="qtn.valid_until"> • Berlaku hingga: {{ qtn.valid_until }}</span>
                                    </p>
                                </div>

                                <div class="flex flex-col items-end gap-1.5">
                                    <span
                                        :class="[
                                            'inline-flex items-center px-2.5 py-0.5 rounded-xs border font-label text-label-sm uppercase',
                                            quotationStatusBadgeClass(qtn.status),
                                        ]"
                                    >
                                        {{ qtn.status_label }}
                                    </span>
                                    <p class="font-headline text-title-lg text-on-surface tabular-nums">
                                        {{ qtn.formatted_total }}
                                    </p>
                                </div>
                            </div>

                            <!-- Quotation Items -->
                            <div class="divide-y divide-border border border-border rounded-sm">
                                <div
                                    v-for="item in qtn.items"
                                    :key="item.id"
                                    class="p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                                >
                                    <div>
                                        <p class="font-label text-label-md text-on-surface">
                                            {{ item.item_name }}
                                        </p>
                                        <p v-if="item.description" class="font-body text-body-sm text-secondary">
                                            {{ item.description }}
                                        </p>
                                    </div>
                                    <div class="font-mono text-mono-sm text-on-surface tabular-nums shrink-0">
                                        {{ item.quantity }} {{ item.unit_label || 'unit' }} × {{ item.formatted_unit_price }} =
                                        <strong>{{ item.formatted_line_total }}</strong>
                                    </div>
                                </div>
                            </div>

                            <p v-if="qtn.terms_notes" class="font-body text-body-sm text-secondary">
                                <strong class="text-on-surface">Ketentuan:</strong> {{ qtn.terms_notes }}
                            </p>
                        </article>
                    </div>
                </section>

                <!-- 3. ACTIVE / COMPLETED ORDERS & WORKFLOW PROGRESS -->
                <section
                    v-if="result.orders.length > 0"
                    class="bg-surface border border-deep-black rounded-sm p-5 lg:p-8 flex flex-col gap-6"
                >
                    <div class="border-b border-border pb-4">
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Produksi &amp; Pembayaran
                        </span>
                        <h2 class="font-headline text-headline-sm text-on-surface mt-1">
                            Progres Pesanan &amp; Tahapan Kerja ({{ result.orders.length }})
                        </h2>
                    </div>

                    <div class="flex flex-col gap-6">
                        <article
                            v-for="ord in result.orders"
                            :key="ord.id"
                            class="border border-border rounded-sm p-5 bg-surface-container flex flex-col gap-6"
                        >
                            <!-- Order Header -->
                            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-border pb-4">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-title-md text-on-surface font-semibold">
                                            {{ ord.order_number }}
                                        </span>
                                        <span
                                            v-if="ord.workflow_version"
                                            class="px-2 py-0.5 bg-surface border border-border rounded-xs font-mono text-label-sm text-muted"
                                        >
                                            Alur {{ ord.workflow_version }}
                                        </span>
                                        <span
                                            v-if="ord.is_renewal"
                                            class="px-2 py-0.5 bg-surface border border-border rounded-xs font-label text-label-sm text-on-surface"
                                        >
                                            Perpanjangan
                                        </span>
                                    </div>
                                    <p class="font-body text-body-sm text-secondary mt-1">
                                        {{ ord.service_name }}
                                        <span v-if="ord.service_period_start || ord.service_period_end">
                                            • Periode: {{ ord.service_period_start || '-' }} s.d. {{ ord.service_period_end || '-' }}
                                        </span>
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        :class="[
                                            'inline-flex items-center px-3 py-1 rounded-xs border font-label text-label-sm uppercase',
                                            orderStatusBadgeClass(ord.status),
                                        ]"
                                    >
                                        Produksi: {{ ord.status_label }}
                                    </span>
                                    <span
                                        :class="[
                                            'inline-flex items-center px-3 py-1 rounded-xs border font-label text-label-sm uppercase',
                                            paymentStatusBadgeClass(ord.payment_status),
                                        ]"
                                    >
                                        Tagihan: {{ ord.payment_status_label }}
                                    </span>
                                </div>
                            </div>

                            <!-- Stage Progress Bar & Checklist -->
                            <div class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-4">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="font-title text-title-md text-on-surface">
                                        Tahapan Pengerjaan ({{ ord.completed_stages }}/{{ ord.total_stages }} Selesai)
                                    </span>
                                    <span class="font-mono text-mono-sm text-on-surface font-semibold tabular-nums">
                                        {{ ord.stage_progress_percent }}%
                                    </span>
                                </div>

                                <div class="w-full h-2 bg-surface-container border border-border rounded-xs overflow-hidden">
                                    <div
                                        class="h-full bg-primary transition-all duration-300"
                                        :style="{ width: `${ord.stage_progress_percent}%` }"
                                    />
                                </div>

                                <ol class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                                    <li
                                        v-for="(stage, idx) in ord.stages"
                                        :key="stage.id"
                                        :class="[
                                            'border rounded-sm p-3.5 flex items-start gap-3',
                                            stage.status === 'completed'
                                                ? 'border-deep-black bg-surface-container'
                                                : stage.status === 'in_progress'
                                                  ? 'border-deep-black bg-surface'
                                                  : 'border-border bg-surface opacity-75',
                                        ]"
                                    >
                                        <span class="material-symbols-outlined text-[20px] text-on-surface mt-0.5" aria-hidden="true">
                                            {{
                                                stage.status === 'completed'
                                                    ? 'check_circle'
                                                    : stage.status === 'in_progress'
                                                      ? 'pending'
                                                      : 'radio_button_unchecked'
                                            }}
                                        </span>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-label text-label-md text-on-surface">
                                                    {{ idx + 1 }}. {{ stage.name }}
                                                </span>
                                                <span class="font-mono text-label-sm text-muted shrink-0">
                                                    {{
                                                        stage.status === 'completed'
                                                            ? (stage.completed_at || 'Selesai')
                                                            : stage.status === 'in_progress'
                                                              ? 'Berjalan'
                                                              : 'Menunggu'
                                                    }}
                                                </span>
                                            </div>
                                            <p v-if="stage.description" class="font-body text-body-sm text-secondary mt-0.5">
                                                {{ stage.description }}
                                            </p>
                                        </div>
                                    </li>
                                </ol>
                            </div>

                            <!-- Payment Summary & History -->
                            <div class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-4">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="border border-border rounded-sm p-3 bg-surface-container">
                                        <span class="font-label text-label-sm text-muted uppercase">Total Pesanan</span>
                                        <p class="font-headline text-title-md text-on-surface tabular-nums mt-0.5">
                                            {{ ord.formatted_total_amount }}
                                        </p>
                                    </div>
                                    <div class="border border-border rounded-sm p-3 bg-surface-container">
                                        <span class="font-label text-label-sm text-muted uppercase">Sudah Dibayarkan</span>
                                        <p class="font-headline text-title-md text-on-surface tabular-nums mt-0.5">
                                            {{ ord.formatted_paid_amount }}
                                        </p>
                                    </div>
                                    <div class="border border-deep-black rounded-sm p-3 bg-surface">
                                        <span class="font-label text-label-sm text-muted uppercase">Sisa Tagihan</span>
                                        <p class="font-headline text-title-md text-on-surface tabular-nums mt-0.5">
                                            {{ ord.formatted_remaining_amount }}
                                        </p>
                                    </div>
                                </div>

                                <div v-if="ord.payments.length > 0" class="flex flex-col gap-2">
                                    <span class="font-label text-label-sm text-muted uppercase">
                                        Riwayat Pembayaran Tercatat
                                    </span>
                                    <div class="divide-y divide-border border border-border rounded-sm">
                                        <div
                                            v-for="pay in ord.payments"
                                            :key="pay.id"
                                            class="px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-body-sm"
                                        >
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                                    {{ pay.payment_number }}
                                                </span>
                                                <span class="text-secondary">
                                                    • {{ pay.payment_type_label }} ({{ pay.payment_method_label }})
                                                </span>
                                                <span class="font-mono text-label-sm text-muted">
                                                    • {{ pay.payment_date }}
                                                </span>
                                            </div>
                                            <span class="font-mono text-mono-sm text-on-surface font-semibold tabular-nums">
                                                {{ pay.formatted_amount }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                <!-- 4. DIRECT WHATSAPP COORDINATION FOOTER -->
                <section class="bg-surface-inverse text-on-surface-inverse rounded-sm p-6 lg:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex flex-col gap-1">
                        <span class="font-mono text-mono-sm text-light-gray uppercase tracking-widest">
                            Koordinasi
                        </span>
                        <h3 class="font-headline text-headline-sm text-pure-white">
                            Perlu Konfirmasi Penawaran atau Revisi Materi?
                        </h3>
                        <p class="font-body text-body-sm text-light-gray">
                            Hubungi tim studio via WhatsApp dengan menyertakan nomor referensi {{ result.inquiry.reference_number }}.
                        </p>
                    </div>

                    <a
                        v-if="whatsappStudioUrl"
                        :href="whatsappStudioUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="min-h-[46px] inline-flex items-center justify-center gap-2 bg-pure-white text-pure-black rounded-sm px-5 py-3 font-label text-label-lg hover:bg-light-gray shrink-0"
                    >
                        <span>Bantuan</span>
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">open_in_new</span>
                    </a>
                </section>
            </div>
        </div>
    </component>
</template>