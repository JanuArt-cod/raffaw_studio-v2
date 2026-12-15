<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import AdminDesktopLayout from '../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../layouts/admin/AdminMobileLayout.vue';
import AdminMobileDashboard from '../../components/admin/dashboard/AdminMobileDashboard.vue';

const props = defineProps({
    metrics: {
        type: Object,
        default: () => ({
            total_inquiries: 0,
            new_inquiries: 0,
            active_orders: 0,
            completed_orders: 0,
            outstanding_orders_count: 0,
            outstanding_amount: 0,
            outstanding_amount_formatted: 'Rp 0',
            monthly_revenue: 0,
            monthly_revenue_formatted: 'Rp 0',
            monthly_revenue_compact: 'Rp 0',
            monthly_payments_count: 0,
            monthly_period_short: 'Bulan Ini',
            monthly_period_label: 'Bulan Ini',
        }),
    },
    recentInquiries: {
        type: Array,
        default: () => [],
    },
    recentOrders: {
        type: Array,
        default: () => [],
    },
});

const { isMobileLayout } = useViewportLayout(1024);

const quickActions = [
    { label: 'Kelola Pesanan', icon: 'assignment', href: '/admin/orders' },
    { label: 'Buat Penawaran', icon: 'request_quote', href: '/admin/quotations/create' },
    { label: 'Kelola Layanan', icon: 'design_services', href: '/admin/services' },
];

const kpiCards = computed(() => [
    {
        label: 'Total Permintaan',
        value: String(props.metrics.total_inquiries ?? 0),
        description: 'Akumulasi seluruh pengajuan masuk',
        icon: 'inbox',
        variant: 'default',
    },
    {
        label: 'Permintaan Baru',
        value: String(props.metrics.new_inquiries ?? 0),
        description: 'Belum ditinjau atau dihubungi',
        badge: (props.metrics.new_inquiries ?? 0) > 0 ? 'Perlu Tinjauan' : 'Terkendali',
        variant: 'highlight',
    },
    {
        label: 'Pesanan Aktif',
        value: String(props.metrics.active_orders ?? 0),
        description: 'Sedang berjalan sesuai alur kerja',
        icon: 'pending_actions',
        variant: 'default',
    },
    {
        label: 'Pesanan Selesai',
        value: String(props.metrics.completed_orders ?? 0),
        description: 'Telah diserahterimakan ke pelanggan',
        icon: 'task_alt',
        variant: 'default',
    },
    {
        label: 'Sisa Tagihan (Outstanding)',
        value: props.metrics.outstanding_amount_formatted ?? 'Rp 0',
        description: `Dari ${props.metrics.outstanding_orders_count ?? 0} pesanan belum lunas`,
        icon: 'account_balance_wallet',
        variant: 'default',
    },
    {
        label: 'Pendapatan Bulan Ini',
        value: props.metrics.monthly_revenue_formatted ?? 'Rp 0',
        description: `${props.metrics.monthly_payments_count ?? 0} pembayaran (${props.metrics.monthly_period_label ?? 'Bulan Ini'})`,
        icon: 'trending_up',
        variant: 'inverse',
    },
]);

function inquiryStatusMeta(status) {
    switch (status) {
        case 'baru':
            return {
                icon: 'fiber_new',
                badgeClass: 'border-deep-black bg-surface text-on-surface',
                actionLabel: 'Tinjau Permintaan',
            };
        case 'ditinjau':
        case 'dihubungi':
            return {
                icon: 'visibility',
                badgeClass: 'border-outline bg-surface-container text-on-surface',
                actionLabel: 'Lihat Detail Permintaan',
            };
        case 'menunggu_pelanggan':
            return {
                icon: 'schedule',
                badgeClass: 'border-dashed border-outline bg-surface text-secondary',
                actionLabel: 'Lihat Detail Permintaan',
            };
        case 'menjadi_pesanan':
            return {
                icon: 'check_circle',
                badgeClass: 'border-primary bg-primary text-on-primary',
                actionLabel: 'Lihat Detail Permintaan',
            };
        default:
            return {
                icon: 'archive',
                badgeClass: 'border-border bg-surface-container text-muted',
                actionLabel: 'Lihat Detail Permintaan',
            };
    }
}

function orderPaymentMeta(paymentStatus) {
    if (paymentStatus === 'lunas') {
        return {
            icon: 'check_circle',
            badgeClass: 'border-primary bg-primary text-on-primary',
        };
    }

    if (paymentStatus === 'dibayar_sebagian') {
        return {
            icon: null,
            badgeClass: 'border-outline bg-surface-container text-on-surface',
        };
    }

    return {
        icon: null,
        badgeClass: 'border-dashed border-outline bg-surface text-secondary',
    };
}
</script>

<template>
    <Head title="Dasbor Admin" />

    <!-- ADMIN MOBILE LAYOUT (PWA TARGET) -->
    <AdminMobileLayout v-if="isMobileLayout">
        <AdminMobileDashboard
            :metrics="metrics"
            :recent-inquiries="recentInquiries"
            :recent-orders="recentOrders"
        />
    </AdminMobileLayout>

    <!-- ADMIN DESKTOP LAYOUT -->
    <AdminDesktopLayout v-else>
        <div class="space-y-6">
            <!-- Page Title & Icon-Only Quick Actions -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Ringkasan Operasional
                    </span>
                    <h1 class="font-headline text-headline-lg text-on-surface mt-1">
                        Dasbor Bisnis Raffaw Studio
                    </h1>
                </div>
                <div class="flex items-center gap-2">
                    <Link
                        v-for="action in quickActions"
                        :key="action.label"
                        :href="action.href"
                        :title="action.label"
                        :aria-label="action.label"
                        class="w-9 h-9 inline-flex items-center justify-center bg-surface text-on-surface border border-border rounded-sm hover:bg-surface-inverse hover:text-pure-white hover:border-deep-black transition-colors duration-state-change"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">
                            {{ action.icon }}
                        </span>
                        <span class="sr-only">{{ action.label }}</span>
                    </Link>
                </div>
            </div>

            <!-- KPI STATISTICS GRID (6 Metrics) -->
            <section aria-label="Statistik Utama" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                <article
                    v-for="kpi in kpiCards"
                    :key="kpi.label"
                    :class="[
                        'border rounded-sm p-5 flex flex-col justify-between gap-3',
                        kpi.variant === 'inverse'
                            ? 'bg-surface-inverse text-on-surface-inverse border-deep-black'
                            : kpi.variant === 'highlight'
                              ? 'bg-surface border-deep-black'
                              : 'bg-surface border-border',
                    ]"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span
                            :class="[
                                'font-label text-label-md',
                                kpi.variant === 'inverse'
                                    ? 'text-light-gray'
                                    : kpi.variant === 'highlight'
                                      ? 'text-on-surface'
                                      : 'text-muted',
                            ]"
                        >
                            {{ kpi.label }}
                        </span>

                        <span
                            v-if="kpi.badge"
                            class="px-2 py-0.5 bg-primary text-on-primary rounded-xs font-label text-label-sm"
                        >
                            {{ kpi.badge }}
                        </span>
                        <span
                            v-else
                            :class="[
                                'material-symbols-outlined text-[20px]',
                                kpi.variant === 'inverse' ? 'text-pure-white' : 'text-on-surface',
                            ]"
                            aria-hidden="true"
                        >
                            {{ kpi.icon }}
                        </span>
                    </div>

                    <p
                        :class="[
                            'font-headline text-headline-md tabular-nums tracking-tight',
                            kpi.variant === 'inverse' ? 'text-pure-white' : 'text-on-surface',
                        ]"
                    >
                        {{ kpi.value }}
                    </p>

                    <div
                        :class="[
                            'pt-2.5 border-t',
                            kpi.variant === 'inverse' ? 'border-dark-gray' : 'border-border',
                        ]"
                    >
                        <span
                            :class="[
                                'font-body text-body-sm block',
                                kpi.variant === 'inverse' ? 'text-light-gray' : 'text-secondary',
                            ]"
                        >
                            {{ kpi.description }}
                        </span>
                    </div>
                </article>
            </section>

            <!-- RECENT INQUIRIES TABLE -->
            <section class="bg-surface border border-border rounded-sm">
                <header class="px-6 py-4 border-b border-border flex items-center justify-between gap-4">
                    <div>
                        <h2 class="font-title text-title-lg text-on-surface">Permintaan Layanan Terbaru</h2>
                        <p class="font-body text-body-sm text-muted">
                            Pengajuan masuk dari formulir publik yang menunggu tindak lanjut.
                        </p>
                    </div>
                    <Link
                        href="/admin/inquiries"
                        title="Lihat Semua Permintaan"
                        aria-label="Lihat Semua Permintaan"
                        class="w-9 h-9 shrink-0 inline-flex items-center justify-center border border-border bg-surface text-on-surface rounded-sm hover:bg-surface-inverse hover:text-pure-white hover:border-deep-black transition-colors duration-state-change"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                        <span class="sr-only">Lihat Semua Permintaan</span>
                    </Link>
                </header>

                <div v-if="recentInquiries.length === 0" class="p-8 text-center">
                    <p class="font-body text-body-md text-secondary">
                        Belum ada permintaan layanan yang masuk.
                    </p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface-container border-b border-border">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-label text-label-sm text-secondary uppercase tracking-wider">
                                    No. Referensi
                                </th>
                                <th scope="col" class="px-6 py-3 font-label text-label-sm text-secondary uppercase tracking-wider">
                                    Pelanggan / Instansi
                                </th>
                                <th scope="col" class="px-6 py-3 font-label text-label-sm text-secondary uppercase tracking-wider">
                                    Layanan
                                </th>
                                <th scope="col" class="px-6 py-3 font-label text-label-sm text-secondary uppercase tracking-wider">
                                    Tanggal
                                </th>
                                <th scope="col" class="px-6 py-3 font-label text-label-sm text-secondary uppercase tracking-wider">
                                    Status
                                </th>
                                <th scope="col" class="px-6 py-3 font-label text-label-sm text-secondary uppercase tracking-wider text-right">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="inquiry in recentInquiries"
                                :key="inquiry.id"
                                class="hover:bg-surface-container transition-colors duration-state-change"
                            >
                                <td class="px-6 py-3.5 font-mono text-mono-sm text-on-surface tabular-nums whitespace-nowrap">
                                    <Link :href="`/admin/inquiries/${inquiry.id}`" class="underline hover:text-secondary">
                                        {{ inquiry.reference_number }}
                                    </Link>
                                </td>
                                <td class="px-6 py-3.5">
                                    <p class="font-body text-body-md text-on-surface font-medium">{{ inquiry.customer_name }}</p>
                                    <p class="font-body text-body-sm text-muted">{{ inquiry.organization_name }}</p>
                                </td>
                                <td class="px-6 py-3.5 font-body text-body-md text-on-surface">
                                    {{ inquiry.service_name }}
                                </td>
                                <td class="px-6 py-3.5 font-body text-body-sm text-muted tabular-nums whitespace-nowrap">
                                    {{ inquiry.date_label }}
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                                            inquiryStatusMeta(inquiry.status).badgeClass,
                                        ]"
                                    >
                                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">
                                            {{ inquiryStatusMeta(inquiry.status).icon }}
                                        </span>
                                        {{ inquiry.status_label }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                    <Link
                                        :href="`/admin/inquiries/${inquiry.id}`"
                                        :title="inquiryStatusMeta(inquiry.status).actionLabel"
                                        :aria-label="inquiryStatusMeta(inquiry.status).actionLabel"
                                        class="w-8 h-8 inline-flex items-center justify-center border border-border bg-surface text-on-surface rounded-sm hover:bg-surface-inverse hover:text-pure-white hover:border-deep-black transition-colors duration-state-change"
                                    >
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">visibility</span>
                                        <span class="sr-only">{{ inquiryStatusMeta(inquiry.status).actionLabel }}</span>
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- RECENT ORDERS TABLE -->
            <section class="bg-surface border border-border rounded-sm">
                <header class="px-6 py-4 border-b border-border flex items-center justify-between gap-4">
                    <div>
                        <h2 class="font-title text-title-lg text-on-surface">Pesanan Aktif Terbaru</h2>
                        <p class="font-body text-body-sm text-muted">
                            Pantau tahapan alur kerja dan status pelunasan pembayaran.
                        </p>
                    </div>
                    <Link
                        href="/admin/orders"
                        title="Lihat Semua Pesanan"
                        aria-label="Lihat Semua Pesanan"
                        class="w-9 h-9 shrink-0 inline-flex items-center justify-center border border-border bg-surface text-on-surface rounded-sm hover:bg-surface-inverse hover:text-pure-white hover:border-deep-black transition-colors duration-state-change"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                        <span class="sr-only">Lihat Semua Pesanan</span>
                    </Link>
                </header>

                <div v-if="recentOrders.length === 0" class="p-8 text-center">
                    <p class="font-body text-body-md text-secondary">
                        Belum ada pesanan aktif yang tercatat.
                    </p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface-container border-b border-border">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-label text-label-sm text-secondary uppercase tracking-wider">
                                    No. Pesanan
                                </th>
                                <th scope="col" class="px-6 py-3 font-label text-label-sm text-secondary uppercase tracking-wider">
                                    Pelanggan
                                </th>
                                <th scope="col" class="px-6 py-3 font-label text-label-sm text-secondary uppercase tracking-wider">
                                    Tahap Alur Kerja
                                </th>
                                <th scope="col" class="px-6 py-3 font-label text-label-sm text-secondary uppercase tracking-wider">
                                    Total
                                </th>
                                <th scope="col" class="px-6 py-3 font-label text-label-sm text-secondary uppercase tracking-wider">
                                    Pembayaran
                                </th>
                                <th scope="col" class="px-6 py-3 font-label text-label-sm text-secondary uppercase tracking-wider text-right">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="order in recentOrders"
                                :key="order.id"
                                class="hover:bg-surface-container transition-colors duration-state-change"
                            >
                                <td class="px-6 py-3.5 font-mono text-mono-sm text-on-surface tabular-nums whitespace-nowrap">
                                    <Link :href="`/admin/orders/${order.id}`" class="underline hover:text-secondary">
                                        {{ order.order_number }}
                                    </Link>
                                </td>
                                <td class="px-6 py-3.5 font-body text-body-md text-on-surface">
                                    {{ order.customer_name }}
                                </td>
                                <td class="px-6 py-3.5 font-body text-body-sm text-secondary">
                                    {{ order.stage_summary }}
                                </td>
                                <td class="px-6 py-3.5 font-body text-body-md text-on-surface tabular-nums whitespace-nowrap">
                                    {{ order.total_formatted }}
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                                            orderPaymentMeta(order.payment_status).badgeClass,
                                        ]"
                                    >
                                        <span
                                            v-if="orderPaymentMeta(order.payment_status).icon"
                                            class="material-symbols-outlined text-[13px]"
                                            aria-hidden="true"
                                        >
                                            {{ orderPaymentMeta(order.payment_status).icon }}
                                        </span>
                                        {{ order.payment_status_label }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                    <Link
                                        :href="`/admin/orders/${order.id}`"
                                        title="Lihat Detail Pesanan"
                                        aria-label="Lihat Detail Pesanan"
                                        class="w-8 h-8 inline-flex items-center justify-center border border-border bg-surface text-on-surface rounded-sm hover:bg-surface-inverse hover:text-pure-white hover:border-deep-black transition-colors duration-state-change"
                                    >
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">visibility</span>
                                        <span class="sr-only">Lihat Detail Pesanan</span>
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AdminDesktopLayout>
</template>