<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../../composables/useViewportLayout';
import AdminDesktopLayout from '../../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    order: {
        type: Object,
        required: true,
    },
    statusOptions: {
        type: Array,
        default: () => [],
    },
    paymentStatusOptions: {
        type: Array,
        default: () => [],
    },
    paymentMethodOptions: {
        type: Array,
        default: () => [
            { value: 'transfer_bank', label: 'Transfer Bank' },
            { value: 'tunai', label: 'Tunai' },
            { value: 'qris', label: 'QRIS' },
            { value: 'lainnya', label: 'Lainnya' },
        ],
    },
    paymentTypeOptions: {
        type: Array,
        default: () => [
            { value: 'dp', label: 'DP (Uang Muka)' },
            { value: 'cicilan', label: 'Cicilan' },
            { value: 'pelunasan', label: 'Pelunasan' },
        ],
    },
});

const page = usePage();
const { isMobileLayout } = useViewportLayout(1024);

const flashSuccess = computed(() => page.props.flash?.success || page.props.flash?.status || '');
const flashError = computed(() => page.props.flash?.error || '');

const completingStageId = ref(null);
const stageNotes = ref({});
const confirmDeleteOrder = ref(false);
const showEditDetails = ref(false);

const remainingAmount = computed(() => Math.max(0, Number(props.order?.remaining_amount ?? 0)));

const paymentProgressPercent = computed(() => {
    const total = Number(props.order?.total_amount ?? 0);
    const paid = Number(props.order?.paid_amount ?? 0);
    if (total <= 0) {
        return props.order?.payment_status === 'lunas' ? 100 : 0;
    }

    return Math.min(100, Math.round((paid / total) * 100));
});

const canRecordPayment = computed(
    () => props.order?.status !== 'dibatalkan' && remainingAmount.value > 0
);

const canDeleteOrder = computed(
    () =>
        ['baru', 'dibatalkan'].includes(props.order?.status) &&
        Number(props.order?.paid_amount ?? 0) === 0
);

// Form pembaruan status operasional pesanan
const statusForm = useForm({
    status: props.order.status,
    cancellation_reason: props.order.cancellation_reason || '',
    status_note: '',
});

watch(
    () => props.order.status,
    (newStatus) => {
        statusForm.status = newStatus;
    }
);

const submitStatusUpdate = () => {
    statusForm.patch(`/admin/orders/${props.order.id}/status`, {
        preserveScroll: true,
        onSuccess: () => {
            statusForm.status_note = '';
        },
    });
};

// Form pembaruan detail komersial & periode layanan
const detailForm = useForm({
    total_amount: Number(props.order.total_amount ?? 0),
    service_period_start: props.order.service_period_start || '',
    service_period_end: props.order.service_period_end || '',
    next_renewal_date: props.order.next_renewal_date || '',
    notes: props.order.notes || '',
});

const submitDetailUpdate = () => {
    detailForm
        .transform((data) => ({
            total_amount: Math.max(0, Number(data.total_amount || 0)),
            service_period_start: data.service_period_start || null,
            service_period_end: data.service_period_end || null,
            next_renewal_date: data.next_renewal_date || null,
            notes: data.notes?.trim() || null,
        }))
        .put(`/admin/orders/${props.order.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                showEditDetails.value = false;
            },
        });
};

// Form pencatatan pembayaran manual (PAY-01)
const todayDateString = new Date().toISOString().slice(0, 10);

const paymentForm = useForm({
    payment_date: todayDateString,
    amount: remainingAmount.value,
    payment_method: props.paymentMethodOptions[0]?.value || 'transfer_bank',
    payment_type: Number(props.order?.paid_amount ?? 0) === 0 ? 'dp' : 'pelunasan',
    reference_note: '',
    notes: '',
});

watch(remainingAmount, (nextVal) => {
    if (paymentForm.amount > nextVal || paymentForm.amount === 0) {
        paymentForm.amount = nextVal;
    }
});

const fillRemainingAmount = () => {
    paymentForm.amount = remainingAmount.value;
    paymentForm.payment_type = 'pelunasan';
};

const submitPayment = () => {
    paymentForm
        .transform((data) => ({
            payment_date: data.payment_date,
            amount: Math.max(0, Number(data.amount || 0)),
            payment_method: data.payment_method,
            payment_type: data.payment_type,
            reference_note: data.reference_note?.trim() || null,
            notes: data.notes?.trim() || null,
        }))
        .post(`/admin/orders/${props.order.id}/payments`, {
            preserveScroll: true,
            onSuccess: () => {
                const nextRemaining = Math.max(0, Number(props.order?.remaining_amount ?? 0));
                paymentForm.amount = nextRemaining;
                paymentForm.payment_type = nextRemaining > 0 ? 'cicilan' : 'pelunasan';
                paymentForm.reference_note = '';
                paymentForm.notes = '';
            },
        });
};

// Penyelesaian tahapan alur kerja
const completeStage = (stage) => {
    if (completingStageId.value !== null || props.order.status === 'dibatalkan') {
        return;
    }

    completingStageId.value = stage.id;
    router.post(
        `/admin/orders/${props.order.id}/stages/${stage.id}/complete`,
        {
            note: (stageNotes.value[stage.id] || '').trim() || null,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                completingStageId.value = null;
            },
        }
    );
};

const deleteOrder = () => {
    router.delete(`/admin/orders/${props.order.id}`);
};

const whatsappContactUrl = computed(() => {
    const digits = String(props.order.customer_whatsapp || '').replace(/\D+/g, '');
    if (!digits) {
        return null;
    }
    const normalized = digits.startsWith('0') ? `62${digits.slice(1)}` : digits;
    const text = encodeURIComponent(
        `Halo ${props.order.customer_name}, kami menginformasikan perkembangan pesanan ${props.order.order_number} (${props.order.service_name}) dari Raffaw Studio.`
    );
    return `https://wa.me/${normalized}?text=${text}`;
});

const orderStatusBadgeClass = (status) => {
    switch (status) {
        case 'baru':
            return 'border-dashed border-outline bg-surface text-secondary';
        case 'dikonfirmasi':
            return 'border-deep-black bg-surface text-on-surface';
        case 'diproses':
            return 'border-outline bg-surface-container text-on-surface';
        case 'selesai':
            return 'border-primary bg-primary text-on-primary';
        case 'dibatalkan':
            return 'border-border bg-surface-container text-muted line-through';
        default:
            return 'border-border bg-surface text-on-surface';
    }
};

const paymentStatusBadgeClass = (paymentStatus) => {
    switch (paymentStatus) {
        case 'lunas':
            return 'border-primary bg-surface-inverse text-on-surface-inverse';
        case 'dibayar_sebagian':
            return 'border-deep-black bg-surface text-on-surface';
        case 'belum_dibayar':
        default:
            return 'border-dashed border-outline bg-surface-container text-secondary';
    }
};

const stageStatusLabel = (status) => {
    switch (status) {
        case 'completed':
            return 'Selesai';
        case 'in_progress':
            return 'Sedang Dikerjakan';
        case 'pending':
        default:
            return 'Menunggu';
    }
};

const formatDateTime = (isoString) => {
    if (!isoString) {
        return '—';
    }
    const date = new Date(isoString);
    if (Number.isNaN(date.getTime())) {
        return isoString;
    }
    return date.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <Head :title="`Pesanan ${order.order_number}`" />

    <!-- ADMIN MOBILE PWA LAYOUT -->
    <AdminMobileLayout v-if="isMobileLayout">
        <div class="flex items-center justify-between gap-2">
            <Link
                href="/admin/orders"
                class="inline-flex items-center gap-1 font-label text-label-sm text-secondary hover:text-on-surface"
            >
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
                <span>Daftar Pesanan</span>
            </Link>

            <span
                :class="[
                    'px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                    orderStatusBadgeClass(order.status),
                ]"
            >
                {{ order.status_label }}
            </span>
        </div>

        <div
            v-if="flashSuccess"
            role="status"
            class="bg-surface border border-deep-black rounded-sm p-3 font-body text-body-sm text-on-surface"
        >
            {{ flashSuccess }}
        </div>

        <div
            v-if="flashError"
            role="alert"
            class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm p-3 font-body text-body-sm"
        >
            {{ flashError }}
        </div>

        <!-- Order Header Card -->
        <section class="bg-surface border-2 border-primary rounded-sm p-4 flex flex-col gap-3">
            <div>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="font-mono text-mono-sm text-on-surface font-semibold">
                        {{ order.order_number }}
                    </span>
                    <span
                        v-if="order.workflow_version"
                        class="px-1.5 py-0.5 bg-surface-container border border-border rounded-xs font-mono text-label-sm text-secondary"
                    >
                        Alur {{ order.workflow_version }}
                    </span>
                    <span
                        v-if="order.previous_order"
                        class="px-1.5 py-0.5 bg-surface-container border border-dashed border-outline rounded-xs font-mono text-label-sm text-on-surface"
                    >
                        Perpanjangan
                    </span>
                </div>
                <h1 class="font-headline text-headline-lg-mobile text-on-surface mt-1">
                    {{ order.service_name }}
                </h1>
                <p class="font-body text-body-sm text-secondary mt-0.5">
                    {{ order.customer_organization || order.customer_name }}
                </p>
            </div>

            <div class="bg-surface-inverse text-on-surface-inverse rounded-sm p-3.5 flex items-center justify-between">
                <div>
                    <span class="font-label text-label-sm text-light-gray block">Total Nilai Pesanan</span>
                    <span class="font-headline text-title-lg text-pure-white tabular-nums">
                        {{ order.formatted_total }}
                    </span>
                </div>
                <span
                    :class="[
                        'px-2 py-0.5 rounded-xs border font-label text-label-sm',
                        paymentStatusBadgeClass(order.payment_status),
                    ]"
                >
                    {{ order.payment_status_label }}
                </span>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <a
                    v-if="whatsappContactUrl"
                    :href="whatsappContactUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="border border-deep-black bg-surface text-on-surface rounded-sm py-2 px-3 font-label text-label-sm text-center"
                >
                    Hubungi WhatsApp
                </a>
                <Link
                    v-if="order.status !== 'dibatalkan'"
                    :href="`/admin/orders/create?renew_from=${order.id}`"
                    class="border border-border bg-surface-container text-on-surface rounded-sm py-2 px-3 font-label text-label-sm text-center"
                >
                    Buat Perpanjangan
                </Link>
            </div>
        </section>

        <!-- Cancellation Notice -->
        <section
            v-if="order.status === 'dibatalkan'"
            class="bg-surface-container border border-deep-black rounded-sm p-3.5 flex flex-col gap-1"
        >
            <span class="font-label text-label-sm text-on-surface uppercase">Pesanan Dibatalkan</span>
            <p class="font-body text-body-sm text-secondary">
                Alasan: {{ order.cancellation_reason || 'Tidak dicantumkan' }}
            </p>
        </section>

        <!-- Workflow Stages Checklist -->
        <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3">
            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-border">
                <div>
                    <h2 class="font-title text-title-md text-on-surface">Tahapan Alur Kerja</h2>
                    <p class="font-body text-body-sm text-secondary">
                        Terkunci versi {{ order.workflow_version || 'aktif' }}
                    </p>
                </div>
                <span class="font-mono text-label-sm text-on-surface font-semibold tabular-nums">
                    {{ order.completed_stages_count }}/{{ order.total_stages_count }} ({{ order.progress_percent }}%)
                </span>
            </div>

            <div class="w-full h-1.5 bg-border overflow-hidden">
                <div
                    class="h-full bg-primary transition-all duration-state-change"
                    :style="{ width: `${order.progress_percent}%` }"
                />
            </div>

            <div class="flex flex-col gap-2.5">
                <article
                    v-for="(stage, idx) in order.stages"
                    :key="stage.id"
                    :class="[
                        'border rounded-sm p-3 flex flex-col gap-2',
                        stage.status === 'in_progress'
                            ? 'border-2 border-primary bg-surface'
                            : stage.status === 'completed'
                                ? 'border-border bg-surface-container'
                                : 'border-dashed border-outline bg-surface',
                    ]"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-mono text-label-sm text-muted">Tahap {{ idx + 1 }}</span>
                            <h3 class="font-title text-title-md text-on-surface">{{ stage.name }}</h3>
                            <p v-if="stage.description" class="font-body text-body-sm text-secondary mt-0.5">
                                {{ stage.description }}
                            </p>
                        </div>
                        <span
                            :class="[
                                'px-2 py-0.5 rounded-xs border font-label text-label-sm shrink-0',
                                stage.status === 'completed'
                                    ? 'border-primary bg-primary text-on-primary'
                                    : stage.status === 'in_progress'
                                        ? 'border-deep-black bg-surface text-on-surface'
                                        : 'border-border bg-surface-container text-muted',
                            ]"
                        >
                            {{ stageStatusLabel(stage.status) }}
                        </span>
                    </div>

                    <div
                        v-if="stage.status === 'completed'"
                        class="font-mono text-label-sm text-muted flex flex-wrap gap-x-3 gap-y-1"
                    >
                        <span>Selesai: {{ formatDateTime(stage.completed_at) }}</span>
                        <span v-if="stage.completed_by_name">oleh {{ stage.completed_by_name }}</span>
                        <p v-if="stage.notes" class="w-full font-body text-body-sm text-secondary">
                            Catatan: {{ stage.notes }}
                        </p>
                    </div>

                    <div
                        v-else-if="order.status !== 'dibatalkan'"
                        class="pt-2 border-t border-border flex flex-col gap-2"
                    >
                        <input
                            v-model="stageNotes[stage.id]"
                            type="text"
                            placeholder="Catatan penyelesaian tahap (opsional)..."
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-2.5 py-1.5 font-body text-body-sm"
                        >
                        <button
                            type="button"
                            :disabled="completingStageId === stage.id"
                            class="w-full py-2 px-3 bg-primary text-on-primary rounded-sm font-label text-label-sm disabled:opacity-50"
                            @click="completeStage(stage)"
                        >
                            {{ completingStageId === stage.id ? 'Menyimpan...' : 'Tandai Tahap Selesai' }}
                        </button>
                    </div>
                </article>
            </div>
        </section>

        <!-- Payment Recording & History Card (PAY-01) -->
        <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3">
            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-border">
                <div>
                    <h2 class="font-title text-title-md text-on-surface">Pembayaran Pesanan</h2>
                    <p class="font-body text-body-sm text-secondary">
                        Pencatatan manual DP, cicilan &amp; pelunasan
                    </p>
                </div>
                <span
                    :class="[
                        'px-2 py-0.5 rounded-xs border font-label text-label-sm shrink-0',
                        paymentStatusBadgeClass(order.payment_status),
                    ]"
                >
                    {{ order.payment_status_label }}
                </span>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div class="bg-surface-container border border-border rounded-sm p-2.5">
                    <span class="font-label text-label-sm text-muted block">Total</span>
                    <span class="font-mono text-label-sm text-on-surface font-semibold tabular-nums">
                        {{ order.formatted_total }}
                    </span>
                </div>
                <div class="bg-surface-container border border-border rounded-sm p-2.5">
                    <span class="font-label text-label-sm text-muted block">Terbayar</span>
                    <span class="font-mono text-label-sm text-on-surface font-semibold tabular-nums">
                        {{ order.formatted_paid }}
                    </span>
                </div>
                <div class="bg-surface border border-deep-black rounded-sm p-2.5">
                    <span class="font-label text-label-sm text-muted block">Sisa</span>
                    <span class="font-mono text-label-sm text-on-surface font-semibold tabular-nums">
                        {{ order.formatted_remaining }}
                    </span>
                </div>
            </div>

            <div class="flex flex-col gap-1">
                <div class="flex items-center justify-between font-mono text-label-sm text-secondary tabular-nums">
                    <span>Progres Pelunasan</span>
                    <span>{{ paymentProgressPercent }}%</span>
                </div>
                <div class="w-full h-1.5 bg-border overflow-hidden">
                    <div
                        class="h-full bg-primary transition-all duration-state-change"
                        :style="{ width: `${paymentProgressPercent}%` }"
                    />
                </div>
            </div>

            <form
                v-if="canRecordPayment"
                class="pt-3 border-t border-border flex flex-col gap-3"
                @submit.prevent="submitPayment"
            >
                <div class="grid grid-cols-2 gap-2">
                    <div class="flex flex-col gap-1">
                        <label for="mobile-payment-date" class="font-label text-label-sm text-on-surface">
                            Tanggal Bayar *
                        </label>
                        <input
                            id="mobile-payment-date"
                            v-model="paymentForm.payment_date"
                            type="date"
                            required
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-2.5 py-2 font-mono text-label-sm"
                        >
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="mobile-payment-type" class="font-label text-label-sm text-on-surface">
                            Jenis *
                        </label>
                        <select
                            id="mobile-payment-type"
                            v-model="paymentForm.payment_type"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-2.5 py-2 font-body text-body-sm"
                        >
                            <option
                                v-for="opt in paymentTypeOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-col gap-1">
                    <div class="flex items-center justify-between gap-2">
                        <label for="mobile-payment-amount" class="font-label text-label-sm text-on-surface">
                            Nominal Pembayaran (Rp) *
                        </label>
                        <button
                            type="button"
                            class="font-mono text-label-sm text-on-surface underline"
                            @click="fillRemainingAmount"
                        >
                            Lunasi Sisa ({{ order.formatted_remaining }})
                        </button>
                    </div>
                    <input
                        id="mobile-payment-amount"
                        v-model.number="paymentForm.amount"
                        type="number"
                        min="1"
                        :max="remainingAmount"
                        required
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm tabular-nums focus:border-primary focus:outline-none"
                    >
                    <p v-if="paymentForm.errors.amount" class="font-body text-body-sm text-on-surface underline">
                        {{ paymentForm.errors.amount }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="flex flex-col gap-1">
                        <label for="mobile-payment-method" class="font-label text-label-sm text-on-surface">
                            Metode *
                        </label>
                        <select
                            id="mobile-payment-method"
                            v-model="paymentForm.payment_method"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-2.5 py-2 font-body text-body-sm"
                        >
                            <option
                                v-for="opt in paymentMethodOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="mobile-payment-ref" class="font-label text-label-sm text-on-surface">
                            No. Ref / Bukti
                        </label>
                        <input
                            id="mobile-payment-ref"
                            v-model="paymentForm.reference_note"
                            type="text"
                            placeholder="Opsional"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-2.5 py-2 font-mono text-label-sm"
                        >
                    </div>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="mobile-payment-notes" class="font-label text-label-sm text-on-surface">
                        Catatan Pembayaran
                    </label>
                    <input
                        id="mobile-payment-notes"
                        v-model="paymentForm.notes"
                        type="text"
                        placeholder="Catatan tambahan..."
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm"
                    >
                </div>

                <button
                    type="submit"
                    :disabled="paymentForm.processing"
                    class="w-full py-2.5 px-4 bg-primary text-on-primary rounded-sm font-label text-label-sm disabled:opacity-50"
                >
                    {{ paymentForm.processing ? 'Mencatat...' : 'Catat Pembayaran' }}
                </button>
            </form>

            <div class="pt-3 border-t border-border flex flex-col gap-2">
                <h3 class="font-label text-label-sm text-secondary uppercase">
                    Riwayat Pembayaran ({{ order.payments?.length || 0 }})
                </h3>
                <p v-if="!order.payments || order.payments.length === 0" class="font-body text-body-sm text-muted">
                    Belum ada catatan pembayaran untuk pesanan ini.
                </p>
                <div
                    v-for="pay in order.payments"
                    :key="pay.id"
                    class="bg-surface-container border border-border rounded-sm p-2.5 flex flex-col gap-1"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-label-sm text-on-surface font-semibold">
                            {{ pay.payment_number }}
                        </span>
                        <span class="font-mono text-mono-sm text-on-surface font-semibold tabular-nums">
                            {{ pay.formatted_amount }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 font-body text-body-sm text-secondary">
                        <span>{{ pay.payment_type_label }} • {{ pay.payment_method_label }}</span>
                        <span class="font-mono text-label-sm tabular-nums">{{ pay.payment_date }}</span>
                    </div>
                    <p v-if="pay.reference_note || pay.notes" class="font-body text-body-sm text-muted">
                        <span v-if="pay.reference_note" class="font-mono">[{{ pay.reference_note }}] </span>
                        {{ pay.notes }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Client & Source Reference Card -->
        <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-2.5">
            <h2 class="font-title text-title-md text-on-surface">Identitas Klien &amp; Dokumen Sumber</h2>
            <div class="flex flex-col gap-1.5 font-body text-body-sm">
                <div class="flex justify-between gap-2">
                    <span class="text-muted">PIC / Pelanggan:</span>
                    <span class="text-on-surface font-medium text-right">{{ order.customer_name }}</span>
                </div>
                <div v-if="order.customer_organization" class="flex justify-between gap-2">
                    <span class="text-muted">Instansi:</span>
                    <span class="text-on-surface text-right">{{ order.customer_organization }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-muted">WhatsApp:</span>
                    <span class="font-mono text-label-sm text-on-surface text-right">{{ order.customer_whatsapp }}</span>
                </div>
                <div v-if="order.inquiry" class="flex justify-between gap-2">
                    <span class="text-muted">Inquiry Sumber:</span>
                    <Link
                        :href="`/admin/inquiries/${order.inquiry.id}`"
                        class="font-mono text-label-sm text-on-surface underline text-right"
                    >
                        {{ order.inquiry.reference_number }}
                    </Link>
                </div>
                <div v-if="order.quotation" class="flex justify-between gap-2">
                    <span class="text-muted">Penawaran Sumber:</span>
                    <Link
                        :href="`/admin/quotations/${order.quotation.id}`"
                        class="font-mono text-label-sm text-on-surface underline text-right"
                    >
                        {{ order.quotation.quotation_number }}
                    </Link>
                </div>
                <div v-if="order.previous_order" class="flex justify-between gap-2">
                    <span class="text-muted">Pesanan Sebelumnya:</span>
                    <Link
                        :href="`/admin/orders/${order.previous_order.id}`"
                        class="font-mono text-label-sm text-on-surface underline text-right"
                    >
                        {{ order.previous_order.order_number }}
                    </Link>
                </div>
                <div v-if="order.service_period_start || order.service_period_end" class="flex justify-between gap-2">
                    <span class="text-muted">Periode Layanan:</span>
                    <span class="font-mono text-label-sm text-on-surface text-right">
                        {{ order.service_period_start || '—' }} s.d. {{ order.service_period_end || '—' }}
                    </span>
                </div>
                <div v-if="order.next_renewal_date" class="flex justify-between gap-2">
                    <span class="text-muted">Pengingat Perpanjangan:</span>
                    <span class="font-mono text-label-sm text-on-surface text-right">{{ order.next_renewal_date }}</span>
                </div>
            </div>
        </section>

        <!-- Operational Status Update Card -->
        <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3">
            <h2 class="font-title text-title-md text-on-surface">Perbarui Status Pesanan</h2>
            <form class="flex flex-col gap-2.5" @submit.prevent="submitStatusUpdate">
                <select
                    v-model="statusForm.status"
                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm"
                >
                    <option
                        v-for="opt in statusOptions"
                        :key="opt.value"
                        :value="opt.value"
                    >
                        {{ opt.label }}
                    </option>
                </select>
                <p v-if="statusForm.errors.status" class="font-body text-body-sm text-on-surface underline">
                    {{ statusForm.errors.status }}
                </p>

                <div v-if="statusForm.status === 'dibatalkan'" class="flex flex-col gap-1">
                    <label for="mobile-cancel-reason" class="font-label text-label-sm text-on-surface">
                        Alasan Pembatalan *
                    </label>
                    <textarea
                        id="mobile-cancel-reason"
                        v-model="statusForm.cancellation_reason"
                        rows="2"
                        required
                        placeholder="Wajib diisi saat membatalkan pesanan..."
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm"
                    />
                    <p v-if="statusForm.errors.cancellation_reason" class="font-body text-body-sm text-on-surface underline">
                        {{ statusForm.errors.cancellation_reason }}
                    </p>
                </div>

                <textarea
                    v-model="statusForm.status_note"
                    rows="2"
                    placeholder="Catatan riwayat status (opsional)..."
                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm"
                />

                <button
                    type="submit"
                    :disabled="statusForm.processing"
                    class="w-full bg-primary text-on-primary rounded-sm py-2.5 font-label text-label-sm disabled:opacity-50"
                >
                    {{ statusForm.processing ? 'Menyimpan...' : 'Simpan Status Pesanan' }}
                </button>
            </form>
        </section>
    </AdminMobileLayout>

    <!-- ADMIN DESKTOP LAYOUT -->
    <AdminDesktopLayout v-else>
        <!-- Top Navigation & Header -->
        <div class="flex flex-col gap-3">
            <Link
                href="/admin/orders"
                class="inline-flex items-center gap-1.5 font-label text-label-md text-secondary hover:text-on-surface w-fit"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                <span>Kembali ke Daftar Pesanan</span>
            </Link>

            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="font-mono text-mono-sm text-on-surface font-semibold">
                            {{ order.order_number }}
                        </span>
                        <span
                            v-if="order.workflow_version"
                            class="px-2 py-0.5 bg-surface-container border border-border rounded-xs font-mono text-label-sm text-secondary"
                        >
                            Alur Kerja {{ order.workflow_version }}
                        </span>
                        <span
                            :class="[
                                'inline-flex items-center px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                                orderStatusBadgeClass(order.status),
                            ]"
                        >
                            {{ order.status_label }}
                        </span>
                        <span
                            :class="[
                                'inline-flex items-center px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                                paymentStatusBadgeClass(order.payment_status),
                            ]"
                        >
                            {{ order.payment_status_label }}
                        </span>
                    </div>
                    <h1 class="font-headline text-headline-lg text-on-surface mt-1">
                        {{ order.service_name }}
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a
                        v-if="whatsappContactUrl"
                        :href="whatsappContactUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-surface text-on-surface border border-deep-black rounded-sm font-label text-label-md hover:bg-surface-container"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chat</span>
                        <span>WhatsApp Klien</span>
                    </a>

                    <Link
                        v-if="order.status !== 'dibatalkan'"
                        :href="`/admin/orders/create?renew_from=${order.id}`"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">event_repeat</span>
                        <span>Buat Pesanan Perpanjangan</span>
                    </Link>
                </div>
            </div>
        </div>

        <div
            v-if="flashSuccess"
            role="status"
            class="bg-surface border border-deep-black rounded-sm px-4 py-3 font-body text-body-md text-on-surface"
        >
            {{ flashSuccess }}
        </div>

        <div
            v-if="flashError"
            role="alert"
            class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm px-4 py-3 font-body text-body-md"
        >
            {{ flashError }}
        </div>

        <!-- Cancelled Notice -->
        <div
            v-if="order.status === 'dibatalkan'"
            class="bg-surface-container border border-deep-black rounded-sm px-5 py-3.5 flex items-start gap-3"
        >
            <span class="material-symbols-outlined text-[20px] text-on-surface mt-0.5" aria-hidden="true">cancel</span>
            <div>
                <p class="font-label text-label-md text-on-surface">Pesanan Ini Telah Dibatalkan</p>
                <p class="font-body text-body-sm text-secondary mt-0.5">
                    Alasan pembatalan: {{ order.cancellation_reason || 'Tidak dicantumkan' }}
                </p>
            </div>
        </div>

        <!-- Main Workspace Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left 8 Cols: Client Snapshot, Workflow Stages, Payment Recording, & Activity History -->
            <div class="lg:col-span-8 flex flex-col gap-6">
                <!-- Snapshot & Commercial Details -->
                <section class="bg-surface border border-border rounded-sm p-gutter-xl flex flex-col gap-4">
                    <header class="border-b border-border pb-3 flex items-center justify-between gap-3">
                        <h2 class="font-title text-title-lg text-on-surface">
                            Identitas Klien, Sumber Dokumen &amp; Periode Layanan
                        </h2>
                        <button
                            v-if="order.status !== 'dibatalkan'"
                            type="button"
                            class="px-3 py-1.5 border border-border bg-surface text-on-surface rounded-sm font-label text-label-sm hover:border-deep-black"
                            @click="showEditDetails = !showEditDetails"
                        >
                            {{ showEditDetails ? 'Tutup Form Ubah' : 'Ubah Nilai / Periode' }}
                        </button>
                    </header>

                    <form
                        v-if="showEditDetails"
                        class="bg-surface-container border border-border rounded-sm p-4 flex flex-col gap-4"
                        @submit.prevent="submitDetailUpdate"
                    >
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="flex flex-col gap-1">
                                <label for="edit-total-amount" class="font-label text-label-sm text-on-surface">
                                    Total Nilai Pesanan (Rp) *
                                </label>
                                <input
                                    id="edit-total-amount"
                                    v-model.number="detailForm.total_amount"
                                    type="number"
                                    min="0"
                                    step="1000"
                                    required
                                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm tabular-nums"
                                >
                                <p v-if="detailForm.errors.total_amount" class="font-body text-body-sm text-on-surface underline">
                                    {{ detailForm.errors.total_amount }}
                                </p>
                            </div>
                            <div class="flex flex-col gap-1">
                                <label for="edit-next-renewal" class="font-label text-label-sm text-on-surface">
                                    Tanggal Pengingat Perpanjangan
                                </label>
                                <input
                                    id="edit-next-renewal"
                                    v-model="detailForm.next_renewal_date"
                                    type="date"
                                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="flex flex-col gap-1">
                                <label for="edit-period-start" class="font-label text-label-sm text-on-surface">
                                    Mulai Periode Layanan
                                </label>
                                <input
                                    id="edit-period-start"
                                    v-model="detailForm.service_period_start"
                                    type="date"
                                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm"
                                >
                            </div>
                            <div class="flex flex-col gap-1">
                                <label for="edit-period-end" class="font-label text-label-sm text-on-surface">
                                    Akhir Periode Layanan
                                </label>
                                <input
                                    id="edit-period-end"
                                    v-model="detailForm.service_period_end"
                                    type="date"
                                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm"
                                >
                            </div>
                        </div>

                        <div class="flex flex-col gap-1">
                            <label for="edit-order-notes" class="font-label text-label-sm text-on-surface">
                                Catatan Operasional
                            </label>
                            <textarea
                                id="edit-order-notes"
                                v-model="detailForm.notes"
                                rows="2"
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm"
                            />
                        </div>

                        <div class="flex justify-end gap-2">
                            <button
                                type="button"
                                class="px-3.5 py-2 border border-border bg-surface text-secondary rounded-sm font-label text-label-sm"
                                @click="showEditDetails = false"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="detailForm.processing"
                                class="px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-sm disabled:opacity-50"
                            >
                                {{ detailForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                            </button>
                        </div>
                    </form>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <dt class="font-label text-label-sm text-muted">Pelanggan / Instansi</dt>
                            <dd class="font-body text-body-md text-on-surface font-medium mt-0.5">
                                {{ order.customer_organization || order.customer_name }}
                            </dd>
                            <dd v-if="order.customer_organization" class="font-body text-body-sm text-secondary">
                                PIC: {{ order.customer_name }}
                            </dd>
                        </div>

                        <div>
                            <dt class="font-label text-label-sm text-muted">Kontak Snapshot</dt>
                            <dd class="font-mono text-mono-sm text-on-surface mt-0.5">{{ order.customer_whatsapp }}</dd>
                            <dd v-if="order.customer_email" class="font-mono text-label-sm text-secondary">
                                {{ order.customer_email }}
                            </dd>
                        </div>

                        <div>
                            <dt class="font-label text-label-sm text-muted">Dokumen Sumber</dt>
                            <dd class="mt-0.5 flex flex-wrap items-center gap-2">
                                <Link
                                    v-if="order.inquiry"
                                    :href="`/admin/inquiries/${order.inquiry.id}`"
                                    class="font-mono text-mono-sm text-on-surface underline font-semibold"
                                >
                                    {{ order.inquiry.reference_number }}
                                </Link>
                                <Link
                                    v-if="order.quotation"
                                    :href="`/admin/quotations/${order.quotation.id}`"
                                    class="font-mono text-mono-sm text-on-surface underline"
                                >
                                    • {{ order.quotation.quotation_number }}
                                </Link>
                                <Link
                                    v-if="order.previous_order"
                                    :href="`/admin/orders/${order.previous_order.id}`"
                                    class="font-mono text-mono-sm text-secondary underline"
                                >
                                    • Perpanjangan {{ order.previous_order.order_number }}
                                </Link>
                            </dd>
                        </div>

                        <div>
                            <dt class="font-label text-label-sm text-muted">Periode Layanan &amp; Perpanjangan</dt>
                            <dd class="font-mono text-mono-sm text-on-surface mt-0.5 tabular-nums">
                                <template v-if="order.service_period_start || order.service_period_end">
                                    {{ order.service_period_start || '—' }} s.d. {{ order.service_period_end || '—' }}
                                </template>
                                <template v-else>Sekali Jalan</template>
                            </dd>
                            <dd v-if="order.next_renewal_date" class="font-mono text-label-sm text-secondary">
                                Ingatkan perpanjangan: {{ order.next_renewal_date }}
                            </dd>
                        </div>

                        <div v-if="order.notes" class="sm:col-span-2 pt-2 border-t border-border">
                            <dt class="font-label text-label-sm text-muted">Catatan Operasional</dt>
                            <dd class="font-body text-body-sm text-on-surface mt-0.5 whitespace-pre-line">
                                {{ order.notes }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Workflow Stages Execution Card -->
                <section class="bg-surface border border-border rounded-sm p-gutter-xl flex flex-col gap-4">
                    <header class="border-b border-border pb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-mono text-label-sm text-muted uppercase">
                                Alur Kerja Terkunci ({{ order.workflow_version || 'Standar' }})
                            </span>
                            <h2 class="font-title text-title-lg text-on-surface mt-0.5">
                                Tahapan Pengerjaan Layanan
                            </h2>
                        </div>
                        <span class="font-mono text-mono-sm text-on-surface font-semibold tabular-nums">
                            {{ order.completed_stages_count }}/{{ order.total_stages_count }} Tahap ({{ order.progress_percent }}%)
                        </span>
                    </header>

                    <div class="w-full h-2 bg-border overflow-hidden">
                        <div
                            class="h-full bg-primary transition-all duration-state-change"
                            :style="{ width: `${order.progress_percent}%` }"
                        />
                    </div>

                    <div class="flex flex-col gap-3">
                        <article
                            v-for="(stage, idx) in order.stages"
                            :key="stage.id"
                            :class="[
                                'border rounded-sm p-4 flex flex-col gap-3',
                                stage.status === 'in_progress'
                                    ? 'border-2 border-primary bg-surface'
                                    : stage.status === 'completed'
                                        ? 'border-border bg-surface-container'
                                        : 'border-dashed border-outline bg-surface',
                            ]"
                        >
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-label-sm text-muted">Tahap {{ idx + 1 }}</span>
                                        <span
                                            v-if="stage.estimated_days"
                                            class="font-mono text-label-sm text-secondary"
                                        >
                                            • Est. {{ stage.estimated_days }} hari
                                        </span>
                                    </div>
                                    <h3 class="font-title text-title-md text-on-surface mt-0.5">{{ stage.name }}</h3>
                                    <p v-if="stage.description" class="font-body text-body-sm text-secondary mt-0.5">
                                        {{ stage.description }}
                                    </p>
                                </div>

                                <span
                                    :class="[
                                        'px-2.5 py-0.5 rounded-xs border font-label text-label-sm shrink-0',
                                        stage.status === 'completed'
                                            ? 'border-primary bg-primary text-on-primary'
                                            : stage.status === 'in_progress'
                                                ? 'border-deep-black bg-surface text-on-surface'
                                                : 'border-border bg-surface-container text-muted',
                                    ]"
                                >
                                    {{ stageStatusLabel(stage.status) }}
                                </span>
                            </div>

                            <div
                                v-if="stage.status === 'completed'"
                                class="pt-2 border-t border-border flex flex-wrap items-center justify-between gap-2 font-mono text-label-sm text-muted"
                            >
                                <span>
                                    Diselesaikan pada {{ formatDateTime(stage.completed_at) }}
                                    <template v-if="stage.completed_by_name">
                                        oleh {{ stage.completed_by_name }}
                                    </template>
                                </span>
                                <span v-if="stage.notes" class="font-body text-body-sm text-secondary">
                                    Catatan: {{ stage.notes }}
                                </span>
                            </div>

                            <div
                                v-else-if="order.status !== 'dibatalkan'"
                                class="pt-2.5 border-t border-border flex flex-col sm:flex-row items-stretch sm:items-center gap-2"
                            >
                                <input
                                    v-model="stageNotes[stage.id]"
                                    type="text"
                                    placeholder="Catatan hasil pengerjaan tahap ini (opsional)..."
                                    class="flex-1 bg-surface text-on-surface border border-border rounded-sm px-3 py-1.5 font-body text-body-sm focus:border-primary focus:outline-none"
                                >
                                <button
                                    type="button"
                                    :disabled="completingStageId === stage.id"
                                    class="inline-flex items-center justify-center gap-1.5 px-4 py-1.5 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary disabled:opacity-50 shrink-0"
                                    @click="completeStage(stage)"
                                >
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">check</span>
                                    <span>{{ completingStageId === stage.id ? 'Menyimpan...' : 'Tandai Selesai' }}</span>
                                </button>
                            </div>
                        </article>
                    </div>
                </section>

                <!-- Payment Recording & History Section (PAY-01) -->
                <section class="bg-surface border border-border rounded-sm p-gutter-xl flex flex-col gap-5">
                    <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-border">
                        <div>
                            <span class="font-mono text-label-sm text-muted uppercase">Keuangan &amp; Tagihan Pesanan</span>
                            <h2 class="font-title text-title-lg text-on-surface mt-0.5">
                                Pencatatan &amp; Riwayat Pembayaran
                            </h2>
                        </div>
                        <span
                            :class="[
                                'px-2.5 py-1 rounded-xs border font-label text-label-sm',
                                paymentStatusBadgeClass(order.payment_status),
                            ]"
                        >
                            {{ order.payment_status_label }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="bg-surface-container border border-border rounded-sm p-3.5">
                            <span class="font-label text-label-sm text-muted uppercase block">Total Tagihan</span>
                            <span class="font-headline text-title-lg text-on-surface tabular-nums mt-0.5 block">
                                {{ order.formatted_total }}
                            </span>
                        </div>
                        <div class="bg-surface-container border border-border rounded-sm p-3.5">
                            <span class="font-label text-label-sm text-muted uppercase block">Total Terbayar</span>
                            <span class="font-headline text-title-lg text-on-surface tabular-nums mt-0.5 block">
                                {{ order.formatted_paid }}
                            </span>
                        </div>
                        <div class="bg-surface border border-deep-black rounded-sm p-3.5">
                            <span class="font-label text-label-sm text-muted uppercase block">Sisa Tagihan</span>
                            <span class="font-headline text-title-lg text-on-surface tabular-nums mt-0.5 block">
                                {{ order.formatted_remaining }}
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between font-mono text-label-sm text-secondary tabular-nums">
                            <span>Progres Pembayaran</span>
                            <span>{{ paymentProgressPercent }}% ({{ order.formatted_paid }} / {{ order.formatted_total }})</span>
                        </div>
                        <div class="w-full h-2 bg-border overflow-hidden">
                            <div
                                class="h-full bg-primary transition-all duration-state-change"
                                :style="{ width: `${paymentProgressPercent}%` }"
                            />
                        </div>
                    </div>

                    <form
                        v-if="canRecordPayment"
                        class="bg-surface-container border border-border rounded-sm p-4 flex flex-col gap-4"
                        @submit.prevent="submitPayment"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-title text-title-md text-on-surface">Catat Pembayaran Baru</h3>
                            <button
                                type="button"
                                class="font-mono text-label-sm text-on-surface underline hover:text-secondary"
                                @click="fillRemainingAmount"
                            >
                                Isi Sisa Tagihan ({{ order.formatted_remaining }})
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                            <div class="flex flex-col gap-1">
                                <label for="desktop-payment-date" class="font-label text-label-sm text-on-surface">
                                    Tanggal Bayar *
                                </label>
                                <input
                                    id="desktop-payment-date"
                                    v-model="paymentForm.payment_date"
                                    type="date"
                                    required
                                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm"
                                >
                            </div>

                            <div class="flex flex-col gap-1">
                                <label for="desktop-payment-type" class="font-label text-label-sm text-on-surface">
                                    Jenis Pembayaran *
                                </label>
                                <select
                                    id="desktop-payment-type"
                                    v-model="paymentForm.payment_type"
                                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm"
                                >
                                    <option
                                        v-for="opt in paymentTypeOptions"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </option>
                                </select>
                            </div>

                            <div class="flex flex-col gap-1">
                                <label for="desktop-payment-method" class="font-label text-label-sm text-on-surface">
                                    Metode Bayar *
                                </label>
                                <select
                                    id="desktop-payment-method"
                                    v-model="paymentForm.payment_method"
                                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm"
                                >
                                    <option
                                        v-for="opt in paymentMethodOptions"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </option>
                                </select>
                            </div>

                            <div class="flex flex-col gap-1">
                                <label for="desktop-payment-amount" class="font-label text-label-sm text-on-surface">
                                    Nominal (Rp) *
                                </label>
                                <input
                                    id="desktop-payment-amount"
                                    v-model.number="paymentForm.amount"
                                    type="number"
                                    min="1"
                                    :max="remainingAmount"
                                    required
                                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm tabular-nums focus:border-primary focus:outline-none"
                                >
                            </div>
                        </div>

                        <p
                            v-if="paymentForm.errors.amount || paymentForm.errors.payment_date || paymentForm.errors.payment_method || paymentForm.errors.payment_type"
                            class="font-body text-body-sm text-on-surface underline"
                        >
                            {{
                                paymentForm.errors.amount ||
                                    paymentForm.errors.payment_date ||
                                    paymentForm.errors.payment_method ||
                                    paymentForm.errors.payment_type
                            }}
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="flex flex-col gap-1">
                                <label for="desktop-payment-ref" class="font-label text-label-sm text-on-surface">
                                    Nomor Referensi / Bukti Transfer
                                </label>
                                <input
                                    id="desktop-payment-ref"
                                    v-model="paymentForm.reference_note"
                                    type="text"
                                    placeholder="Contoh: TRF-BCA-202612"
                                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm"
                                >
                            </div>

                            <div class="sm:col-span-2 flex flex-col gap-1">
                                <label for="desktop-payment-notes" class="font-label text-label-sm text-on-surface">
                                    Catatan Pembayaran
                                </label>
                                <input
                                    id="desktop-payment-notes"
                                    v-model="paymentForm.notes"
                                    type="text"
                                    placeholder="Keterangan termin, rekening tujuan, atau catatan verifikasi..."
                                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm"
                                >
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="paymentForm.processing"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50"
                            >
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">payments</span>
                                <span>{{ paymentForm.processing ? 'Menyimpan...' : 'Simpan Catatan Pembayaran' }}</span>
                            </button>
                        </div>
                    </form>

                    <div class="overflow-x-auto border border-border rounded-sm">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-surface-container border-b border-border">
                                <tr>
                                    <th scope="col" class="px-3.5 py-2.5 font-label text-label-sm text-secondary uppercase">
                                        No. Pembayaran
                                    </th>
                                    <th scope="col" class="px-3.5 py-2.5 font-label text-label-sm text-secondary uppercase">
                                        Tanggal
                                    </th>
                                    <th scope="col" class="px-3.5 py-2.5 font-label text-label-sm text-secondary uppercase">
                                        Jenis &amp; Metode
                                    </th>
                                    <th scope="col" class="px-3.5 py-2.5 font-label text-label-sm text-secondary uppercase">
                                        Ref / Catatan
                                    </th>
                                    <th scope="col" class="px-3.5 py-2.5 font-label text-label-sm text-secondary uppercase">
                                        Dicatat Oleh
                                    </th>
                                    <th scope="col" class="px-3.5 py-2.5 font-label text-label-sm text-secondary uppercase text-right">
                                        Nominal
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr v-if="!order.payments || order.payments.length === 0">
                                    <td colspan="6" class="px-4 py-6 text-center font-body text-body-sm text-muted">
                                        Belum ada pembayaran tercatat untuk pesanan ini.
                                    </td>
                                </tr>
                                <tr
                                    v-for="pay in order.payments"
                                    :key="pay.id"
                                    class="hover:bg-surface-container transition-colors duration-state-change"
                                >
                                    <td class="px-3.5 py-2.5 font-mono text-mono-sm text-on-surface font-semibold">
                                        {{ pay.payment_number }}
                                    </td>
                                    <td class="px-3.5 py-2.5 font-mono text-label-sm text-on-surface tabular-nums">
                                        {{ pay.payment_date }}
                                    </td>
                                    <td class="px-3.5 py-2.5 font-body text-body-sm text-on-surface">
                                        <span class="font-medium">{{ pay.payment_type_label }}</span>
                                        <span class="text-secondary"> • {{ pay.payment_method_label }}</span>
                                    </td>
                                    <td class="px-3.5 py-2.5 font-body text-body-sm text-secondary">
                                        <span v-if="pay.reference_note" class="font-mono text-label-sm text-on-surface mr-1.5">
                                            [{{ pay.reference_note }}]
                                        </span>
                                        <span>{{ pay.notes || '—' }}</span>
                                    </td>
                                    <td class="px-3.5 py-2.5 font-body text-body-sm text-secondary">
                                        {{ pay.recorder_name }}
                                    </td>
                                    <td class="px-3.5 py-2.5 font-mono text-mono-sm text-on-surface font-semibold tabular-nums text-right">
                                        {{ pay.formatted_amount }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Stage & Status Audit Timeline -->
                <section class="bg-surface border border-border rounded-sm p-gutter-xl flex flex-col gap-3">
                    <h2 class="font-title text-title-lg text-on-surface">Riwayat Aktivitas &amp; Perubahan Tahapan</h2>
                    <div class="divide-y divide-border">
                        <div
                            v-for="hist in order.stage_histories"
                            :key="hist.id"
                            class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                        >
                            <div>
                                <p class="font-body text-body-sm text-on-surface">{{ hist.note }}</p>
                                <span class="font-mono text-label-sm text-muted">
                                    Oleh {{ hist.actor_name }}
                                    <template v-if="hist.stage_name"> • Tahap: {{ hist.stage_name }}</template>
                                </span>
                            </div>
                            <span class="font-mono text-label-sm text-secondary shrink-0 tabular-nums">
                                {{ formatDateTime(hist.changed_at) }}
                            </span>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Right 4 Cols: Operational Status Control, Renewal Chain & Safe Deletion -->
            <aside class="lg:col-span-4 flex flex-col gap-6">
                <section class="bg-surface border border-deep-black rounded-sm p-gutter-xl flex flex-col gap-4">
                    <header class="border-b border-border pb-3">
                        <span class="font-mono text-label-sm text-muted uppercase">Kontrol Operasional</span>
                        <h2 class="font-title text-title-lg text-on-surface mt-0.5">Status Pesanan</h2>
                    </header>

                    <form class="flex flex-col gap-3" @submit.prevent="submitStatusUpdate">
                        <div class="flex flex-col gap-1">
                            <label for="desktop-order-status-select" class="font-label text-label-sm text-on-surface">
                                Ubah Status
                            </label>
                            <select
                                id="desktop-order-status-select"
                                v-model="statusForm.status"
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                            >
                                <option
                                    v-for="opt in statusOptions"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>
                            <p v-if="statusForm.errors.status" class="font-body text-body-sm text-on-surface underline">
                                {{ statusForm.errors.status }}
                            </p>
                        </div>

                        <div v-if="statusForm.status === 'dibatalkan'" class="flex flex-col gap-1">
                            <label for="desktop-cancel-reason" class="font-label text-label-sm text-on-surface">
                                Alasan Pembatalan *
                            </label>
                            <textarea
                                id="desktop-cancel-reason"
                                v-model="statusForm.cancellation_reason"
                                rows="2"
                                required
                                placeholder="Wajib diisi saat membatalkan pesanan..."
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                            />
                            <p v-if="statusForm.errors.cancellation_reason" class="font-body text-body-sm text-on-surface underline">
                                {{ statusForm.errors.cancellation_reason }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-1">
                            <label for="desktop-status-note" class="font-label text-label-sm text-on-surface">
                                Catatan Perubahan Status
                            </label>
                            <textarea
                                id="desktop-status-note"
                                v-model="statusForm.status_note"
                                rows="2"
                                placeholder="Catatan tambahan untuk log riwayat..."
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                            />
                        </div>

                        <button
                            type="submit"
                            :disabled="statusForm.processing"
                            class="w-full px-4 py-2.5 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50"
                        >
                            {{ statusForm.processing ? 'Menyimpan...' : 'Simpan Status' }}
                        </button>
                    </form>

                    <div class="pt-3 border-t border-border flex flex-col gap-1 font-body text-body-sm text-muted">
                        <span v-if="order.creator_name">Dibuat oleh: {{ order.creator_name }}</span>
                        <span v-if="order.updater_name">Diperbarui oleh: {{ order.updater_name }}</span>
                    </div>
                </section>

                <!-- Renewal History Card -->
                <section
                    v-if="order.previous_order || (order.renewals && order.renewals.length > 0)"
                    class="bg-surface border border-border rounded-sm p-gutter-xl flex flex-col gap-3"
                >
                    <h2 class="font-title text-title-md text-on-surface">Rantai Perpanjangan Layanan</h2>

                    <div v-if="order.previous_order" class="p-3 bg-surface-container border border-border rounded-sm">
                        <span class="font-label text-label-sm text-muted block">Pesanan Periode Sebelumnya</span>
                        <Link
                            :href="`/admin/orders/${order.previous_order.id}`"
                            class="font-mono text-mono-sm text-on-surface underline font-semibold"
                        >
                            {{ order.previous_order.order_number }} ({{ order.previous_order.status_label }})
                        </Link>
                    </div>

                    <div v-if="order.renewals && order.renewals.length > 0" class="flex flex-col gap-2">
                        <span class="font-label text-label-sm text-muted">Pesanan Perpanjangan Turunan</span>
                        <Link
                            v-for="ren in order.renewals"
                            :key="ren.id"
                            :href="`/admin/orders/${ren.id}`"
                            class="p-3 border border-border bg-surface hover:border-deep-black rounded-sm flex items-center justify-between gap-2"
                        >
                            <div>
                                <span class="font-mono text-mono-sm text-on-surface font-semibold block">
                                    {{ ren.order_number }}
                                </span>
                                <span class="font-label text-label-sm text-secondary">{{ ren.status_label }}</span>
                            </div>
                            <span class="font-mono text-mono-sm text-on-surface tabular-nums">
                                {{ ren.formatted_total }}
                            </span>
                        </Link>
                    </div>
                </section>

                <!-- Safe Delete Zone -->
                <section
                    v-if="canDeleteOrder"
                    class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-2.5"
                >
                    <h3 class="font-label text-label-md text-on-surface">Hapus Pesanan</h3>
                    <p class="font-body text-body-sm text-secondary">
                        Pesanan berstatus Baru atau Dibatalkan tanpa catatan pembayaran dapat dihapus.
                    </p>

                    <button
                        v-if="!confirmDeleteOrder"
                        type="button"
                        class="w-full px-3.5 py-2 border border-border bg-surface text-secondary rounded-sm font-label text-label-sm hover:border-deep-black hover:text-on-surface"
                        @click="confirmDeleteOrder = true"
                    >
                        Hapus Pesanan Ini
                    </button>

                    <div v-else class="flex items-center gap-2">
                        <button
                            type="button"
                            class="flex-1 px-3 py-2 bg-primary text-on-primary rounded-sm font-label text-label-sm"
                            @click="deleteOrder"
                        >
                            Ya, Hapus Permanen
                        </button>
                        <button
                            type="button"
                            class="px-3 py-2 border border-border bg-surface text-secondary rounded-sm font-label text-label-sm"
                            @click="confirmDeleteOrder = false"
                        >
                            Batal
                        </button>
                    </div>
                </section>
            </aside>
        </div>
    </AdminDesktopLayout>
</template>