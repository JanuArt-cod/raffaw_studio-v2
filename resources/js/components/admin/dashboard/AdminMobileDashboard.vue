<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    metrics: {
        type: Object,
        default: () => ({
            total_inquiries: 0,
            new_inquiries: 0,
            active_orders: 0,
            completed_orders: 0,
            outstanding_orders_count: 0,
            outstanding_amount_formatted: 'Rp 0',
            monthly_revenue_compact: 'Rp 0',
            monthly_payments_count: 0,
            monthly_period_short: 'Bulan Ini',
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

const page = usePage();
const greetingName = computed(() => page.props.auth?.user?.name || 'Owner Studio');

const mobileKpiCards = computed(() => [
    {
        label: 'Permintaan Baru',
        value: String(props.metrics.new_inquiries ?? 0),
        subtitle: 'Perlu ditinjau',
        inverse: false,
        valueClass: 'font-display text-display-md-mobile text-on-surface tabular-nums',
    },
    {
        label: 'Pesanan Aktif',
        value: String(props.metrics.active_orders ?? 0),
        subtitle: 'Dalam produksi',
        inverse: false,
        valueClass: 'font-display text-display-md-mobile text-on-surface tabular-nums',
    },
    {
        label: 'Belum Lunas',
        value: String(props.metrics.outstanding_orders_count ?? 0),
        subtitle: props.metrics.outstanding_amount_formatted ?? 'Rp 0',
        inverse: false,
        valueClass: 'font-display text-display-md-mobile text-on-surface tabular-nums',
    },
    {
        label: `Pemasukan ${props.metrics.monthly_period_short ?? 'Bulan Ini'}`,
        value: props.metrics.monthly_revenue_compact ?? 'Rp 0',
        subtitle: `${props.metrics.monthly_payments_count ?? 0} transaksi`,
        inverse: true,
        valueClass: 'font-display text-headline-sm text-pure-white tabular-nums',
    },
]);

function mobileInquiryBadgeClass(status) {
    if (status === 'baru') {
        return 'bg-surface-inverse text-on-surface-inverse';
    }
    if (status === 'menjadi_pesanan') {
        return 'bg-primary text-on-primary';
    }
    return 'border border-outline bg-surface text-on-surface';
}
</script>

<template>
    <!-- Greeting & Summary Header -->
    <section class="flex flex-col gap-1">
        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
            Ringkasan Hari Ini
        </span>
        <h1 class="font-headline text-headline-lg-mobile text-on-surface">
            Halo, {{ greetingName }}
        </h1>
    </section>

    <!-- 2x2 KPI Grid -->
    <section class="grid grid-cols-2 gap-3" aria-label="Metrik Utama">
        <div
            v-for="kpi in mobileKpiCards"
            :key="kpi.label"
            :class="[
                'border rounded-sm p-4 flex flex-col gap-1',
                kpi.inverse
                    ? 'bg-surface-inverse text-on-surface-inverse border-primary'
                    : 'bg-surface border-border',
            ]"
        >
            <span
                :class="[
                    'font-label text-label-sm uppercase',
                    kpi.inverse ? 'text-light-gray' : 'text-muted',
                ]"
            >
                {{ kpi.label }}
            </span>
            <span :class="kpi.valueClass">
                {{ kpi.value }}
            </span>
            <span
                :class="[
                    'font-mono text-label-sm',
                    kpi.inverse ? 'text-light-gray' : 'text-secondary',
                ]"
            >
                {{ kpi.subtitle }}
            </span>
        </div>
    </section>

    <!-- Quick Actions -->
    <section class="flex flex-col gap-2.5">
        <span class="font-label text-label-sm text-muted uppercase tracking-wider">
            Aksi Cepat
        </span>
        <div class="grid grid-cols-2 gap-2.5">
            <Link
                href="/admin/orders"
                class="bg-primary text-on-primary rounded-sm p-3 flex items-center justify-center gap-2 font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">payments</span>
                <span>Pesanan & Bayar</span>
            </Link>
            <Link
                href="/admin/quotations/create"
                class="bg-surface border border-outline text-on-surface rounded-sm p-3 flex items-center justify-center gap-2 font-label text-label-md hover:bg-surface-container transition-colors duration-state-change"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">request_quote</span>
                <span>Penawaran</span>
            </Link>
        </div>
    </section>

    <!-- Recent Inquiries -->
    <section class="flex flex-col gap-3">
        <div class="flex items-center justify-between">
            <h2 class="font-title text-title-md text-on-surface">
                Permintaan Masuk Terbaru
            </h2>
            <Link href="/admin/inquiries" class="font-label text-label-sm text-on-surface underline">
                Lihat Semua
            </Link>
        </div>

        <div v-if="recentInquiries.length === 0" class="bg-surface border border-border rounded-sm p-4">
            <p class="font-body text-body-sm text-secondary">
                Belum ada permintaan layanan masuk.
            </p>
        </div>

        <div v-else class="flex flex-col gap-2.5">
            <Link
                v-for="inquiry in recentInquiries.slice(0, 3)"
                :key="inquiry.id"
                :href="`/admin/inquiries/${inquiry.id}`"
                class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-2 hover:border-deep-black transition-colors duration-state-change"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-mono-sm text-on-surface">
                        {{ inquiry.reference_number }}
                    </span>
                    <span
                        :class="[
                            'px-2 py-0.5 rounded-xs font-label text-label-sm',
                            mobileInquiryBadgeClass(inquiry.status),
                        ]"
                    >
                        {{ inquiry.status_label }}
                    </span>
                </div>
                <p class="font-title text-title-md text-on-surface">
                    {{ inquiry.organization_name !== 'Perorangan' ? inquiry.organization_name : inquiry.customer_name }}
                </p>
                <p class="font-body text-body-sm text-secondary">
                    {{ inquiry.service_name }}
                </p>
                <div class="flex items-center justify-between pt-2 border-t border-border">
                    <span class="font-mono text-label-sm text-muted tabular-nums">
                        {{ inquiry.timestamp_label }}
                    </span>
                    <span class="material-symbols-outlined text-[18px] text-on-surface" aria-hidden="true">
                        chevron_right
                    </span>
                </div>
            </Link>
        </div>
    </section>

    <!-- Active Order Progress -->
    <section class="flex flex-col gap-3">
        <div class="flex items-center justify-between">
            <h2 class="font-title text-title-md text-on-surface">
                Pesanan Perlu Pembaruan
            </h2>
            <Link href="/admin/orders" class="font-label text-label-sm text-on-surface underline">
                Semua Pesanan
            </Link>
        </div>

        <div v-if="recentOrders.length === 0" class="bg-surface border border-border rounded-sm p-4">
            <p class="font-body text-body-sm text-secondary">
                Belum ada pesanan aktif saat ini.
            </p>
        </div>

        <div v-else class="flex flex-col gap-2.5">
            <Link
                v-for="order in recentOrders.slice(0, 2)"
                :key="order.id"
                :href="`/admin/orders/${order.id}`"
                class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3 hover:border-deep-black transition-colors duration-state-change"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-mono-sm text-on-surface">{{ order.order_number }}</span>
                    <span class="px-2 py-0.5 border border-outline bg-surface-container rounded-xs font-label text-label-sm text-on-surface">
                        {{ order.payment_status_label }}
                    </span>
                </div>
                <div>
                    <p class="font-title text-title-md text-on-surface">{{ order.customer_name }}</p>
                    <p class="font-body text-body-sm text-secondary">{{ order.stage_summary }}</p>
                </div>
                <div class="w-full h-1.5 bg-surface-container rounded-full overflow-hidden">
                    <div
                        class="h-full bg-primary transition-all duration-state-change"
                        :style="{ width: `${order.progress_percent}%` }"
                    ></div>
                </div>
            </Link>
        </div>
    </section>
</template>