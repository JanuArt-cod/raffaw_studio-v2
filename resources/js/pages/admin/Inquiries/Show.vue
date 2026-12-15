<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../../composables/useViewportLayout';
import AdminDesktopLayout from '../../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    inquiry: {
        type: Object,
        required: true,
    },
    candidateCustomers: {
        type: Array,
        default: () => [],
    },
    statusOptions: {
        type: Object,
        default: () => ({}),
    },
    customerTypes: {
        type: Object,
        default: () => ({}),
    },
    quotations: {
        type: Array,
        default: () => [],
    },
});

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();

const flashStatus = computed(() => page.props.flash?.status ?? null);
const authUser = computed(() => page.props.auth?.user ?? null);
const authPermissions = computed(() => page.props.auth?.permissions ?? []);

const hasPermission = (permissionKey) => {
    if (!permissionKey) {
        return true;
    }

    if (authUser.value?.is_super_admin || authPermissions.value.includes('*')) {
        return true;
    }

    return authPermissions.value.includes(permissionKey);
};

const canViewQuotations = computed(() => hasPermission('quotations.view'));
const canCreateQuotation = computed(
    () => hasPermission('quotations.create') && props.inquiry.status !== 'ditutup'
);

const whatsappHref = computed(() => {
    const raw = props.inquiry.submitted_whatsapp_normalized || props.inquiry.submitted_whatsapp || '';
    const digits = String(raw).replace(/\D+/g, '');
    if (!digits) {
        return null;
    }

    const normalized = digits.startsWith('0')
        ? `62${digits.slice(1)}`
        : digits.startsWith('8')
          ? `62${digits}`
          : digits;

    const greeting = `Halo ${props.inquiry.submitted_name}, kami dari Raffaw Studio menindaklanjuti pengajuan layanan "${props.inquiry.service_name_snapshot}" dengan nomor referensi ${props.inquiry.reference_number}.`;
    return `https://wa.me/${normalized}?text=${encodeURIComponent(greeting)}`;
});

const statusBadgeClass = (status) => {
    switch (status) {
        case 'baru':
            return 'border-deep-black bg-surface text-on-surface';
        case 'ditinjau':
        case 'dihubungi':
            return 'border-outline bg-surface-container text-on-surface';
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

const matchBadgeMeta = computed(() => {
    switch (props.inquiry.customer_match_status) {
        case 'linked':
            return {
                label: 'Pelanggan Tertaut',
                badgeClass: 'border-primary bg-primary text-on-primary',
                icon: 'verified_user',
            };
        case 'needs_review':
            return {
                label: 'Perlu Tinjauan Duplikasi',
                badgeClass: 'border-deep-black bg-surface text-on-surface',
                icon: 'person_search',
            };
        default:
            return {
                label: 'Belum Tertaut Pelanggan',
                badgeClass: 'border-dashed border-outline bg-surface text-secondary',
                icon: 'person_off',
            };
    }
});

// Form 1: Pembaruan Status Permintaan
const statusForm = useForm({
    status: props.inquiry.status,
    note: '',
    closed_reason: props.inquiry.closed_reason || '',
});

watch(
    () => props.inquiry,
    (latest) => {
        statusForm.status = latest.status;
        statusForm.closed_reason = latest.closed_reason || '';
    }
);

const submitStatusUpdate = () => {
    statusForm.patch(`/admin/inquiries/${props.inquiry.id}/status`, {
        preserveScroll: true,
        onSuccess: () => {
            statusForm.note = '';
        },
    });
};

// Form 2: Penautan Manual ke Pelanggan Lama
const linkCustomerForm = useForm({
    customer_id: props.candidateCustomers[0]?.id ?? '',
    sync_contact: false,
});

const submitLinkCustomer = (customerId = null) => {
    if (customerId !== null) {
        linkCustomerForm.customer_id = customerId;
    }

    if (!linkCustomerForm.customer_id) {
        return;
    }

    linkCustomerForm.post(`/admin/inquiries/${props.inquiry.id}/link-customer`, {
        preserveScroll: true,
    });
};

// Form 3: Pembuatan Profil Pelanggan Baru dari Data Pengajuan
const showCreateCustomerForm = ref(props.candidateCustomers.length === 0);

const createCustomerForm = useForm({
    customer_type: props.inquiry.submitted_customer_type || 'individual',
    name: props.inquiry.submitted_name || '',
    organization_name: props.inquiry.submitted_organization_name || '',
    whatsapp: props.inquiry.submitted_whatsapp || '',
    email: props.inquiry.submitted_email || '',
    address: props.inquiry.submitted_address || '',
});

const requiresOrganization = computed(() =>
    ['school', 'company', 'organization'].includes(createCustomerForm.customer_type)
);

const submitCreateCustomer = () => {
    createCustomerForm.post(`/admin/inquiries/${props.inquiry.id}/create-customer`, {
        preserveScroll: true,
        onSuccess: () => {
            showCreateCustomerForm.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Detail Permintaan ${inquiry.reference_number}`" />

    <!-- ===================================================================== -->
    <!-- ADMIN MOBILE LAYOUT (PWA TARGET)                                      -->
    <!-- ===================================================================== -->
    <AdminMobileLayout v-if="isMobileLayout">
        <!-- Header Navigasi & Identitas Referensi -->
        <div class="flex flex-col gap-3">
            <Link
                href="/admin/inquiries"
                class="inline-flex items-center gap-1.5 font-label text-label-md text-secondary hover:text-on-surface w-fit"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                <span>Kembali ke Permintaan</span>
            </Link>

            <div class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="font-mono text-mono-sm text-muted tabular-nums">
                            {{ inquiry.reference_number }}
                        </span>
                        <h1 class="font-headline text-headline-md text-on-surface mt-0.5">
                            {{ inquiry.service_name_snapshot }}
                        </h1>
                        <p class="font-body text-body-sm text-muted mt-0.5 tabular-nums">
                            Masuk: {{ inquiry.created_at_formatted }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        :class="[
                            'inline-flex items-center px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                            statusBadgeClass(inquiry.status),
                        ]"
                    >
                        {{ inquiry.status_label }}
                    </span>
                    <span
                        :class="[
                            'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                            matchBadgeMeta.badgeClass,
                        ]"
                    >
                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">
                            {{ matchBadgeMeta.icon }}
                        </span>
                        <span>{{ matchBadgeMeta.label }}</span>
                    </span>
                </div>

                <!-- Aksi Cepat Mobile -->
                <div class="pt-2 border-t border-border flex flex-wrap items-center gap-2">
                    <a
                        v-if="whatsappHref"
                        :href="whatsappHref"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-1.5 px-3 py-2 border border-deep-black bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-container transition-colors duration-state-change"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chat</span>
                        <span>WhatsApp</span>
                    </a>

                    <Link
                        v-if="canCreateQuotation"
                        :href="`/admin/quotations/create?inquiry_id=${inquiry.id}`"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">request_quote</span>
                        <span>Buat Penawaran</span>
                    </Link>

                    <button
                        type="button"
                        disabled
                        title="Modul Pesanan aktif pada tahap berikutnya"
                        class="inline-flex items-center justify-center gap-1.5 px-3 py-2 border border-border bg-surface-container text-muted rounded-sm font-label text-label-sm cursor-not-allowed"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">assignment_add</span>
                        <span>Jadikan Pesanan</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Flash Notification -->
        <div
            v-if="flashStatus"
            role="status"
            class="bg-surface-inverse text-on-surface-inverse px-4 py-3 rounded-sm font-body text-body-sm flex items-center gap-2"
        >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
            <span>{{ flashStatus }}</span>
        </div>

        <!-- Penawaran Harga Terkait (Mobile) -->
        <section
            v-if="canViewQuotations && quotations.length > 0"
            aria-label="Penawaran Harga Terkait"
            class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
        >
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-border">
                <h2 class="font-title text-title-md text-on-surface">
                    Penawaran Harga Terkait ({{ quotations.length }})
                </h2>
                <Link
                    v-if="canCreateQuotation"
                    :href="`/admin/quotations/create?inquiry_id=${inquiry.id}`"
                    class="font-label text-label-sm text-on-surface underline"
                >
                    + Buat Baru
                </Link>
            </div>

            <div class="flex flex-col divide-y divide-border">
                <div
                    v-for="item in quotations"
                    :key="item.id"
                    class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3"
                >
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <Link
                                :href="`/admin/quotations/${item.id}`"
                                class="font-mono text-mono-sm text-on-surface font-semibold underline"
                            >
                                {{ item.quotation_number }}
                            </Link>
                            <span class="px-2 py-0.5 border border-border bg-surface-container rounded-xs font-label text-label-sm text-on-surface">
                                {{ item.status_label }}
                            </span>
                        </div>
                        <p class="font-mono text-label-sm text-secondary mt-0.5 tabular-nums">
                            Total: {{ item.formatted_total }}
                            <span v-if="item.valid_until"> • Berlaku s.d. {{ item.valid_until }}</span>
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a
                            :href="`/admin/quotations/${item.id}/pdf`"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="px-2.5 py-1 border border-border bg-surface text-on-surface rounded-sm font-label text-label-sm hover:border-deep-black"
                        >
                            PDF
                        </a>
                        <Link
                            :href="`/admin/quotations/${item.id}`"
                            class="px-2.5 py-1 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary"
                        >
                            Detail
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- Penautan Profil Pelanggan (Mobile) -->
        <section
            aria-label="Profil Pelanggan Terkait"
            class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
        >
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-border">
                <h2 class="font-title text-title-md text-on-surface">Profil Pelanggan</h2>
                <span class="font-mono text-label-sm text-muted">
                    {{ inquiry.customer ? inquiry.customer.customer_code : 'Belum Tertaut' }}
                </span>
            </div>

            <!-- Sudah Tertaut -->
            <div v-if="inquiry.customer" class="flex flex-col gap-2">
                <div class="p-3 bg-surface-container border border-border rounded-sm flex flex-col gap-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-mono-sm text-on-surface font-semibold">
                            {{ inquiry.customer.customer_code }}
                        </span>
                        <span class="px-2 py-0.5 bg-surface border border-border rounded-xs font-label text-label-sm text-secondary">
                            {{ inquiry.customer.customer_type_label }}
                        </span>
                    </div>
                    <p class="font-body text-body-md text-on-surface font-medium">
                        {{ inquiry.customer.display_title }}
                    </p>
                    <p class="font-mono text-label-sm text-secondary tabular-nums">
                        WA: {{ inquiry.customer.whatsapp }}
                        <span v-if="inquiry.customer.email"> • {{ inquiry.customer.email }}</span>
                    </p>
                    <p v-if="inquiry.customer.address" class="font-body text-body-sm text-muted mt-0.5">
                        {{ inquiry.customer.address }}
                    </p>
                </div>

                <Link
                    :href="`/admin/customers/${inquiry.customer.id}`"
                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 border border-deep-black bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-container"
                >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">person</span>
                    <span>Buka Profil Pelanggan</span>
                </Link>
            </div>

            <!-- Belum Tertaut: Kandidat Duplikasi atau Buat Pelanggan Baru -->
            <div v-else class="flex flex-col gap-3">
                <div
                    v-if="candidateCustomers.length > 0"
                    class="p-3 border border-deep-black bg-surface-container rounded-sm flex flex-col gap-2.5"
                >
                    <div class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-[18px] text-on-surface shrink-0 mt-0.5" aria-hidden="true">
                            person_search
                        </span>
                        <div>
                            <p class="font-label text-label-md text-on-surface">
                                Ditemukan {{ candidateCustomers.length }} Kandidat Pelanggan Serupa
                            </p>
                            <p class="font-body text-body-sm text-secondary mt-0.5">
                                Sistem tidak menggabungkan data secara otomatis. Verifikasi kecocokan lalu pilih profil tujuan.
                            </p>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 font-body text-body-sm text-on-surface">
                        <input
                            v-model="linkCustomerForm.sync_contact"
                            type="checkbox"
                            class="rounded-xs border-outline text-primary focus:ring-primary"
                        />
                        <span>Perbarui nama/instansi/email/alamat pelanggan dari pengajuan ini</span>
                    </label>

                    <div class="flex flex-col gap-2">
                        <div
                            v-for="candidate in candidateCustomers"
                            :key="candidate.id"
                            class="p-2.5 bg-surface border border-border rounded-sm flex flex-col gap-2"
                        >
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                        {{ candidate.customer_code }}
                                    </span>
                                    <span class="font-label text-label-sm text-muted">
                                        {{ candidate.customer_type_label }} • {{ candidate.inquiries_count }} pengajuan
                                    </span>
                                </div>
                                <p class="font-body text-body-md text-on-surface font-medium mt-0.5">
                                    {{ candidate.display_title }}
                                </p>
                                <p class="font-mono text-label-sm text-secondary tabular-nums">
                                    {{ candidate.whatsapp }}
                                    <span v-if="candidate.email"> • {{ candidate.email }}</span>
                                </p>
                            </div>

                            <button
                                type="button"
                                :disabled="linkCustomerForm.processing"
                                class="w-full py-1.5 px-3 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary disabled:opacity-50"
                                @click="submitLinkCustomer(candidate.id)"
                            >
                                Hubungkan ke Pelanggan Ini
                            </button>
                        </div>
                    </div>

                    <p v-if="linkCustomerForm.errors.customer_id" class="font-body text-body-sm text-on-surface underline">
                        {{ linkCustomerForm.errors.customer_id }}
                    </p>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-sm text-secondary">
                        Atau daftarkan sebagai pelanggan baru:
                    </span>
                    <button
                        type="button"
                        class="font-label text-label-sm text-on-surface underline"
                        @click="showCreateCustomerForm = !showCreateCustomerForm"
                    >
                        {{ showCreateCustomerForm ? 'Sembunyikan Form' : 'Buat Pelanggan Baru' }}
                    </button>
                </div>

                <form
                    v-if="showCreateCustomerForm"
                    class="flex flex-col gap-2.5 pt-2 border-t border-border"
                    @submit.prevent="submitCreateCustomer"
                >
                    <div>
                        <label class="block font-label text-label-sm text-secondary mb-1">Jenis Pelanggan</label>
                        <select
                            v-model="createCustomerForm.customer_type"
                            class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-sm text-on-surface focus:border-deep-black focus:outline-none"
                        >
                            <option v-for="(label, key) in customerTypes" :key="key" :value="key">
                                {{ label }}
                            </option>
                        </select>
                        <p v-if="createCustomerForm.errors.customer_type" class="font-body text-body-sm text-on-surface mt-1">
                            {{ createCustomerForm.errors.customer_type }}
                        </p>
                    </div>

                    <div>
                        <label class="block font-label text-label-sm text-secondary mb-1">Nama Lengkap / PIC *</label>
                        <input
                            v-model="createCustomerForm.name"
                            type="text"
                            required
                            class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-sm text-on-surface focus:border-deep-black focus:outline-none"
                        />
                        <p v-if="createCustomerForm.errors.name" class="font-body text-body-sm text-on-surface mt-1">
                            {{ createCustomerForm.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label class="block font-label text-label-sm text-secondary mb-1">
                            Nama Instansi / Usaha {{ requiresOrganization ? '*' : '(Opsional)' }}
                        </label>
                        <input
                            v-model="createCustomerForm.organization_name"
                            type="text"
                            :required="requiresOrganization"
                            class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-sm text-on-surface focus:border-deep-black focus:outline-none"
                        />
                        <p v-if="createCustomerForm.errors.organization_name" class="font-body text-body-sm text-on-surface mt-1">
                            {{ createCustomerForm.errors.organization_name }}
                        </p>
                    </div>

                    <div>
                        <label class="block font-label text-label-sm text-secondary mb-1">Nomor WhatsApp *</label>
                        <input
                            v-model="createCustomerForm.whatsapp"
                            type="text"
                            required
                            class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-mono text-mono-sm text-on-surface focus:border-deep-black focus:outline-none"
                        />
                        <p v-if="createCustomerForm.errors.whatsapp" class="font-body text-body-sm text-on-surface mt-1">
                            {{ createCustomerForm.errors.whatsapp }}
                        </p>
                    </div>

                    <div>
                        <label class="block font-label text-label-sm text-secondary mb-1">Email (Opsional)</label>
                        <input
                            v-model="createCustomerForm.email"
                            type="email"
                            class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-sm text-on-surface focus:border-deep-black focus:outline-none"
                        />
                        <p v-if="createCustomerForm.errors.email" class="font-body text-body-sm text-on-surface mt-1">
                            {{ createCustomerForm.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label class="block font-label text-label-sm text-secondary mb-1">Alamat (Opsional)</label>
                        <textarea
                            v-model="createCustomerForm.address"
                            rows="2"
                            class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-sm text-on-surface focus:border-deep-black focus:outline-none"
                        ></textarea>
                    </div>

                    <button
                        type="submit"
                        :disabled="createCustomerForm.processing"
                        class="w-full py-2 px-4 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50"
                    >
                        {{ createCustomerForm.processing ? 'Menyimpan...' : 'Simpan & Tautkan Pelanggan Baru' }}
                    </button>
                </form>
            </div>
        </section>

        <!-- Data Kontak Pengajuan & Catatan (Mobile) -->
        <section
            aria-label="Data Kontak Pengaju"
            class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
        >
            <h2 class="font-title text-title-md text-on-surface pb-2 border-b border-border">
                Data Pengajuan & Kontak
            </h2>

            <dl class="grid grid-cols-1 gap-2.5">
                <div>
                    <dt class="font-label text-label-sm text-muted">Layanan Diajukan</dt>
                    <dd class="font-body text-body-md text-on-surface font-medium mt-0.5">
                        {{ inquiry.service_name_snapshot }}
                        <span v-if="inquiry.service_code" class="font-mono text-label-sm text-muted">
                            ({{ inquiry.service_code }})
                        </span>
                    </dd>
                </div>

                <div>
                    <dt class="font-label text-label-sm text-muted">Nama Pengaju & Kategori</dt>
                    <dd class="font-body text-body-md text-on-surface mt-0.5">
                        {{ inquiry.submitted_name }} — {{ inquiry.submitted_customer_type_label }}
                    </dd>
                </div>

                <div v-if="inquiry.submitted_organization_name">
                    <dt class="font-label text-label-sm text-muted">Instansi / Usaha</dt>
                    <dd class="font-body text-body-md text-on-surface mt-0.5">
                        {{ inquiry.submitted_organization_name }}
                    </dd>
                </div>

                <div>
                    <dt class="font-label text-label-sm text-muted">WhatsApp & Email</dt>
                    <dd class="font-mono text-mono-sm text-on-surface mt-0.5 tabular-nums">
                        {{ inquiry.submitted_whatsapp }}
                        <span v-if="inquiry.submitted_email"> • {{ inquiry.submitted_email }}</span>
                    </dd>
                </div>

                <div v-if="inquiry.submitted_address">
                    <dt class="font-label text-label-sm text-muted">Alamat</dt>
                    <dd class="font-body text-body-sm text-on-surface mt-0.5">
                        {{ inquiry.submitted_address }}
                    </dd>
                </div>

                <div v-if="inquiry.message">
                    <dt class="font-label text-label-sm text-muted">Ringkasan Kebutuhan</dt>
                    <dd class="font-body text-body-sm text-on-surface mt-0.5 whitespace-pre-line bg-surface-container p-2.5 rounded-sm border border-border">
                        {{ inquiry.message }}
                    </dd>
                </div>

                <div v-if="inquiry.drive_url">
                    <dt class="font-label text-label-sm text-muted">Tautan Berkas Referensi (Google Drive)</dt>
                    <dd class="mt-0.5">
                        <a
                            :href="inquiry.drive_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 font-mono text-mono-sm text-on-surface underline break-all"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                            <span>{{ inquiry.drive_url }}</span>
                        </a>
                    </dd>
                </div>

                <div v-if="inquiry.closed_reason">
                    <dt class="font-label text-label-sm text-muted">Alasan Penutupan</dt>
                    <dd class="font-body text-body-sm text-on-surface mt-0.5 p-2.5 bg-surface-container border border-border rounded-sm">
                        {{ inquiry.closed_reason }}
                    </dd>
                </div>
            </dl>
        </section>

        <!-- Jawaban Formulir Dinamis (Mobile) -->
        <section
            aria-label="Jawaban Spesifikasi Layanan"
            class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
        >
            <h2 class="font-title text-title-md text-on-surface pb-2 border-b border-border">
                Jawaban Spesifikasi ({{ inquiry.answers.length }})
            </h2>

            <p v-if="inquiry.answers.length === 0" class="font-body text-body-sm text-muted">
                Tidak ada pertanyaan tambahan pada pengajuan ini.
            </p>

            <dl v-else class="flex flex-col divide-y divide-border">
                <div
                    v-for="answer in inquiry.answers"
                    :key="answer.id"
                    class="py-2.5 first:pt-0 last:pb-0"
                >
                    <dt class="font-label text-label-sm text-secondary">{{ answer.label }}</dt>
                    <dd class="font-body text-body-md text-on-surface mt-1 whitespace-pre-line">
                        {{ answer.value }}
                    </dd>
                </div>
            </dl>
        </section>

        <!-- Form Pembaruan Status (Mobile) -->
        <section
            aria-label="Perbarui Status Permintaan"
            class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
        >
            <h2 class="font-title text-title-md text-on-surface pb-2 border-b border-border">
                Perbarui Status Permintaan
            </h2>

            <form class="flex flex-col gap-3" @submit.prevent="submitStatusUpdate">
                <div>
                    <label class="block font-label text-label-sm text-secondary mb-1">Status Tindak Lanjut</label>
                    <select
                        v-model="statusForm.status"
                        class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-md text-on-surface focus:border-deep-black focus:outline-none"
                    >
                        <option v-for="(label, key) in statusOptions" :key="key" :value="key">
                            {{ label }}
                        </option>
                    </select>
                    <p v-if="statusForm.errors.status" class="font-body text-body-sm text-on-surface mt-1">
                        {{ statusForm.errors.status }}
                    </p>
                </div>

                <div v-if="statusForm.status === 'ditutup'">
                    <label class="block font-label text-label-sm text-secondary mb-1">
                        Alasan Penutupan Permintaan *
                    </label>
                    <input
                        v-model="statusForm.closed_reason"
                        type="text"
                        placeholder="Contoh: Anggaran belum sesuai / ditunda pelanggan"
                        class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-sm text-on-surface focus:border-deep-black focus:outline-none"
                    />
                    <p v-if="statusForm.errors.closed_reason" class="font-body text-body-sm text-on-surface mt-1">
                        {{ statusForm.errors.closed_reason }}
                    </p>
                </div>

                <div>
                    <label class="block font-label text-label-sm text-secondary mb-1">
                        Catatan Internal Tindak Lanjut (Opsional)
                    </label>
                    <textarea
                        v-model="statusForm.note"
                        rows="2"
                        placeholder="Catat hasil diskusi awal atau kebutuhan tambahan..."
                        class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-sm text-on-surface focus:border-deep-black focus:outline-none"
                    ></textarea>
                    <p v-if="statusForm.errors.note" class="font-body text-body-sm text-on-surface mt-1">
                        {{ statusForm.errors.note }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="statusForm.processing"
                    class="w-full py-2.5 px-4 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50"
                >
                    {{ statusForm.processing ? 'Menyimpan...' : 'Simpan Perubahan Status' }}
                </button>
            </form>
        </section>

        <!-- Riwayat Status (Mobile) -->
        <section
            aria-label="Riwayat Perubahan Status"
            class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
        >
            <h2 class="font-title text-title-md text-on-surface pb-2 border-b border-border">
                Riwayat Status ({{ inquiry.status_histories.length }})
            </h2>

            <ol class="flex flex-col divide-y divide-border">
                <li
                    v-for="history in inquiry.status_histories"
                    :key="history.id"
                    class="py-2.5 first:pt-0 last:pb-0 flex flex-col gap-1"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-label text-label-sm text-on-surface">
                            <template v-if="history.old_status_label">
                                {{ history.old_status_label }} &rarr; {{ history.new_status_label }}
                            </template>
                            <template v-else>
                                {{ history.new_status_label }}
                            </template>
                        </span>
                        <span class="font-mono text-label-sm text-muted tabular-nums">
                            {{ history.changed_at_formatted }}
                        </span>
                    </div>
                    <p v-if="history.note" class="font-body text-body-sm text-secondary">
                        {{ history.note }}
                    </p>
                    <span class="font-body text-body-sm text-muted">
                        Oleh: {{ history.actor_name }}
                    </span>
                </li>
            </ol>
        </section>
    </AdminMobileLayout>

    <!-- ===================================================================== -->
    <!-- ADMIN DESKTOP LAYOUT                                                  -->
    <!-- ===================================================================== -->
    <AdminDesktopLayout v-else>
        <!-- Header & Action Bar -->
        <div class="flex flex-col gap-gutter-md">
            <div class="flex items-center justify-between gap-4">
                <Link
                    href="/admin/inquiries"
                    class="inline-flex items-center gap-1.5 font-label text-label-md text-secondary hover:text-on-surface transition-colors duration-state-change"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                    <span>Kembali ke Daftar Permintaan</span>
                </Link>

                <span class="font-mono text-mono-sm text-muted tabular-nums">
                    Diterima pada {{ inquiry.created_at_formatted }}
                </span>
            </div>

            <div class="bg-surface border border-border rounded-sm p-gutter-lg flex flex-col lg:flex-row lg:items-center justify-between gap-gutter-md">
                <div class="flex flex-col gap-2">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="font-mono text-mono-sm text-on-surface font-semibold px-2.5 py-0.5 bg-surface-container border border-border rounded-xs tabular-nums">
                            {{ inquiry.reference_number }}
                        </span>
                        <span
                            :class="[
                                'inline-flex items-center px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                                statusBadgeClass(inquiry.status),
                            ]"
                        >
                            {{ inquiry.status_label }}
                        </span>
                        <span
                            :class="[
                                'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                                matchBadgeMeta.badgeClass,
                            ]"
                        >
                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">
                                {{ matchBadgeMeta.icon }}
                            </span>
                            <span>{{ matchBadgeMeta.label }}</span>
                        </span>
                    </div>

                    <h1 class="font-headline text-headline-lg text-on-surface">
                        {{ inquiry.service_name_snapshot }}
                    </h1>
                    <p class="font-body text-body-md text-secondary">
                        Pengaju: <strong class="font-medium text-on-surface">{{ inquiry.submitted_name }}</strong>
                        <span v-if="inquiry.submitted_organization_name">
                            — {{ inquiry.submitted_organization_name }}
                        </span>
                        ({{ inquiry.submitted_customer_type_label }})
                    </p>
                </div>

                <!-- Primary & Secondary Actions -->
                <div class="flex flex-wrap items-center gap-gutter-sm shrink-0">
                    <a
                        v-if="whatsappHref"
                        :href="whatsappHref"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 border border-deep-black bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-container transition-colors duration-state-change"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chat</span>
                        <span>Hubungi WhatsApp</span>
                    </a>

                    <Link
                        v-if="canCreateQuotation"
                        :href="`/admin/quotations/create?inquiry_id=${inquiry.id}`"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">request_quote</span>
                        <span>Buat Penawaran</span>
                    </Link>

                    <button
                        type="button"
                        disabled
                        title="Konversi langsung menjadi pesanan tersedia pada modul Pesanan (Tahap 11)"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 border border-border bg-surface-container text-muted rounded-sm font-label text-label-md cursor-not-allowed"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">assignment_add</span>
                        <span>Jadikan Pesanan</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Flash Notification -->
        <div
            v-if="flashStatus"
            role="status"
            class="bg-surface-inverse text-on-surface-inverse px-gutter-lg py-3 rounded-sm font-body text-body-md flex items-center gap-2.5"
        >
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">check_circle</span>
            <span>{{ flashStatus }}</span>
        </div>

        <!-- 2-Column Workspace Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
            <!-- LEFT COLUMN (7 cols): Quotations, Submission Details, Form Answers, Audit History -->
            <div class="lg:col-span-7 flex flex-col gap-gutter-lg">
                <!-- Penawaran Harga Terkait (Desktop) -->
                <section
                    v-if="canViewQuotations && quotations.length > 0"
                    aria-label="Penawaran Harga Terkait"
                    class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3"
                >
                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-border">
                        <h2 class="font-title text-title-md text-on-surface">
                            Penawaran Harga Terkait ({{ quotations.length }})
                        </h2>
                        <Link
                            v-if="canCreateQuotation"
                            :href="`/admin/quotations/create?inquiry_id=${inquiry.id}`"
                            class="font-label text-label-sm text-on-surface underline"
                        >
                            + Buat Baru
                        </Link>
                    </div>

                    <div class="flex flex-col divide-y divide-border">
                        <div
                            v-for="item in quotations"
                            :key="item.id"
                            class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3"
                        >
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <Link
                                        :href="`/admin/quotations/${item.id}`"
                                        class="font-mono text-mono-sm text-on-surface font-semibold underline"
                                    >
                                        {{ item.quotation_number }}
                                    </Link>
                                    <span class="px-2 py-0.5 border border-border bg-surface-container rounded-xs font-label text-label-sm text-on-surface">
                                        {{ item.status_label }}
                                    </span>
                                </div>
                                <p class="font-mono text-label-sm text-secondary mt-0.5 tabular-nums">
                                    Total: {{ item.formatted_total }}
                                    <span v-if="item.valid_until"> • Berlaku s.d. {{ item.valid_until }}</span>
                                </p>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <a
                                    :href="`/admin/quotations/${item.id}/pdf`"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="px-2.5 py-1 border border-border bg-surface text-on-surface rounded-sm font-label text-label-sm hover:border-deep-black"
                                >
                                    PDF
                                </a>
                                <Link
                                    :href="`/admin/quotations/${item.id}`"
                                    class="px-2.5 py-1 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary"
                                >
                                    Detail
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Detail Kontak & Ringkasan Pengajuan -->
                <section
                    aria-label="Detail Pengajuan & Kontak"
                    class="bg-surface border border-border rounded-sm p-gutter-lg flex flex-col gap-gutter-md"
                >
                    <header class="pb-3 border-b border-border flex items-center justify-between gap-4">
                        <div>
                            <h2 class="font-title text-title-lg text-on-surface">
                                Detail Pengajuan & Kontak Pengaju
                            </h2>
                            <p class="font-body text-body-sm text-muted">
                                Snapshot identitas dan kebutuhan awal saat formulir dikirim dari website publik.
                            </p>
                        </div>
                        <span v-if="inquiry.service_code" class="font-mono text-mono-sm text-secondary">
                            {{ inquiry.service_code }}
                        </span>
                    </header>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
                        <div>
                            <dt class="font-label text-label-sm text-muted uppercase">Nama Lengkap / PIC</dt>
                            <dd class="font-body text-body-md text-on-surface font-medium mt-1">
                                {{ inquiry.submitted_name }}
                            </dd>
                        </div>

                        <div>
                            <dt class="font-label text-label-sm text-muted uppercase">Kategori Pelanggan</dt>
                            <dd class="font-body text-body-md text-on-surface mt-1">
                                {{ inquiry.submitted_customer_type_label }}
                            </dd>
                        </div>

                        <div v-if="inquiry.submitted_organization_name">
                            <dt class="font-label text-label-sm text-muted uppercase">Instansi / Perusahaan / Usaha</dt>
                            <dd class="font-body text-body-md text-on-surface font-medium mt-1">
                                {{ inquiry.submitted_organization_name }}
                            </dd>
                        </div>

                        <div>
                            <dt class="font-label text-label-sm text-muted uppercase">Nomor WhatsApp</dt>
                            <dd class="font-mono text-mono-sm text-on-surface mt-1 tabular-nums">
                                {{ inquiry.submitted_whatsapp }}
                            </dd>
                        </div>

                        <div>
                            <dt class="font-label text-label-sm text-muted uppercase">Alamat Email</dt>
                            <dd class="font-body text-body-md text-on-surface mt-1">
                                {{ inquiry.submitted_email || '—' }}
                            </dd>
                        </div>

                        <div v-if="inquiry.service_formatted_price">
                            <dt class="font-label text-label-sm text-muted uppercase">Acuan Harga Katalog</dt>
                            <dd class="font-mono text-mono-sm text-on-surface mt-1 tabular-nums">
                                {{ inquiry.service_formatted_price }}
                            </dd>
                        </div>

                        <div v-if="inquiry.submitted_address" class="sm:col-span-2">
                            <dt class="font-label text-label-sm text-muted uppercase">Alamat</dt>
                            <dd class="font-body text-body-md text-on-surface mt-1">
                                {{ inquiry.submitted_address }}
                            </dd>
                        </div>

                        <div v-if="inquiry.message" class="sm:col-span-2">
                            <dt class="font-label text-label-sm text-muted uppercase">Ringkasan Kebutuhan Proyek</dt>
                            <dd class="font-body text-body-md text-on-surface mt-1.5 p-3.5 bg-surface-container border border-border rounded-sm whitespace-pre-line">
                                {{ inquiry.message }}
                            </dd>
                        </div>

                        <div v-if="inquiry.drive_url" class="sm:col-span-2">
                            <dt class="font-label text-label-sm text-muted uppercase">
                                Tautan Berkas Referensi (Google Drive)
                            </dt>
                            <dd class="mt-1.5">
                                <a
                                    :href="inquiry.drive_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 px-3 py-2 bg-surface-container border border-border rounded-sm font-mono text-mono-sm text-on-surface hover:border-deep-black transition-colors duration-state-change break-all"
                                >
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">folder_shared</span>
                                    <span>{{ inquiry.drive_url }}</span>
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                                </a>
                            </dd>
                        </div>

                        <div v-if="inquiry.closed_reason" class="sm:col-span-2">
                            <dt class="font-label text-label-sm text-muted uppercase">Alasan Penutupan</dt>
                            <dd class="font-body text-body-md text-on-surface mt-1.5 p-3.5 bg-surface-container border border-deep-black rounded-sm">
                                {{ inquiry.closed_reason }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Jawaban Formulir Spesifikasi Layanan -->
                <section
                    aria-label="Jawaban Spesifikasi Layanan"
                    class="bg-surface border border-border rounded-sm p-gutter-lg flex flex-col gap-gutter-md"
                >
                    <header class="pb-3 border-b border-border flex items-center justify-between gap-4">
                        <div>
                            <h2 class="font-title text-title-lg text-on-surface">
                                Jawaban Formulir Spesifikasi Layanan
                            </h2>
                            <p class="font-body text-body-sm text-muted">
                                Tersimpan sebagai snapshot pertanyaan saat pengajuan dikirim.
                            </p>
                        </div>
                        <span class="font-mono text-mono-sm text-secondary tabular-nums">
                            {{ inquiry.answers.length }} poin
                        </span>
                    </header>

                    <p v-if="inquiry.answers.length === 0" class="font-body text-body-md text-muted">
                        Tidak ada pertanyaan dinamis tambahan pada pengajuan ini.
                    </p>

                    <dl v-else class="flex flex-col divide-y divide-border">
                        <div
                            v-for="answer in inquiry.answers"
                            :key="answer.id"
                            class="py-3 first:pt-0 last:pb-0 grid grid-cols-1 sm:grid-cols-12 gap-2"
                        >
                            <dt class="sm:col-span-5 font-label text-label-md text-secondary">
                                {{ answer.label }}
                            </dt>
                            <dd class="sm:col-span-7 font-body text-body-md text-on-surface whitespace-pre-line">
                                {{ answer.value }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Jejak Audit & Riwayat Status -->
                <section
                    aria-label="Riwayat Perubahan Status"
                    class="bg-surface border border-border rounded-sm p-gutter-lg flex flex-col gap-gutter-md"
                >
                    <header class="pb-3 border-b border-border flex items-center justify-between gap-4">
                        <h2 class="font-title text-title-lg text-on-surface">
                            Riwayat Status & Catatan Tindak Lanjut
                        </h2>
                        <span class="font-mono text-mono-sm text-secondary tabular-nums">
                            {{ inquiry.status_histories.length }} aktivitas
                        </span>
                    </header>

                    <ol class="flex flex-col divide-y divide-border">
                        <li
                            v-for="history in inquiry.status_histories"
                            :key="history.id"
                            class="py-3.5 first:pt-0 last:pb-0 flex flex-col gap-1"
                        >
                            <div class="flex items-center justify-between gap-4">
                                <span class="font-label text-label-md text-on-surface">
                                    <template v-if="history.old_status_label">
                                        {{ history.old_status_label }} &rarr; {{ history.new_status_label }}
                                    </template>
                                    <template v-else>
                                        {{ history.new_status_label }}
                                    </template>
                                </span>
                                <span class="font-mono text-mono-sm text-muted tabular-nums">
                                    {{ history.changed_at_formatted }}
                                </span>
                            </div>
                            <p v-if="history.note" class="font-body text-body-md text-secondary">
                                {{ history.note }}
                            </p>
                            <span class="font-body text-body-sm text-muted">
                                Dicatat oleh: {{ history.actor_name }}
                            </span>
                        </li>
                    </ol>
                </section>
            </div>

            <!-- RIGHT COLUMN (5 cols): Customer Linking & Status Update Form -->
            <div class="lg:col-span-5 flex flex-col gap-gutter-lg">
                <!-- Profil Pelanggan & Penautan Manual -->
                <section
                    aria-label="Penautan Profil Pelanggan"
                    class="bg-surface border border-border rounded-sm p-gutter-lg flex flex-col gap-gutter-md"
                >
                    <header class="pb-3 border-b border-border flex items-center justify-between gap-2">
                        <div>
                            <h2 class="font-title text-title-lg text-on-surface">Profil Pelanggan</h2>
                            <p class="font-body text-body-sm text-muted">
                                Penautan pelanggan dilakukan secara eksplisit untuk mencegah duplikasi data.
                            </p>
                        </div>
                    </header>

                    <!-- State A: Sudah Tertaut ke Pelanggan -->
                    <div v-if="inquiry.customer" class="flex flex-col gap-3">
                        <div class="p-4 bg-surface-container border border-border rounded-sm flex flex-col gap-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                    {{ inquiry.customer.customer_code }}
                                </span>
                                <span class="px-2 py-0.5 bg-surface border border-border rounded-xs font-label text-label-sm text-secondary">
                                    {{ inquiry.customer.customer_type_label }}
                                </span>
                            </div>
                            <p class="font-title text-title-md text-on-surface">
                                {{ inquiry.customer.display_title }}
                            </p>
                            <p class="font-mono text-mono-sm text-secondary tabular-nums">
                                WA: {{ inquiry.customer.whatsapp }}
                            </p>
                            <p v-if="inquiry.customer.email" class="font-body text-body-sm text-secondary">
                                Email: {{ inquiry.customer.email }}
                            </p>
                            <p v-if="inquiry.customer.address" class="font-body text-body-sm text-muted mt-1">
                                {{ inquiry.customer.address }}
                            </p>
                        </div>

                        <Link
                            :href="`/admin/customers/${inquiry.customer.id}`"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 border border-deep-black bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-container transition-colors duration-state-change"
                        >
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person</span>
                            <span>Lihat Profil & Riwayat Pelanggan</span>
                        </Link>
                    </div>

                    <!-- State B: Belum Tertaut -> Kandidat Duplikasi atau Buat Pelanggan Baru -->
                    <div v-else class="flex flex-col gap-gutter-md">
                        <!-- Kandidat Duplikasi Kontak -->
                        <div
                            v-if="candidateCustomers.length > 0"
                            class="p-4 border border-deep-black bg-surface-container rounded-sm flex flex-col gap-3"
                        >
                            <div class="flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-[20px] text-on-surface shrink-0 mt-0.5" aria-hidden="true">
                                    person_search
                                </span>
                                <div>
                                    <h3 class="font-label text-label-md text-on-surface">
                                        Ditemukan {{ candidateCustomers.length }} Kandidat Pelanggan Serupa
                                    </h3>
                                    <p class="font-body text-body-sm text-secondary mt-0.5">
                                        Nomor WhatsApp atau email cocok dengan profil yang sudah ada. Konfirmasi secara manual jika ingin menautkan.
                                    </p>
                                </div>
                            </div>

                            <label class="inline-flex items-start gap-2 font-body text-body-sm text-on-surface cursor-pointer">
                                <input
                                    v-model="linkCustomerForm.sync_contact"
                                    type="checkbox"
                                    class="mt-0.5 rounded-xs border-outline text-primary focus:ring-primary"
                                />
                                <span>
                                    Sinkronkan nama, instansi, email, dan alamat pelanggan lama dengan data pengajuan ini
                                </span>
                            </label>

                            <div class="flex flex-col gap-2.5">
                                <div
                                    v-for="candidate in candidateCustomers"
                                    :key="candidate.id"
                                    class="p-3 bg-surface border border-border rounded-sm flex flex-col gap-2"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                            {{ candidate.customer_code }}
                                        </span>
                                        <span class="font-label text-label-sm text-muted">
                                            {{ candidate.customer_type_label }} • {{ candidate.inquiries_count }} pengajuan
                                        </span>
                                    </div>
                                    <div>
                                        <p class="font-body text-body-md text-on-surface font-medium">
                                            {{ candidate.display_title }}
                                        </p>
                                        <p class="font-mono text-label-sm text-secondary tabular-nums mt-0.5">
                                            {{ candidate.whatsapp }}
                                            <span v-if="candidate.email"> • {{ candidate.email }}</span>
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        :disabled="linkCustomerForm.processing"
                                        class="w-full py-2 px-3 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary transition-colors duration-state-change disabled:opacity-50"
                                        @click="submitLinkCustomer(candidate.id)"
                                    >
                                        Hubungkan ke {{ candidate.customer_code }}
                                    </button>
                                </div>
                            </div>

                            <p v-if="linkCustomerForm.errors.customer_id" class="font-body text-body-sm text-on-surface underline">
                                {{ linkCustomerForm.errors.customer_id }}
                            </p>
                        </div>

                        <!-- Toggle Form Buat Pelanggan Baru -->
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-label text-label-md text-secondary">
                                Buat Profil Pelanggan Baru
                            </span>
                            <button
                                type="button"
                                class="font-label text-label-sm text-on-surface underline"
                                @click="showCreateCustomerForm = !showCreateCustomerForm"
                            >
                                {{ showCreateCustomerForm ? 'Tutup Form' : 'Buka Form Pelanggan Baru' }}
                            </button>
                        </div>

                        <form
                            v-if="showCreateCustomerForm"
                            class="flex flex-col gap-3 pt-3 border-t border-border"
                            @submit.prevent="submitCreateCustomer"
                        >
                            <div>
                                <label class="block font-label text-label-sm text-secondary mb-1">
                                    Jenis Pelanggan *
                                </label>
                                <select
                                    v-model="createCustomerForm.customer_type"
                                    class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-md text-on-surface focus:border-deep-black focus:outline-none"
                                >
                                    <option v-for="(label, key) in customerTypes" :key="key" :value="key">
                                        {{ label }}
                                    </option>
                                </select>
                                <p v-if="createCustomerForm.errors.customer_type" class="font-body text-body-sm text-on-surface mt-1">
                                    {{ createCustomerForm.errors.customer_type }}
                                </p>
                            </div>

                            <div>
                                <label class="block font-label text-label-sm text-secondary mb-1">
                                    Nama Lengkap / PIC *
                                </label>
                                <input
                                    v-model="createCustomerForm.name"
                                    type="text"
                                    required
                                    class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-md text-on-surface focus:border-deep-black focus:outline-none"
                                />
                                <p v-if="createCustomerForm.errors.name" class="font-body text-body-sm text-on-surface mt-1">
                                    {{ createCustomerForm.errors.name }}
                                </p>
                            </div>

                            <div>
                                <label class="block font-label text-label-sm text-secondary mb-1">
                                    Nama Instansi / Usaha {{ requiresOrganization ? '*' : '(Opsional)' }}
                                </label>
                                <input
                                    v-model="createCustomerForm.organization_name"
                                    type="text"
                                    :required="requiresOrganization"
                                    class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-md text-on-surface focus:border-deep-black focus:outline-none"
                                />
                                <p v-if="createCustomerForm.errors.organization_name" class="font-body text-body-sm text-on-surface mt-1">
                                    {{ createCustomerForm.errors.organization_name }}
                                </p>
                            </div>

                            <div>
                                <label class="block font-label text-label-sm text-secondary mb-1">
                                    Nomor WhatsApp *
                                </label>
                                <input
                                    v-model="createCustomerForm.whatsapp"
                                    type="text"
                                    required
                                    class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-mono text-mono-sm text-on-surface focus:border-deep-black focus:outline-none"
                                />
                                <p v-if="createCustomerForm.errors.whatsapp" class="font-body text-body-sm text-on-surface mt-1">
                                    {{ createCustomerForm.errors.whatsapp }}
                                </p>
                            </div>

                            <div>
                                <label class="block font-label text-label-sm text-secondary mb-1">
                                    Alamat Email (Opsional)
                                </label>
                                <input
                                    v-model="createCustomerForm.email"
                                    type="email"
                                    class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-md text-on-surface focus:border-deep-black focus:outline-none"
                                />
                                <p v-if="createCustomerForm.errors.email" class="font-body text-body-sm text-on-surface mt-1">
                                    {{ createCustomerForm.errors.email }}
                                </p>
                            </div>

                            <div>
                                <label class="block font-label text-label-sm text-secondary mb-1">
                                    Alamat (Opsional)
                                </label>
                                <textarea
                                    v-model="createCustomerForm.address"
                                    rows="2"
                                    class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-md text-on-surface focus:border-deep-black focus:outline-none"
                                ></textarea>
                            </div>

                            <button
                                type="submit"
                                :disabled="createCustomerForm.processing"
                                class="w-full py-2.5 px-4 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary transition-colors duration-state-change disabled:opacity-50"
                            >
                                {{ createCustomerForm.processing ? 'Menyimpan...' : 'Simpan & Tautkan Pelanggan Baru' }}
                            </button>
                        </form>
                    </div>
                </section>

                <!-- Form Pembaruan Status Permintaan -->
                <section
                    aria-label="Pembaruan Status Permintaan"
                    class="bg-surface border border-border rounded-sm p-gutter-lg flex flex-col gap-gutter-md"
                >
                    <header class="pb-3 border-b border-border">
                        <h2 class="font-title text-title-lg text-on-surface">
                            Pembaruan Status Tindak Lanjut
                        </h2>
                        <p class="font-body text-body-sm text-muted">
                            Setiap perubahan status tercatat otomatis pada log audit permintaan.
                        </p>
                    </header>

                    <form class="flex flex-col gap-3.5" @submit.prevent="submitStatusUpdate">
                        <div>
                            <label class="block font-label text-label-sm text-secondary mb-1">
                                Status Permintaan
                            </label>
                            <select
                                v-model="statusForm.status"
                                class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-md text-on-surface focus:border-deep-black focus:outline-none"
                            >
                                <option v-for="(label, key) in statusOptions" :key="key" :value="key">
                                    {{ label }}
                                </option>
                            </select>
                            <p v-if="statusForm.errors.status" class="font-body text-body-sm text-on-surface mt-1">
                                {{ statusForm.errors.status }}
                            </p>
                        </div>

                        <div v-if="statusForm.status === 'ditutup'">
                            <label class="block font-label text-label-sm text-secondary mb-1">
                                Alasan Penutupan Permintaan *
                            </label>
                            <input
                                v-model="statusForm.closed_reason"
                                type="text"
                                placeholder="Tuliskan alasan mengapa permintaan ini ditutup..."
                                class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-md text-on-surface focus:border-deep-black focus:outline-none"
                            />
                            <p v-if="statusForm.errors.closed_reason" class="font-body text-body-sm text-on-surface mt-1">
                                {{ statusForm.errors.closed_reason }}
                            </p>
                        </div>

                        <div>
                            <label class="block font-label text-label-sm text-secondary mb-1">
                                Catatan Tindak Lanjut (Opsional)
                            </label>
                            <textarea
                                v-model="statusForm.note"
                                rows="3"
                                placeholder="Contoh: Sudah menghubungi PIC via WhatsApp dan menjadwalkan diskusi spesifikasi..."
                                class="w-full px-3 py-2 bg-surface border border-border rounded-sm font-body text-body-md text-on-surface focus:border-deep-black focus:outline-none"
                            ></textarea>
                            <p v-if="statusForm.errors.note" class="font-body text-body-sm text-on-surface mt-1">
                                {{ statusForm.errors.note }}
                            </p>
                        </div>

                        <button
                            type="submit"
                            :disabled="statusForm.processing"
                            class="w-full py-2.5 px-4 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary transition-colors duration-state-change disabled:opacity-50"
                        >
                            {{ statusForm.processing ? 'Menyimpan Status...' : 'Simpan Perubahan Status' }}
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </AdminDesktopLayout>
</template>