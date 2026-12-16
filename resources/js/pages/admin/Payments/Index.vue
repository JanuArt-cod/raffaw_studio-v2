<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useViewportLayout } from '../../../composables/useViewportLayout';
import AdminDesktopLayout from '../../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    payments: {
        type: Object,
        required: true,
    },
    outstandingOrders: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            payment_method: 'semua',
            payment_type: 'semua',
            date_from: '',
            date_to: '',
        }),
    },
    paymentMethodOptions: {
        type: Array,
        default: () => [],
    },
    paymentTypeOptions: {
        type: Array,
        default: () => [],
    },
    canRecordPayment: {
        type: Boolean,
        default: false,
    },
});

const { isMobileLayout } = useViewportLayout(1024);

const activeTab = ref('transactions'); // 'transactions' | 'outstanding'
const showRecordForm = ref(false);
const selectedOrderId = ref(props.outstandingOrders[0]?.id ?? '');

const filterForm = ref({
    search: props.filters.search ?? '',
    payment_method: props.filters.payment_method ?? 'semua',
    payment_type: props.filters.payment_type ?? 'semua',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});

const selectedOrder = computed(() =>
    props.outstandingOrders.find((item) => Number(item.id) === Number(selectedOrderId.value)) ?? null
);

const todayDateString = new Date().toISOString().slice(0, 10);

const paymentForm = useForm({
    payment_date: todayDateString,
    amount: selectedOrder.value ? Number(selectedOrder.value.remaining_amount) : 0,
    payment_method: props.paymentMethodOptions[0]?.value || 'transfer_bank',
    payment_type: selectedOrder.value && Number(selectedOrder.value.paid_amount) === 0 ? 'dp' : 'pelunasan',
    reference_note: '',
    notes: '',
});

watch(selectedOrder, (order) => {
    paymentForm.clearErrors();
    if (!order) {
        paymentForm.amount = 0;
        return;
    }
    paymentForm.amount = Math.max(0, Number(order.remaining_amount ?? 0));
    paymentForm.payment_type = Number(order.paid_amount ?? 0) === 0 ? 'dp' : 'pelunasan';
});

const openQuickRecordForOrder = (orderId = null) => {
    if (orderId) {
        selectedOrderId.value = orderId;
    } else if (!selectedOrderId.value && props.outstandingOrders.length > 0) {
        selectedOrderId.value = props.outstandingOrders[0].id;
    }

    if (selectedOrder.value) {
        paymentForm.amount = Math.max(0, Number(selectedOrder.value.remaining_amount ?? 0));
        paymentForm.payment_type = Number(selectedOrder.value.paid_amount ?? 0) === 0 ? 'dp' : 'pelunasan';
    }

    showRecordForm.value = true;
};

const fillRemainingAmount = () => {
    if (!selectedOrder.value) {
        return;
    }
    paymentForm.amount = Math.max(0, Number(selectedOrder.value.remaining_amount ?? 0));
    paymentForm.payment_type = 'pelunasan';
};

const submitQuickPayment = () => {
    if (!selectedOrder.value) {
        return;
    }

    paymentForm
        .transform((data) => ({
            payment_date: data.payment_date,
            amount: Math.max(0, Number(data.amount || 0)),
            payment_method: data.payment_method,
            payment_type: data.payment_type,
            reference_note: data.reference_note?.trim() || null,
            notes: data.notes?.trim() || null,
        }))
        .post(`/admin/orders/${selectedOrder.value.id}/payments`, {
            preserveScroll: true,
            onSuccess: () => {
                paymentForm.reference_note = '';
                paymentForm.notes = '';
                if (props.outstandingOrders.length === 0) {
                    showRecordForm.value = false;
                } else {
                    const stillExists = props.outstandingOrders.find(
                        (item) => Number(item.id) === Number(selectedOrderId.value)
                    );
                    if (!stillExists) {
                        selectedOrderId.value = props.outstandingOrders[0]?.id ?? '';
                    }
                }
            },
        });
};

const applyFilters = () => {
    router.get(
        '/admin/payments',
        {
            search: filterForm.value.search.trim() || undefined,
            payment_method:
                filterForm.value.payment_method !== 'semua' ? filterForm.value.payment_method : undefined,
            payment_type:
                filterForm.value.payment_type !== 'semua' ? filterForm.value.payment_type : undefined,
            date_from: filterForm.value.date_from || undefined,
            date_to: filterForm.value.date_to || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const resetFilters = () => {
    filterForm.value = {
        search: '',
        payment_method: 'semua',
        payment_type: 'semua',
        date_from: '',
        date_to: '',
    };
    router.get('/admin/payments', {}, { preserveState: true, replace: true });
};

const hasActiveFilters = computed(
    () =>
        filterForm.value.search.trim() !== '' ||
        filterForm.value.payment_method !== 'semua' ||
        filterForm.value.payment_type !== 'semua' ||
        filterForm.value.date_from !== '' ||
        filterForm.value.date_to !== ''
);

const formatCurrency = (value) => {
    const amount = Number(value || 0);
    return 'Rp ' + amount.toLocaleString('id-ID');
};

const paymentTypeBadgeClass = (type) => {
    if (type === 'pelunasan') {
        return 'bg-primary text-on-primary border-primary';
    }
    if (type === 'dp') {
        return 'bg-surface-container text-on-surface border-deep-black';
    }
    return 'bg-surface text-secondary border-outline';
};
</script>

<template>
    <Head title="Manajemen Pembayaran" />

    <!-- ===================================================================== -->
    <!-- ADMIN MOBILE PWA LAYOUT                                               -->
    <!-- ===================================================================== -->
    <AdminMobileLayout v-if="isMobileLayout">
        <section class="flex flex-col gap-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <span class="font-mono text-label-sm text-muted uppercase tracking-widest">
                        Keuangan &amp; Tagihan
                    </span>
                    <h1 class="font-headline text-headline-lg-mobile text-on-surface mt-0.5">
                        Pembayaran
                    </h1>
                </div>
                <button
                    v-if="canRecordPayment && outstandingOrders.length > 0"
                    type="button"
                    class="inline-flex items-center gap-1.5 px-3 py-2 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary"
                    @click="openQuickRecordForOrder()"
                >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add_card</span>
                    <span>Catat Bayar</span>
                </button>
            </div>

            <!-- 2x2 Summary Cards -->
            <div class="grid grid-cols-2 gap-2.5">
                <article class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm p-3 flex flex-col gap-1">
                    <span class="font-mono text-label-sm text-light-gray uppercase">Total Masuk</span>
                    <p class="font-headline text-title-md text-pure-white tabular-nums">
                        {{ summary.formatted_total_collected }}
                    </p>
                    <span class="font-body text-body-sm text-light-gray">
                        {{ summary.total_transactions }} transaksi
                    </span>
                </article>

                <article class="bg-surface border border-deep-black rounded-sm p-3 flex flex-col gap-1">
                    <span class="font-mono text-label-sm text-muted uppercase">Sisa Tagihan</span>
                    <p class="font-headline text-title-md text-on-surface tabular-nums">
                        {{ summary.formatted_total_outstanding }}
                    </p>
                    <span class="font-body text-body-sm text-secondary">
                        {{ summary.outstanding_count }} pesanan belum lunas
                    </span>
                </article>

                <article class="bg-surface border border-border rounded-sm p-3 flex flex-col gap-1">
                    <span class="font-mono text-label-sm text-muted uppercase">Bulan {{ summary.month_label }}</span>
                    <p class="font-headline text-title-md text-on-surface tabular-nums">
                        {{ summary.formatted_collected_this_month }}
                    </p>
                </article>

                <article class="bg-surface border border-border rounded-sm p-3 flex flex-col gap-1">
                    <span class="font-mono text-label-sm text-muted uppercase">Pesanan Lunas</span>
                    <p class="font-headline text-title-md text-on-surface tabular-nums">
                        {{ summary.paid_orders_count }}
                    </p>
                </article>
            </div>
        </section>

        <!-- Quick Record Form (Mobile PWA) -->
        <section
            v-if="showRecordForm && canRecordPayment"
            class="bg-surface border-2 border-primary rounded-sm p-4 flex flex-col gap-3"
        >
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-border">
                <h2 class="font-title text-title-md text-on-surface">Catat Pembayaran Manual</h2>
                <button
                    type="button"
                    aria-label="Tutup form"
                    class="w-7 h-7 inline-flex items-center justify-center border border-border rounded-xs text-muted hover:text-on-surface"
                    @click="showRecordForm = false"
                >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span>
                </button>
            </div>

            <form v-if="outstandingOrders.length > 0" class="flex flex-col gap-3" @submit.prevent="submitQuickPayment">
                <div class="flex flex-col gap-1">
                    <label for="mobile-pay-order" class="font-label text-label-sm text-on-surface uppercase">
                        Pilih Pesanan Belum Lunas
                    </label>
                    <select
                        id="mobile-pay-order"
                        v-model="selectedOrderId"
                        class="w-full bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                    >
                        <option v-for="ord in outstandingOrders" :key="ord.id" :value="ord.id">
                            {{ ord.order_number }} — {{ ord.customer_name }} (Sisa {{ ord.formatted_remaining }})
                        </option>
                    </select>
                </div>

                <div v-if="selectedOrder" class="p-2.5 bg-surface-container border border-border rounded-sm flex items-center justify-between text-body-sm">
                    <span class="text-secondary">Sisa Tagihan Maksimal:</span>
                    <span class="font-mono font-semibold text-on-surface tabular-nums">
                        {{ selectedOrder.formatted_remaining }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="flex flex-col gap-1">
                        <label for="mobile-pay-date" class="font-label text-label-sm text-on-surface uppercase">
                            Tanggal
                        </label>
                        <input
                            id="mobile-pay-date"
                            v-model="paymentForm.payment_date"
                            type="date"
                            required
                            class="w-full bg-surface-container border border-border rounded-sm px-2.5 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="mobile-pay-type" class="font-label text-label-sm text-on-surface uppercase">
                            Jenis
                        </label>
                        <select
                            id="mobile-pay-type"
                            v-model="paymentForm.payment_type"
                            class="w-full bg-surface-container border border-border rounded-sm px-2.5 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                            <option v-for="opt in paymentTypeOptions" :key="opt.value" :value="opt.value">
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-col gap-1">
                    <div class="flex items-center justify-between">
                        <label for="mobile-pay-amount" class="font-label text-label-sm text-on-surface uppercase">
                            Nominal (Rp)
                        </label>
                        <button
                            v-if="selectedOrder"
                            type="button"
                            class="font-label text-label-sm text-on-surface underline"
                            @click="fillRemainingAmount"
                        >
                            Isi Sisa ({{ selectedOrder.formatted_remaining }})
                        </button>
                    </div>
                    <input
                        id="mobile-pay-amount"
                        v-model.number="paymentForm.amount"
                        type="number"
                        min="1"
                        :max="selectedOrder?.remaining_amount || undefined"
                        required
                        class="w-full bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface tabular-nums focus:bg-surface focus:border-primary focus:outline-none"
                    >
                    <p v-if="paymentForm.errors.amount" class="font-body text-body-sm text-on-surface font-semibold">
                        {{ paymentForm.errors.amount }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="flex flex-col gap-1">
                        <label for="mobile-pay-method" class="font-label text-label-sm text-on-surface uppercase">
                            Metode
                        </label>
                        <select
                            id="mobile-pay-method"
                            v-model="paymentForm.payment_method"
                            class="w-full bg-surface-container border border-border rounded-sm px-2.5 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                            <option v-for="opt in paymentMethodOptions" :key="opt.value" :value="opt.value">
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="mobile-pay-ref" class="font-label text-label-sm text-on-surface uppercase">
                            Ref / Bukti
                        </label>
                        <input
                            id="mobile-pay-ref"
                            v-model="paymentForm.reference_note"
                            type="text"
                            placeholder="Opsional"
                            class="w-full bg-surface-container border border-border rounded-sm px-2.5 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="paymentForm.processing"
                    class="w-full bg-primary text-on-primary rounded-sm py-2.5 px-4 font-label text-label-md hover:bg-secondary disabled:opacity-50"
                >
                    {{ paymentForm.processing ? 'Menyimpan...' : `Simpan Pembayaran (${formatCurrency(paymentForm.amount)})` }}
                </button>
            </form>
        </section>

        <!-- Mode Switch Tabs (Mobile PWA) -->
        <div class="grid grid-cols-2 gap-2">
            <button
                type="button"
                :class="[
                    'py-2 px-3 rounded-sm font-label text-label-sm border text-center transition-colors',
                    activeTab === 'transactions'
                        ? 'bg-primary text-on-primary border-primary'
                        : 'bg-surface text-secondary border-border',
                ]"
                @click="activeTab = 'transactions'"
            >
                Riwayat Transaksi ({{ payments.total ?? 0 }})
            </button>
            <button
                type="button"
                :class="[
                    'py-2 px-3 rounded-sm font-label text-label-sm border text-center transition-colors',
                    activeTab === 'outstanding'
                        ? 'bg-primary text-on-primary border-primary'
                        : 'bg-surface text-secondary border-border',
                ]"
                @click="activeTab = 'outstanding'"
            >
                Tagihan Belum Lunas ({{ summary.outstanding_count }})
            </button>
        </div>

        <!-- TAB 1: RIWAYAT TRANSAKSI (Mobile PWA) -->
        <section v-if="activeTab === 'transactions'" class="flex flex-col gap-3">
            <form class="flex gap-2" @submit.prevent="applyFilters">
                <input
                    v-model="filterForm.search"
                    type="search"
                    placeholder="Cari PAY-..., ORD-..., atau klien..."
                    class="flex-1 bg-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:border-primary focus:outline-none"
                >
                <button
                    type="submit"
                    class="px-3 py-2 bg-primary text-on-primary rounded-sm font-label text-label-sm"
                >
                    Cari
                </button>
            </form>

            <div v-if="payments.data.length === 0" class="bg-surface border border-border rounded-sm p-6 text-center">
                <p class="font-body text-body-sm text-muted">Belum ada transaksi pembayaran yang sesuai filter.</p>
            </div>

            <article
                v-for="item in payments.data"
                :key="item.id"
                class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-2.5"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="font-mono text-mono-sm text-on-surface font-semibold">
                            {{ item.payment_number }}
                        </span>
                        <span class="font-mono text-label-sm text-muted block">
                            {{ item.formatted_date }} • {{ item.payment_method_label }}
                        </span>
                    </div>
                    <span
                        :class="[
                            'px-2 py-0.5 border rounded-xs font-label text-label-sm',
                            paymentTypeBadgeClass(item.payment_type),
                        ]"
                    >
                        {{ item.payment_type_label }}
                    </span>
                </div>

                <div class="flex items-baseline justify-between gap-2 pt-1 border-t border-border">
                    <div class="min-w-0">
                        <p class="font-title text-title-md text-on-surface truncate">
                            {{ item.order?.customer_name ?? 'Pelanggan' }}
                        </p>
                        <Link
                            v-if="item.order"
                            :href="`/admin/orders/${item.order.id}`"
                            class="font-mono text-label-sm text-secondary underline"
                        >
                            {{ item.order.order_number }} • {{ item.order.service_name }}
                        </Link>
                    </div>
                    <span class="font-headline text-title-md text-on-surface tabular-nums shrink-0">
                        {{ item.formatted_amount }}
                    </span>
                </div>

                <p v-if="item.reference_note" class="font-mono text-label-sm text-muted">
                    Ref: {{ item.reference_note }}
                </p>
            </article>
        </section>

        <!-- TAB 2: TAGIHAN BELUM LUNAS (Mobile PWA) -->
        <section v-else class="flex flex-col gap-3">
            <div v-if="outstandingOrders.length === 0" class="bg-surface border border-border rounded-sm p-6 text-center">
                <p class="font-body text-body-sm text-muted">Semua pesanan aktif sudah lunas.</p>
            </div>

            <article
                v-for="ord in outstandingOrders"
                :key="ord.id"
                class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <Link
                            :href="`/admin/orders/${ord.id}`"
                            class="font-mono text-mono-sm text-on-surface underline"
                        >
                            {{ ord.order_number }}
                        </Link>
                        <h3 class="font-title text-title-md text-on-surface mt-0.5">
                            {{ ord.customer_name }}
                        </h3>
                        <p class="font-body text-body-sm text-secondary">{{ ord.service_name }}</p>
                    </div>
                    <span class="px-2 py-0.5 border border-outline bg-surface-container rounded-xs font-label text-label-sm text-on-surface shrink-0">
                        {{ ord.payment_status_label }}
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-2 text-center bg-surface-container p-2.5 rounded-sm border border-border">
                    <div>
                        <span class="font-mono text-label-sm text-muted block">Total</span>
                        <span class="font-mono text-label-sm text-on-surface tabular-nums">{{ ord.formatted_total }}</span>
                    </div>
                    <div>
                        <span class="font-mono text-label-sm text-muted block">Terbayar</span>
                        <span class="font-mono text-label-sm text-on-surface tabular-nums">{{ ord.formatted_paid }}</span>
                    </div>
                    <div>
                        <span class="font-mono text-label-sm text-muted block">Sisa</span>
                        <span class="font-mono text-label-sm text-on-surface font-semibold tabular-nums">{{ ord.formatted_remaining }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        v-if="canRecordPayment"
                        type="button"
                        class="flex-1 py-2 px-3 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary"
                        @click="openQuickRecordForOrder(ord.id)"
                    >
                        Catat Pembayaran
                    </button>
                    <Link
                        :href="`/admin/orders/${ord.id}`"
                        class="py-2 px-3 border border-border bg-surface text-on-surface rounded-sm font-label text-label-sm"
                    >
                        Detail
                    </Link>
                </div>
            </article>
        </section>
    </AdminMobileLayout>

    <!-- ===================================================================== -->
    <!-- ADMIN DESKTOP LAYOUT                                                  -->
    <!-- ===================================================================== -->
    <AdminDesktopLayout v-else>
        <!-- Header & Primary Action -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-gutter-md">
            <div>
                <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                    Keuangan &amp; Pencatatan Kas
                </span>
                <h1 class="font-headline text-headline-lg text-on-surface mt-1">
                    Manajemen Pembayaran
                </h1>
                <p class="font-body text-body-md text-secondary mt-1">
                    Pantau seluruh transaksi pembayaran manual masuk, verifikasi piutang pesanan, dan cegah kelebihan bayar.
                </p>
            </div>

            <div class="flex items-center gap-gutter-sm">
                <Link
                    href="/admin/orders"
                    class="inline-flex items-center gap-1.5 bg-surface text-on-surface border border-border rounded-sm px-4 py-2.5 font-label text-label-md hover:border-deep-black transition-colors duration-state-change"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">assignment</span>
                    <span>Daftar Pesanan</span>
                </Link>
                <button
                    v-if="canRecordPayment && outstandingOrders.length > 0"
                    type="button"
                    class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2.5 font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                    @click="openQuickRecordForOrder()"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_card</span>
                    <span>Catat Pembayaran Baru</span>
                </button>
            </div>
        </div>

        <!-- 4 KPI FINANCIAL CARDS -->
        <section aria-label="Ringkasan Pembayaran" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter-md">
            <article class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm p-gutter-lg flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-light-gray">Total Pemasukan Tercatat</span>
                    <span class="material-symbols-outlined text-[20px] text-pure-white" aria-hidden="true">payments</span>
                </div>
                <p class="font-headline text-headline-md text-pure-white tabular-nums">
                    {{ summary.formatted_total_collected }}
                </p>
                <span class="font-body text-body-sm text-light-gray">
                    Dari {{ summary.total_transactions }} transaksi terverifikasi
                </span>
            </article>

            <article class="bg-surface border border-deep-black rounded-sm p-gutter-lg flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-on-surface">Sisa Tagihan (Outstanding)</span>
                    <span class="material-symbols-outlined text-[20px] text-on-surface" aria-hidden="true">account_balance_wallet</span>
                </div>
                <p class="font-headline text-headline-md text-on-surface tabular-nums">
                    {{ summary.formatted_total_outstanding }}
                </p>
                <span class="font-body text-body-sm text-secondary">
                    {{ summary.outstanding_count }} pesanan menunggu pelunasan
                </span>
            </article>

            <article class="bg-surface border border-border rounded-sm p-gutter-lg flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-muted">Pemasukan {{ summary.month_label }}</span>
                    <span class="material-symbols-outlined text-[20px] text-on-surface" aria-hidden="true">trending_up</span>
                </div>
                <p class="font-headline text-headline-md text-on-surface tabular-nums">
                    {{ summary.formatted_collected_this_month }}
                </p>
                <span class="font-body text-body-sm text-secondary">
                    Akumulasi kas bulan berjalan
                </span>
            </article>

            <article class="bg-surface border border-border rounded-sm p-gutter-lg flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-muted">Pesanan Lunas</span>
                    <span class="material-symbols-outlined text-[20px] text-on-surface" aria-hidden="true">task_alt</span>
                </div>
                <p class="font-headline text-headline-md text-on-surface tabular-nums">
                    {{ summary.paid_orders_count }}
                </p>
                <span class="font-body text-body-sm text-secondary">
                    Pesanan non-batal terbayar 100%
                </span>
            </article>
        </section>

        <!-- EXPANDABLE QUICK PAYMENT RECORDER PANEL -->
        <section
            v-if="showRecordForm && canRecordPayment"
            class="bg-surface border-2 border-primary rounded-sm p-gutter-lg flex flex-col gap-gutter-md"
        >
            <div class="flex items-center justify-between gap-4 pb-3 border-b border-border">
                <div>
                    <span class="font-mono text-label-sm text-muted uppercase tracking-widest">
                        Input Transaksi Manual • Anti-Overpayment
                    </span>
                    <h2 class="font-title text-title-lg text-on-surface">
                        Catat Pembayaran Pesanan
                    </h2>
                </div>
                <button
                    type="button"
                    aria-label="Tutup form pencatatan"
                    class="w-8 h-8 inline-flex items-center justify-center border border-border rounded-xs text-muted hover:text-on-surface hover:border-deep-black"
                    @click="showRecordForm = false"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
                </button>
            </div>

            <form
                v-if="outstandingOrders.length > 0"
                class="grid grid-cols-1 md:grid-cols-12 gap-gutter-md items-end"
                @submit.prevent="submitQuickPayment"
            >
                <div class="md:col-span-5 flex flex-col gap-1.5">
                    <label for="desktop-pay-order" class="font-label text-label-sm text-on-surface uppercase">
                        Pesanan Belum Lunas
                    </label>
                    <select
                        id="desktop-pay-order"
                        v-model="selectedOrderId"
                        class="w-full bg-surface-container border border-border rounded-sm px-3 py-2.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                    >
                        <option v-for="ord in outstandingOrders" :key="ord.id" :value="ord.id">
                            {{ ord.order_number }} — {{ ord.customer_name }} (Sisa {{ ord.formatted_remaining }})
                        </option>
                    </select>
                </div>

                <div class="md:col-span-2 flex flex-col gap-1.5">
                    <label for="desktop-pay-date" class="font-label text-label-sm text-on-surface uppercase">
                        Tanggal Bayar
                    </label>
                    <input
                        id="desktop-pay-date"
                        v-model="paymentForm.payment_date"
                        type="date"
                        required
                        class="w-full bg-surface-container border border-border rounded-sm px-3 py-2.5 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                    >
                </div>

                <div class="md:col-span-3 flex flex-col gap-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <label for="desktop-pay-amount" class="font-label text-label-sm text-on-surface uppercase">
                            Nominal (Rp)
                        </label>
                        <button
                            v-if="selectedOrder"
                            type="button"
                            class="font-label text-label-sm text-on-surface underline"
                            @click="fillRemainingAmount"
                        >
                            Isi Sisa ({{ selectedOrder.formatted_remaining }})
                        </button>
                    </div>
                    <input
                        id="desktop-pay-amount"
                        v-model.number="paymentForm.amount"
                        type="number"
                        min="1"
                        :max="selectedOrder?.remaining_amount || undefined"
                        required
                        class="w-full bg-surface-container border border-border rounded-sm px-3 py-2.5 font-mono text-mono-sm text-on-surface tabular-nums focus:bg-surface focus:border-primary focus:outline-none"
                    >
                </div>

                <div class="md:col-span-2 flex flex-col gap-1.5">
                    <label for="desktop-pay-type" class="font-label text-label-sm text-on-surface uppercase">
                        Jenis Pembayaran
                    </label>
                    <select
                        id="desktop-pay-type"
                        v-model="paymentForm.payment_type"
                        class="w-full bg-surface-container border border-border rounded-sm px-3 py-2.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                    >
                        <option v-for="opt in paymentTypeOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <div class="md:col-span-3 flex flex-col gap-1.5">
                    <label for="desktop-pay-method" class="font-label text-label-sm text-on-surface uppercase">
                        Metode Pembayaran
                    </label>
                    <select
                        id="desktop-pay-method"
                        v-model="paymentForm.payment_method"
                        class="w-full bg-surface-container border border-border rounded-sm px-3 py-2.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                    >
                        <option v-for="opt in paymentMethodOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <div class="md:col-span-3 flex flex-col gap-1.5">
                    <label for="desktop-pay-ref" class="font-label text-label-sm text-on-surface uppercase">
                        No. Referensi / Bukti Transfer
                    </label>
                    <input
                        id="desktop-pay-ref"
                        v-model="paymentForm.reference_note"
                        type="text"
                        placeholder="Opsional (mis. TRF-BCA-1029)"
                        class="w-full bg-surface-container border border-border rounded-sm px-3 py-2.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                    >
                </div>

                <div class="md:col-span-3 flex flex-col gap-1.5">
                    <label for="desktop-pay-notes" class="font-label text-label-sm text-on-surface uppercase">
                        Catatan Internal
                    </label>
                    <input
                        id="desktop-pay-notes"
                        v-model="paymentForm.notes"
                        type="text"
                        placeholder="Catatan tambahan (opsional)"
                        class="w-full bg-surface-container border border-border rounded-sm px-3 py-2.5 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                    >
                </div>

                <div class="md:col-span-3">
                    <button
                        type="submit"
                        :disabled="paymentForm.processing"
                        class="w-full bg-primary text-on-primary rounded-sm py-2.5 px-4 font-label text-label-md hover:bg-secondary disabled:opacity-50 transition-colors duration-state-change"
                    >
                        {{ paymentForm.processing ? 'Menyimpan...' : 'Simpan Pembayaran' }}
                    </button>
                </div>

                <div v-if="paymentForm.errors.amount || paymentForm.errors.payment_date" class="md:col-span-12">
                    <p class="font-body text-body-sm text-on-surface font-semibold">
                        {{ paymentForm.errors.amount || paymentForm.errors.payment_date }}
                    </p>
                </div>
            </form>
        </section>

        <!-- TABS SWITCHER -->
        <div class="flex items-center gap-2 border-b border-border pb-3">
            <button
                type="button"
                :class="[
                    'px-4 py-2 rounded-sm font-label text-label-md border transition-colors duration-state-change',
                    activeTab === 'transactions'
                        ? 'bg-primary text-on-primary border-primary'
                        : 'bg-surface text-secondary border-border hover:border-deep-black',
                ]"
                @click="activeTab = 'transactions'"
            >
                Riwayat Transaksi Pembayaran ({{ payments.total ?? 0 }})
            </button>
            <button
                type="button"
                :class="[
                    'px-4 py-2 rounded-sm font-label text-label-md border transition-colors duration-state-change',
                    activeTab === 'outstanding'
                        ? 'bg-primary text-on-primary border-primary'
                        : 'bg-surface text-secondary border-border hover:border-deep-black',
                ]"
                @click="activeTab = 'outstanding'"
            >
                Tagihan Pesanan Belum Lunas ({{ summary.outstanding_count }})
            </button>
        </div>

        <!-- TAB 1: RIWAYAT TRANSAKSI PEMBAYARAN -->
        <section v-if="activeTab === 'transactions'" class="bg-surface border border-border rounded-sm overflow-hidden">
            <!-- Filter Bar -->
            <form
                class="p-gutter-md bg-surface-container border-b border-border grid grid-cols-1 md:grid-cols-12 gap-gutter-sm items-end"
                @submit.prevent="applyFilters"
            >
                <div class="md:col-span-4">
                    <label for="filter-pay-search" class="font-label text-label-sm text-secondary uppercase block mb-1">
                        Pencarian
                    </label>
                    <input
                        id="filter-pay-search"
                        v-model="filterForm.search"
                        type="search"
                        placeholder="No. bayar (PAY-...), pesanan (ORD-...), pelanggan..."
                        class="w-full bg-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:border-primary focus:outline-none"
                    >
                </div>

                <div class="md:col-span-2">
                    <label for="filter-pay-type" class="font-label text-label-sm text-secondary uppercase block mb-1">
                        Jenis
                    </label>
                    <select
                        id="filter-pay-type"
                        v-model="filterForm.payment_type"
                        class="w-full bg-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:border-primary focus:outline-none"
                    >
                        <option value="semua">Semua Jenis</option>
                        <option v-for="opt in paymentTypeOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="filter-pay-method" class="font-label text-label-sm text-secondary uppercase block mb-1">
                        Metode
                    </label>
                    <select
                        id="filter-pay-method"
                        v-model="filterForm.payment_method"
                        class="w-full bg-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:border-primary focus:outline-none"
                    >
                        <option value="semua">Semua Metode</option>
                        <option v-for="opt in paymentMethodOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="filter-pay-from" class="font-label text-label-sm text-secondary uppercase block mb-1">
                        Dari Tanggal
                    </label>
                    <input
                        id="filter-pay-from"
                        v-model="filterForm.date_from"
                        type="date"
                        class="w-full bg-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:border-primary focus:outline-none"
                    >
                </div>

                <div class="md:col-span-2 flex items-center gap-2">
                    <button
                        type="submit"
                        class="flex-1 bg-primary text-on-primary rounded-sm py-2 px-3 font-label text-label-md hover:bg-secondary"
                    >
                        Terapkan
                    </button>
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="bg-surface text-on-surface border border-border rounded-sm py-2 px-3 font-label text-label-md hover:border-deep-black"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </div>
            </form>

            <!-- Transactions Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-surface-container border-b border-border">
                        <tr>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase">
                                No. Pembayaran
                            </th>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase">
                                Tanggal
                            </th>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase">
                                Pesanan &amp; Pelanggan
                            </th>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase">
                                Jenis
                            </th>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase">
                                Metode &amp; Referensi
                            </th>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase text-right">
                                Nominal
                            </th>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase">
                                Dicatat Oleh
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-if="payments.data.length === 0">
                            <td colspan="7" class="px-gutter-lg py-10 text-center font-body text-body-md text-muted">
                                Belum ada riwayat transaksi pembayaran yang tercatat.
                            </td>
                        </tr>
                        <tr
                            v-for="item in payments.data"
                            :key="item.id"
                            class="hover:bg-surface-container transition-colors duration-state-change"
                        >
                            <td class="px-gutter-md py-3.5 font-mono text-mono-sm text-on-surface font-semibold tabular-nums">
                                {{ item.payment_number }}
                            </td>
                            <td class="px-gutter-md py-3.5 font-mono text-mono-sm text-secondary tabular-nums">
                                {{ item.formatted_date }}
                            </td>
                            <td class="px-gutter-md py-3.5">
                                <Link
                                    v-if="item.order"
                                    :href="`/admin/orders/${item.order.id}`"
                                    class="font-mono text-mono-sm text-on-surface underline"
                                >
                                    {{ item.order.order_number }}
                                </Link>
                                <p class="font-body text-body-md text-on-surface font-medium">
                                    {{ item.order?.customer_name ?? 'Pelanggan' }}
                                </p>
                                <p class="font-body text-body-sm text-muted">
                                    {{ item.order?.service_name }}
                                </p>
                            </td>
                            <td class="px-gutter-md py-3.5">
                                <span
                                    :class="[
                                        'inline-flex items-center px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                                        paymentTypeBadgeClass(item.payment_type),
                                    ]"
                                >
                                    {{ item.payment_type_label }}
                                </span>
                            </td>
                            <td class="px-gutter-md py-3.5">
                                <p class="font-body text-body-sm text-on-surface font-medium">
                                    {{ item.payment_method_label }}
                                </p>
                                <p v-if="item.reference_note" class="font-mono text-label-sm text-muted">
                                    Ref: {{ item.reference_note }}
                                </p>
                            </td>
                            <td class="px-gutter-md py-3.5 text-right font-mono text-mono-sm text-on-surface font-semibold tabular-nums">
                                {{ item.formatted_amount }}
                            </td>
                            <td class="px-gutter-md py-3.5 font-body text-body-sm text-secondary">
                                {{ item.recorder_name }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <footer
                v-if="payments.links && payments.links.length > 3"
                class="px-gutter-lg py-3 border-t border-border bg-surface-container flex items-center justify-between gap-4"
            >
                <span class="font-mono text-label-sm text-muted">
                    Menampilkan {{ payments.from ?? 0 }}–{{ payments.to ?? 0 }} dari {{ payments.total ?? 0 }} transaksi
                </span>
                <div class="flex flex-wrap items-center gap-1">
                    <template v-for="(link, idx) in payments.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            :class="[
                                'px-2.5 py-1 rounded-xs border font-mono text-label-sm',
                                link.active
                                    ? 'bg-primary text-on-primary border-primary'
                                    : 'bg-surface text-on-surface border-border hover:border-deep-black',
                            ]"
                            v-html="link.label"
                        />
                        <span
                            v-else
                            class="px-2.5 py-1 rounded-xs border border-border bg-surface-container text-muted font-mono text-label-sm opacity-60"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </footer>
        </section>

        <!-- TAB 2: TAGIHAN PESANAN BELUM LUNAS -->
        <section v-else class="bg-surface border border-border rounded-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-surface-container border-b border-border">
                        <tr>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase">
                                No. Pesanan
                            </th>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase">
                                Pelanggan &amp; Layanan
                            </th>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase">
                                Status Bayar
                            </th>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase text-right">
                                Total Tagihan
                            </th>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase text-right">
                                Sudah Dibayar
                            </th>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase text-right">
                                Sisa Tagihan
                            </th>
                            <th scope="col" class="px-gutter-md py-3 font-label text-label-sm text-secondary uppercase text-right">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-if="outstandingOrders.length === 0">
                            <td colspan="7" class="px-gutter-lg py-10 text-center font-body text-body-md text-muted">
                                Tidak ada pesanan aktif yang memiliki sisa tagihan.
                            </td>
                        </tr>
                        <tr
                            v-for="ord in outstandingOrders"
                            :key="ord.id"
                            class="hover:bg-surface-container transition-colors duration-state-change"
                        >
                            <td class="px-gutter-md py-3.5 font-mono text-mono-sm text-on-surface tabular-nums">
                                <Link :href="`/admin/orders/${ord.id}`" class="underline">
                                    {{ ord.order_number }}
                                </Link>
                            </td>
                            <td class="px-gutter-md py-3.5">
                                <p class="font-body text-body-md text-on-surface font-medium">
                                    {{ ord.customer_name }}
                                    <span v-if="ord.organization_name" class="text-muted">({{ ord.organization_name }})</span>
                                </p>
                                <p class="font-body text-body-sm text-secondary">{{ ord.service_name }}</p>
                            </td>
                            <td class="px-gutter-md py-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-xs border border-outline bg-surface-container font-label text-label-sm text-on-surface">
                                    {{ ord.payment_status_label }} ({{ ord.progress_percent }}%)
                                </span>
                            </td>
                            <td class="px-gutter-md py-3.5 text-right font-mono text-mono-sm text-on-surface tabular-nums">
                                {{ ord.formatted_total }}
                            </td>
                            <td class="px-gutter-md py-3.5 text-right font-mono text-mono-sm text-secondary tabular-nums">
                                {{ ord.formatted_paid }}
                            </td>
                            <td class="px-gutter-md py-3.5 text-right font-mono text-mono-sm text-on-surface font-semibold tabular-nums">
                                {{ ord.formatted_remaining }}
                            </td>
                            <td class="px-gutter-md py-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button
                                        v-if="canRecordPayment"
                                        type="button"
                                        class="px-3 py-1.5 bg-primary text-on-primary rounded-xs font-label text-label-sm hover:bg-secondary"
                                        @click="openQuickRecordForOrder(ord.id)"
                                    >
                                        Catat Bayar
                                    </button>
                                    <Link
                                        :href="`/admin/orders/${ord.id}`"
                                        class="px-3 py-1.5 border border-border bg-surface text-on-surface rounded-xs font-label text-label-sm hover:border-deep-black"
                                    >
                                        Detail
                                    </Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AdminDesktopLayout>
</template>