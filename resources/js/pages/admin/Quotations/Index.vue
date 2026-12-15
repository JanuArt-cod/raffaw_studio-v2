<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../../composables/useViewportLayout';
import AdminDesktopLayout from '../../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    quotations: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({
            all: 0,
            draft: 0,
            dikirim: 0,
            disetujui: 0,
            ditolak: 0,
            kedaluwarsa: 0,
            dibatalkan: 0,
        }),
    },
    statusOptions: {
        type: Array,
        default: () => [],
    },
    eligibleInquiries: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ status: '', search: '' }),
    },
});

const page = usePage();
const { isMobileLayout } = useViewportLayout(1024);

const flashSuccess = computed(() => page.props.flash?.success || page.props.flash?.status || '');
const flashError = computed(() => page.props.flash?.error || '');

const searchInput = ref(props.filters.search || '');
const showQuickInquiryPicker = ref(false);
const quickInquiryId = ref(props.eligibleInquiries[0]?.id ?? '');

const statusTabs = computed(() => [
    { key: '', label: 'Semua', count: Number(props.summary?.all || 0) },
    ...props.statusOptions.map((option) => ({
        key: option.value,
        label: option.label,
        count: Number(props.summary?.[option.value] || 0),
    })),
]);

const applyFilters = (overrides = {}) => {
    const query = {
        status: overrides.status !== undefined ? overrides.status : props.filters.status || '',
        search: overrides.search !== undefined ? overrides.search : searchInput.value.trim(),
    };

    const cleanQuery = Object.fromEntries(
        Object.entries(query).filter(([, value]) => value !== '' && value !== null)
    );

    router.get('/admin/quotations', cleanQuery, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const selectStatusTab = (statusKey) => {
    applyFilters({ status: statusKey });
};

const startFromSelectedInquiry = () => {
    if (!quickInquiryId.value) {
        router.visit('/admin/quotations/create');
        return;
    }

    router.visit(`/admin/quotations/create?inquiry_id=${quickInquiryId.value}`);
};

const statusBadgeClass = (status) => {
    switch (status) {
        case 'draft':
            return 'border-dashed border-outline bg-surface text-secondary';
        case 'dikirim':
            return 'border-deep-black bg-surface text-on-surface';
        case 'disetujui':
            return 'border-primary bg-primary text-on-primary';
        case 'ditolak':
            return 'border-outline bg-surface-container text-on-surface';
        case 'kedaluwarsa':
            return 'border-border bg-surface-container text-muted';
        case 'dibatalkan':
            return 'border-border bg-surface-container text-muted line-through';
        default:
            return 'border-border bg-surface text-on-surface';
    }
};
</script>

<template>
    <Head title="Manajemen Penawaran Harga" />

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

        <!-- Header & Primary CTA -->
        <section class="flex flex-col gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="font-headline text-headline-lg-mobile text-on-surface">Penawaran Harga</h1>
                    <p class="font-body text-body-sm text-secondary mt-0.5">
                        {{ summary.all }} total dokumen penawaran
                    </p>
                </div>

                <Link
                    href="/admin/quotations/create"
                    class="inline-flex items-center gap-1 bg-primary text-on-primary rounded-sm px-3 py-2 font-label text-label-sm shrink-0"
                >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
                    <span>Buat Baru</span>
                </Link>
            </div>

            <!-- Compact Metrics -->
            <div class="grid grid-cols-3 gap-2">
                <div class="bg-surface border border-border rounded-sm p-2.5">
                    <span class="font-label text-label-sm text-muted block">Draft</span>
                    <span class="font-headline text-title-lg text-on-surface tabular-nums">{{ summary.draft }}</span>
                </div>
                <div class="bg-surface border border-border rounded-sm p-2.5">
                    <span class="font-label text-label-sm text-muted block">Dikirim</span>
                    <span class="font-headline text-title-lg text-on-surface tabular-nums">{{ summary.dikirim }}</span>
                </div>
                <div class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm p-2.5">
                    <span class="font-label text-label-sm text-light-gray block">Disetujui</span>
                    <span class="font-headline text-title-lg text-pure-white tabular-nums">{{ summary.disetujui }}</span>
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
                    placeholder="Cari nomor penawaran, inquiry, atau klien..."
                    aria-label="Cari penawaran harga"
                    class="w-full bg-surface text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                >
            </form>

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

        <!-- Quotation Cards -->
        <section
            v-if="quotations.length === 0"
            class="bg-surface border border-border rounded-sm p-6 text-center flex flex-col items-center gap-3"
        >
            <span class="material-symbols-outlined text-[28px] text-muted" aria-hidden="true">request_quote</span>
            <div>
                <h2 class="font-title text-title-md text-on-surface">Belum ada penawaran harga</h2>
                <p class="font-body text-body-sm text-secondary mt-1">
                    Buat penawaran harga resmi dari salah satu permintaan masuk yang aktif.
                </p>
            </div>
            <Link
                href="/admin/quotations/create"
                class="bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-sm"
            >
                Buat Penawaran dari Permintaan
            </Link>
        </section>

        <section v-else class="flex flex-col gap-3">
            <article
                v-for="item in quotations"
                :key="item.id"
                class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
            >
                <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-border">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                {{ item.quotation_number }}
                            </span>
                            <span
                                v-if="item.revision_number > 1"
                                class="px-1.5 py-0.5 bg-surface-container border border-border rounded-xs font-mono text-label-sm text-secondary"
                            >
                                Rev. {{ item.revision_number }}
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
                            statusBadgeClass(item.status),
                        ]"
                    >
                        {{ item.status_label }}
                    </span>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <div>
                        <span class="font-label text-label-sm text-muted block">Total Penawaran</span>
                        <span class="font-headline text-title-lg text-on-surface tabular-nums">
                            {{ item.formatted_total }}
                        </span>
                    </div>
                    <div class="text-right">
                        <span class="font-label text-label-sm text-muted block">Sumber Inquiry</span>
                        <span class="font-mono text-label-sm text-on-surface">
                            {{ item.inquiry_reference || '—' }}
                        </span>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-border">
                    <span class="font-mono text-label-sm text-muted tabular-nums">
                        Berlaku s.d. {{ item.valid_until || '—' }}
                    </span>

                    <div class="flex items-center gap-2">
                        <a
                            :href="`/admin/quotations/${item.id}/pdf`"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="px-2.5 py-1.5 border border-border bg-surface text-on-surface rounded-sm font-label text-label-sm"
                        >
                            PDF
                        </a>
                        <Link
                            v-if="item.is_editable"
                            :href="`/admin/quotations/${item.id}/edit`"
                            class="px-2.5 py-1.5 border border-outline bg-surface text-on-surface rounded-sm font-label text-label-sm"
                        >
                            Edit
                        </Link>
                        <Link
                            :href="`/admin/quotations/${item.id}`"
                            class="px-3 py-1.5 bg-primary text-on-primary rounded-sm font-label text-label-sm"
                        >
                            Detail
                        </Link>
                    </div>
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
                    Komersial &amp; Estimasi
                </span>
                <h1 class="font-headline text-headline-lg text-on-surface mt-0.5">
                    Manajemen Penawaran Harga (Quotation)
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button
                    v-if="eligibleInquiries.length > 0"
                    type="button"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-surface text-on-surface border border-border rounded-sm font-label text-label-md hover:border-deep-black transition-colors duration-state-change"
                    @click="showQuickInquiryPicker = !showQuickInquiryPicker"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">bolt</span>
                    <span>Pilih Cepat dari Permintaan</span>
                </button>

                <Link
                    href="/admin/quotations/create"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                    <span>Buat Penawaran Baru</span>
                </Link>
            </div>
        </div>

        <!-- Optional Quick Inquiry Picker Drawer -->
        <section
            v-if="showQuickInquiryPicker && eligibleInquiries.length > 0"
            class="bg-surface border-2 border-primary rounded-sm p-gutter-lg flex flex-col sm:flex-row sm:items-end justify-between gap-4"
        >
            <div class="flex-1 flex flex-col gap-1.5">
                <label for="quick-inquiry-select" class="font-label text-label-md text-on-surface">
                    Pilih Permintaan Masuk (Inquiry) sebagai Sumber Penawaran
                </label>
                <select
                    id="quick-inquiry-select"
                    v-model="quickInquiryId"
                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                >
                    <option
                        v-for="inq in eligibleInquiries"
                        :key="inq.id"
                        :value="inq.id"
                    >
                        {{ inq.reference_number }} — {{ inq.organization_name || inq.customer_name }} ({{ inq.service_name }} • {{ inq.status_label }})
                    </option>
                </select>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    class="px-3.5 py-2 border border-border bg-surface text-secondary rounded-sm font-label text-label-md hover:text-on-surface"
                    @click="showQuickInquiryPicker = false"
                >
                    Tutup
                </button>
                <button
                    type="button"
                    class="px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary"
                    @click="startFromSelectedInquiry"
                >
                    Lanjutkan ke Form Penawaran
                </button>
            </div>
        </section>

        <!-- Summary Strip -->
        <section aria-label="Ringkasan Penawaran" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <article class="bg-surface border border-border rounded-sm p-4">
                <span class="font-label text-label-sm text-muted uppercase">Total Dokumen</span>
                <p class="font-headline text-headline-md text-on-surface mt-1 tabular-nums">{{ summary.all }}</p>
            </article>
            <article class="bg-surface border border-border rounded-sm p-4">
                <span class="font-label text-label-sm text-muted uppercase">Draft Internal</span>
                <p class="font-headline text-headline-md text-on-surface mt-1 tabular-nums">{{ summary.draft }}</p>
            </article>
            <article class="bg-surface border border-deep-black rounded-sm p-4">
                <span class="font-label text-label-sm text-on-surface uppercase">Menunggu Respons (Dikirim)</span>
                <p class="font-headline text-headline-md text-on-surface mt-1 tabular-nums">{{ summary.dikirim }}</p>
            </article>
            <article class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm p-4">
                <span class="font-label text-label-sm text-light-gray uppercase">Disetujui Pelanggan</span>
                <p class="font-headline text-headline-md text-pure-white mt-1 tabular-nums">{{ summary.disetujui }}</p>
            </article>
        </section>

        <!-- Filter Tabs & Search -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-border pb-3">
            <div role="tablist" aria-label="Filter Status Penawaran" class="flex items-center gap-5 overflow-x-auto">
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

            <form class="flex items-center gap-2" @submit.prevent="applyFilters()">
                <div class="relative w-72">
                    <span
                        class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                        aria-hidden="true"
                    >
                        search
                    </span>
                    <input
                        v-model="searchInput"
                        type="search"
                        placeholder="Cari no. penawaran, inquiry, klien..."
                        aria-label="Cari penawaran harga"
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

        <!-- Table / Empty State -->
        <section
            v-if="quotations.length === 0"
            class="bg-surface border border-border rounded-sm p-12 text-center flex flex-col items-center gap-3"
        >
            <span class="material-symbols-outlined text-[36px] text-muted" aria-hidden="true">request_quote</span>
            <h2 class="font-title text-title-lg text-on-surface">Tidak ada penawaran harga ditemukan</h2>
            <p class="font-body text-body-md text-secondary max-w-lg">
                Belum ada dokumen penawaran yang cocok dengan filter aktif, atau Anda dapat mulai menyusun penawaran baru dari Inquiry pelanggan.
            </p>
            <Link
                href="/admin/quotations/create"
                class="mt-1 inline-flex items-center gap-1.5 px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                <span>Buat Penawaran Harga</span>
            </Link>
        </section>

        <section v-else class="bg-surface border border-border rounded-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-surface-container border-b border-border">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-label text-label-sm text-secondary uppercase">
                                No. Penawaran
                            </th>
                            <th scope="col" class="px-4 py-3 font-label text-label-sm text-secondary uppercase">
                                Inquiry Sumber
                            </th>
                            <th scope="col" class="px-4 py-3 font-label text-label-sm text-secondary uppercase">
                                Pelanggan / Instansi
                            </th>
                            <th scope="col" class="px-4 py-3 font-label text-label-sm text-secondary uppercase">
                                Layanan &amp; Item
                            </th>
                            <th scope="col" class="px-4 py-3 font-label text-label-sm text-secondary uppercase text-right">
                                Total Penawaran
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
                            v-for="item in quotations"
                            :key="item.id"
                            class="hover:bg-surface-container transition-colors duration-state-change"
                        >
                            <td class="px-4 py-3.5 align-top">
                                <Link
                                    :href="`/admin/quotations/${item.id}`"
                                    class="font-mono text-mono-sm text-on-surface font-semibold hover:underline block"
                                >
                                    {{ item.quotation_number }}
                                </Link>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span
                                        v-if="item.revision_number > 1"
                                        class="px-1.5 py-0.2 bg-surface-container border border-border rounded-xs font-mono text-label-sm text-secondary"
                                    >
                                        Rev. {{ item.revision_number }}
                                    </span>
                                    <span class="font-mono text-label-sm text-muted tabular-nums">
                                        s.d. {{ item.valid_until || '—' }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 align-top">
                                <Link
                                    v-if="item.inquiry_id"
                                    :href="`/admin/inquiries/${item.inquiry_id}`"
                                    class="font-mono text-mono-sm text-on-surface underline"
                                >
                                    {{ item.inquiry_reference }}
                                </Link>
                                <span v-else class="font-mono text-mono-sm text-muted">—</span>
                            </td>

                            <td class="px-4 py-3.5 align-top">
                                <p class="font-body text-body-md text-on-surface font-medium">
                                    {{ item.customer_organization || item.customer_name }}
                                </p>
                                <p v-if="item.customer_organization" class="font-body text-body-sm text-secondary">
                                    PIC: {{ item.customer_name }}
                                </p>
                            </td>

                            <td class="px-4 py-3.5 align-top">
                                <p class="font-body text-body-md text-on-surface">{{ item.service_name }}</p>
                                <p class="font-mono text-label-sm text-muted tabular-nums">
                                    {{ item.items_count }} item rincian
                                </p>
                            </td>

                            <td class="px-4 py-3.5 align-top text-right font-mono text-mono-sm text-on-surface font-semibold tabular-nums">
                                {{ item.formatted_total }}
                            </td>

                            <td class="px-4 py-3.5 align-top">
                                <span
                                    :class="[
                                        'inline-flex items-center px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                                        statusBadgeClass(item.status),
                                    ]"
                                >
                                    {{ item.status_label }}
                                </span>
                            </td>

                            <td class="px-4 py-3.5 align-top text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <a
                                        :href="`/admin/quotations/${item.id}/pdf`"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        title="Pratinjau PDF"
                                        class="px-2.5 py-1 border border-border bg-surface text-on-surface rounded-sm font-label text-label-sm hover:border-deep-black"
                                    >
                                        PDF
                                    </a>
                                    <Link
                                        v-if="item.is_editable"
                                        :href="`/admin/quotations/${item.id}/edit`"
                                        class="px-2.5 py-1 border border-outline bg-surface text-on-surface rounded-sm font-label text-label-sm hover:border-deep-black"
                                    >
                                        Edit
                                    </Link>
                                    <Link
                                        :href="`/admin/quotations/${item.id}`"
                                        class="px-3 py-1 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary"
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