<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../../composables/useViewportLayout';
import AdminDesktopLayout from '../../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    eligibleInquiries: {
        type: Array,
        default: () => [],
    },
    eligibleQuotations: {
        type: Array,
        default: () => [],
    },
    renewableOrders: {
        type: Array,
        default: () => [],
    },
    eligibleOrders: {
        type: Array,
        default: () => [],
    },
    selectedInquiryId: {
        type: [Number, String],
        default: null,
    },
    selectedQuotationId: {
        type: [Number, String],
        default: null,
    },
    selectedPreviousOrderId: {
        type: [Number, String],
        default: null,
    },
    previousOrder: {
        type: Object,
        default: null,
    },
});

const page = usePage();
const { isMobileLayout } = useViewportLayout(1024);
const flashError = computed(() => page.props.flash?.error || '');

const renewalCandidates = computed(() => {
    if (props.renewableOrders.length > 0) {
        return props.renewableOrders;
    }

    if (props.eligibleOrders.length > 0) {
        return props.eligibleOrders;
    }

    return props.previousOrder ? [props.previousOrder] : [];
});

const initialPreviousOrderId = props.selectedPreviousOrderId ?? props.previousOrder?.id ?? '';

const initialSourceType = computed(() => {
    if (props.selectedQuotationId) {
        return 'quotation';
    }
    if (initialPreviousOrderId) {
        return 'renewal';
    }
    return 'inquiry';
});

const sourceType = ref(initialSourceType.value);

const form = useForm({
    inquiry_id: props.selectedInquiryId ? Number(props.selectedInquiryId) : (props.eligibleInquiries[0]?.id ?? ''),
    quotation_id: props.selectedQuotationId ? Number(props.selectedQuotationId) : (props.eligibleQuotations[0]?.id ?? ''),
    previous_order_id: initialPreviousOrderId ? Number(initialPreviousOrderId) : (renewalCandidates.value[0]?.id ?? ''),
    status: 'dikonfirmasi',
    total_amount: 0,
    service_period_start: '',
    service_period_end: '',
    next_renewal_date: '',
    notes: '',
});

const selectedInquiry = computed(() =>
    props.eligibleInquiries.find((item) => Number(item.id) === Number(form.inquiry_id)) || null
);

const selectedQuotation = computed(() =>
    props.eligibleQuotations.find((item) => Number(item.id) === Number(form.quotation_id)) || null
);

const selectedPreviousOrder = computed(() =>
    renewalCandidates.value.find((item) => Number(item.id) === Number(form.previous_order_id)) || null
);

const syncDefaultsFromSelection = () => {
    if (sourceType.value === 'inquiry' && selectedInquiry.value) {
        form.total_amount = Number(selectedInquiry.value.default_price ?? 0);
    } else if (sourceType.value === 'quotation' && selectedQuotation.value) {
        form.total_amount = Number(selectedQuotation.value.total ?? selectedQuotation.value.total_amount ?? 0);
    } else if (sourceType.value === 'renewal' && selectedPreviousOrder.value) {
        form.total_amount = Number(selectedPreviousOrder.value.total_amount ?? 0);
    }
};

syncDefaultsFromSelection();

watch(sourceType, () => {
    form.clearErrors();
    syncDefaultsFromSelection();
});

watch(() => form.inquiry_id, () => {
    if (sourceType.value === 'inquiry') {
        syncDefaultsFromSelection();
    }
});

watch(() => form.quotation_id, () => {
    if (sourceType.value === 'quotation') {
        syncDefaultsFromSelection();
    }
});

watch(() => form.previous_order_id, () => {
    if (sourceType.value === 'renewal') {
        syncDefaultsFromSelection();
    }
});

const activeSummary = computed(() => {
    if (sourceType.value === 'quotation' && selectedQuotation.value) {
        return {
            badge: 'Konversi Penawaran Disetujui',
            reference: selectedQuotation.value.quotation_number,
            customerName: selectedQuotation.value.customer_organization || selectedQuotation.value.customer_name,
            picName: selectedQuotation.value.customer_name,
            serviceName: selectedQuotation.value.service_name,
            workflowLabel: selectedQuotation.value.workflow_version_label || 'Versi Aktif Layanan',
            stagesCount: selectedQuotation.value.workflow_stages_count ?? null,
        };
    }

    if (sourceType.value === 'renewal' && selectedPreviousOrder.value) {
        return {
            badge: 'Perpanjangan Layanan',
            reference: selectedPreviousOrder.value.order_number,
            customerName: selectedPreviousOrder.value.customer_organization || selectedPreviousOrder.value.customer_name,
            picName: selectedPreviousOrder.value.customer_name,
            serviceName: selectedPreviousOrder.value.service_name,
            workflowLabel: selectedPreviousOrder.value.workflow_version_label || 'Versi Aktif Layanan',
            stagesCount: selectedPreviousOrder.value.workflow_stages_count ?? null,
        };
    }

    if (selectedInquiry.value) {
        return {
            badge: 'Langsung dari Permintaan Masuk',
            reference: selectedInquiry.value.reference_number,
            customerName: selectedInquiry.value.organization_name || selectedInquiry.value.customer_name,
            picName: selectedInquiry.value.customer_name,
            serviceName: selectedInquiry.value.service_name,
            workflowLabel: selectedInquiry.value.workflow_version_label || 'Versi Aktif Layanan',
            stagesCount: selectedInquiry.value.workflow_stages_count ?? null,
        };
    }

    return null;
});

const formatRupiah = (amount) => {
    const numeric = Math.max(0, Number(amount || 0));
    return `Rp ${numeric.toLocaleString('id-ID')}`;
};

const submitOrder = () => {
    form.transform((data) => {
        const payload = {
            status: data.status || 'dikonfirmasi',
            total_amount: Math.max(0, Number(data.total_amount || 0)),
            service_period_start: data.service_period_start || null,
            service_period_end: data.service_period_end || null,
            next_renewal_date: data.next_renewal_date || null,
            notes: data.notes || null,
        };

        if (sourceType.value === 'quotation') {
            payload.quotation_id = data.quotation_id;
        } else if (sourceType.value === 'renewal') {
            payload.previous_order_id = data.previous_order_id;
        } else {
            payload.inquiry_id = data.inquiry_id;
        }

        return payload;
    }).post('/admin/orders');
};
</script>

<template>
    <Head title="Buat Pesanan Baru" />

    <!-- ADMIN MOBILE PWA LAYOUT -->
    <AdminMobileLayout v-if="isMobileLayout">
        <div
            v-if="flashError"
            role="alert"
            class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm p-3 font-body text-body-sm"
        >
            {{ flashError }}
        </div>

        <section class="flex flex-col gap-2">
            <Link
                href="/admin/orders"
                class="inline-flex items-center gap-1 font-label text-label-sm text-secondary"
            >
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
                <span>Kembali ke Daftar Pesanan</span>
            </Link>
            <h1 class="font-headline text-headline-lg-mobile text-on-surface">Buat Pesanan Baru</h1>
            <p class="font-body text-body-sm text-secondary">
                Pilih sumber pesanan untuk mengunci tahapan alur kerja layanan.
            </p>
        </section>

        <!-- Source Type Selector -->
        <section class="grid grid-cols-3 gap-1.5 bg-surface border border-border rounded-sm p-1.5">
            <button
                type="button"
                :class="[
                    'py-2 px-2 rounded-xs font-label text-label-sm text-center transition-colors duration-state-change',
                    sourceType === 'inquiry' ? 'bg-primary text-on-primary' : 'text-secondary',
                ]"
                @click="sourceType = 'inquiry'"
            >
                Permintaan
            </button>
            <button
                type="button"
                :class="[
                    'py-2 px-2 rounded-xs font-label text-label-sm text-center transition-colors duration-state-change',
                    sourceType === 'quotation' ? 'bg-primary text-on-primary' : 'text-secondary',
                ]"
                @click="sourceType = 'quotation'"
            >
                Penawaran
            </button>
            <button
                type="button"
                :class="[
                    'py-2 px-2 rounded-xs font-label text-label-sm text-center transition-colors duration-state-change',
                    sourceType === 'renewal' ? 'bg-primary text-on-primary' : 'text-secondary',
                ]"
                @click="sourceType = 'renewal'"
            >
                Perpanjangan
            </button>
        </section>

        <form class="flex flex-col gap-4" @submit.prevent="submitOrder">
            <!-- Source Picker Card -->
            <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3">
                <div v-if="sourceType === 'inquiry'" class="flex flex-col gap-1.5">
                    <label for="mobile-inquiry-id" class="font-label text-label-sm text-on-surface">
                        Pilih Permintaan Masuk (Inquiry) *
                    </label>
                    <select
                        id="mobile-inquiry-id"
                        v-model="form.inquiry_id"
                        required
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                    >
                        <option value="" disabled>-- Pilih Permintaan --</option>
                        <option
                            v-for="inq in eligibleInquiries"
                            :key="inq.id"
                            :value="inq.id"
                        >
                            {{ inq.reference_number }} — {{ inq.organization_name || inq.customer_name }} ({{ inq.service_name }})
                        </option>
                    </select>
                    <p v-if="form.errors.inquiry_id" class="font-body text-body-sm text-on-surface underline">
                        {{ form.errors.inquiry_id }}
                    </p>
                </div>

                <div v-else-if="sourceType === 'quotation'" class="flex flex-col gap-1.5">
                    <label for="mobile-quotation-id" class="font-label text-label-sm text-on-surface">
                        Pilih Penawaran Disetujui *
                    </label>
                    <select
                        id="mobile-quotation-id"
                        v-model="form.quotation_id"
                        required
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                    >
                        <option value="" disabled>-- Pilih Penawaran Disetujui --</option>
                        <option
                            v-for="qtn in eligibleQuotations"
                            :key="qtn.id"
                            :value="qtn.id"
                        >
                            {{ qtn.quotation_number }} — {{ qtn.customer_organization || qtn.customer_name }} ({{ qtn.formatted_total || formatRupiah(qtn.total) }})
                        </option>
                    </select>
                    <p v-if="eligibleQuotations.length === 0" class="font-body text-body-sm text-secondary">
                        Belum ada penawaran berstatus Disetujui yang siap dikonversi.
                    </p>
                    <p v-if="form.errors.quotation_id" class="font-body text-body-sm text-on-surface underline">
                        {{ form.errors.quotation_id }}
                    </p>
                </div>

                <div v-else class="flex flex-col gap-1.5">
                    <label for="mobile-previous-order-id" class="font-label text-label-sm text-on-surface">
                        Pilih Pesanan Sebelumnya *
                    </label>
                    <select
                        id="mobile-previous-order-id"
                        v-model="form.previous_order_id"
                        required
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                    >
                        <option value="" disabled>-- Pilih Pesanan Sebelumnya --</option>
                        <option
                            v-for="ord in renewalCandidates"
                            :key="ord.id"
                            :value="ord.id"
                        >
                            {{ ord.order_number }} — {{ ord.customer_organization || ord.customer_name }} ({{ ord.service_name }})
                        </option>
                    </select>
                    <p v-if="form.errors.previous_order_id" class="font-body text-body-sm text-on-surface underline">
                        {{ form.errors.previous_order_id }}
                    </p>
                </div>

                <!-- Snapshot Summary -->
                <div
                    v-if="activeSummary"
                    class="bg-surface-container border border-border rounded-sm p-3 flex flex-col gap-1.5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-label-sm text-on-surface font-semibold">
                            {{ activeSummary.reference }}
                        </span>
                        <span class="px-2 py-0.5 bg-surface border border-border rounded-xs font-mono text-label-sm text-secondary">
                            {{ activeSummary.workflowLabel }}
                        </span>
                    </div>
                    <p class="font-title text-title-md text-on-surface">{{ activeSummary.customerName }}</p>
                    <p class="font-body text-body-sm text-secondary">{{ activeSummary.serviceName }}</p>
                </div>
            </section>

            <!-- Value & Status -->
            <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3">
                <div class="flex flex-col gap-1.5">
                    <label for="mobile-total-amount" class="font-label text-label-sm text-on-surface">
                        Total Nilai Pesanan (Rp) *
                    </label>
                    <input
                        id="mobile-total-amount"
                        v-model.number="form.total_amount"
                        type="number"
                        min="0"
                        step="1000"
                        :readonly="sourceType === 'quotation' && Boolean(selectedQuotation)"
                        required
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm tabular-nums focus:border-primary focus:outline-none"
                    >
                    <span class="font-mono text-label-sm text-secondary tabular-nums">
                        Pratinjau: {{ formatRupiah(form.total_amount) }}
                    </span>
                    <p v-if="form.errors.total_amount" class="font-body text-body-sm text-on-surface underline">
                        {{ form.errors.total_amount }}
                    </p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="mobile-order-status" class="font-label text-label-sm text-on-surface">
                        Status Awal Pesanan
                    </label>
                    <select
                        id="mobile-order-status"
                        v-model="form.status"
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                    >
                        <option value="dikonfirmasi">Dikonfirmasi</option>
                        <option value="diproses">Diproses</option>
                    </select>
                </div>
            </section>

            <!-- Service Period & Renewal Dates -->
            <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3">
                <h2 class="font-title text-title-md text-on-surface">Periode Layanan (Opsional)</h2>
                <div class="grid grid-cols-2 gap-2">
                    <div class="flex flex-col gap-1">
                        <label for="mobile-period-start" class="font-label text-label-sm text-muted">Mulai</label>
                        <input
                            id="mobile-period-start"
                            v-model="form.service_period_start"
                            type="date"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-2.5 py-2 font-mono text-label-sm"
                        >
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="mobile-period-end" class="font-label text-label-sm text-muted">Berakhir</label>
                        <input
                            id="mobile-period-end"
                            v-model="form.service_period_end"
                            type="date"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-2.5 py-2 font-mono text-label-sm"
                        >
                    </div>
                </div>
                <div class="flex flex-col gap-1">
                    <label for="mobile-renewal-date" class="font-label text-label-sm text-muted">
                        Tanggal Pengingat Perpanjangan
                    </label>
                    <input
                        id="mobile-renewal-date"
                        v-model="form.next_renewal_date"
                        type="date"
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-label-sm"
                    >
                    <p v-if="form.errors.service_period_end || form.errors.next_renewal_date" class="font-body text-body-sm text-on-surface underline">
                        {{ form.errors.service_period_end || form.errors.next_renewal_date }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="mobile-order-notes" class="font-label text-label-sm text-on-surface">
                        Catatan Internal Pesanan
                    </label>
                    <textarea
                        id="mobile-order-notes"
                        v-model="form.notes"
                        rows="3"
                        placeholder="Catatan spesifikasi pengerjaan, tenggat, atau instruksi tim..."
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                    />
                </div>
            </section>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-3 px-4 bg-primary text-on-primary rounded-sm font-label text-label-md disabled:opacity-50"
            >
                {{ form.processing ? 'Menyimpan Pesanan...' : 'Terbitkan Pesanan & Kunci Alur Kerja' }}
            </button>
        </form>
    </AdminMobileLayout>

    <!-- ADMIN DESKTOP LAYOUT -->
    <AdminDesktopLayout v-else>
        <div
            v-if="flashError"
            role="alert"
            class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm px-4 py-3 font-body text-body-md"
        >
            {{ flashError }}
        </div>

        <div class="flex flex-col gap-2">
            <Link
                href="/admin/orders"
                class="inline-flex items-center gap-1.5 font-label text-label-md text-secondary hover:text-on-surface w-fit"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                <span>Kembali ke Daftar Pesanan</span>
            </Link>
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div>
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Inisiasi Eksekusi Layanan
                    </span>
                    <h1 class="font-headline text-headline-lg text-on-surface mt-0.5">
                        Buat Pesanan Baru
                    </h1>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left 8 Columns: Order Form -->
            <form class="lg:col-span-8 flex flex-col gap-6" @submit.prevent="submitOrder">
                <!-- Step 1: Source Mode Switcher -->
                <section class="bg-surface border border-border rounded-sm p-gutter-xl flex flex-col gap-4">
                    <div>
                        <span class="font-mono text-label-sm text-muted uppercase">Langkah 1</span>
                        <h2 class="font-title text-title-lg text-on-surface">Sumber Pembentukan Pesanan</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <button
                            type="button"
                            :class="[
                                'p-3.5 border rounded-sm text-left flex flex-col gap-1 transition-colors duration-state-change',
                                sourceType === 'inquiry'
                                    ? 'border-2 border-primary bg-surface-container'
                                    : 'border-border bg-surface hover:border-deep-black',
                            ]"
                            @click="sourceType = 'inquiry'"
                        >
                            <span class="font-label text-label-md text-on-surface">Langsung dari Permintaan</span>
                            <span class="font-body text-body-sm text-secondary">
                                Buat pesanan langsung dari Inquiry aktif tanpa penawaran terpisah.
                            </span>
                        </button>

                        <button
                            type="button"
                            :class="[
                                'p-3.5 border rounded-sm text-left flex flex-col gap-1 transition-colors duration-state-change',
                                sourceType === 'quotation'
                                    ? 'border-2 border-primary bg-surface-container'
                                    : 'border-border bg-surface hover:border-deep-black',
                            ]"
                            @click="sourceType = 'quotation'"
                        >
                            <span class="font-label text-label-md text-on-surface">Konversi Penawaran Disetujui</span>
                            <span class="font-body text-body-sm text-secondary">
                                Konversi dokumen Quotation berstatus Disetujui (maksimal 1 kali).
                            </span>
                        </button>

                        <button
                            type="button"
                            :class="[
                                'p-3.5 border rounded-sm text-left flex flex-col gap-1 transition-colors duration-state-change',
                                sourceType === 'renewal'
                                    ? 'border-2 border-primary bg-surface-container'
                                    : 'border-border bg-surface hover:border-deep-black',
                            ]"
                            @click="sourceType = 'renewal'"
                        >
                            <span class="font-label text-label-md text-on-surface">Perpanjangan Layanan</span>
                            <span class="font-body text-body-sm text-secondary">
                                Buat pesanan periode lanjutan yang merujuk ke pesanan sebelumnya.
                            </span>
                        </button>
                    </div>

                    <!-- Source Selector Dropdown -->
                    <div v-if="sourceType === 'inquiry'" class="flex flex-col gap-1.5 pt-2">
                        <label for="desktop-inquiry-id" class="font-label text-label-md text-on-surface">
                            Pilih Permintaan Masuk (Inquiry) *
                        </label>
                        <select
                            id="desktop-inquiry-id"
                            v-model="form.inquiry_id"
                            required
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2.5 font-body text-body-sm focus:border-primary focus:outline-none"
                        >
                            <option value="" disabled>-- Pilih Permintaan Masuk --</option>
                            <option
                                v-for="inq in eligibleInquiries"
                                :key="inq.id"
                                :value="inq.id"
                            >
                                {{ inq.reference_number }} — {{ inq.organization_name || inq.customer_name }} ({{ inq.service_name }})
                            </option>
                        </select>
                        <p v-if="form.errors.inquiry_id" class="font-body text-body-sm text-on-surface underline">
                            {{ form.errors.inquiry_id }}
                        </p>
                    </div>

                    <div v-else-if="sourceType === 'quotation'" class="flex flex-col gap-1.5 pt-2">
                        <label for="desktop-quotation-id" class="font-label text-label-md text-on-surface">
                            Pilih Penawaran Harga Disetujui *
                        </label>
                        <select
                            id="desktop-quotation-id"
                            v-model="form.quotation_id"
                            required
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2.5 font-body text-body-sm focus:border-primary focus:outline-none"
                        >
                            <option value="" disabled>-- Pilih Penawaran Berstatus Disetujui --</option>
                            <option
                                v-for="qtn in eligibleQuotations"
                                :key="qtn.id"
                                :value="qtn.id"
                            >
                                {{ qtn.quotation_number }} — {{ qtn.customer_organization || qtn.customer_name }} ({{ qtn.service_name }} • {{ qtn.formatted_total || formatRupiah(qtn.total) }})
                            </option>
                        </select>
                        <p v-if="eligibleQuotations.length === 0" class="font-body text-body-sm text-secondary">
                            Tidak ada penawaran berstatus Disetujui yang belum dikonversi. Setujui penawaran terlebih dahulu di menu Penawaran.
                        </p>
                        <p v-if="form.errors.quotation_id" class="font-body text-body-sm text-on-surface underline">
                            {{ form.errors.quotation_id }}
                        </p>
                    </div>

                    <div v-else class="flex flex-col gap-1.5 pt-2">
                        <label for="desktop-previous-order-id" class="font-label text-label-md text-on-surface">
                            Pilih Pesanan Sebelumnya (Sumber Perpanjangan) *
                        </label>
                        <select
                            id="desktop-previous-order-id"
                            v-model="form.previous_order_id"
                            required
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2.5 font-body text-body-sm focus:border-primary focus:outline-none"
                        >
                            <option value="" disabled>-- Pilih Pesanan Sebelumnya --</option>
                            <option
                                v-for="ord in renewalCandidates"
                                :key="ord.id"
                                :value="ord.id"
                            >
                                {{ ord.order_number }} — {{ ord.customer_organization || ord.customer_name }} ({{ ord.service_name }})
                            </option>
                        </select>
                        <p v-if="form.errors.previous_order_id" class="font-body text-body-sm text-on-surface underline">
                            {{ form.errors.previous_order_id }}
                        </p>
                    </div>
                </section>

                <!-- Step 2: Commercial Value, Period & Notes -->
                <section class="bg-surface border border-border rounded-sm p-gutter-xl flex flex-col gap-5">
                    <div>
                        <span class="font-mono text-label-sm text-muted uppercase">Langkah 2</span>
                        <h2 class="font-title text-title-lg text-on-surface">Nilai Pesanan, Periode &amp; Catatan</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <label for="desktop-total-amount" class="font-label text-label-md text-on-surface">
                                Total Nilai Pesanan (Rupiah) *
                            </label>
                            <input
                                id="desktop-total-amount"
                                v-model.number="form.total_amount"
                                type="number"
                                min="0"
                                step="1000"
                                :readonly="sourceType === 'quotation' && Boolean(selectedQuotation)"
                                required
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm tabular-nums focus:border-primary focus:outline-none"
                            >
                            <span class="font-mono text-label-sm text-secondary tabular-nums">
                                Terformat: {{ formatRupiah(form.total_amount) }}
                                <template v-if="sourceType === 'quotation'"> (Terkunci dari Penawaran)</template>
                            </span>
                            <p v-if="form.errors.total_amount" class="font-body text-body-sm text-on-surface underline">
                                {{ form.errors.total_amount }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="desktop-order-status" class="font-label text-label-md text-on-surface">
                                Status Awal Pesanan
                            </label>
                            <select
                                id="desktop-order-status"
                                v-model="form.status"
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                            >
                                <option value="dikonfirmasi">Dikonfirmasi (Siap Dikerjakan)</option>
                                <option value="diproses">Diproses (Langsung Berjalan)</option>
                            </select>
                            <p v-if="form.errors.status" class="font-body text-body-sm text-on-surface underline">
                                {{ form.errors.status }}
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-border">
                        <div class="flex flex-col gap-1.5">
                            <label for="desktop-period-start" class="font-label text-label-sm text-on-surface">
                                Mulai Periode Layanan
                            </label>
                            <input
                                id="desktop-period-start"
                                v-model="form.service_period_start"
                                type="date"
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="desktop-period-end" class="font-label text-label-sm text-on-surface">
                                Akhir Periode Layanan
                            </label>
                            <input
                                id="desktop-period-end"
                                v-model="form.service_period_end"
                                type="date"
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="desktop-renewal-date" class="font-label text-label-sm text-on-surface">
                                Pengingat Perpanjangan
                            </label>
                            <input
                                id="desktop-renewal-date"
                                v-model="form.next_renewal_date"
                                type="date"
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm"
                            >
                        </div>
                    </div>
                    <p
                        v-if="form.errors.service_period_start || form.errors.service_period_end || form.errors.next_renewal_date"
                        class="font-body text-body-sm text-on-surface underline"
                    >
                        {{ form.errors.service_period_start || form.errors.service_period_end || form.errors.next_renewal_date }}
                    </p>

                    <div class="flex flex-col gap-1.5">
                        <label for="desktop-order-notes" class="font-label text-label-md text-on-surface">
                            Catatan Operasional Pesanan
                        </label>
                        <textarea
                            id="desktop-order-notes"
                            v-model="form.notes"
                            rows="3"
                            placeholder="Catatan ruang lingkup, PIC lapangan, atau detail perpanjangan..."
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                        />
                    </div>

                    <div class="pt-3 border-t border-border flex items-center justify-end gap-3">
                        <Link
                            href="/admin/orders"
                            class="px-4 py-2.5 border border-border bg-surface text-secondary rounded-sm font-label text-label-md hover:text-on-surface"
                        >
                            Batal
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50"
                        >
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
                            <span>{{ form.processing ? 'Menyimpan...' : 'Terbitkan Pesanan' }}</span>
                        </button>
                    </div>
                </section>
            </form>

            <!-- Right 4 Columns: Snapshot & Governance Notice -->
            <aside class="lg:col-span-4 flex flex-col gap-4">
                <section
                    v-if="activeSummary"
                    class="bg-surface border-2 border-primary rounded-sm p-5 flex flex-col gap-3"
                >
                    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-border">
                        <span class="font-label text-label-sm text-on-surface uppercase">
                            {{ activeSummary.badge }}
                        </span>
                        <span class="font-mono text-mono-sm text-on-surface font-semibold">
                            {{ activeSummary.reference }}
                        </span>
                    </div>

                    <div>
                        <span class="font-label text-label-sm text-muted block">Pelanggan / Instansi</span>
                        <p class="font-title text-title-md text-on-surface">{{ activeSummary.customerName }}</p>
                        <p v-if="activeSummary.picName" class="font-body text-body-sm text-secondary">
                            PIC: {{ activeSummary.picName }}
                        </p>
                    </div>

                    <div>
                        <span class="font-label text-label-sm text-muted block">Layanan</span>
                        <p class="font-body text-body-md text-on-surface font-medium">{{ activeSummary.serviceName }}</p>
                    </div>

                    <div class="bg-surface-container border border-border rounded-sm p-3">
                        <span class="font-label text-label-sm text-muted block">Alur Kerja Terkunci</span>
                        <p class="font-mono text-mono-sm text-on-surface font-semibold mt-0.5">
                            {{ activeSummary.workflowLabel }}
                            <span v-if="activeSummary.stagesCount">
                                ({{ activeSummary.stagesCount }} tahapan)
                            </span>
                        </p>
                    </div>
                </section>

                <section class="bg-surface-container border border-border rounded-sm p-5 flex flex-col gap-2.5">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-on-surface" aria-hidden="true">lock</span>
                        <h3 class="font-title text-title-md text-on-surface">Aturan Sistem Otomatis</h3>
                    </div>
                    <ul class="flex flex-col gap-2 font-body text-body-sm text-secondary list-disc pl-4">
                        <li>
                            Sistem menyalin seluruh tahapan dari versi alur kerja aktif layanan saat ini ke pesanan. Perubahan versi alur kerja di masa depan tidak mengubah pesanan ini.
                        </li>
                        <li>
                            Status permintaan sumber (<span class="font-mono text-on-surface">Inquiry</span>) otomatis berubah menjadi <strong>Menjadi Pesanan</strong>.
                        </li>
                        <li>
                            Penawaran harga (<span class="font-mono text-on-surface">Quotation</span>) hanya dapat dikonversi satu kali setelah berstatus <strong>Disetujui</strong>.
                        </li>
                    </ul>
                </section>
            </aside>
        </div>
    </AdminDesktopLayout>
</template>