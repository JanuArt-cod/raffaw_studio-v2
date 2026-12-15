<script setup>
import { computed } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../../composables/useViewportLayout';
import AdminDesktopLayout from '../../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    customer: {
        type: Object,
        required: true,
    },
    relatedCustomers: {
        type: Array,
        default: () => [],
    },
    typeOptions: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const { isMobileLayout } = useViewportLayout(1024);

const flashStatus = computed(() => page.props.flash?.status ?? '');
const deleteError = computed(() => page.props.errors?.customer ?? '');

const editForm = useForm({
    customer_type: props.customer.customer_type,
    name: props.customer.name,
    organization_name: props.customer.organization_name || '',
    whatsapp: props.customer.whatsapp,
    email: props.customer.email || '',
    address: props.customer.address || '',
    notes: props.customer.notes || '',
    status: props.customer.status,
    allow_duplicate: false,
});

const requiresOrganization = computed(() => editForm.customer_type !== 'individual');

const hasDuplicateWarning = computed(() => {
    const msg = String(editForm.errors.whatsapp || '');
    return msg.includes('sudah terdaftar') || msg.includes('konfirmasi');
});

const canDeleteCustomer = computed(
    () =>
        (props.customer.inquiries?.length || 0) === 0 &&
        (props.customer.quotations?.length || 0) === 0 &&
        (props.customer.orders?.length || 0) === 0
);

const submitUpdateCustomer = () => {
    editForm.put(`/admin/customers/${props.customer.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editForm.allow_duplicate = false;
        },
    });
};

const toggleStatus = () => {
    router.patch(
        `/admin/customers/${props.customer.id}/toggle-status`,
        {},
        { preserveScroll: true }
    );
};

const deleteCustomer = () => {
    if (!canDeleteCustomer.value) {
        return;
    }
    if (!window.confirm(`Hapus profil pelanggan ${props.customer.customer_code} (${props.customer.display_title})?`)) {
        return;
    }
    router.delete(`/admin/customers/${props.customer.id}`);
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
    <Head :title="`Pelanggan ${customer.customer_code}`" />

    <component :is="isMobileLayout ? AdminMobileLayout : AdminDesktopLayout">
        <div class="flex flex-col gap-6">
            <!-- Top Navigation Back Link -->
            <div class="flex items-center justify-between gap-3">
                <Link
                    href="/admin/customers"
                    class="inline-flex items-center gap-1.5 font-label text-label-md text-on-surface hover:underline"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                    <span>Kembali ke Direktori Pelanggan</span>
                </Link>

                <span class="font-mono text-mono-sm text-muted">{{ customer.customer_code }}</span>
            </div>

            <div
                v-if="flashStatus"
                role="status"
                class="bg-surface border border-deep-black rounded-sm px-4 py-3 font-body text-body-sm text-on-surface"
            >
                {{ flashStatus }}
            </div>

            <div
                v-if="deleteError"
                role="alert"
                class="bg-surface border-2 border-deep-black rounded-sm px-4 py-3 font-body text-body-sm text-on-surface"
            >
                {{ deleteError }}
            </div>

            <!-- Related Duplicate Contact Alert (No Auto-Merge) -->
            <section
                v-if="relatedCustomers.length > 0"
                class="bg-surface-container border-2 border-dashed border-primary rounded-sm p-4 flex flex-col gap-3"
            >
                <div class="flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-[20px] text-on-surface mt-0.5" aria-hidden="true">
                        people_outline
                    </span>
                    <div>
                        <h2 class="font-title text-title-md text-on-surface">
                            Profil Terkait dengan Nomor WhatsApp / Email Serupa ({{ relatedCustomers.length }})
                        </h2>
                        <p class="font-body text-body-sm text-secondary">
                            Sistem mempertahankan setiap profil secara terpisah demi integritas audit dan tidak melakukan penggabungan otomatis.
                        </p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                    <Link
                        v-for="rel in relatedCustomers"
                        :key="rel.id"
                        :href="`/admin/customers/${rel.id}`"
                        class="bg-surface border border-border rounded-sm p-3 flex items-center justify-between gap-2 hover:border-deep-black"
                    >
                        <div class="min-w-0">
                            <span class="font-mono text-label-sm text-muted">
                                {{ rel.customer_code }} • {{ rel.customer_type_label }}
                            </span>
                            <p class="font-title text-title-sm text-on-surface truncate">{{ rel.display_title }}</p>
                            <span class="font-mono text-label-sm text-secondary">{{ rel.whatsapp }}</span>
                        </div>
                        <span class="material-symbols-outlined text-[18px] text-muted shrink-0" aria-hidden="true">
                            open_in_new
                        </span>
                    </Link>
                </div>
            </section>

            <!-- Profile Header Card -->
            <section class="bg-surface border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-5">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4 pb-5 border-b border-border">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-surface-inverse text-on-surface-inverse rounded-sm flex items-center justify-center font-display text-headline-sm shrink-0">
                            {{ getInitials(customer.display_title) }}
                        </div>
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-mono-sm text-muted">{{ customer.customer_code }}</span>
                                <span class="px-2 py-0.5 bg-surface-inverse text-on-surface-inverse rounded-xs font-label text-label-sm">
                                    {{ customer.customer_type_label }}
                                </span>
                                <span
                                    :class="[
                                        'px-2 py-0.5 border rounded-xs font-label text-label-sm',
                                        customer.status === 'active'
                                            ? 'border-outline bg-surface-container text-on-surface'
                                            : 'border-dashed border-outline bg-surface text-muted',
                                    ]"
                                >
                                    {{ customer.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <h1 class="font-headline text-headline-md text-on-surface">
                                {{ customer.display_title }}
                            </h1>
                            <p class="font-body text-body-sm text-muted">
                                Terdaftar: {{ customer.created_at_formatted }} • Diperbarui: {{ customer.updated_at_formatted }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            v-if="whatsappLink(customer.whatsapp)"
                            :href="whatsappLink(customer.whatsapp)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 border border-border bg-surface text-on-surface rounded-sm px-3 py-2 font-label text-label-md hover:border-deep-black"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chat</span>
                            <span>WhatsApp</span>
                        </a>

                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 border border-border bg-surface text-on-surface rounded-sm px-3 py-2 font-label text-label-md hover:border-deep-black"
                            @click="toggleStatus"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">
                                {{ customer.status === 'active' ? 'person_off' : 'person_check' }}
                            </span>
                            <span>{{ customer.status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                        </button>

                        <button
                            v-if="canDeleteCustomer"
                            type="button"
                            class="inline-flex items-center gap-1.5 border border-deep-black bg-surface text-on-surface rounded-sm px-3 py-2 font-label text-label-md hover:bg-surface-container"
                            @click="deleteCustomer"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span>
                            <span>Hapus Profil</span>
                        </button>
                    </div>
                </div>

                <!-- Summary Metrics -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="p-4 bg-surface-container border border-border rounded-sm flex flex-col gap-1">
                        <span class="font-label text-label-sm text-muted uppercase">Permintaan Layanan</span>
                        <span class="font-display text-headline-md text-on-surface tabular-nums">
                            {{ customer.inquiries?.length || 0 }}
                        </span>
                    </div>
                    <div class="p-4 bg-surface-container border border-border rounded-sm flex flex-col gap-1">
                        <span class="font-label text-label-sm text-muted uppercase">Penawaran Harga</span>
                        <span class="font-display text-headline-md text-on-surface tabular-nums">
                            {{ customer.quotations?.length || 0 }}
                        </span>
                    </div>
                    <div class="p-4 bg-surface-container border border-border rounded-sm flex flex-col gap-1">
                        <span class="font-label text-label-sm text-muted uppercase">Pesanan Terdaftar</span>
                        <span class="font-display text-headline-md text-on-surface tabular-nums">
                            {{ customer.orders?.length || 0 }}
                        </span>
                    </div>
                </div>

                <p v-if="!canDeleteCustomer" class="font-body text-body-sm text-muted">
                    Profil pelanggan ini sudah terhubung dengan riwayat transaksi sehingga tidak dapat dihapus demi jejak audit. Gunakan tombol <strong>Nonaktifkan</strong> bila pelanggan tidak lagi aktif.
                </p>
            </section>

            <!-- Edit Customer Form -->
            <form
                class="bg-surface border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-5"
                @submit.prevent="submitUpdateCustomer"
            >
                <div class="border-b border-border pb-3">
                    <h2 class="font-title text-title-lg text-on-surface">Perbarui Identitas &amp; Kontak Pelanggan</h2>
                    <p class="font-body text-body-sm text-secondary">
                        Perubahan kontak akan memperbarui normalisasi nomor WhatsApp secara otomatis.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="flex flex-col gap-1">
                        <label for="edit-customer-type" class="font-label text-label-sm text-on-surface">
                            Jenis Pelanggan *
                        </label>
                        <select
                            id="edit-customer-type"
                            v-model="editForm.customer_type"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                            <option v-for="(label, key) in typeOptions" :key="key" :value="key">
                                {{ label }}
                            </option>
                        </select>
                        <p v-if="editForm.errors.customer_type" class="font-body text-body-sm text-on-surface underline">
                            {{ editForm.errors.customer_type }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="edit-customer-name" class="font-label text-label-sm text-on-surface">
                            Nama PIC / Pelanggan *
                        </label>
                        <input
                            id="edit-customer-name"
                            v-model="editForm.name"
                            type="text"
                            required
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                        <p v-if="editForm.errors.name" class="font-body text-body-sm text-on-surface underline">
                            {{ editForm.errors.name }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="edit-customer-org" class="font-label text-label-sm text-on-surface">
                            Nama Instansi / Usaha {{ requiresOrganization ? '*' : '(Opsional)' }}
                        </label>
                        <input
                            id="edit-customer-org"
                            v-model="editForm.organization_name"
                            type="text"
                            :required="requiresOrganization"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                        <p v-if="editForm.errors.organization_name" class="font-body text-body-sm text-on-surface underline">
                            {{ editForm.errors.organization_name }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="edit-customer-wa" class="font-label text-label-sm text-on-surface">
                            Nomor WhatsApp *
                        </label>
                        <input
                            id="edit-customer-wa"
                            v-model="editForm.whatsapp"
                            type="text"
                            required
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                        <p v-if="editForm.errors.whatsapp" class="font-body text-body-sm text-on-surface underline">
                            {{ editForm.errors.whatsapp }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="edit-customer-email" class="font-label text-label-sm text-on-surface">
                            Email Resmi (Opsional)
                        </label>
                        <input
                            id="edit-customer-email"
                            v-model="editForm.email"
                            type="email"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                        <p v-if="editForm.errors.email" class="font-body text-body-sm text-on-surface underline">
                            {{ editForm.errors.email }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="edit-customer-status" class="font-label text-label-sm text-on-surface">
                            Status Profil
                        </label>
                        <select
                            id="edit-customer-status"
                            v-model="editForm.status"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="edit-customer-address" class="font-label text-label-sm text-on-surface">
                        Domisili / Alamat Lengkap (Opsional)
                    </label>
                    <input
                        id="edit-customer-address"
                        v-model="editForm.address"
                        type="text"
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                    >
                </div>

                <div class="flex flex-col gap-1">
                    <label for="edit-customer-notes" class="font-label text-label-sm text-on-surface">
                        Catatan Internal Studio (Opsional)
                    </label>
                    <textarea
                        id="edit-customer-notes"
                        v-model="editForm.notes"
                        rows="3"
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                    />
                </div>

                <div
                    v-if="hasDuplicateWarning || editForm.allow_duplicate"
                    class="p-4 border-2 border-dashed border-primary bg-surface-container rounded-sm flex flex-col gap-2"
                >
                    <span class="font-label text-label-md text-on-surface">
                        Konfirmasi Duplikasi Kontak (Tanpa Auto-Merge)
                    </span>
                    <label class="flex items-start gap-2.5 font-body text-body-sm text-secondary cursor-pointer">
                        <input
                            v-model="editForm.allow_duplicate"
                            type="checkbox"
                            class="mt-0.5 accent-primary"
                        >
                        <span>
                            Saya mengonfirmasi penyimpanan kontak ini secara terpisah meskipun nomor WhatsApp atau email sama dengan profil lain.
                        </span>
                    </label>
                </div>

                <div class="flex justify-end border-t border-border pt-4">
                    <button
                        type="submit"
                        :disabled="editForm.processing"
                        class="px-5 py-2.5 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50"
                    >
                        {{ editForm.processing ? 'Menyimpan...' : 'Simpan Perubahan Profil' }}
                    </button>
                </div>
            </form>

            <!-- Inquiry History Section -->
            <section class="bg-surface border border-border rounded-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-border bg-surface-container flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px] text-on-surface" aria-hidden="true">inbox</span>
                        <h2 class="font-title text-title-md text-on-surface">Riwayat Permintaan Layanan</h2>
                    </div>
                    <span class="font-mono text-mono-sm text-muted tabular-nums">
                        {{ customer.inquiries?.length || 0 }} Permintaan
                    </span>
                </div>

                <div v-if="!customer.inquiries || customer.inquiries.length === 0" class="p-6 text-center">
                    <p class="font-body text-body-sm text-secondary">
                        Belum ada permintaan layanan yang ditautkan ke profil pelanggan ini.
                    </p>
                </div>

                <div v-else class="divide-y divide-border">
                    <Link
                        v-for="inq in customer.inquiries"
                        :key="inq.id"
                        :href="`/admin/inquiries/${inq.id}`"
                        class="p-4 flex items-center justify-between gap-4 hover:bg-surface-container transition-colors duration-state-change"
                    >
                        <div class="flex flex-col gap-0.5 min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-mono-sm text-on-surface">{{ inq.reference_number }}</span>
                                <span class="font-mono text-label-sm text-muted tabular-nums">
                                    • {{ inq.created_at_formatted }}
                                </span>
                            </div>
                            <p class="font-body text-body-md text-on-surface truncate">{{ inq.service_name }}</p>
                        </div>
                        <span class="px-2.5 py-1 border border-outline bg-surface rounded-xs font-label text-label-sm text-on-surface whitespace-nowrap shrink-0">
                            {{ inq.status_label }}
                        </span>
                    </Link>
                </div>
            </section>

            <!-- Quotations & Orders History Summary -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <section class="bg-surface border border-border rounded-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-border bg-surface-container flex items-center justify-between">
                        <h2 class="font-title text-title-md text-on-surface">Riwayat Penawaran</h2>
                        <span class="font-mono text-mono-sm text-muted tabular-nums">
                            {{ customer.quotations?.length || 0 }} Catatan
                        </span>
                    </div>
                    <div class="p-5">
                        <p v-if="!customer.quotations || customer.quotations.length === 0" class="font-body text-body-sm text-secondary">
                            Belum ada dokumen penawaran untuk pelanggan ini.
                        </p>
                        <ul v-else class="divide-y divide-border">
                            <li v-for="q in customer.quotations" :key="q.id" class="py-2.5 font-mono text-mono-sm text-on-surface">
                                {{ q.quotation_number || `#${q.id}` }} — {{ q.status || 'draft' }}
                            </li>
                        </ul>
                    </div>
                </section>

                <section class="bg-surface border border-border rounded-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-border bg-surface-container flex items-center justify-between">
                        <h2 class="font-title text-title-md text-on-surface">Riwayat Pesanan &amp; Perpanjangan</h2>
                        <span class="font-mono text-mono-sm text-muted tabular-nums">
                            {{ customer.orders?.length || 0 }} Catatan
                        </span>
                    </div>
                    <div class="p-5">
                        <p v-if="!customer.orders || customer.orders.length === 0" class="font-body text-body-sm text-secondary">
                            Belum ada pesanan yang tercatat untuk pelanggan ini.
                        </p>
                        <ul v-else class="divide-y divide-border">
                            <li v-for="ord in customer.orders" :key="ord.id" class="py-2.5 font-mono text-mono-sm text-on-surface">
                                {{ ord.order_number || `#${ord.id}` }} — {{ ord.status || 'active' }}
                            </li>
                        </ul>
                    </div>
                </section>
            </div>
        </div>
    </component>
</template>