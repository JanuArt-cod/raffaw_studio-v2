<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../../composables/useViewportLayout';
import AdminDesktopLayout from '../../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    orders: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({
            all: 0,
            dikonfirmasi: 0,
            diproses: 0,
            menunggu_pelanggan: 0,
            selesai: 0,
            dibatalkan: 0,
            renewal_due: 0,
        }),
    },
    statusOptions: {
        type: Array,
        default: () => [
            { value: 'dikonfirmasi', label: 'Dikonfirmasi' },
            { value: 'diproses', label: 'Diproses' },
            { value: 'menunggu_pelanggan', label: 'Menunggu Pelanggan' },
            { value: 'selesai', label: 'Selesai' },
            { value: 'dibatalkan', label: 'Dibatalkan' },
        ],
    },
    paymentStatusOptions: {
        type: Array,
        default: () => [
            { value: 'belum_dibayar', label: 'Belum Dibayar' },
            { value: 'dibayar_sebagian', label: 'Dibayar Sebagian' },
            { value: 'lunas', label: 'Lunas' },
        ],
    },
    filters: {
        type: Object,
        default: () => ({
            status: '',
            payment_status: '',
            renewal: '',
            search: '',
        }),
    },
});

const page = usePage();
const { isMobileLayout } = useViewportLayout(1024);

const flashSuccess = computed(() => page.props.flash?.success || page.props.flash?.status || '');
const flashError = computed(() => page.props.flash?.error || '');

const searchInput = ref(props.filters.search || '');

const statusTabs = computed(() => {
    const normalizedOptions = Array.isArray(props.statusOptions)
        ? props.statusOptions
        : Object.entries(props.statusOptions || {}).map(([value, label]) => ({ value, label }));

    return [
        { key: '', label: 'Semua', count: Number(props.summary?.all || 0) },
        ...normalizedOptions.map((option) => ({
            key: option.value,
            label: option.label,
            count: Number(props.summary?.[option.value] || 0),
        })),
    ];
});

const normalizedPaymentOptions = computed(() =>
    Array.isArray(props.paymentStatusOptions)
        ? props.paymentStatusOptions
        : Object.entries(props.paymentStatusOptions || {}).map(([value, label]) => ({ value, label }))
);

const activeOrdersCount = computed(
    () =>
        Number(props.summary?.dikonfirmasi || 0) +
        Number(props.summary?.diproses || 0) +
        Number(props.summary?.menunggu_pelanggan || 0)
);

const renewalDueCount = computed(() =>
    Number(props.summary?.renewal_due ?? props.summary?.due_renewal ?? 0)
);

const applyFilters = (overrides = {}) => {
    const query = {
        status: overrides.status !== undefined ? overrides.status : props.filters.status || '',
        payment_status:
            overrides.payment_status !== undefined
                ? overrides.payment_status
                : props.filters.payment_status || '',
        renewal: overrides.renewal !== undefined ? overrides.renewal : props.filters.renewal || '',
        search: overrides.search !== undefined ? overrides.search : searchInput.value.trim(),
    };

    const cleanQuery = Object.fromEntries(
        Object.entries(query).filter(([, value]) => value !== '' && value !== null)
    );

    router.get('/admin/orders', cleanQuery, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const selectStatusTab = (statusKey) => {
    applyFilters({ status: statusKey });
};

const toggleRenewalFilter = () => {
    const nextRenewal = props.filters.renewal ? '' : '1';
    applyFilters({ renewal: nextRenewal });
};

const orderStatusBadgeClass = (status) => {
    switch (status) {
        case 'dikonfirmasi':
            return 'border-deep-black bg-surface text-on-surface';
        case 'diproses':
            return 'border-outline bg-surface-container text-on-surface';
        case 'menunggu_pelanggan':
            return 'border-dashed border-outline bg-surface text-secondary';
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

const stageProgressPercent = (item) => {
    const total = Number(item.total_stages_count ?? item.stages_count ?? 0);
    const done = Number(item.completed_stages_count ?? 0);
    if (total <= 0) {
        return 0;
    }

    return Math.min(100, Math.round((done / total) * 100));
};

const formatRupiah = (amount) => {
    const numeric = Number(amount || 0);
    return `Rp ${numeric.toLocaleString('id-ID')}`;
};
</script>

<template>
    <Head title="Manajemen Pesanan" />

    <!-- ADMIN MOBILE PWA LAYOUT -->
    <AdminMobileLayout v-if="isMobileLayout">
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

        <!-- Header & Primary Action -->
        <section class="flex flex-col gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="font-headline text-headline-lg-mobile text-on-surface">Pesanan Aktif</h1>
                    <p class="font-body text-body-sm text-secondary mt-0.5">
                        {{ summary.all }} total pesanan terdaftar
                    </p>
                </div>

                <Link
                    href="/admin/orders/create"
                    class="inline-flex items-center gap-1 bg-primary text-on-primary rounded-sm px-3 py-2 font-label text-label-sm shrink-0"
                >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
                    <span>Pesanan Baru</span>
                </Link>
            </div>

            <!-- Compact 3-Column Metrics -->
            <div class="grid grid-cols-3 gap-2">
                <div class="bg-surface border border-border rounded-sm p-2.5">
                    <span class="font-label text-label-sm text-muted block">Berjalan</span>
                    <span class="font-headline text-title-lg text-on-surface tabular-nums">
                        {{ activeOrdersCount }}
                    </span>
                </div>
                <div class="bg-surface border border-border rounded-sm p-2.5">
                    <span class="font-label text-label-sm text-muted block">Perpanjangan</span>
                    <span class="font-headline text-title-lg text-on-surface tabular-nums">
                        {{ renewalDueCount }}
                    </span>
                </div>
                <div class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm p-2.5">
                    <span class="font-label text-label-sm text-light-gray block">Selesai</span>
                    <span class="font-headline text-title-lg text-pure-white tabular-nums">
                        {{ summary.selesai || 0 }}
                    </span>
                </div>
            </div>

            <!-- Search Input -->
            <form class="relative" @submit.prevent="applyFilters()">
                <span
                    class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                    aria-hidden="true"
                >
                    search
                </span>
                <input
                    v-model="searchInput"
                    type="search"
                    placeholder="Cari nomor pesanan, klien, atau layanan..."
                    aria-label="Cari pesanan"
                    class="w-full bg-surface text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                >
            </form>

            <!-- Payment Filter & Renewal Toggle -->
            <div class="grid grid-cols-2 gap-2">
                <select
                    :value="filters.payment_status || ''"
                    aria-label="Filter status pembayaran"
                    class="bg-surface text-on-surface border border-border rounded-sm px-2.5 py-2 font-label text-label-sm focus:border-primary focus:outline-none"
                    @change="applyFilters({ payment_status: $event.target.value })"
                >
                    <option value="">Semua Pembayaran</option>
                    <option
                        v-for="opt in normalizedPaymentOptions"
                        :key="opt.value"
                        :value="opt.value"
                    >
                        {{ opt.label }}
                    </option>
                </select>

                <button
                    type="button"
                    :class="[
                        'px-2.5 py-2 rounded-sm border font-label text-label-sm flex items-center justify-center gap-1',
                        filters.renewal
                            ? 'bg-surface-inverse text-on-surface-inverse border-deep-black'
                            : 'bg-surface text-on-surface border-border',
                    ]"
                    @click="toggleRenewalFilter"
                >
                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">event_repeat</span>
                    <span>Jatuh Tempo ({{ renewalDueCount }})</span>
                </button>
            </div>

            <!-- Horizontal Status Filter Chips -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <button
                    v-for="tab in statusTabs"
                    :key="tab.key || 'all'"
                    type="button"
                    :class="[
                        'px-3 py-1.5 rounded-sm font-label text-label-sm whitespace-nowrap transition-colors duration-state-change',
                        (filters.status || '') === tab.key
                            ? 'bg-primary text-on-primary'
                            : 'border border-border bg-surface text-secondary hover:text-on-surface',
                    ]"
                    @click="selectStatusTab(tab.key)"
                >
                    {{ tab.label }} ({{ tab.count }})
                </button>
            </div>
        </section>

        <!-- Empty State -->
        <section
            v-if="orders.length === 0"
            class="bg-surface border border-border rounded-sm p-6 text-center flex flex-col items-center gap-3"
        >
            <span class="material-symbols-outlined text-[28px] text-muted" aria-hidden="true">assignment</span>
            <div>
                <h2 class="font-title text-title-md text-on-surface">Belum ada pesanan ditemukan</h2>
                <p class="font-body text-body-sm text-secondary mt-1">
                    Buat pesanan baru dari permintaan masuk atau konversi penawaran harga yang sudah disetujui.
                </p>
            </div>
            <Link
                href="/admin/orders/create"
                class="bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-sm"
            >
                Buat Pesanan Baru
            </Link>
        </section>

        <!-- Mobile Order Cards -->
        <section v-else class="flex flex-col gap-3">
            <article
                v-for="item in orders"
                :key="item.id"
                class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
            >
                <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-border">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                {{ item.order_number }}
                            </span>
                            <span
                                v-if="item.workflow_version_label || item.workflow_version_label_snapshot"
                                class="px-1.5 py-0.5 bg-surface-container border border-border rounded-xs font-mono text-label-sm text-secondary"
                            >
                                {{ item.workflow_version_label || item.workflow_version_label_snapshot }}
                            </span>
                            <span
                                v-if="item.previous_order_id"
                                class="px-1.5 py-0.5 bg-surface-container border border-dashed border-outline rounded-xs font-mono text-label-sm text-on-surface"
                            >
                                Perpanjangan
                            </span>
                        </div>
                        <p class="font-title text-title-md text-on-surface mt-1 truncate">
                            {{ item.customer_organization || item.customer_name }}
                        </p>
                        <p class="font-body text-body-sm text-secondary truncate">
                            {{ item.service_name }}
                        </p>
                    </div>

                    <span
                        :class="[
                            'px-2 py-0.5 rounded-xs border font-label text-label-sm shrink-0',
                            orderStatusBadgeClass(item.status),
                        ]"
                    >
                        {{ item.status_label }}
                    </span>
                </div>

                <!-- Workflow Stage Progress Bar -->
                <div class="bg-surface-container border border-border rounded-sm p-2.5 flex flex-col gap-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-label text-label-sm text-on-surface truncate">
                            {{ item.current_stage_name || (item.status === 'selesai' ? 'Seluruh Tahapan Selesai' : 'Tahapan Alur Kerja') }}
                        </span>
                        <span class="font-mono text-label-sm text-secondary tabular-nums shrink-0">
                            {{ item.completed_stages_count ?? 0 }}/{{ item.total_stages_count ?? 0 }}
                        </span>
                    </div>
                    <div class="w-full h-1.5 bg-border overflow-hidden">
                        <div
                            class="h-full bg-primary transition-all duration-state-change"
                            :style="{ width: `${stageProgressPercent(item)}%` }"
                        />
                    </div>
                </div>

                <!-- Financial & Payment Status -->
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <span class="font-label text-label-sm text-muted block">Nilai Pesanan</span>
                        <span class="font-headline text-title-lg text-on-surface tabular-nums">
                            {{ item.formatted_total_amount || formatRupiah(item.total_amount) }}
                        </span>
                    </div>
                    <span
                        :class="[
                            'px-2 py-0.5 rounded-xs border font-label text-label-sm',
                            paymentStatusBadgeClass(item.payment_status),
                        ]"
                    >
                        {{ item.payment_status_label }}
                    </span>
                </div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-border">
                    <span class="font-mono text-label-sm text-muted tabular-nums">
                        <template v-if="item.next_renewal_date">
                            Perpanjangan: {{ item.next_renewal_date }}
                        </template>
                        <template v-else-if="item.inquiry_reference">
                            Ref: {{ item.inquiry_reference }}
                        </template>
                        <template v-else>
                            —
                        </template>
                    </span>

                    <Link
                        :href="`/admin/orders/${item.id}`"
                        class="px-3.5 py-1.5 bg-primary text-on-primary rounded-sm font-label text-label-sm"
                    >
                        Kelola Pesanan
                    </Link>
                </div>
            </article>
        </section>
    </AdminMobileLayout>

    <!-- ADMIN DESKTOP LAYOUT -->
    <AdminDesktopLayout v-else>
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

        <!-- Module Header -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                    Eksekusi Proyek &amp; Siklus Layanan
                </span>
                <h1 class="font-headline text-headline-lg text-on-surface mt-0.5">
                    Manajemen Pesanan (Orders)
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button
                    type="button"
                    :class="[
                        'inline-flex items-center gap-1.5 px-3.5 py-2 border rounded-sm font-label text-label-md transition-colors duration-state-change',
                        filters.renewal
                            ? 'bg-surface-inverse text-on-surface-inverse border-deep-black'
                            : 'bg-surface text-on-surface border-border hover:border-deep-black',
                    ]"
                    @click="toggleRenewalFilter"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">event_repeat</span>
                    <span>Pengingat Perpanjangan ({{ renewalDueCount }})</span>
                </button>

                <Link
                    href="/admin/orders/create"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                    <span>Buat Pesanan Baru</span>
                </Link>
            </div>
        </div>

        <!-- KPI Summary Strip -->
        <section aria-label="Ringkasan Pesanan" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <article class="bg-surface border border-border rounded-sm p-4">
                <span class="font-label text-label-sm text-muted uppercase">Total Pesanan</span>
                <p class="font-headline text-headline-md text-on-surface mt-1 tabular-nums">{{ summary.all || 0 }}</p>
            </article>
            <article class="bg-surface border border-deep-black rounded-sm p-4">
                <span class="font-label text-label-sm text-on-surface uppercase">Sedang Berjalan</span>
                <p class="font-headline text-headline-md text-on-surface mt-1 tabular-nums">{{ activeOrdersCount }}</p>
            </article>
            <article class="bg-surface border border-border rounded-sm p-4">
                <span class="font-label text-label-sm text-muted uppercase">Perlu Perpanjangan</span>
                <p class="font-headline text-headline-md text-on-surface mt-1 tabular-nums">{{ renewalDueCount }}</p>
            </article>
            <article class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm p-4">
                <span class="font-label text-label-sm text-light-gray uppercase">Pesanan Selesai</span>
                <p class="font-headline text-headline-md text-pure-white mt-1 tabular-nums">{{ summary.selesai || 0 }}</p>
            </article>
        </section>

        <!-- Filter Tabs, Payment Filter & Search -->
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 border-b border-border pb-3">
            <div role="tablist" aria-label="Filter Status Pesanan" class="flex items-center gap-5 overflow-x-auto">
                <button
                    v-for="tab in statusTabs"
                    :key="tab.key || 'all'"
                    type="button"
                    role="tab"
                    :aria-selected="(filters.status || '') === tab.key"
                    :class="[
                        'pb-2 border-b-2 font-label text-label-md whitespace-nowrap transition-colors duration-state-change',
                        (filters.status || '') === tab.key
                            ? 'border-primary text-on-surface'
                            : 'border-transparent text-muted hover:text-on-surface',
                    ]"
                    @click="selectStatusTab(tab.key)"
                >
                    {{ tab.label }} ({{ tab.count }})
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select
                    :value="filters.payment_status || ''"
                    aria-label="Filter status pembayaran"
                    class="bg-surface text-on-surface border border-border rounded-sm px-3 py-1.5 font-label text-label-md focus:border-primary focus:outline-none"
                    @change="applyFilters({ payment_status: $event.target.value })"
                >
                    <option value="">Semua Status Bayar</option>
                    <option
                        v-for="opt in normalizedPaymentOptions"
                        :key="opt.value"
                        :value="opt.value"
                    >
                        {{ opt.label }}
                    </option>
                </select>

                <form class="flex items-center gap-2" @submit.prevent="applyFilters()">
                    <div class="relative w-64">
                        <span
                            class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                            aria-hidden="true"
                        >
                            search
                        </span>
                        <input
                            v-model="searchInput"
                            type="search"
                            placeholder="Cari no. pesanan, inquiry, klien..."
                            aria-label="Cari pesanan"
                            class="w-full bg-surface text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-1.5 font-body text-body-sm focus:border-primary focus:outline-none"
                        >
                    </div>
                    <button
                        type="submit"
                        class="px-3.5 py-1.5 bg-surface text-on-surface border border-border rounded-sm font-label text-label-md hover:border-deep-black"
                    >
                        Cari
                    </button>
                </form>
            </div>
        </div>

        <!-- Empty State -->
        <section
            v-if="orders.length === 0"
            class="bg-surface border border-border rounded-sm p-12 text-center flex flex-col items-center gap-3"
        >
            <span class="material-symbols-outlined text-[36px] text-muted" aria-hidden="true">assignment</span>
            <h2 class="font-title text-title-lg text-on-surface">Tidak ada pesanan ditemukan</h2>
            <p class="font-body text-body-md text-secondary max-w-lg">
                Belum ada pesanan yang sesuai dengan filter aktif. Anda dapat membuat pesanan langsung dari Inquiry atau mengonversi Penawaran Harga yang telah disetujui.
            </p>
            <Link
                href="/admin/orders/create"
                class="mt-1 inline-flex items-center gap-1.5 px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                <span>Buat Pesanan Baru</span>
            </Link>
        </section>

        <!-- Orders Table -->
        <section v-else class="bg-surface border border-border rounded-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-surface-container border-b border-border">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-label text-label-sm text-secondary uppercase">
                                No. Pesanan &amp; Sumber
                            </th>
                            <th scope="col" class="px-4 py-3 font-label text-label-sm text-secondary uppercase">
                                Pelanggan / Instansi
                            </th>
                            <th scope="col" class="px-4 py-3 font-label text-label-sm text-secondary uppercase">
                                Layanan &amp; Progres Alur Kerja
                            </th>
                            <th scope="col" class="px-4 py-3 font-label text-label-sm text-secondary uppercase">
                                Periode &amp; Perpanjangan
                            </th>
                            <th scope="col" class="px-4 py-3 font-label text-label-sm text-secondary uppercase text-right">
                                Nilai &amp; Pembayaran
                            </th>
                            <th scope="col" class="px-4 py-3 font-label text-label-sm text-secondary uppercase">
                                Status
                            </th>
                            <th scope="col" class="px-4 py-3 font-label text-label-sm text-secondary uppercase text-right">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="item in orders"
                            :key="item.id"
                            class="hover:bg-surface-container transition-colors duration-state-change"
                        >
                            <td class="px-4 py-3.5 align-top">
                                <Link
                                    :href="`/admin/orders/${item.id}`"
                                    class="font-mono text-mono-sm text-on-surface font-semibold hover:underline block"
                                >
                                    {{ item.order_number }}
                                </Link>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    <Link
                                        v-if="item.inquiry_id && item.inquiry_reference"
                                        :href="`/admin/inquiries/${item.inquiry_id}`"
                                        class="font-mono text-label-sm text-secondary underline"
                                    >
                                        {{ item.inquiry_reference }}
                                    </Link>
                                    <Link
                                        v-if="item.quotation_id && item.quotation_number"
                                        :href="`/admin/quotations/${item.quotation_id}`"
                                        class="font-mono text-label-sm text-on-surface underline"
                                    >
                                        • {{ item.quotation_number }}
                                    </Link>
                                </div>
                                <span
                                    v-if="item.previous_order_id"
                                    class="inline-block mt-1 px-1.5 py-0.5 bg-surface-container border border-dashed border-outline rounded-xs font-mono text-label-sm text-on-surface"
                                >
                                    Perpanjangan {{ item.previous_order_number || '' }}
                                </span>
                            </td>

                            <td class="px-4 py-3.5 align-top">
                                <p class="font-body text-body-md text-on-surface font-medium">
                                    {{ item.customer_organization || item.customer_name }}
                                </p>
                                <p v-if="item.customer_organization" class="font-body text-body-sm text-secondary">
                                    PIC: {{ item.customer_name }}
                                </p>
                            </td>

                            <td class="px-4 py-3.5 align-top min-w-[230px]">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-body text-body-md text-on-surface font-medium">
                                        {{ item.service_name }}
                                    </span>
                                    <span
                                        v-if="item.workflow_version_label || item.workflow_version_label_snapshot"
                                        class="px-1.5 py-0.2 bg-surface-container border border-border rounded-xs font-mono text-label-sm text-secondary"
                                    >
                                        {{ item.workflow_version_label || item.workflow_version_label_snapshot }}
                                    </span>
                                </div>
                                <div class="mt-2 flex flex-col gap-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-body text-body-sm text-secondary truncate">
                                            {{ item.current_stage_name || (item.status === 'selesai' ? 'Selesai' : 'Tahapan Kerja') }}
                                        </span>
                                        <span class="font-mono text-label-sm text-on-surface tabular-nums shrink-0">
                                            {{ item.completed_stages_count ?? 0 }}/{{ item.total_stages_count ?? 0 }}
                                        </span>
                                    </div>
                                    <div class="w-full h-1.5 bg-border overflow-hidden">
                                        <div
                                            class="h-full bg-primary transition-all duration-state-change"
                                            :style="{ width: `${stageProgressPercent(item)}%` }"
                                        />
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 align-top">
                                <p
                                    v-if="item.service_period_start || item.service_period_end"
                                    class="font-mono text-label-sm text-on-surface tabular-nums"
                                >
                                    {{ item.service_period_start || '—' }} s.d. {{ item.service_period_end || '—' }}
                                </p>
                                <p v-else class="font-body text-body-sm text-muted">
                                    Sekali Jalan
                                </p>
                                <p
                                    v-if="item.next_renewal_date"
                                    class="font-mono text-label-sm text-secondary mt-1 tabular-nums"
                                >
                                    Ingatkan: {{ item.next_renewal_date }}
                                </p>
                            </td>

                            <td class="px-4 py-3.5 align-top text-right">
                                <p class="font-mono text-mono-sm text-on-surface font-semibold tabular-nums">
                                    {{ item.formatted_total_amount || formatRupiah(item.total_amount) }}
                                </p>
                                <span
                                    :class="[
                                        'inline-flex items-center mt-1 px-2 py-0.5 rounded-xs border font-label text-label-sm',
                                        paymentStatusBadgeClass(item.payment_status),
                                    ]"
                                >
                                    {{ item.payment_status_label }}
                                </span>
                            </td>

                            <td class="px-4 py-3.5 align-top">
                                <span
                                    :class="[
                                        'inline-flex items-center px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                                        orderStatusBadgeClass(item.status),
                                    ]"
                                >
                                    {{ item.status_label }}
                                </span>
                            </td>

                            <td class="px-4 py-3.5 align-top text-right">
                                <Link
                                    :href="`/admin/orders/${item.id}`"
                                    class="inline-flex items-center px-3 py-1.5 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary"
                                >
                                    Detail
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AdminDesktopLayout>
</template>