<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../../composables/useViewportLayout';
import AdminDesktopLayout from '../../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    inquiries: {
        type: Array,
        default: () => [],
    },
    statusOptions: {
        type: Object,
        default: () => ({}),
    },
    statusCounts: {
        type: Object,
        default: () => ({}),
    },
    needsReviewCount: {
        type: Number,
        default: 0,
    },
    filters: {
        type: Object,
        default: () => ({ status: '', match: '', search: '' }),
    },
});

const page = usePage();
const { isMobileLayout } = useViewportLayout(1024);

const flashStatus = computed(() => page.props.flash?.status ?? '');
const searchInput = ref(props.filters.search || '');
const selectedInquiryId = ref(props.inquiries[0]?.id ?? null);

watch(
    () => props.inquiries,
    (list) => {
        if (!list.some((item) => item.id === selectedInquiryId.value)) {
            selectedInquiryId.value = list[0]?.id ?? null;
        }
    }
);

const selectedInquiry = computed(
    () => props.inquiries.find((item) => item.id === selectedInquiryId.value) ?? props.inquiries[0] ?? null
);

const totalAllCount = computed(() =>
    Object.values(props.statusCounts).reduce((sum, count) => sum + Number(count || 0), 0)
);

const statusTabs = computed(() => [
    { key: '', label: 'Semua', count: totalAllCount.value },
    ...Object.entries(props.statusOptions).map(([key, label]) => ({
        key,
        label,
        count: Number(props.statusCounts[key] || 0),
    })),
]);

const applyFilters = (overrides = {}) => {
    const query = {
        status: overrides.status !== undefined ? overrides.status : props.filters.status || '',
        match: overrides.match !== undefined ? overrides.match : props.filters.match || '',
        search: overrides.search !== undefined ? overrides.search : searchInput.value.trim(),
    };

    const cleanQuery = Object.fromEntries(
        Object.entries(query).filter(([, value]) => value !== '' && value !== null)
    );

    router.get('/admin/inquiries', cleanQuery, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const selectStatusTab = (statusKey) => {
    applyFilters({ status: statusKey });
};

const toggleNeedsReview = () => {
    const nextMatch = props.filters.match === 'needs_review' ? '' : 'needs_review';
    applyFilters({ match: nextMatch });
};

const statusBadgeClass = (status) => {
    switch (status) {
        case 'baru':
            return 'border-deep-black bg-surface text-on-surface';
        case 'ditinjau':
            return 'border-outline bg-surface-container text-on-surface';
        case 'dihubungi':
            return 'border-border bg-surface-container text-on-surface';
        case 'menunggu_pelanggan':
            return 'border-dashed border-outline bg-surface text-secondary';
        case 'menjadi_pesanan':
            return 'border-primary bg-primary text-on-primary';
        case 'ditutup':
            return 'border-border bg-surface-container text-muted';
        default:
            return 'border-border bg-surface text-on-surface';
    }
};

const matchBadgeInfo = (matchStatus) => {
    if (matchStatus === 'linked') {
        return {
            label: 'Pelanggan Tertaut',
            className: 'border-primary bg-surface-inverse text-on-surface-inverse',
        };
    }

    if (matchStatus === 'needs_review') {
        return {
            label: 'Perlu Cek Duplikasi',
            className: 'border-dashed border-primary bg-surface text-on-surface',
        };
    }

    return {
        label: 'Belum Tertaut',
        className: 'border-border bg-surface-container text-secondary',
    };
};

const whatsappLink = (phone) => {
    const digits = String(phone || '').replace(/\D+/g, '');
    if (!digits) {
        return null;
    }
    const normalized = digits.startsWith('0') ? `62${digits.slice(1)}` : digits;
    return `https://wa.me/${normalized}`;
};
</script>

<template>
    <Head title="Manajemen Permintaan" />

    <!-- ADMIN MOBILE PWA LAYOUT -->
    <AdminMobileLayout v-if="isMobileLayout">
        <div
            v-if="flashStatus"
            role="status"
            class="bg-surface border border-deep-black rounded-sm p-3 font-body text-body-sm text-on-surface"
        >
            {{ flashStatus }}
        </div>

        <!-- Page Title & Search -->
        <section class="flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <h1 class="font-headline text-headline-lg-mobile text-on-surface">Permintaan Masuk</h1>
                <span class="font-mono text-mono-sm text-muted tabular-nums">{{ totalAllCount }} Total</span>
            </div>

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
                    placeholder="Cari nomor referensi, nama klien, atau layanan..."
                    aria-label="Cari permintaan"
                    class="w-full bg-surface text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                >
            </form>

            <!-- Horizontal Scroll Status Chips -->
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

            <div v-if="needsReviewCount > 0" class="flex items-center justify-between gap-2">
                <button
                    type="button"
                    :class="[
                        'w-full px-3 py-2 rounded-sm border font-label text-label-sm flex items-center justify-between',
                        filters.match === 'needs_review'
                            ? 'bg-surface-inverse text-on-surface-inverse border-deep-black'
                            : 'bg-surface text-on-surface border-dashed border-primary',
                    ]"
                    @click="toggleNeedsReview"
                >
                    <span class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">person_search</span>
                        <span>Filter Perlu Konfirmasi Pelanggan</span>
                    </span>
                    <span class="font-mono tabular-nums">{{ needsReviewCount }}</span>
                </button>
            </div>
        </section>

        <!-- Empty State -->
        <section
            v-if="inquiries.length === 0"
            class="bg-surface border border-border rounded-sm p-6 text-center flex flex-col gap-2"
        >
            <p class="font-title text-title-md text-on-surface">Tidak ada permintaan ditemukan</p>
            <p class="font-body text-body-sm text-secondary">
                Belum ada pengajuan yang sesuai dengan filter status atau kata kunci pencarian saat ini.
            </p>
        </section>

        <template v-else>
            <!-- Top Highlighted Inquiry Card -->
            <section
                v-if="selectedInquiry"
                class="bg-surface border-2 border-primary rounded-sm p-4 flex flex-col gap-4"
            >
                <div class="flex items-start justify-between gap-2 pb-3 border-b border-border">
                    <div class="flex flex-col gap-0.5 min-w-0">
                        <span class="font-mono text-mono-sm text-on-surface">{{ selectedInquiry.reference_number }}</span>
                        <h2 class="font-title text-title-lg text-on-surface truncate">
                            {{ selectedInquiry.submitted_organization_name || selectedInquiry.submitted_name }}
                        </h2>
                        <span class="font-body text-body-sm text-secondary">
                            {{ selectedInquiry.service_name }}
                        </span>
                    </div>
                    <span
                        :class="[
                            'px-2 py-0.5 rounded-xs border font-label text-label-sm shrink-0',
                            statusBadgeClass(selectedInquiry.status),
                        ]"
                    >
                        {{ selectedInquiry.status_label }}
                    </span>
                </div>

                <div class="flex flex-col gap-1.5 bg-surface-container p-3 rounded-sm border border-border font-body text-body-sm">
                    <div class="flex justify-between gap-2">
                        <span class="text-muted">PIC / Pemohon:</span>
                        <span class="text-on-surface font-medium text-right">
                            {{ selectedInquiry.submitted_name }} ({{ selectedInquiry.submitted_customer_type_label }})
                        </span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-muted">WhatsApp:</span>
                        <span class="font-mono text-mono-sm text-on-surface text-right">
                            {{ selectedInquiry.submitted_whatsapp }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-muted">Masuk:</span>
                        <span class="font-mono text-label-sm text-secondary text-right tabular-nums">
                            {{ selectedInquiry.created_at_formatted }}
                        </span>
                    </div>
                </div>

                <!-- Customer Match Status Box -->
                <div class="p-3 border border-dashed border-primary bg-surface-container rounded-sm flex flex-col gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-label text-label-md text-on-surface">
                            {{ matchBadgeInfo(selectedInquiry.customer_match_status).label }}
                        </span>
                        <span v-if="selectedInquiry.customer" class="font-mono text-label-sm text-on-surface">
                            {{ selectedInquiry.customer.customer_code }}
                        </span>
                    </div>
                    <p class="font-body text-body-sm text-secondary">
                        <template v-if="selectedInquiry.customer">
                            Tertaut ke {{ selectedInquiry.customer.display_title }}.
                        </template>
                        <template v-else-if="selectedInquiry.customer_match_status === 'needs_review'">
                            Terdeteksi kandidat pelanggan dengan kontak serupa. Buka detail untuk konfirmasi manual.
                        </template>
                        <template v-else>
                            Belum terhubung ke profil pelanggan master.
                        </template>
                    </p>
                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <Link
                            :href="`/admin/inquiries/${selectedInquiry.id}`"
                            class="bg-primary text-on-primary rounded-sm py-2 px-3 font-label text-label-sm text-center"
                        >
                            Tinjau &amp; Kelola
                        </Link>
                        <a
                            v-if="whatsappLink(selectedInquiry.submitted_whatsapp)"
                            :href="whatsappLink(selectedInquiry.submitted_whatsapp)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="border border-outline bg-surface text-on-surface rounded-sm py-2 px-3 font-label text-label-sm text-center"
                        >
                            Chat WhatsApp
                        </a>
                    </div>
                </div>
            </section>

            <!-- Other Inquiry Cards -->
            <section v-if="inquiries.length > 1" class="flex flex-col gap-2.5">
                <Link
                    v-for="item in inquiries.slice(1)"
                    :key="item.id"
                    :href="`/admin/inquiries/${item.id}`"
                    class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-1.5 hover:border-deep-black transition-colors duration-state-change"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-mono-sm text-muted">{{ item.reference_number }}</span>
                        <span
                            :class="[
                                'px-2 py-0.5 rounded-xs border font-label text-label-sm',
                                statusBadgeClass(item.status),
                            ]"
                        >
                            {{ item.status_label }}
                        </span>
                    </div>
                    <p class="font-title text-title-md text-on-surface">
                        {{ item.submitted_organization_name || item.submitted_name }}
                    </p>
                    <p class="font-body text-body-sm text-secondary">{{ item.service_name }}</p>
                    <div class="flex items-center justify-between pt-2 border-t border-border">
                        <span class="font-mono text-label-sm text-muted tabular-nums">{{ item.created_at_formatted }}</span>
                        <span class="font-label text-label-sm text-on-surface">
                            {{ matchBadgeInfo(item.customer_match_status).label }}
                        </span>
                    </div>
                </Link>
            </section>
        </template>
    </AdminMobileLayout>

    <!-- ADMIN DESKTOP LAYOUT -->
    <AdminDesktopLayout v-else>
        <div
            v-if="flashStatus"
            role="status"
            class="bg-surface border border-deep-black rounded-sm px-4 py-3 font-body text-body-md text-on-surface"
        >
            {{ flashStatus }}
        </div>

        <!-- Module Header & Status Filter Tabs -->
        <div class="flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div>
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">Manajemen Permintaan</span>
                    <h1 class="font-headline text-headline-lg text-on-surface mt-0.5">
                        Daftar &amp; Tinjauan Permintaan Masuk
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button
                        v-if="needsReviewCount > 0"
                        type="button"
                        :class="[
                            'inline-flex items-center gap-1.5 px-3 py-2 rounded-sm border font-label text-label-md transition-colors duration-state-change',
                            filters.match === 'needs_review'
                                ? 'bg-surface-inverse text-on-surface-inverse border-deep-black'
                                : 'bg-surface text-on-surface border-dashed border-primary hover:bg-surface-container',
                        ]"
                        @click="toggleNeedsReview"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">person_search</span>
                        <span>Perlu Cek Pelanggan ({{ needsReviewCount }})</span>
                    </button>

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
                                placeholder="Filter referensi / klien..."
                                aria-label="Filter permintaan"
                                class="w-full bg-surface text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-1.5 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                            >
                        </div>
                        <button
                            type="submit"
                            class="px-3 py-1.5 bg-surface text-on-surface border border-border rounded-sm font-label text-label-md hover:border-deep-black"
                        >
                            Cari
                        </button>
                    </form>
                </div>
            </div>

            <div role="tablist" aria-label="Filter Status Permintaan" class="flex items-center gap-6 border-b border-border overflow-x-auto">
                <button
                    v-for="tab in statusTabs"
                    :key="tab.key || 'all'"
                    type="button"
                    role="tab"
                    :aria-selected="(filters.status || '') === tab.key"
                    :class="[
                        'pb-2.5 border-b-2 font-label text-label-md whitespace-nowrap transition-colors duration-state-change',
                        (filters.status || '') === tab.key
                            ? 'border-primary text-on-surface'
                            : 'border-transparent text-muted hover:text-on-surface',
                    ]"
                    @click="selectStatusTab(tab.key)"
                >
                    {{ tab.label }} ({{ tab.count }})
                </button>
            </div>
        </div>

        <!-- MASTER-DETAIL WORKSPACE -->
        <div
            v-if="inquiries.length === 0"
            class="bg-surface border border-border rounded-sm p-10 text-center flex flex-col items-center gap-2"
        >
            <span class="material-symbols-outlined text-[32px] text-muted" aria-hidden="true">inbox</span>
            <h2 class="font-title text-title-lg text-on-surface">Belum ada permintaan yang sesuai</h2>
            <p class="font-body text-body-md text-secondary max-w-md">
                Ubah tab filter status atau hapus kata kunci pencarian untuk melihat pengajuan masuk lainnya.
            </p>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Inquiry List (5 cols) -->
            <section class="lg:col-span-5 bg-surface border border-border rounded-sm overflow-hidden">
                <div class="px-4 py-3 border-b border-border bg-surface-container flex items-center justify-between">
                    <span class="font-label text-label-md text-on-surface">Antrean Permintaan</span>
                    <span class="font-mono text-mono-sm text-muted tabular-nums">
                        Menampilkan {{ inquiries.length }} permintaan
                    </span>
                </div>
                <div class="divide-y divide-border">
                    <button
                        v-for="item in inquiries"
                        :key="item.id"
                        type="button"
                        :class="[
                            'w-full text-left p-4 flex flex-col gap-1.5 transition-colors duration-state-change',
                            selectedInquiry?.id === item.id
                                ? 'bg-surface-container border-l-4 border-primary'
                                : 'bg-surface hover:bg-surface-container',
                        ]"
                        @click="selectedInquiryId = item.id"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span
                                :class="[
                                    'font-mono text-mono-sm',
                                    selectedInquiry?.id === item.id ? 'text-on-surface font-semibold' : 'text-muted',
                                ]"
                            >
                                {{ item.reference_number }}
                            </span>
                            <span
                                :class="[
                                    'inline-flex items-center gap-1 px-2 py-0.5 rounded-xs border font-label text-label-sm',
                                    statusBadgeClass(item.status),
                                ]"
                            >
                                {{ item.status_label }}
                            </span>
                        </div>
                        <p class="font-title text-title-md text-on-surface">
                            {{ item.submitted_name }}
                            <span v-if="item.submitted_organization_name" class="text-secondary font-normal">
                                — {{ item.submitted_organization_name }}
                            </span>
                        </p>
                        <p class="font-body text-body-sm text-secondary">{{ item.service_name }}</p>
                        <div class="flex items-center justify-between gap-2 pt-1">
                            <span class="font-mono text-label-sm text-muted tabular-nums">{{ item.created_at_formatted }}</span>
                            <span
                                v-if="item.customer_match_status === 'needs_review'"
                                class="px-1.5 py-0.5 border border-dashed border-primary bg-surface rounded-xs font-mono text-label-sm text-on-surface"
                            >
                                Cek Pelanggan
                            </span>
                            <span
                                v-else-if="item.customer"
                                class="font-mono text-label-sm text-secondary"
                            >
                                {{ item.customer.customer_code }}
                            </span>
                        </div>
                    </button>
                </div>
            </section>

            <!-- Right: Selected Inquiry Preview & Action Workspace (7 cols) -->
            <section
                v-if="selectedInquiry"
                class="lg:col-span-7 bg-surface border border-deep-black rounded-sm p-gutter-xl flex flex-col gap-gutter-lg"
            >
                <header class="border-b border-border pb-gutter-md flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                {{ selectedInquiry.reference_number }}
                            </span>
                            <span class="font-body text-body-sm text-muted">
                                • {{ selectedInquiry.created_at_formatted }}
                            </span>
                        </div>
                        <h2 class="font-headline text-headline-sm text-on-surface mt-1">
                            {{ selectedInquiry.service_name }}
                        </h2>
                    </div>

                    <span
                        :class="[
                            'inline-flex items-center px-3 py-1 rounded-xs border font-label text-label-md shrink-0',
                            statusBadgeClass(selectedInquiry.status),
                        ]"
                    >
                        {{ selectedInquiry.status_label }}
                    </span>
                </header>

                <!-- Customer Matching Notice -->
                <div class="bg-surface-container border-2 border-primary rounded-sm p-gutter-lg flex flex-col gap-3">
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-[22px] text-on-surface mt-0.5 shrink-0" aria-hidden="true">
                            person_search
                        </span>
                        <div>
                            <h3 class="font-title text-title-md text-on-surface">
                                Status Profil Pelanggan: {{ matchBadgeInfo(selectedInquiry.customer_match_status).label }}
                            </h3>
                            <p class="font-body text-body-sm text-secondary mt-0.5">
                                <template v-if="selectedInquiry.customer">
                                    Permintaan ini telah ditautkan secara manual ke
                                    <strong>{{ selectedInquiry.customer.display_title }} ({{ selectedInquiry.customer.customer_code }})</strong>.
                                </template>
                                <template v-else-if="selectedInquiry.customer_match_status === 'needs_review'">
                                    Nomor WhatsApp atau email pemohon cocok dengan profil pelanggan yang sudah ada. Sistem tidak menggabungkan otomatis; silakan konfirmasi pada halaman detail.
                                </template>
                                <template v-else>
                                    Permintaan ini belum ditautkan ke profil pelanggan mana pun. Anda dapat menautkan ke pelanggan lama atau membuat profil baru.
                                </template>
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 pl-8">
                        <Link
                            :href="`/admin/inquiries/${selectedInquiry.id}`"
                            class="px-3.5 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary"
                        >
                            Buka Tinjauan &amp; Kelola Pelanggan
                        </Link>
                    </div>
                </div>

                <!-- Customer Summary Details -->
                <div class="flex flex-col gap-3">
                    <h3 class="font-label text-label-md text-muted uppercase tracking-wider">Ringkasan Informasi Pemohon</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 bg-surface-container border border-border rounded-sm">
                        <div>
                            <dt class="font-label text-label-sm text-muted">Nama PIC / Pelanggan</dt>
                            <dd class="font-body text-body-md text-on-surface font-medium">{{ selectedInquiry.submitted_name }}</dd>
                        </div>
                        <div>
                            <dt class="font-label text-label-sm text-muted">Jenis &amp; Instansi</dt>
                            <dd class="font-body text-body-md text-on-surface">
                                {{ selectedInquiry.submitted_customer_type_label }}
                                <span v-if="selectedInquiry.submitted_organization_name">
                                    • {{ selectedInquiry.submitted_organization_name }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="font-label text-label-sm text-muted">WhatsApp</dt>
                            <dd class="font-mono text-mono-sm text-on-surface">{{ selectedInquiry.submitted_whatsapp }}</dd>
                        </div>
                        <div>
                            <dt class="font-label text-label-sm text-muted">Email</dt>
                            <dd class="font-mono text-mono-sm text-on-surface">{{ selectedInquiry.submitted_email || '—' }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Action Footer -->
                <footer class="pt-gutter-md border-t border-border flex flex-wrap items-center justify-between gap-3">
                    <a
                        v-if="whatsappLink(selectedInquiry.submitted_whatsapp)"
                        :href="whatsappLink(selectedInquiry.submitted_whatsapp)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-surface text-on-surface border border-border rounded-sm font-label text-label-md hover:border-deep-black"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chat</span>
                        <span>Hubungi via WhatsApp</span>
                    </a>

                    <Link
                        :href="`/admin/inquiries/${selectedInquiry.id}`"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary"
                    >
                        <span>Lihat Jawaban Formulir &amp; Riwayat</span>
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                    </Link>
                </footer>
            </section>
        </div>
    </AdminDesktopLayout>
</template>