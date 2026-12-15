<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../../composables/useViewportLayout';
import AdminDesktopLayout from '../../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    customers: {
        type: Array,
        default: () => [],
    },
    typeOptions: {
        type: Object,
        default: () => ({}),
    },
    typeCounts: {
        type: Object,
        default: () => ({}),
    },
    statusCounts: {
        type: Object,
        default: () => ({ active: 0, inactive: 0 }),
    },
    filters: {
        type: Object,
        default: () => ({ search: '', type: '', status: '' }),
    },
});

const page = usePage();
const { isMobileLayout } = useViewportLayout(1024);

const flashStatus = computed(() => page.props.flash?.status ?? '');
const searchInput = ref(props.filters.search || '');
const showCreateForm = ref(false);
const selectedCustomerId = ref(props.customers[0]?.id ?? null);

watch(
    () => props.customers,
    (list) => {
        if (!list.some((item) => item.id === selectedCustomerId.value)) {
            selectedCustomerId.value = list[0]?.id ?? null;
        }
    }
);

const selectedCustomer = computed(
    () => props.customers.find((item) => item.id === selectedCustomerId.value) ?? props.customers[0] ?? null
);

const totalAllCount = computed(() =>
    Object.values(props.typeCounts).reduce((sum, count) => sum + Number(count || 0), 0)
);

const typeTabs = computed(() => [
    { key: '', label: 'Semua', count: totalAllCount.value },
    ...Object.entries(props.typeOptions).map(([key, label]) => ({
        key,
        label,
        count: Number(props.typeCounts[key] || 0),
    })),
]);

const defaultCustomerType = computed(() => Object.keys(props.typeOptions)[0] || 'individual');

const createForm = useForm({
    customer_type: defaultCustomerType.value,
    name: '',
    organization_name: '',
    whatsapp: '',
    email: '',
    address: '',
    notes: '',
    status: 'active',
    allow_duplicate: false,
});

const requiresOrganization = computed(() => createForm.customer_type !== 'individual');

const hasDuplicateWarning = computed(() => {
    const msg = String(createForm.errors.whatsapp || '');
    return msg.includes('sudah terdaftar') || msg.includes('konfirmasi');
});

const toggleCreatePanel = () => {
    showCreateForm.value = !showCreateForm.value;
    if (!showCreateForm.value) {
        createForm.clearErrors();
    }
};

const submitCreateCustomer = () => {
    createForm.post('/admin/customers', {
        preserveScroll: true,
        onSuccess: () => {
            showCreateForm.value = false;
            createForm.reset();
            createForm.customer_type = defaultCustomerType.value;
            createForm.status = 'active';
            createForm.allow_duplicate = false;
        },
    });
};

const applyFilters = (overrides = {}) => {
    const query = {
        type: overrides.type !== undefined ? overrides.type : props.filters.type || '',
        status: overrides.status !== undefined ? overrides.status : props.filters.status || '',
        search: overrides.search !== undefined ? overrides.search : searchInput.value.trim(),
    };

    const cleanQuery = Object.fromEntries(
        Object.entries(query).filter(([, value]) => value !== '' && value !== null)
    );

    router.get('/admin/customers', cleanQuery, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const selectTypeTab = (typeKey) => {
    applyFilters({ type: typeKey });
};

const selectStatusFilter = (statusKey) => {
    applyFilters({ status: statusKey });
};

const toggleCustomerStatus = (customer) => {
    router.patch(
        `/admin/customers/${customer.id}/toggle-status`,
        {},
        { preserveScroll: true }
    );
};

const typeBadgeClass = (type) => {
    switch (type) {
        case 'company':
            return 'bg-surface-inverse text-on-surface-inverse';
        case 'school':
        case 'institution':
            return 'border border-outline bg-surface text-on-surface';
        case 'umkm':
            return 'border border-border bg-surface-container text-secondary';
        case 'organization':
            return 'border border-outline border-dashed bg-surface text-on-surface';
        default:
            return 'border border-border bg-surface text-secondary';
    }
};

const getInitials = (text) => {
    const words = String(text || 'PL')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    if (words.length === 0) {
        return 'PL';
    }
    if (words.length === 1) {
        return words[0].slice(0, 2).toUpperCase();
    }
    return (words[0][0] + words[1][0]).toUpperCase();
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
    <Head title="Manajemen Pelanggan" />

    <!-- ADMIN MOBILE PWA LAYOUT -->
    <AdminMobileLayout v-if="isMobileLayout">
        <div
            v-if="flashStatus"
            role="status"
            class="bg-surface border border-deep-black rounded-sm p-3 font-body text-body-sm text-on-surface"
        >
            {{ flashStatus }}
        </div>

        <!-- Page Title, Create Trigger & Search -->
        <section class="flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <h1 class="font-headline text-headline-lg-mobile text-on-surface">Direktori Pelanggan</h1>
                <button
                    type="button"
                    class="px-2.5 py-1 bg-primary text-on-primary rounded-sm font-label text-label-sm"
                    @click="toggleCreatePanel"
                >
                    {{ showCreateForm ? 'Tutup Form' : '+ Baru' }}
                </button>
            </div>

            <!-- Mobile Create Customer Form -->
            <form
                v-if="showCreateForm"
                class="bg-surface border-2 border-primary rounded-sm p-4 flex flex-col gap-3"
                @submit.prevent="submitCreateCustomer"
            >
                <div class="flex items-center justify-between border-b border-border pb-2">
                    <h2 class="font-title text-title-md text-on-surface">Tambah Pelanggan Baru</h2>
                    <span class="font-mono text-label-sm text-muted">Manual</span>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="m-customer-type" class="font-label text-label-sm text-on-surface">Jenis Pelanggan *</label>
                    <select
                        id="m-customer-type"
                        v-model="createForm.customer_type"
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                    >
                        <option v-for="(label, key) in typeOptions" :key="key" :value="key">
                            {{ label }}
                        </option>
                    </select>
                    <p v-if="createForm.errors.customer_type" class="font-body text-body-sm text-on-surface underline">
                        {{ createForm.errors.customer_type }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="m-customer-name" class="font-label text-label-sm text-on-surface">Nama PIC / Pelanggan *</label>
                    <input
                        id="m-customer-name"
                        v-model="createForm.name"
                        type="text"
                        required
                        placeholder="Contoh: Hendra Wijaya"
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                    >
                    <p v-if="createForm.errors.name" class="font-body text-body-sm text-on-surface underline">
                        {{ createForm.errors.name }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="m-customer-org" class="font-label text-label-sm text-on-surface">
                        Nama Instansi / Usaha {{ requiresOrganization ? '*' : '(Opsional)' }}
                    </label>
                    <input
                        id="m-customer-org"
                        v-model="createForm.organization_name"
                        type="text"
                        :required="requiresOrganization"
                        placeholder="Contoh: PT Nusantara Karya"
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                    >
                    <p v-if="createForm.errors.organization_name" class="font-body text-body-sm text-on-surface underline">
                        {{ createForm.errors.organization_name }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="m-customer-wa" class="font-label text-label-sm text-on-surface">Nomor WhatsApp *</label>
                    <input
                        id="m-customer-wa"
                        v-model="createForm.whatsapp"
                        type="text"
                        required
                        placeholder="0812-3456-7890"
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                    >
                    <p v-if="createForm.errors.whatsapp" class="font-body text-body-sm text-on-surface underline">
                        {{ createForm.errors.whatsapp }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="m-customer-email" class="font-label text-label-sm text-on-surface">Email (Opsional)</label>
                    <input
                        id="m-customer-email"
                        v-model="createForm.email"
                        type="email"
                        placeholder="nama@domain.id"
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                    >
                    <p v-if="createForm.errors.email" class="font-body text-body-sm text-on-surface underline">
                        {{ createForm.errors.email }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="m-customer-address" class="font-label text-label-sm text-on-surface">Domisili / Alamat (Opsional)</label>
                    <input
                        id="m-customer-address"
                        v-model="createForm.address"
                        type="text"
                        placeholder="Kota / Kabupaten"
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                    >
                </div>

                <div
                    v-if="hasDuplicateWarning || createForm.allow_duplicate"
                    class="p-3 border border-dashed border-primary bg-surface-container rounded-sm flex flex-col gap-2"
                >
                    <p class="font-label text-label-sm text-on-surface">
                        Konfirmasi Duplikasi Kontak (Tanpa Auto-Merge)
                    </p>
                    <label class="flex items-start gap-2 font-body text-body-sm text-secondary">
                        <input
                            v-model="createForm.allow_duplicate"
                            type="checkbox"
                            class="mt-1 accent-primary"
                        >
                        <span>Saya mengonfirmasi pembuatan profil pelanggan terpisah meskipun nomor WhatsApp atau email sudah terdaftar.</span>
                    </label>
                </div>

                <button
                    type="submit"
                    :disabled="createForm.processing"
                    class="w-full py-2.5 bg-primary text-on-primary rounded-sm font-label text-label-md disabled:opacity-50"
                >
                    {{ createForm.processing ? 'Menyimpan...' : 'Simpan Profil Pelanggan' }}
                </button>
            </form>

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
                    placeholder="Cari nama, WhatsApp, atau email..."
                    aria-label="Cari pelanggan"
                    class="w-full bg-surface text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                >
            </form>

            <!-- Horizontal Scroll Type Chips -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <button
                    v-for="tab in typeTabs"
                    :key="tab.key || 'all'"
                    type="button"
                    :class="[
                        'px-3 py-1.5 rounded-sm font-label text-label-sm whitespace-nowrap transition-colors duration-state-change',
                        (filters.type || '') === tab.key
                            ? 'bg-primary text-on-primary'
                            : 'border border-border bg-surface text-secondary hover:text-on-surface',
                    ]"
                    @click="selectTypeTab(tab.key)"
                >
                    {{ tab.label }} ({{ tab.count }})
                </button>
            </div>
        </section>

        <!-- Empty State -->
        <section
            v-if="customers.length === 0"
            class="bg-surface border border-border rounded-sm p-6 text-center flex flex-col gap-2"
        >
            <p class="font-title text-title-md text-on-surface">Belum ada data pelanggan</p>
            <p class="font-body text-body-sm text-secondary">
                Tambahkan profil pelanggan baru atau ubah kata kunci pencarian untuk menampilkan direktori.
            </p>
        </section>

        <template v-else>
            <!-- Selected Customer Profile Card -->
            <section
                v-if="selectedCustomer"
                class="bg-surface border-2 border-primary rounded-sm p-4 flex flex-col gap-4"
            >
                <div class="flex items-start justify-between gap-2 pb-3 border-b border-border">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 bg-surface-inverse text-on-surface-inverse rounded-sm flex items-center justify-center font-display text-title-md shrink-0">
                            {{ getInitials(selectedCustomer.display_title) }}
                        </div>
                        <div class="flex flex-col min-w-0">
                            <span class="font-mono text-mono-sm text-muted">{{ selectedCustomer.customer_code }}</span>
                            <h2 class="font-title text-title-lg text-on-surface truncate">
                                {{ selectedCustomer.display_title }}
                            </h2>
                        </div>
                    </div>
                    <span
                        :class="[
                            'px-2 py-0.5 rounded-xs font-label text-label-sm shrink-0',
                            typeBadgeClass(selectedCustomer.customer_type),
                        ]"
                    >
                        {{ selectedCustomer.customer_type_label }}
                    </span>
                </div>

                <div class="flex flex-col gap-2 bg-surface-container p-3 rounded-sm border border-border font-body text-body-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-muted">WhatsApp:</span>
                        <span class="font-mono text-mono-sm text-on-surface tabular-nums">
                            {{ selectedCustomer.whatsapp }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-muted">Email:</span>
                        <span class="font-mono text-mono-sm text-on-surface truncate">
                            {{ selectedCustomer.email || '—' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-muted">Aktivitas:</span>
                        <span class="font-mono text-mono-sm text-on-surface tabular-nums">
                            {{ selectedCustomer.orders_count }} Pesanan • {{ selectedCustomer.inquiries_count }} Permintaan
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <Link
                        :href="`/admin/customers/${selectedCustomer.id}`"
                        class="bg-primary text-on-primary rounded-sm py-2 px-3 font-label text-label-sm text-center"
                    >
                        Detail &amp; Edit Profil
                    </Link>
                    <a
                        v-if="whatsappLink(selectedCustomer.whatsapp)"
                        :href="whatsappLink(selectedCustomer.whatsapp)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="border border-outline bg-surface text-on-surface rounded-sm py-2 px-3 font-label text-label-sm text-center"
                    >
                        Chat WhatsApp
                    </a>
                </div>
            </section>

            <!-- Sibling Customer Cards -->
            <section v-if="customers.length > 1" class="flex flex-col gap-2.5">
                <Link
                    v-for="item in customers.slice(1)"
                    :key="item.id"
                    :href="`/admin/customers/${item.id}`"
                    class="bg-surface border border-border rounded-sm p-4 flex items-center justify-between gap-3 hover:border-deep-black transition-colors duration-state-change"
                >
                    <div class="flex flex-col gap-0.5 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono text-mono-sm text-muted">{{ item.customer_code }}</span>
                            <span
                                :class="[
                                    'px-2 py-0.5 rounded-xs font-label text-label-sm',
                                    typeBadgeClass(item.customer_type),
                                ]"
                            >
                                {{ item.customer_type_label }}
                            </span>
                            <span
                                v-if="item.status === 'inactive'"
                                class="px-1.5 py-0.5 border border-dashed border-outline rounded-xs font-mono text-label-sm text-muted"
                            >
                                Nonaktif
                            </span>
                        </div>
                        <p class="font-title text-title-md text-on-surface truncate">{{ item.display_title }}</p>
                        <span class="font-mono text-label-sm text-muted tabular-nums">
                            {{ item.whatsapp }} • {{ item.orders_count }} Pesanan • {{ item.inquiries_count }} Permintaan
                        </span>
                    </div>
                    <span class="material-symbols-outlined text-[20px] text-muted shrink-0" aria-hidden="true">
                        chevron_right
                    </span>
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

        <!-- Module Header & Filter Tabs -->
        <div class="flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div>
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">Manajemen Pelanggan</span>
                    <h1 class="font-headline text-headline-lg text-on-surface mt-0.5 text-balance">
                        Direktori Pelanggan &amp; Riwayat Transaksi
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-3">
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
                                placeholder="Cari nama, WhatsApp, email..."
                                aria-label="Cari pelanggan"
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

                    <div class="flex items-center gap-2 border border-border bg-surface px-3 py-1.5 rounded-sm">
                        <span class="material-symbols-outlined text-[16px] text-on-surface" aria-hidden="true">verified_user</span>
                        <span class="font-mono text-mono-sm text-on-surface tabular-nums">
                            {{ totalAllCount }} Pelanggan Terdaftar
                        </span>
                    </div>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-gutter-md py-2 font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                        @click="toggleCreatePanel"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">
                            {{ showCreateForm ? 'close' : 'person_add' }}
                        </span>
                        <span>{{ showCreateForm ? 'Tutup Form' : 'Tambah Pelanggan' }}</span>
                    </button>
                </div>
            </div>

            <!-- Collapsible Create Customer Card -->
            <form
                v-if="showCreateForm"
                class="bg-surface border-2 border-primary rounded-sm p-6 flex flex-col gap-5"
                @submit.prevent="submitCreateCustomer"
            >
                <div class="flex items-center justify-between border-b border-border pb-3">
                    <div>
                        <h2 class="font-title text-title-lg text-on-surface">Tambah Profil Pelanggan Baru</h2>
                        <p class="font-body text-body-sm text-secondary">
                            Sistem memeriksa duplikasi WhatsApp/email secara otomatis tanpa menggabungkan profil tanpa konfirmasi.
                        </p>
                    </div>
                    <span class="font-mono text-mono-sm text-muted">Kode Otomatis (CST-XXXX)</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="flex flex-col gap-1">
                        <label for="d-customer-type" class="font-label text-label-sm text-on-surface">
                            Jenis Pelanggan *
                        </label>
                        <select
                            id="d-customer-type"
                            v-model="createForm.customer_type"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                            <option v-for="(label, key) in typeOptions" :key="key" :value="key">
                                {{ label }}
                            </option>
                        </select>
                        <p v-if="createForm.errors.customer_type" class="font-body text-body-sm text-on-surface underline">
                            {{ createForm.errors.customer_type }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="d-customer-name" class="font-label text-label-sm text-on-surface">
                            Nama PIC / Pelanggan *
                        </label>
                        <input
                            id="d-customer-name"
                            v-model="createForm.name"
                            type="text"
                            required
                            placeholder="Contoh: Hendra Wijaya"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                        <p v-if="createForm.errors.name" class="font-body text-body-sm text-on-surface underline">
                            {{ createForm.errors.name }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="d-customer-org" class="font-label text-label-sm text-on-surface">
                            Nama Instansi / Usaha {{ requiresOrganization ? '*' : '(Opsional)' }}
                        </label>
                        <input
                            id="d-customer-org"
                            v-model="createForm.organization_name"
                            type="text"
                            :required="requiresOrganization"
                            placeholder="Contoh: PT Nusantara Karya Mandiri"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                        <p v-if="createForm.errors.organization_name" class="font-body text-body-sm text-on-surface underline">
                            {{ createForm.errors.organization_name }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="d-customer-wa" class="font-label text-label-sm text-on-surface">
                            Nomor WhatsApp *
                        </label>
                        <input
                            id="d-customer-wa"
                            v-model="createForm.whatsapp"
                            type="text"
                            required
                            placeholder="0812-3456-7890"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                        <p v-if="createForm.errors.whatsapp" class="font-body text-body-sm text-on-surface underline">
                            {{ createForm.errors.whatsapp }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="d-customer-email" class="font-label text-label-sm text-on-surface">
                            Email Resmi (Opsional)
                        </label>
                        <input
                            id="d-customer-email"
                            v-model="createForm.email"
                            type="email"
                            placeholder="operasional@domain.id"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                        <p v-if="createForm.errors.email" class="font-body text-body-sm text-on-surface underline">
                            {{ createForm.errors.email }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="d-customer-address" class="font-label text-label-sm text-on-surface">
                            Domisili / Alamat (Opsional)
                        </label>
                        <input
                            id="d-customer-address"
                            v-model="createForm.address"
                            type="text"
                            placeholder="Contoh: Bogor, Jawa Barat"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                    </div>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="d-customer-notes" class="font-label text-label-sm text-on-surface">
                        Catatan Internal Studio (Opsional)
                    </label>
                    <textarea
                        id="d-customer-notes"
                        v-model="createForm.notes"
                        rows="2"
                        placeholder="Catatan preferensi komunikasi, termin dokumen, atau keterangan PIC..."
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                    />
                </div>

                <div
                    v-if="hasDuplicateWarning || createForm.allow_duplicate"
                    class="p-4 border-2 border-dashed border-primary bg-surface-container rounded-sm flex flex-col gap-2"
                >
                    <span class="font-label text-label-md text-on-surface">
                        Konfirmasi Eksplisit Profil Terpisah (Tanpa Auto-Merge)
                    </span>
                    <label class="flex items-start gap-2.5 font-body text-body-sm text-secondary cursor-pointer">
                        <input
                            v-model="createForm.allow_duplicate"
                            type="checkbox"
                            class="mt-0.5 accent-primary"
                        >
                        <span>
                            Saya mengonfirmasi ingin menyimpan data ini sebagai profil pelanggan terpisah meskipun nomor WhatsApp atau email sudah terdaftar pada profil lain.
                        </span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-border pt-4">
                    <button
                        type="button"
                        class="px-4 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md hover:border-deep-black"
                        @click="toggleCreatePanel"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="createForm.processing"
                        class="px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50"
                    >
                        {{ createForm.processing ? 'Menyimpan...' : 'Simpan Profil Pelanggan' }}
                    </button>
                </div>
            </form>

            <!-- Type Tabs & Status Filter -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-border">
                <div role="tablist" aria-label="Filter Tipe Pelanggan" class="flex items-center gap-6 overflow-x-auto">
                    <button
                        v-for="tab in typeTabs"
                        :key="tab.key || 'all'"
                        type="button"
                        role="tab"
                        :aria-selected="(filters.type || '') === tab.key"
                        :class="[
                            'pb-2.5 border-b-2 font-label text-label-md whitespace-nowrap transition-colors duration-state-change',
                            (filters.type || '') === tab.key
                                ? 'border-primary text-on-surface'
                                : 'border-transparent text-muted hover:text-on-surface',
                        ]"
                        @click="selectTypeTab(tab.key)"
                    >
                        {{ tab.label }} ({{ tab.count }})
                    </button>
                </div>

                <div class="flex items-center gap-1.5 pb-2">
                    <button
                        type="button"
                        :class="[
                            'px-2.5 py-1 rounded-xs font-label text-label-sm border',
                            (filters.status || '') === ''
                                ? 'bg-primary text-on-primary border-primary'
                                : 'bg-surface text-secondary border-border hover:border-deep-black',
                        ]"
                        @click="selectStatusFilter('')"
                    >
                        Semua
                    </button>
                    <button
                        type="button"
                        :class="[
                            'px-2.5 py-1 rounded-xs font-label text-label-sm border',
                            filters.status === 'active'
                                ? 'bg-primary text-on-primary border-primary'
                                : 'bg-surface text-secondary border-border hover:border-deep-black',
                        ]"
                        @click="selectStatusFilter('active')"
                    >
                        Aktif ({{ statusCounts.active || 0 }})
                    </button>
                    <button
                        type="button"
                        :class="[
                            'px-2.5 py-1 rounded-xs font-label text-label-sm border',
                            filters.status === 'inactive'
                                ? 'bg-primary text-on-primary border-primary'
                                : 'bg-surface text-secondary border-border hover:border-deep-black',
                        ]"
                        @click="selectStatusFilter('inactive')"
                    >
                        Nonaktif ({{ statusCounts.inactive || 0 }})
                    </button>
                </div>
            </div>
        </div>

        <!-- EMPTY STATE -->
        <div
            v-if="customers.length === 0"
            class="bg-surface border border-border rounded-sm p-10 text-center flex flex-col items-center gap-2"
        >
            <span class="material-symbols-outlined text-[32px] text-muted" aria-hidden="true">groups</span>
            <h2 class="font-title text-title-lg text-on-surface">Belum ada pelanggan yang sesuai</h2>
            <p class="font-body text-body-md text-secondary max-w-md">
                Tambahkan profil pelanggan baru melalui tombol di kanan atas atau reset filter pencarian saat ini.
            </p>
        </div>

        <!-- MASTER-DETAIL WORKSPACE -->
        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Customer Directory List (4 cols) -->
            <section class="lg:col-span-4 bg-surface border border-border rounded-sm overflow-hidden">
                <div class="px-4 py-3 border-b border-border bg-surface-container flex items-center justify-between">
                    <span class="font-label text-label-md text-on-surface">Daftar Pelanggan</span>
                    <span class="font-mono text-mono-sm text-muted tabular-nums">
                        Menampilkan {{ customers.length }}
                    </span>
                </div>
                <div class="divide-y divide-border">
                    <button
                        v-for="item in customers"
                        :key="item.id"
                        type="button"
                        :class="[
                            'w-full text-left p-4 flex flex-col gap-1.5 transition-colors duration-state-change',
                            selectedCustomer?.id === item.id
                                ? 'bg-surface-container border-l-4 border-primary'
                                : 'bg-surface hover:bg-surface-container',
                        ]"
                        @click="selectedCustomerId = item.id"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span
                                :class="[
                                    'font-mono text-mono-sm',
                                    selectedCustomer?.id === item.id ? 'text-on-surface font-semibold' : 'text-muted',
                                ]"
                            >
                                {{ item.customer_code }}
                            </span>
                            <div class="flex items-center gap-1.5">
                                <span
                                    v-if="item.status === 'inactive'"
                                    class="px-1.5 py-0.5 border border-dashed border-outline rounded-xs font-mono text-label-sm text-muted"
                                >
                                    Nonaktif
                                </span>
                                <span
                                    :class="[
                                        'px-2 py-0.5 rounded-xs font-label text-label-sm',
                                        typeBadgeClass(item.customer_type),
                                    ]"
                                >
                                    {{ item.customer_type_label }}
                                </span>
                            </div>
                        </div>
                        <p class="font-title text-title-md text-on-surface">{{ item.display_title }}</p>
                        <p class="font-body text-body-sm text-secondary tabular-nums">{{ item.whatsapp }}</p>
                        <div class="flex items-center justify-between text-muted font-mono text-label-sm pt-1 tabular-nums">
                            <span>{{ item.orders_count }} Pesanan • {{ item.inquiries_count }} Permintaan</span>
                            <span v-if="item.latest_inquiry_at">{{ item.latest_inquiry_at }}</span>
                        </div>
                    </button>
                </div>
            </section>

            <!-- Right: Selected Customer Profile & Summary (8 cols) -->
            <section v-if="selectedCustomer" class="lg:col-span-8 flex flex-col gap-6">
                <div class="bg-surface border border-border rounded-sm p-6 flex flex-col gap-6">
                    <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-border">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 bg-surface-inverse text-on-surface-inverse rounded-sm flex items-center justify-center font-display text-headline-sm shrink-0">
                                {{ getInitials(selectedCustomer.display_title) }}
                            </div>
                            <div class="flex flex-col gap-1">
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <span class="font-mono text-mono-sm text-muted">{{ selectedCustomer.customer_code }}</span>
                                    <span
                                        :class="[
                                            'px-2 py-0.5 rounded-xs font-label text-label-sm',
                                            typeBadgeClass(selectedCustomer.customer_type),
                                        ]"
                                    >
                                        {{ selectedCustomer.customer_type_label }}
                                    </span>
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1 px-2 py-0.5 border rounded-xs font-label text-label-sm',
                                            selectedCustomer.status === 'active'
                                                ? 'border-outline bg-surface-container text-on-surface'
                                                : 'border-dashed border-outline bg-surface text-muted',
                                        ]"
                                    >
                                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">
                                            {{ selectedCustomer.status === 'active' ? 'check_circle' : 'block' }}
                                        </span>
                                        <span>{{ selectedCustomer.status === 'active' ? 'Profil Aktif' : 'Profil Nonaktif' }}</span>
                                    </span>
                                </div>
                                <h2 class="font-headline text-headline-md text-on-surface">
                                    {{ selectedCustomer.display_title }}
                                </h2>
                                <p class="font-body text-body-sm text-muted">
                                    PIC: {{ selectedCustomer.name }} • Terdaftar {{ selectedCustomer.created_at_formatted }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 border border-border bg-surface text-on-surface rounded-sm px-3 py-2 font-label text-label-md hover:border-deep-black"
                                @click="toggleCustomerStatus(selectedCustomer)"
                            >
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">
                                    {{ selectedCustomer.status === 'active' ? 'person_off' : 'person_check' }}
                                </span>
                                <span>{{ selectedCustomer.status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                            </button>

                            <Link
                                :href="`/admin/customers/${selectedCustomer.id}`"
                                class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-3.5 py-2 font-label text-label-md hover:bg-secondary"
                            >
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>
                                <span>Detail &amp; Edit Profil</span>
                            </Link>
                        </div>
                    </div>

                    <!-- Contact & Identity Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="p-3.5 bg-surface-container border border-border rounded-sm flex flex-col gap-1">
                            <span class="font-mono text-label-sm text-muted uppercase">Nomor WhatsApp</span>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-body text-body-md text-on-surface tabular-nums">
                                    {{ selectedCustomer.whatsapp }}
                                </span>
                                <a
                                    v-if="whatsappLink(selectedCustomer.whatsapp)"
                                    :href="whatsappLink(selectedCustomer.whatsapp)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    title="Buka WhatsApp"
                                    class="text-on-surface hover:text-secondary"
                                >
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chat</span>
                                </a>
                            </div>
                        </div>

                        <div class="p-3.5 bg-surface-container border border-border rounded-sm flex flex-col gap-1">
                            <span class="font-mono text-label-sm text-muted uppercase">Email Resmi</span>
                            <span class="font-body text-body-md text-on-surface break-all">
                                {{ selectedCustomer.email || '—' }}
                            </span>
                        </div>

                        <div class="p-3.5 bg-surface-container border border-border rounded-sm flex flex-col gap-1">
                            <span class="font-mono text-label-sm text-muted uppercase">Domisili / Alamat</span>
                            <span class="font-body text-body-md text-on-surface">
                                {{ selectedCustomer.address || '—' }}
                            </span>
                        </div>
                    </div>

                    <!-- Summary Metrics (3 Columns) -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="p-4 border border-border rounded-sm flex flex-col gap-1">
                            <span class="font-label text-label-sm text-muted uppercase">Permintaan Masuk</span>
                            <span class="font-display text-headline-md text-on-surface tabular-nums">
                                {{ selectedCustomer.inquiries_count }} Permintaan
                            </span>
                            <span class="font-body text-body-sm text-secondary">
                                {{ selectedCustomer.latest_inquiry_at ? `Terakhir ${selectedCustomer.latest_inquiry_at}` : 'Belum ada pengajuan' }}
                            </span>
                        </div>

                        <div class="p-4 border border-border rounded-sm flex flex-col gap-1">
                            <span class="font-label text-label-sm text-muted uppercase">Penawaran Harga</span>
                            <span class="font-display text-headline-md text-on-surface tabular-nums">
                                {{ selectedCustomer.quotations_count }} Penawaran
                            </span>
                            <span class="font-body text-body-sm text-secondary">Dokumen penawaran terkait</span>
                        </div>

                        <div class="p-4 border border-border rounded-sm flex flex-col gap-1">
                            <span class="font-label text-label-sm text-muted uppercase">Total Pesanan</span>
                            <span class="font-display text-headline-md text-on-surface tabular-nums">
                                {{ selectedCustomer.orders_count }} Pesanan
                            </span>
                            <span class="font-body text-body-sm text-secondary">Riwayat order &amp; perpanjangan</span>
                        </div>
                    </div>

                    <!-- Internal Notes -->
                    <div class="p-3.5 border border-dashed border-outline bg-surface rounded-sm flex items-start gap-3">
                        <span class="material-symbols-outlined text-[18px] text-secondary mt-0.5" aria-hidden="true">
                            sticky_note_2
                        </span>
                        <div class="flex flex-col gap-0.5">
                            <span class="font-label text-label-sm text-on-surface uppercase">Catatan Internal Studio</span>
                            <p class="font-body text-body-sm text-secondary text-pretty">
                                {{ selectedCustomer.notes || 'Belum ada catatan internal studio untuk profil pelanggan ini.' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-border">
                        <span class="font-mono text-label-sm text-muted">
                            WhatsApp Ternormalisasi: {{ selectedCustomer.whatsapp_normalized }}
                        </span>
                        <Link
                            :href="`/admin/customers/${selectedCustomer.id}`"
                            class="inline-flex items-center gap-1 font-label text-label-md text-on-surface underline"
                        >
                            <span>Buka Riwayat Lengkap &amp; Ubah Data</span>
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                        </Link>
                    </div>
                </div>
            </section>
        </div>
    </AdminDesktopLayout>
</template>