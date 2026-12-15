<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../../composables/useViewportLayout';
import AdminDesktopLayout from '../../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    quotation: {
        type: Object,
        required: true,
    },
    statusOptions: {
        type: Array,
        default: () => [],
    },
    studioSettings: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const { isMobileLayout } = useViewportLayout(1024);

const flashSuccess = computed(() => page.props.flash?.success || page.props.flash?.status || '');
const flashError = computed(() => page.props.flash?.error || '');

const confirmDeleteDraft = ref(false);
const isRevising = ref(false);

const statusForm = useForm({
    status: props.quotation.status,
    status_note: props.quotation.status_note || '',
});

const submitStatusUpdate = () => {
    statusForm.patch(`/admin/quotations/${props.quotation.id}/status`, {
        preserveScroll: true,
    });
};

const createRevision = () => {
    if (isRevising.value) {
        return;
    }
    isRevising.value = true;
    router.post(
        `/admin/quotations/${props.quotation.id}/revise`,
        {},
        {
            onFinish: () => {
                isRevising.value = false;
            },
        }
    );
};

const deleteDraft = () => {
    router.delete(`/admin/quotations/${props.quotation.id}`);
};

const whatsappShareUrl = computed(() => {
    const digits = String(props.quotation.customer_whatsapp || '').replace(/\D+/g, '');
    if (!digits) {
        return null;
    }
    const normalized = digits.startsWith('0') ? `62${digits.slice(1)}` : digits;
    const studioName = props.studioSettings?.studio_name || 'Raffaw Studio';
    const text = encodeURIComponent(
        `Halo ${props.quotation.customer_name}, berikut penawaran harga ${props.quotation.quotation_number} dari ${studioName} untuk layanan ${props.quotation.service_name} dengan total ${props.quotation.formatted_total}. Silakan kabari jika ada yang ingin didiskusikan.`
    );
    return `https://wa.me/${normalized}?text=${text}`;
});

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
    <Head :title="`Penawaran ${quotation.quotation_number}`" />

    <!-- ADMIN MOBILE PWA LAYOUT -->
    <AdminMobileLayout v-if="isMobileLayout">
        <div class="flex items-center justify-between gap-2">
            <Link
                href="/admin/quotations"
                class="inline-flex items-center gap-1 font-label text-label-sm text-secondary hover:text-on-surface"
            >
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
                <span>Daftar Penawaran</span>
            </Link>

            <span
                :class="[
                    'px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                    statusBadgeClass(quotation.status),
                ]"
            >
                {{ quotation.status_label }}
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

        <!-- Document Header Card -->
        <section class="bg-surface border-2 border-primary rounded-sm p-4 flex flex-col gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="font-mono text-mono-sm text-on-surface font-semibold">
                        {{ quotation.quotation_number }}
                    </span>
                    <span
                        v-if="quotation.revision_number > 1"
                        class="px-1.5 py-0.5 bg-surface-container border border-border rounded-xs font-mono text-label-sm text-secondary"
                    >
                        Revisi #{{ quotation.revision_number }}
                    </span>
                </div>
                <h1 class="font-headline text-headline-lg-mobile text-on-surface mt-1">
                    {{ quotation.service_name }}
                </h1>
                <p class="font-body text-body-sm text-secondary mt-0.5">
                    {{ quotation.customer_organization || quotation.customer_name }}
                </p>
            </div>

            <div class="bg-surface-inverse text-on-surface-inverse rounded-sm p-3.5 flex items-center justify-between">
                <span class="font-label text-label-sm text-light-gray">Total Penawaran</span>
                <span class="font-headline text-title-lg text-pure-white tabular-nums">
                    {{ quotation.formatted_total }}
                </span>
            </div>

            <!-- Primary Actions Grid -->
            <div class="grid grid-cols-2 gap-2">
                <a
                    :href="`/admin/quotations/${quotation.id}/pdf`"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="border border-deep-black bg-surface text-on-surface rounded-sm py-2 px-3 font-label text-label-sm text-center"
                >
                    Pratinjau PDF
                </a>
                <a
                    :href="`/admin/quotations/${quotation.id}/pdf?download=1`"
                    class="border border-border bg-surface-container text-on-surface rounded-sm py-2 px-3 font-label text-label-sm text-center"
                >
                    Unduh PDF
                </a>
                <Link
                    v-if="quotation.is_editable"
                    :href="`/admin/quotations/${quotation.id}/edit`"
                    class="col-span-2 bg-primary text-on-primary rounded-sm py-2.5 px-3 font-label text-label-sm text-center"
                >
                    Edit Draft Penawaran
                </Link>
                <button
                    v-if="quotation.can_create_revision"
                    type="button"
                    :disabled="isRevising"
                    class="col-span-2 bg-primary text-on-primary rounded-sm py-2.5 px-3 font-label text-label-sm disabled:opacity-50"
                    @click="createRevision"
                >
                    {{ isRevising ? 'Membuat Draft Revisi...' : 'Buat Revisi Baru' }}
                </button>
                <a
                    v-if="whatsappShareUrl"
                    :href="whatsappShareUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="col-span-2 border border-outline bg-surface text-on-surface rounded-sm py-2 px-3 font-label text-label-sm text-center"
                >
                    Kirim Info via WhatsApp
                </a>
            </div>
        </section>

        <!-- Immutability / Approval Banner -->
        <section
            v-if="!quotation.is_editable"
            class="bg-surface-container border border-dashed border-primary rounded-sm p-3.5 font-body text-body-sm text-secondary"
        >
            Dokumen ini terkunci karena sudah melewati status Draft. Gunakan tombol <strong>Buat Revisi Baru</strong> bila terdapat perubahan harga atau ruang lingkup.
        </section>

        <!-- Client & Inquiry Snapshot -->
        <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-2.5">
            <h2 class="font-title text-title-md text-on-surface">Informasi Klien &amp; Referensi</h2>
            <div class="flex flex-col gap-1.5 font-body text-body-sm">
                <div class="flex justify-between gap-2">
                    <span class="text-muted">PIC / Pelanggan:</span>
                    <span class="text-on-surface font-medium text-right">{{ quotation.customer_name }}</span>
                </div>
                <div v-if="quotation.customer_organization" class="flex justify-between gap-2">
                    <span class="text-muted">Instansi:</span>
                    <span class="text-on-surface text-right">{{ quotation.customer_organization }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-muted">WhatsApp:</span>
                    <span class="font-mono text-label-sm text-on-surface text-right">{{ quotation.customer_whatsapp }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-muted">Inquiry Sumber:</span>
                    <Link
                        v-if="quotation.inquiry"
                        :href="`/admin/inquiries/${quotation.inquiry.id}`"
                        class="font-mono text-label-sm text-on-surface underline text-right"
                    >
                        {{ quotation.inquiry.reference_number }}
                    </Link>
                    <span v-else class="text-right">—</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-muted">Berlaku s.d.:</span>
                    <span class="font-mono text-label-sm text-on-surface text-right">{{ quotation.valid_until || '—' }}</span>
                </div>
            </div>
        </section>

        <!-- Line Items -->
        <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3">
            <h2 class="font-title text-title-md text-on-surface">Rincian Item ({{ quotation.items.length }})</h2>
            <div class="divide-y divide-border">
                <div
                    v-for="item in quotation.items"
                    :key="item.id"
                    class="py-3 first:pt-0 last:pb-0 flex flex-col gap-1"
                >
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-body text-body-sm text-on-surface font-medium">{{ item.item_name }}</span>
                        <span class="font-mono text-mono-sm text-on-surface font-semibold shrink-0 tabular-nums">
                            {{ item.formatted_line_total }}
                        </span>
                    </div>
                    <p v-if="item.description" class="font-body text-body-sm text-secondary">
                        {{ item.description }}
                    </p>
                    <span class="font-mono text-label-sm text-muted tabular-nums">
                        {{ item.quantity }} {{ item.unit_label }} × {{ item.formatted_unit_price }}
                    </span>
                </div>
            </div>

            <div v-if="quotation.notes" class="pt-3 border-t border-border">
                <span class="font-label text-label-sm text-muted block">Catatan</span>
                <p class="font-body text-body-sm text-on-surface mt-0.5 whitespace-pre-line">{{ quotation.notes }}</p>
            </div>
            <div v-if="quotation.terms_notes" class="pt-3 border-t border-border">
                <span class="font-label text-label-sm text-muted block">Syarat &amp; Ketentuan</span>
                <p class="font-body text-body-sm text-secondary mt-0.5 whitespace-pre-line">{{ quotation.terms_notes }}</p>
            </div>
        </section>

        <!-- Status Update Card -->
        <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3">
            <h2 class="font-title text-title-md text-on-surface">Perbarui Status Penawaran</h2>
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

                <textarea
                    v-model="statusForm.status_note"
                    rows="2"
                    placeholder="Catatan pembaruan status (opsional)..."
                    class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm"
                />

                <button
                    type="submit"
                    :disabled="statusForm.processing"
                    class="w-full bg-primary text-on-primary rounded-sm py-2.5 font-label text-label-sm disabled:opacity-50"
                >
                    {{ statusForm.processing ? 'Menyimpan...' : 'Simpan Perubahan Status' }}
                </button>
            </form>
        </section>
    </AdminMobileLayout>

    <!-- ADMIN DESKTOP LAYOUT -->
    <AdminDesktopLayout v-else>
        <!-- Top Navigation & Action Toolbar -->
        <div class="flex flex-col gap-3">
            <Link
                href="/admin/quotations"
                class="inline-flex items-center gap-1.5 font-label text-label-md text-secondary hover:text-on-surface w-fit"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                <span>Kembali ke Daftar Penawaran</span>
            </Link>

            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="font-mono text-mono-sm text-on-surface font-semibold">
                            {{ quotation.quotation_number }}
                        </span>
                        <span
                            v-if="quotation.revision_number > 1"
                            class="px-2 py-0.5 bg-surface-container border border-border rounded-xs font-mono text-label-sm text-secondary"
                        >
                            Revisi ke-{{ quotation.revision_number }}
                        </span>
                        <span
                            :class="[
                                'inline-flex items-center px-2.5 py-0.5 rounded-xs border font-label text-label-sm',
                                statusBadgeClass(quotation.status),
                            ]"
                        >
                            {{ quotation.status_label }}
                        </span>
                    </div>
                    <h1 class="font-headline text-headline-lg text-on-surface mt-1">
                        {{ quotation.service_name }}
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a
                        :href="`/admin/quotations/${quotation.id}/pdf`"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-surface text-on-surface border border-deep-black rounded-sm font-label text-label-md hover:bg-surface-container"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">picture_as_pdf</span>
                        <span>Pratinjau PDF</span>
                    </a>

                    <a
                        :href="`/admin/quotations/${quotation.id}/pdf?download=1`"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-surface text-on-surface border border-border rounded-sm font-label text-label-md hover:border-deep-black"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
                        <span>Unduh PDF</span>
                    </a>

                    <Link
                        v-if="quotation.is_editable"
                        :href="`/admin/quotations/${quotation.id}/edit`"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
                        <span>Edit Draft</span>
                    </Link>

                    <button
                        v-if="quotation.can_create_revision"
                        type="button"
                        :disabled="isRevising"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50"
                        @click="createRevision"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">content_copy</span>
                        <span>{{ isRevising ? 'Membuat Revisi...' : 'Buat Revisi Baru' }}</span>
                    </button>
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

        <!-- Immutability Notice -->
        <div
            v-if="!quotation.is_editable"
            class="bg-surface border border-dashed border-primary rounded-sm px-5 py-3.5 flex items-center justify-between gap-4"
        >
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-[20px] text-on-surface mt-0.5" aria-hidden="true">lock</span>
                <p class="font-body text-body-sm text-secondary">
                    Penawaran berstatus <strong>{{ quotation.status_label }}</strong> bersifat terkunci (<em>immutable</em>) untuk menjaga riwayat negosiasi klien. Jika diperlukan perubahan harga atau item, buat dokumen revisi baru.
                </p>
            </div>
            <button
                v-if="quotation.can_create_revision"
                type="button"
                :disabled="isRevising"
                class="px-3.5 py-1.5 bg-surface-container border border-deep-black rounded-sm font-label text-label-sm text-on-surface shrink-0 hover:bg-primary hover:text-on-primary"
                @click="createRevision"
            >
                Buat Revisi
            </button>
        </div>

        <!-- Main Workspace Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left 8 Cols: Quotation Document Details -->
            <div class="lg:col-span-8 flex flex-col gap-6">
                <!-- Snapshot Header Info -->
                <section class="bg-surface border border-border rounded-sm p-gutter-xl flex flex-col gap-4">
                    <header class="border-b border-border pb-3 flex items-center justify-between">
                        <h2 class="font-title text-title-lg text-on-surface">Identitas Pelanggan &amp; Referensi Inquiry</h2>
                        <a
                            v-if="whatsappShareUrl"
                            :href="whatsappShareUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-border bg-surface text-on-surface rounded-sm font-label text-label-sm hover:border-deep-black"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chat</span>
                            <span>Kirim Ringkasan ke WhatsApp</span>
                        </a>
                    </header>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <dt class="font-label text-label-sm text-muted">Pelanggan / Instansi</dt>
                            <dd class="font-body text-body-md text-on-surface font-medium mt-0.5">
                                {{ quotation.customer_organization || quotation.customer_name }}
                            </dd>
                            <dd v-if="quotation.customer_organization" class="font-body text-body-sm text-secondary">
                                PIC: {{ quotation.customer_name }}
                            </dd>
                        </div>

                        <div>
                            <dt class="font-label text-label-sm text-muted">Kontak Snapshot</dt>
                            <dd class="font-mono text-mono-sm text-on-surface mt-0.5">{{ quotation.customer_whatsapp }}</dd>
                            <dd v-if="quotation.customer_email" class="font-mono text-label-sm text-secondary">
                                {{ quotation.customer_email }}
                            </dd>
                        </div>

                        <div>
                            <dt class="font-label text-label-sm text-muted">Permintaan Sumber (Inquiry)</dt>
                            <dd class="mt-0.5">
                                <Link
                                    v-if="quotation.inquiry"
                                    :href="`/admin/inquiries/${quotation.inquiry.id}`"
                                    class="font-mono text-mono-sm text-on-surface underline font-semibold"
                                >
                                    {{ quotation.inquiry.reference_number }} ({{ quotation.inquiry.status_label }})
                                </Link>
                                <span v-else class="font-mono text-mono-sm text-muted">—</span>
                            </dd>
                        </div>

                        <div>
                            <dt class="font-label text-label-sm text-muted">Tanggal Terbit &amp; Masa Berlaku</dt>
                            <dd class="font-mono text-mono-sm text-on-surface mt-0.5 tabular-nums">
                                {{ quotation.issued_at || '—' }} s.d. {{ quotation.valid_until || '—' }}
                            </dd>
                        </div>

                        <div v-if="quotation.customer_address" class="sm:col-span-2">
                            <dt class="font-label text-label-sm text-muted">Alamat</dt>
                            <dd class="font-body text-body-sm text-secondary mt-0.5">{{ quotation.customer_address }}</dd>
                        </div>
                    </dl>
                </section>

                <!-- Line Items Table -->
                <section class="bg-surface border border-border rounded-sm overflow-hidden">
                    <header class="px-gutter-xl py-4 border-b border-border flex items-center justify-between">
                        <h2 class="font-title text-title-lg text-on-surface">Rincian Penawaran Harga</h2>
                        <span class="font-mono text-mono-sm text-muted tabular-nums">
                            {{ quotation.items.length }} item
                        </span>
                    </header>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-surface-container border-b border-border">
                                <tr>
                                    <th scope="col" class="px-5 py-3 font-label text-label-sm text-secondary uppercase w-12">
                                        No.
                                    </th>
                                    <th scope="col" class="px-5 py-3 font-label text-label-sm text-secondary uppercase">
                                        Deskripsi Item / Pekerjaan
                                    </th>
                                    <th scope="col" class="px-5 py-3 font-label text-label-sm text-secondary uppercase text-right">
                                        Qty
                                    </th>
                                    <th scope="col" class="px-5 py-3 font-label text-label-sm text-secondary uppercase text-right">
                                        Harga Satuan
                                    </th>
                                    <th scope="col" class="px-5 py-3 font-label text-label-sm text-secondary uppercase text-right">
                                        Subtotal
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr v-for="(item, idx) in quotation.items" :key="item.id">
                                    <td class="px-5 py-3.5 font-mono text-mono-sm text-muted align-top tabular-nums">
                                        {{ idx + 1 }}
                                    </td>
                                    <td class="px-5 py-3.5 align-top">
                                        <p class="font-body text-body-md text-on-surface font-medium">{{ item.item_name }}</p>
                                        <p v-if="item.description" class="font-body text-body-sm text-secondary mt-0.5">
                                            {{ item.description }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono text-mono-sm text-on-surface align-top whitespace-nowrap tabular-nums">
                                        {{ item.quantity }} {{ item.unit_label }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono text-mono-sm text-on-surface align-top whitespace-nowrap tabular-nums">
                                        {{ item.formatted_unit_price }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono text-mono-sm text-on-surface font-semibold align-top whitespace-nowrap tabular-nums">
                                        {{ item.formatted_line_total }}
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-surface-container border-t-2 border-deep-black">
                                <tr>
                                    <td colspan="4" class="px-5 py-4 text-right font-label text-label-md text-on-surface uppercase">
                                        Total Penawaran Harga
                                    </td>
                                    <td class="px-5 py-4 text-right font-headline text-title-lg text-on-surface whitespace-nowrap tabular-nums">
                                        {{ quotation.formatted_total }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                <!-- Notes & Terms -->
                <section
                    v-if="quotation.notes || quotation.terms_notes"
                    class="bg-surface border border-border rounded-sm p-gutter-xl grid grid-cols-1 md:grid-cols-2 gap-6"
                >
                    <div v-if="quotation.notes">
                        <h3 class="font-label text-label-md text-on-surface uppercase">Catatan Penawaran</h3>
                        <p class="font-body text-body-sm text-secondary mt-2 whitespace-pre-line">
                            {{ quotation.notes }}
                        </p>
                    </div>
                    <div v-if="quotation.terms_notes">
                        <h3 class="font-label text-label-md text-on-surface uppercase">Syarat &amp; Ketentuan</h3>
                        <p class="font-body text-body-sm text-secondary mt-2 whitespace-pre-line">
                            {{ quotation.terms_notes }}
                        </p>
                    </div>
                </section>
            </div>

            <!-- Right 4 Cols: Status Workflow, Revision Chain, & Draft Deletion -->
            <aside class="lg:col-span-4 flex flex-col gap-6">
                <!-- Status Update Card -->
                <section class="bg-surface border border-deep-black rounded-sm p-gutter-xl flex flex-col gap-4">
                    <header class="border-b border-border pb-3">
                        <span class="font-mono text-label-sm text-muted uppercase">Kontrol Dokumen</span>
                        <h2 class="font-title text-title-lg text-on-surface mt-0.5">Status Penawaran</h2>
                    </header>

                    <div
                        v-if="quotation.can_convert_to_order"
                        class="bg-surface-inverse text-on-surface-inverse rounded-sm p-3.5 flex flex-col gap-1"
                    >
                        <span class="font-label text-label-sm text-pure-white uppercase">Siap Dikonversi ke Pesanan</span>
                        <p class="font-body text-body-sm text-light-gray">
                            Penawaran ini telah disetujui pelanggan dan siap dijadikan dasar pembuatan Pesanan (Order).
                        </p>
                    </div>

                    <form class="flex flex-col gap-3" @submit.prevent="submitStatusUpdate">
                        <div class="flex flex-col gap-1">
                            <label for="status-select" class="font-label text-label-sm text-on-surface">
                                Ubah Status
                            </label>
                            <select
                                id="status-select"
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

                        <div class="flex flex-col gap-1">
                            <label for="status-note" class="font-label text-label-sm text-on-surface">
                                Catatan Status / Keputusan Klien
                            </label>
                            <textarea
                                id="status-note"
                                v-model="statusForm.status_note"
                                rows="2"
                                placeholder="Misal: Disetujui PIC via WhatsApp pada..."
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                            />
                        </div>

                        <button
                            type="submit"
                            :disabled="statusForm.processing"
                            class="w-full px-4 py-2.5 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-50"
                        >
                            {{ statusForm.processing ? 'Memperbarui...' : 'Simpan Status' }}
                        </button>
                    </form>

                    <div class="pt-3 border-t border-border flex flex-col gap-1 font-body text-body-sm text-muted">
                        <span v-if="quotation.creator_name">Dibuat oleh: {{ quotation.creator_name }}</span>
                        <span v-if="quotation.updater_name">Diperbarui oleh: {{ quotation.updater_name }}</span>
                    </div>
                </section>

                <!-- Revision Chain Card -->
                <section
                    v-if="quotation.parent_quotation || quotation.revisions.length > 0"
                    class="bg-surface border border-border rounded-sm p-gutter-xl flex flex-col gap-3"
                >
                    <h2 class="font-title text-title-md text-on-surface">Rantai Revisi Dokumen</h2>

                    <div v-if="quotation.parent_quotation" class="p-3 bg-surface-container border border-border rounded-sm">
                        <span class="font-label text-label-sm text-muted block">Dokumen Induk</span>
                        <Link
                            :href="`/admin/quotations/${quotation.parent_quotation.id}`"
                            class="font-mono text-mono-sm text-on-surface underline font-semibold"
                        >
                            {{ quotation.parent_quotation.quotation_number }} ({{ quotation.parent_quotation.status_label }})
                        </Link>
                    </div>

                    <div v-if="quotation.revisions.length > 0" class="flex flex-col gap-2">
                        <span class="font-label text-label-sm text-muted">Daftar Revisi Turunan</span>
                        <Link
                            v-for="rev in quotation.revisions"
                            :key="rev.id"
                            :href="`/admin/quotations/${rev.id}`"
                            :class="[
                                'p-3 border rounded-sm flex items-center justify-between gap-2',
                                rev.id === quotation.id
                                    ? 'border-deep-black bg-surface-container'
                                    : 'border-border bg-surface hover:border-deep-black',
                            ]"
                        >
                            <div>
                                <span class="font-mono text-mono-sm text-on-surface font-semibold block">
                                    {{ rev.quotation_number }}
                                </span>
                                <span class="font-label text-label-sm text-secondary">{{ rev.status_label }}</span>
                            </div>
                            <span class="font-mono text-mono-sm text-on-surface tabular-nums">
                                {{ rev.formatted_total }}
                            </span>
                        </Link>
                    </div>
                </section>

                <!-- Delete Draft Zone -->
                <section
                    v-if="quotation.is_editable"
                    class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-2.5"
                >
                    <h3 class="font-label text-label-md text-on-surface">Hapus Draft Penawaran</h3>
                    <p class="font-body text-body-sm text-secondary">
                        Draft yang belum dikirim dapat dihapus secara permanen.
                    </p>

                    <button
                        v-if="!confirmDeleteDraft"
                        type="button"
                        class="w-full px-3.5 py-2 border border-border bg-surface text-secondary rounded-sm font-label text-label-sm hover:border-deep-black hover:text-on-surface"
                        @click="confirmDeleteDraft = true"
                    >
                        Hapus Draft Ini
                    </button>

                    <div v-else class="flex items-center gap-2">
                        <button
                            type="button"
                            class="flex-1 px-3 py-2 bg-primary text-on-primary rounded-sm font-label text-label-sm"
                            @click="deleteDraft"
                        >
                            Ya, Hapus Permanen
                        </button>
                        <button
                            type="button"
                            class="px-3 py-2 border border-border bg-surface text-secondary rounded-sm font-label text-label-sm"
                            @click="confirmDeleteDraft = false"
                        >
                            Batal
                        </button>
                    </div>
                </section>
            </aside>
        </div>
    </AdminDesktopLayout>
</template>