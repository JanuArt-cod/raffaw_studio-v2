<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../../composables/useViewportLayout';
import AdminDesktopLayout from '../../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    mode: {
        type: String,
        default: 'create',
    },
    quotation: {
        type: Object,
        default: null,
    },
    selectedInquiryId: {
        type: Number,
        default: null,
    },
    eligibleInquiries: {
        type: Array,
        default: () => [],
    },
    defaultIssuedAt: {
        type: String,
        default: '',
    },
    defaultValidUntil: {
        type: String,
        default: '',
    },
});

const page = usePage();
const { isMobileLayout } = useViewportLayout(1024);

const isEditMode = computed(() => props.mode === 'edit' && props.quotation !== null);
const flashError = computed(() => page.props.flash?.error || '');

const initialInquiryId = computed(() => {
    if (isEditMode.value) {
        return props.quotation.inquiry_id;
    }
    if (props.selectedInquiryId && props.eligibleInquiries.some((i) => i.id === props.selectedInquiryId)) {
        return props.selectedInquiryId;
    }
    return props.eligibleInquiries[0]?.id ?? '';
});

const selectedInquiryObj = computed(() => {
    if (isEditMode.value) {
        return null;
    }
    return props.eligibleInquiries.find((i) => Number(i.id) === Number(form.inquiry_id)) ?? null;
});

const buildInitialItems = () => {
    if (isEditMode.value && Array.isArray(props.quotation?.items) && props.quotation.items.length > 0) {
        return props.quotation.items.map((item) => ({
            item_name: item.item_name || '',
            description: item.description || '',
            unit_label: item.unit_label || 'Paket',
            quantity: Number(item.quantity || 1),
            unit_price: Number(item.unit_price || 0),
        }));
    }

    const firstInq = props.eligibleInquiries.find((i) => Number(i.id) === Number(initialInquiryId.value))
        ?? props.eligibleInquiries[0]
        ?? null;

    if (firstInq) {
        return [
            {
                item_name: firstInq.service_name || 'Paket Layanan Studio',
                description: firstInq.pricing_label ? `Acuan katalog: ${firstInq.pricing_label}` : '',
                unit_label: 'Paket',
                quantity: 1,
                unit_price: Number(firstInq.default_price || 0),
            },
        ];
    }

    return [
        {
            item_name: '',
            description: '',
            unit_label: 'Paket',
            quantity: 1,
            unit_price: 0,
        },
    ];
};

const form = useForm({
    inquiry_id: initialInquiryId.value,
    issued_at: isEditMode.value ? (props.quotation.issued_at || props.defaultIssuedAt) : props.defaultIssuedAt,
    valid_until: isEditMode.value ? (props.quotation.valid_until || props.defaultValidUntil) : props.defaultValidUntil,
    notes: isEditMode.value ? (props.quotation.notes || '') : '',
    terms_notes: isEditMode.value
        ? (props.quotation.terms_notes || '')
        : 'Pembayaran DP minimal 50% setelah penawaran disetujui. Pelunasan dilakukan sebelum serah terima file final.',
    action: 'save_draft',
    items: buildInitialItems(),
});

const hasCustomizedItems = ref(isEditMode.value);

watch(
    () => form.inquiry_id,
    (newInquiryId) => {
        if (isEditMode.value || hasCustomizedItems.value) {
            return;
        }
        const inq = props.eligibleInquiries.find((i) => Number(i.id) === Number(newInquiryId));
        if (!inq) {
            return;
        }
        form.items = [
            {
                item_name: inq.service_name || 'Paket Layanan Studio',
                description: inq.pricing_label ? `Acuan katalog: ${inq.pricing_label}` : '',
                unit_label: 'Paket',
                quantity: 1,
                unit_price: Number(inq.default_price || 0),
            },
        ];
    }
);

const addItemRow = () => {
    hasCustomizedItems.value = true;
    form.items.push({
        item_name: '',
        description: '',
        unit_label: 'Paket',
        quantity: 1,
        unit_price: 0,
    });
};

const removeItemRow = (index) => {
    if (form.items.length <= 1) {
        return;
    }
    hasCustomizedItems.value = true;
    form.items.splice(index, 1);
};

const moveItemRow = (index, direction) => {
    const targetIndex = index + direction;
    if (targetIndex < 0 || targetIndex >= form.items.length) {
        return;
    }
    hasCustomizedItems.value = true;
    const copy = [...form.items];
    const [moved] = copy.splice(index, 1);
    copy.splice(targetIndex, 0, moved);
    form.items = copy;
};

const calculateRowTotal = (row) => {
    const qty = Math.max(1, Number(row.quantity || 0));
    const price = Math.max(0, Number(row.unit_price || 0));
    return qty * price;
};

const estimatedGrandTotal = computed(() =>
    form.items.reduce((sum, row) => sum + calculateRowTotal(row), 0)
);

const formatRupiah = (amount) => {
    const numeric = Math.max(0, Math.round(Number(amount || 0)));
    return `Rp ${numeric.toLocaleString('id-ID')}`;
};

const submitForm = (actionType) => {
    form.action = actionType;

    if (isEditMode.value) {
        form.put(`/admin/quotations/${props.quotation.id}`, {
            preserveScroll: true,
        });
        return;
    }

    form.post('/admin/quotations', {
        preserveScroll: true,
    });
};

const pageTitle = computed(() =>
    isEditMode.value
        ? `Edit Draft ${props.quotation.quotation_number}`
        : 'Buat Penawaran Harga Baru'
);
</script>

<template>
    <Head :title="pageTitle" />

    <!-- ADMIN MOBILE PWA LAYOUT -->
    <AdminMobileLayout v-if="isMobileLayout">
        <div class="flex items-center justify-between gap-2">
            <Link
                :href="isEditMode ? `/admin/quotations/${quotation.id}` : '/admin/quotations'"
                class="inline-flex items-center gap-1 font-label text-label-sm text-secondary hover:text-on-surface"
            >
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
                <span>Kembali</span>
            </Link>
            <span v-if="isEditMode" class="font-mono text-mono-sm text-on-surface font-semibold">
                {{ quotation.quotation_number }}
            </span>
        </div>

        <h1 class="font-headline text-headline-lg-mobile text-on-surface">
            {{ pageTitle }}
        </h1>

        <div
            v-if="flashError"
            role="alert"
            class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm p-3 font-body text-body-sm"
        >
            {{ flashError }}
        </div>

        <section
            v-if="!isEditMode && eligibleInquiries.length === 0"
            class="bg-surface border border-border rounded-sm p-5 flex flex-col gap-3"
        >
            <h2 class="font-title text-title-md text-on-surface">Tidak ada Inquiry aktif</h2>
            <p class="font-body text-body-sm text-secondary">
                Setiap penawaran harga wajib terhubung ke permintaan masuk (Inquiry) yang berstatus aktif.
            </p>
            <Link
                href="/admin/inquiries"
                class="bg-primary text-on-primary rounded-sm py-2 px-3 font-label text-label-sm text-center"
            >
                Lihat Daftar Permintaan
            </Link>
        </section>

        <form v-else class="flex flex-col gap-4" @submit.prevent="submitForm('save_draft')">
            <!-- Inquiry Source Section -->
            <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3">
                <h2 class="font-title text-title-md text-on-surface">1. Permintaan &amp; Klien</h2>

                <template v-if="isEditMode">
                    <div class="bg-surface-container border border-border rounded-sm p-3 flex flex-col gap-1">
                        <span class="font-mono text-mono-sm text-on-surface font-semibold">
                            {{ quotation.inquiry?.reference_number }} • {{ quotation.service_name }}
                        </span>
                        <span class="font-body text-body-sm text-secondary">
                            {{ quotation.customer_organization || quotation.customer_name }} ({{ quotation.customer_whatsapp }})
                        </span>
                    </div>
                </template>

                <template v-else>
                    <div class="flex flex-col gap-1.5">
                        <label for="mobile-inquiry-id" class="font-label text-label-sm text-on-surface">
                            Pilih Inquiry Sumber *
                        </label>
                        <select
                            id="mobile-inquiry-id"
                            v-model="form.inquiry_id"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                        >
                            <option
                                v-for="inq in eligibleInquiries"
                                :key="inq.id"
                                :value="inq.id"
                            >
                                {{ inq.reference_number }} — {{ inq.organization_name || inq.customer_name }} ({{ inq.service_name }})
                            </option>
                        </select>
                        <p v-if="form.errors.inquiry_id" class="font-body text-body-sm text-on-surface underline">
                            {{ form.errors.inquiry_id }}
                        </p>
                    </div>

                    <div
                        v-if="selectedInquiryObj"
                        class="bg-surface-container border border-border rounded-sm p-3 flex flex-col gap-1 font-body text-body-sm"
                    >
                        <span class="font-medium text-on-surface">
                            {{ selectedInquiryObj.organization_name || selectedInquiryObj.customer_name }}
                        </span>
                        <span class="text-secondary">Layanan: {{ selectedInquiryObj.service_name }}</span>
                        <span class="font-mono text-label-sm text-muted">WA: {{ selectedInquiryObj.whatsapp }}</span>
                    </div>
                </template>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="flex flex-col gap-1">
                        <label for="mobile-issued-at" class="font-label text-label-sm text-on-surface">Tanggal Terbit</label>
                        <input
                            id="mobile-issued-at"
                            v-model="form.issued_at"
                            type="date"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-2.5 py-2 font-mono text-label-sm"
                        >
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="mobile-valid-until" class="font-label text-label-sm text-on-surface">Berlaku Hingga</label>
                        <input
                            id="mobile-valid-until"
                            v-model="form.valid_until"
                            type="date"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-2.5 py-2 font-mono text-label-sm"
                        >
                    </div>
                </div>
                <p v-if="form.errors.valid_until" class="font-body text-body-sm text-on-surface underline">
                    {{ form.errors.valid_until }}
                </p>
            </section>

            <!-- Line Items Section -->
            <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-title text-title-md text-on-surface">2. Rincian Biaya</h2>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-primary text-on-primary rounded-sm font-label text-label-sm"
                        @click="addItemRow"
                    >
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">add</span>
                        <span>Tambah Item</span>
                    </button>
                </div>

                <div
                    v-for="(row, index) in form.items"
                    :key="index"
                    class="border border-border bg-surface-container rounded-sm p-3 flex flex-col gap-2.5"
                >
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-label-sm text-muted">Item #{{ index + 1 }}</span>
                        <div class="flex items-center gap-1.5">
                            <button
                                v-if="form.items.length > 1"
                                type="button"
                                class="px-2 py-0.5 border border-border bg-surface rounded-xs font-label text-label-sm text-secondary"
                                @click="removeItemRow(index)"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>

                    <input
                        v-model="row.item_name"
                        type="text"
                        placeholder="Nama item / paket pekerjaan *"
                        required
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm"
                        @input="hasCustomizedItems = true"
                    >

                    <input
                        v-model="row.description"
                        type="text"
                        placeholder="Deskripsi singkat / spesifikasi (opsional)"
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-1.5 font-body text-body-sm"
                        @input="hasCustomizedItems = true"
                    >

                    <div class="grid grid-cols-3 gap-2">
                        <div class="flex flex-col gap-1">
                            <label class="font-label text-label-sm text-muted">Qty</label>
                            <input
                                v-model.number="row.quantity"
                                type="number"
                                min="1"
                                required
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-2.5 py-1.5 font-mono text-mono-sm tabular-nums"
                                @input="hasCustomizedItems = true"
                            >
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="font-label text-label-sm text-muted">Satuan</label>
                            <input
                                v-model="row.unit_label"
                                type="text"
                                placeholder="Paket"
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-2.5 py-1.5 font-body text-body-sm"
                                @input="hasCustomizedItems = true"
                            >
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="font-label text-label-sm text-muted">Harga (Rp)</label>
                            <input
                                v-model.number="row.unit_price"
                                type="number"
                                min="0"
                                step="1000"
                                required
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-2.5 py-1.5 font-mono text-mono-sm tabular-nums"
                                @input="hasCustomizedItems = true"
                            >
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-1.5 border-t border-border">
                        <span class="font-label text-label-sm text-muted">Subtotal Item</span>
                        <span class="font-mono text-mono-sm text-on-surface font-semibold tabular-nums">
                            {{ formatRupiah(calculateRowTotal(row)) }}
                        </span>
                    </div>
                </div>

                <!-- Grand Total Box -->
                <div class="bg-surface-inverse text-on-surface-inverse rounded-sm p-3.5 flex items-center justify-between">
                    <span class="font-label text-label-md text-light-gray">Estimasi Total Penawaran</span>
                    <span class="font-headline text-title-lg text-pure-white tabular-nums">
                        {{ formatRupiah(estimatedGrandTotal) }}
                    </span>
                </div>
            </section>

            <!-- Notes & Terms -->
            <section class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-3">
                <h2 class="font-title text-title-md text-on-surface">3. Catatan &amp; Ketentuan</h2>
                <div class="flex flex-col gap-1">
                    <label for="mobile-notes" class="font-label text-label-sm text-on-surface">Catatan Penawaran</label>
                    <textarea
                        id="mobile-notes"
                        v-model="form.notes"
                        rows="2"
                        placeholder="Catatan khusus mengenai ruang lingkup atau estimasi waktu..."
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm"
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <label for="mobile-terms" class="font-label text-label-sm text-on-surface">Syarat &amp; Ketentuan</label>
                    <textarea
                        id="mobile-terms"
                        v-model="form.terms_notes"
                        rows="3"
                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm"
                    />
                </div>
            </section>

            <!-- Submit Buttons -->
            <div class="flex flex-col gap-2">
                <button
                    type="button"
                    :disabled="form.processing"
                    class="w-full bg-primary text-on-primary rounded-sm py-3 font-label text-label-md disabled:opacity-50"
                    @click="submitForm('mark_sent')"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan & Tandai Dikirim' }}
                </button>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full bg-surface text-on-surface border border-deep-black rounded-sm py-2.5 font-label text-label-md disabled:opacity-50"
                >
                    Simpan sebagai Draft
                </button>
            </div>
        </form>
    </AdminMobileLayout>

    <!-- ADMIN DESKTOP LAYOUT -->
    <AdminDesktopLayout v-else>
        <div class="flex flex-col gap-2">
            <Link
                :href="isEditMode ? `/admin/quotations/${quotation.id}` : '/admin/quotations'"
                class="inline-flex items-center gap-1.5 font-label text-label-md text-secondary hover:text-on-surface w-fit"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                <span>{{ isEditMode ? 'Kembali ke Detail Penawaran' : 'Kembali ke Daftar Penawaran' }}</span>
            </Link>

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        {{ isEditMode ? `Penyuntingan Draft • ${quotation.quotation_number}` : 'Dokumen Penawaran Baru' }}
                    </span>
                    <h1 class="font-headline text-headline-lg text-on-surface mt-0.5">
                        {{ pageTitle }}
                    </h1>
                </div>
            </div>
        </div>

        <div
            v-if="flashError"
            role="alert"
            class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm px-4 py-3 font-body text-body-md"
        >
            {{ flashError }}
        </div>

        <section
            v-if="!isEditMode && eligibleInquiries.length === 0"
            class="bg-surface border border-border rounded-sm p-10 text-center flex flex-col items-center gap-3"
        >
            <span class="material-symbols-outlined text-[36px] text-muted" aria-hidden="true">inbox</span>
            <h2 class="font-title text-title-lg text-on-surface">Belum ada Inquiry aktif yang dapat dibuatkan penawaran</h2>
            <p class="font-body text-body-md text-secondary max-w-lg">
                Sesuai alur operasional studio, setiap dokumen penawaran harga wajib terhubung ke permintaan masuk (Inquiry) yang masih aktif.
            </p>
            <Link
                href="/admin/inquiries"
                class="mt-1 px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary"
            >
                Buka Manajemen Permintaan
            </Link>
        </section>

        <form v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start" @submit.prevent="submitForm('save_draft')">
            <!-- Left Main Column (8 cols) -->
            <div class="lg:col-span-8 flex flex-col gap-6">
                <!-- Card 1: Inquiry Source & Dates -->
                <section class="bg-surface border border-border rounded-sm p-gutter-xl flex flex-col gap-5">
                    <header class="border-b border-border pb-3">
                        <h2 class="font-title text-title-lg text-on-surface">1. Referensi Permintaan &amp; Masa Berlaku</h2>
                        <p class="font-body text-body-sm text-muted">
                            Penawaran harga terikat pada satu Inquiry sumber dan menyimpan snapshot identitas klien.
                        </p>
                    </header>

                    <template v-if="isEditMode">
                        <div class="bg-surface-container border border-border rounded-sm p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <span class="font-label text-label-sm text-muted block">Nomor Referensi Inquiry</span>
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                    {{ quotation.inquiry?.reference_number }}
                                </span>
                            </div>
                            <div>
                                <span class="font-label text-label-sm text-muted block">Layanan</span>
                                <span class="font-body text-body-md text-on-surface font-medium">
                                    {{ quotation.service_name }}
                                </span>
                            </div>
                            <div>
                                <span class="font-label text-label-sm text-muted block">Pelanggan / Instansi</span>
                                <span class="font-body text-body-md text-on-surface">
                                    {{ quotation.customer_organization || quotation.customer_name }}
                                </span>
                            </div>
                            <div>
                                <span class="font-label text-label-sm text-muted block">Kontak WhatsApp</span>
                                <span class="font-mono text-mono-sm text-on-surface">
                                    {{ quotation.customer_whatsapp }}
                                </span>
                            </div>
                        </div>
                    </template>

                    <template v-else>
                        <div class="flex flex-col gap-1.5">
                            <label for="desktop-inquiry-id" class="font-label text-label-md text-on-surface">
                                Pilih Permintaan Masuk (Inquiry) *
                            </label>
                            <select
                                id="desktop-inquiry-id"
                                v-model="form.inquiry_id"
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3.5 py-2.5 font-body text-body-md focus:border-primary focus:outline-none"
                            >
                                <option
                                    v-for="inq in eligibleInquiries"
                                    :key="inq.id"
                                    :value="inq.id"
                                >
                                    {{ inq.reference_number }} — {{ inq.organization_name || inq.customer_name }} • {{ inq.service_name }}
                                </option>
                            </select>
                            <p v-if="form.errors.inquiry_id" class="font-body text-body-sm text-on-surface underline">
                                {{ form.errors.inquiry_id }}
                            </p>
                        </div>

                        <div
                            v-if="selectedInquiryObj"
                            class="bg-surface-container border border-border rounded-sm p-4 flex flex-col gap-2"
                        >
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <span class="font-label text-label-sm text-muted block">Pemohon / Instansi</span>
                                    <span class="font-body text-body-sm text-on-surface font-medium">
                                        {{ selectedInquiryObj.organization_name || selectedInquiryObj.customer_name }}
                                    </span>
                                </div>
                                <div>
                                    <span class="font-label text-label-sm text-muted block">WhatsApp / Email</span>
                                    <span class="font-mono text-label-sm text-on-surface block">
                                        {{ selectedInquiryObj.whatsapp }}
                                    </span>
                                    <span v-if="selectedInquiryObj.email" class="font-mono text-label-sm text-secondary block">
                                        {{ selectedInquiryObj.email }}
                                    </span>
                                </div>
                                <div>
                                    <span class="font-label text-label-sm text-muted block">Harga Acuan Katalog</span>
                                    <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                        {{ formatRupiah(selectedInquiryObj.default_price) }}
                                    </span>
                                </div>
                            </div>
                            <p v-if="selectedInquiryObj.message" class="font-body text-body-sm text-secondary pt-2 border-t border-border">
                                <strong>Ringkasan Kebutuhan:</strong> {{ selectedInquiryObj.message }}
                            </p>
                        </div>
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <label for="desktop-issued-at" class="font-label text-label-md text-on-surface">
                                Tanggal Terbit Penawaran
                            </label>
                            <input
                                id="desktop-issued-at"
                                v-model="form.issued_at"
                                type="date"
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3.5 py-2 font-mono text-mono-sm focus:border-primary focus:outline-none"
                            >
                            <p v-if="form.errors.issued_at" class="font-body text-body-sm text-on-surface underline">
                                {{ form.errors.issued_at }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="desktop-valid-until" class="font-label text-label-md text-on-surface">
                                Berlaku Hingga
                            </label>
                            <input
                                id="desktop-valid-until"
                                v-model="form.valid_until"
                                type="date"
                                class="w-full bg-surface text-on-surface border border-border rounded-sm px-3.5 py-2 font-mono text-mono-sm focus:border-primary focus:outline-none"
                            >
                            <p v-if="form.errors.valid_until" class="font-body text-body-sm text-on-surface underline">
                                {{ form.errors.valid_until }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Card 2: Dynamic Quotation Items -->
                <section class="bg-surface border border-border rounded-sm p-gutter-xl flex flex-col gap-5">
                    <header class="border-b border-border pb-3 flex items-center justify-between gap-4">
                        <div>
                            <h2 class="font-title text-title-lg text-on-surface">2. Rincian Item &amp; Komponen Harga</h2>
                            <p class="font-body text-body-sm text-muted">
                                Susun paket layanan, kuantitas, satuan, dan harga satuan. Total akhir akan dihitung ulang secara presisi di server.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary shrink-0"
                            @click="addItemRow"
                        >
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                            <span>Tambah Baris Item</span>
                        </button>
                    </header>

                    <p v-if="form.errors.items" class="font-body text-body-sm text-on-surface underline">
                        {{ form.errors.items }}
                    </p>

                    <div class="flex flex-col gap-4">
                        <div
                            v-for="(row, index) in form.items"
                            :key="index"
                            class="border border-border bg-surface-container rounded-sm p-4 flex flex-col gap-3"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                    Baris #{{ index + 1 }}
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        v-if="index > 0"
                                        type="button"
                                        title="Naikkan urutan"
                                        class="p-1 border border-border bg-surface text-secondary rounded-xs hover:text-on-surface"
                                        @click="moveItemRow(index, -1)"
                                    >
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_upward</span>
                                    </button>
                                    <button
                                        v-if="index < form.items.length - 1"
                                        type="button"
                                        title="Turunkan urutan"
                                        class="p-1 border border-border bg-surface text-secondary rounded-xs hover:text-on-surface"
                                        @click="moveItemRow(index, 1)"
                                    >
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_downward</span>
                                    </button>
                                    <button
                                        v-if="form.items.length > 1"
                                        type="button"
                                        class="px-2.5 py-1 border border-border bg-surface text-secondary rounded-xs font-label text-label-sm hover:border-deep-black hover:text-on-surface"
                                        @click="removeItemRow(index)"
                                    >
                                        Hapus Baris
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-7 flex flex-col gap-1">
                                    <label :for="`item-name-${index}`" class="font-label text-label-sm text-on-surface">
                                        Nama Item / Pekerjaan *
                                    </label>
                                    <input
                                        :id="`item-name-${index}`"
                                        v-model="row.item_name"
                                        type="text"
                                        required
                                        placeholder="Contoh: Desain Logo Utama & Brand Guidelines"
                                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                                        @input="hasCustomizedItems = true"
                                    >
                                    <p
                                        v-if="form.errors[`items.${index}.item_name`]"
                                        class="font-body text-body-sm text-on-surface underline"
                                    >
                                        {{ form.errors[`items.${index}.item_name`] }}
                                    </p>
                                </div>

                                <div class="sm:col-span-2 flex flex-col gap-1">
                                    <label :for="`item-qty-${index}`" class="font-label text-label-sm text-on-surface">
                                        Qty *
                                    </label>
                                    <input
                                        :id="`item-qty-${index}`"
                                        v-model.number="row.quantity"
                                        type="number"
                                        min="1"
                                        required
                                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm tabular-nums focus:border-primary focus:outline-none"
                                        @input="hasCustomizedItems = true"
                                    >
                                </div>

                                <div class="sm:col-span-3 flex flex-col gap-1">
                                    <label :for="`item-unit-${index}`" class="font-label text-label-sm text-on-surface">
                                        Satuan
                                    </label>
                                    <input
                                        :id="`item-unit-${index}`"
                                        v-model="row.unit_label"
                                        type="text"
                                        placeholder="Paket / Halaman / Revisi"
                                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                                        @input="hasCustomizedItems = true"
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                <div class="sm:col-span-7 flex flex-col gap-1">
                                    <label :for="`item-desc-${index}`" class="font-label text-label-sm text-muted">
                                        Keterangan / Deliverable (Opsional)
                                    </label>
                                    <input
                                        :id="`item-desc-${index}`"
                                        v-model="row.description"
                                        type="text"
                                        placeholder="Rincian deliverable, jumlah alternatif konsep, atau spesifikasi teknis"
                                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm focus:border-primary focus:outline-none"
                                        @input="hasCustomizedItems = true"
                                    >
                                </div>

                                <div class="sm:col-span-3 flex flex-col gap-1">
                                    <label :for="`item-price-${index}`" class="font-label text-label-sm text-on-surface">
                                        Harga Satuan (Rp) *
                                    </label>
                                    <input
                                        :id="`item-price-${index}`"
                                        v-model.number="row.unit_price"
                                        type="number"
                                        min="0"
                                        step="1000"
                                        required
                                        class="w-full bg-surface text-on-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm tabular-nums focus:border-primary focus:outline-none"
                                        @input="hasCustomizedItems = true"
                                    >
                                </div>

                                <div class="sm:col-span-2 bg-surface border border-border rounded-sm px-3 py-2 text-right">
                                    <span class="font-label text-label-sm text-muted block">Jumlah</span>
                                    <span class="font-mono text-mono-sm text-on-surface font-semibold tabular-nums">
                                        {{ formatRupiah(calculateRowTotal(row)) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Card 3: Notes & Terms -->
                <section class="bg-surface border border-border rounded-sm p-gutter-xl flex flex-col gap-4">
                    <header class="border-b border-border pb-3">
                        <h2 class="font-title text-title-lg text-on-surface">3. Catatan &amp; Syarat Ketentuan</h2>
                    </header>

                    <div class="flex flex-col gap-1.5">
                        <label for="desktop-notes" class="font-label text-label-md text-on-surface">
                            Catatan Penawaran (Tampil pada PDF)
                        </label>
                        <textarea
                            id="desktop-notes"
                            v-model="form.notes"
                            rows="3"
                            placeholder="Catatan khusus mengenai ruang lingkup pekerjaan, estimasi durasi, atau opsi tambahan..."
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3.5 py-2.5 font-body text-body-sm focus:border-primary focus:outline-none"
                        />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="desktop-terms" class="font-label text-label-md text-on-surface">
                            Syarat &amp; Ketentuan Pembayaran
                        </label>
                        <textarea
                            id="desktop-terms"
                            v-model="form.terms_notes"
                            rows="3"
                            class="w-full bg-surface text-on-surface border border-border rounded-sm px-3.5 py-2.5 font-body text-body-sm focus:border-primary focus:outline-none"
                        />
                    </div>
                </section>
            </div>

            <!-- Right Summary & Action Panel (4 cols) -->
            <aside class="lg:col-span-4 bg-surface border border-deep-black rounded-sm p-gutter-xl flex flex-col gap-5 sticky top-24">
                <div class="border-b border-border pb-3">
                    <span class="font-mono text-label-sm text-muted uppercase">Ringkasan Penawaran</span>
                    <h2 class="font-title text-title-lg text-on-surface mt-0.5">Kalkulasi &amp; Penerbitan</h2>
                </div>

                <dl class="flex flex-col gap-2.5">
                    <div class="flex items-center justify-between">
                        <dt class="font-body text-body-sm text-secondary">Jumlah Baris Item</dt>
                        <dd class="font-mono text-mono-sm text-on-surface tabular-nums">{{ form.items.length }} item</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="font-body text-body-sm text-secondary">Tanggal Terbit</dt>
                        <dd class="font-mono text-mono-sm text-on-surface tabular-nums">{{ form.issued_at || '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="font-body text-body-sm text-secondary">Berlaku Hingga</dt>
                        <dd class="font-mono text-mono-sm text-on-surface tabular-nums">{{ form.valid_until || '—' }}</dd>
                    </div>
                </dl>

                <div class="bg-surface-inverse text-on-surface-inverse rounded-sm p-4 flex flex-col gap-1">
                    <span class="font-label text-label-sm text-light-gray uppercase">Total Penawaran</span>
                    <span class="font-headline text-headline-md text-pure-white tabular-nums">
                        {{ formatRupiah(estimatedGrandTotal) }}
                    </span>
                    <span class="font-body text-body-sm text-light-gray mt-1">
                        Total diverifikasi ulang oleh server saat disimpan.
                    </span>
                </div>

                <div class="flex flex-col gap-2.5 pt-2 border-t border-border">
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="w-full px-4 py-3 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary transition-colors duration-state-change disabled:opacity-50"
                        @click="submitForm('mark_sent')"
                    >
                        {{ form.processing ? 'Memproses...' : 'Simpan & Tandai Dikirim' }}
                    </button>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full px-4 py-2.5 bg-surface text-on-surface border border-deep-black rounded-sm font-label text-label-md hover:bg-surface-container transition-colors duration-state-change disabled:opacity-50"
                    >
                        Simpan sebagai Draft
                    </button>
                </div>

                <p class="font-body text-body-sm text-muted">
                    <strong>Catatan:</strong> Setelah penawaran berstatus <em>Dikirim</em>, rincian dokumen dikunci agar riwayat penawaran ke klien tetap konsisten. Perubahan berikutnya dilakukan melalui fitur <em>Buat Revisi</em>.
                </p>
            </aside>
        </form>
    </AdminDesktopLayout>
</template>