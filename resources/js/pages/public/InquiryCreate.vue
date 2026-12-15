<script setup>
import { computed, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import PublicDesktopLayout from '../../layouts/public/PublicDesktopLayout.vue';
import PublicMobileLayout from '../../layouts/public/PublicMobileLayout.vue';

const props = defineProps({
    services: {
        type: Array,
        required: true,
    },
    selectedServiceSlug: {
        type: String,
        default: '',
    },
    customerTypes: {
        type: Array,
        required: true,
    },
    submittedInquiry: {
        type: Object,
        default: null,
    },
});

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();

const siteSettings = computed(() => page.props.siteSettings ?? {});
const receiptInquiry = computed(
    () => props.submittedInquiry ?? page.props.flash?.submitted_inquiry ?? null
);

const initialService = computed(() => {
    if (props.selectedServiceSlug) {
        const matched = props.services.find((s) => s.slug === props.selectedServiceSlug);
        if (matched) {
            return matched;
        }
    }

    return props.services[0] ?? null;
});

const buildInitialAnswers = (service) => {
    const map = {};
    if (!service || !Array.isArray(service.form_fields)) {
        return map;
    }

    for (const field of service.form_fields) {
        map[field.id] = field.field_type === 'multiple_choice' ? [] : '';
    }

    return map;
};

const form = useForm({
    service_id: initialService.value?.id ?? '',
    customer_type: props.customerTypes[0]?.value ?? 'individual',
    name: '',
    organization_name: '',
    whatsapp: '',
    email: '',
    address: '',
    message: '',
    drive_url: '',
    answers: buildInitialAnswers(initialService.value),
});

const selectedService = computed(
    () => props.services.find((s) => Number(s.id) === Number(form.service_id)) ?? null
);

const selectedCustomerTypeMeta = computed(
    () => props.customerTypes.find((t) => t.value === form.customer_type) ?? null
);

const requiresOrganization = computed(
    () => Boolean(selectedCustomerTypeMeta.value?.requires_organization)
);

watch(
    () => form.service_id,
    (nextServiceId) => {
        const nextService = props.services.find((s) => Number(s.id) === Number(nextServiceId));
        form.answers = buildInitialAnswers(nextService);
    }
);

const toggleMultipleChoice = (fieldId, optionValue) => {
    const current = Array.isArray(form.answers[fieldId]) ? [...form.answers[fieldId]] : [];
    const idx = current.indexOf(optionValue);
    if (idx >= 0) {
        current.splice(idx, 1);
    } else {
        current.push(optionValue);
    }
    form.answers[fieldId] = current;
};

const submitInquiry = () => {
    form.post('/ajukan', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset(
                'name',
                'organization_name',
                'whatsapp',
                'email',
                'address',
                'message',
                'drive_url'
            );
            form.answers = buildInitialAnswers(selectedService.value);
        },
    });
};

const whatsappConfirmationUrl = computed(() => {
    const rawWa = String(siteSettings.value.whatsapp || '').replace(/\D+/g, '');
    if (!rawWa || !receiptInquiry.value) {
        return null;
    }

    const normalized = rawWa.startsWith('0') ? `62${rawWa.slice(1)}` : rawWa;
    const text = encodeURIComponent(
        `Halo Raffaw Studio, saya baru mengajukan layanan ${receiptInquiry.value.service_name} dengan nomor referensi ${receiptInquiry.value.reference_number}.`
    );

    return `https://wa.me/${normalized}?text=${text}`;
});
</script>

<template>
    <Head title="Ajukan Layanan — Raffaw Studio" />

    <component :is="isMobileLayout ? PublicMobileLayout : PublicDesktopLayout">
        <div class="max-w-7xl mx-auto px-5 lg:px-8 py-8 lg:py-14 flex flex-col gap-8">
            <!-- Header -->
            <div class="border-b border-border pb-6 flex flex-col gap-2">
                <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                    Formulir Pengajuan Layanan
                </span>
                <h1 class="font-display text-display-md-mobile lg:text-display-lg text-on-surface text-balance">
                    Ajukan Kebutuhan Proyek Anda.
                </h1>
                <p class="font-body text-body-md text-secondary max-w-2xl">
                    Pilih satu layanan, lengkapi identitas pemohon dan spesifikasi singkat, lalu kirim pengajuan tanpa perlu membuat akun.
                </p>
            </div>

            <!-- Submission Receipt Banner -->
            <section
                v-if="receiptInquiry"
                role="status"
                aria-live="polite"
                class="border-2 border-deep-black bg-surface-container rounded-sm p-6 flex flex-col gap-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-3">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[22px] text-on-surface" aria-hidden="true">
                            task_alt
                        </span>
                        <h2 class="font-headline text-headline-sm text-on-surface">
                            Pengajuan Layanan Berhasil Diterima
                        </h2>
                    </div>

                    <span class="px-3 py-1 bg-surface-inverse text-on-surface-inverse rounded-xs font-mono text-mono-sm">
                        {{ receiptInquiry.reference_number }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 font-body text-body-sm">
                    <div>
                        <span class="font-label text-label-sm text-muted uppercase block">Nomor Referensi</span>
                        <span class="font-mono text-mono-sm text-on-surface font-semibold">
                            {{ receiptInquiry.reference_number }}
                        </span>
                    </div>
                    <div>
                        <span class="font-label text-label-sm text-muted uppercase block">Layanan Diajukan</span>
                        <span class="text-on-surface font-medium">
                            {{ receiptInquiry.service_code }} — {{ receiptInquiry.service_name }}
                        </span>
                    </div>
                    <div>
                        <span class="font-label text-label-sm text-muted uppercase block">Pemohon / WhatsApp</span>
                        <span class="text-on-surface">
                            {{ receiptInquiry.submitted_name }} ({{ receiptInquiry.submitted_whatsapp }})
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <p class="font-body text-body-sm text-secondary">
                        Simpan nomor referensi Anda. Tim Raffaw Studio akan meninjau pengajuan dan menghubungi nomor WhatsApp Anda.
                    </p>

                    <a
                        v-if="whatsappConfirmationUrl"
                        :href="whatsappConfirmationUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="min-h-[44px] inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-md hover:bg-secondary"
                    >
                        <span>Konfirmasi via WhatsApp</span>
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                    </a>
                </div>
            </section>

            <!-- Main Form & Summary Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <form
                    class="lg:col-span-8 flex flex-col gap-6"
                    @submit.prevent="submitInquiry"
                >
                    <!-- Step 1: Service Selection -->
                    <section class="bg-surface border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-4">
                        <div class="flex items-center justify-between border-b border-border pb-3">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">01</span>
                                <h2 class="font-title text-title-lg text-on-surface">
                                    Pilih Satu Layanan
                                </h2>
                            </div>
                            <span class="font-mono text-label-sm text-muted uppercase">Wajib</span>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="inquiry-service" class="font-label text-label-sm text-muted uppercase">
                                Layanan yang Diajukan
                            </label>
                            <select
                                id="inquiry-service"
                                v-model="form.service_id"
                                required
                                class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-md text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                                <option
                                    v-for="srv in services"
                                    :key="srv.id"
                                    :value="srv.id"
                                >
                                    [{{ srv.code }}] {{ srv.name }} — {{ srv.category_name }}
                                </option>
                            </select>
                            <p v-if="form.errors.service_id" class="font-body text-body-sm text-on-surface font-medium">
                                {{ form.errors.service_id }}
                            </p>
                        </div>
                    </section>

                    <!-- Step 2: Customer Identity -->
                    <section class="bg-surface border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-4">
                        <div class="flex items-center justify-between border-b border-border pb-3">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">02</span>
                                <h2 class="font-title text-title-lg text-on-surface">
                                    Identitas Pemohon / Penanggung Jawab
                                </h2>
                            </div>
                            <span class="font-mono text-label-sm text-muted uppercase">Kontak Utama</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="flex flex-col gap-1.5">
                                <label for="inquiry-customer-type" class="font-label text-label-sm text-muted uppercase">
                                    Jenis Pelanggan *
                                </label>
                                <select
                                    id="inquiry-customer-type"
                                    v-model="form.customer_type"
                                    required
                                    class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                                    <option
                                        v-for="ctype in customerTypes"
                                        :key="ctype.value"
                                        :value="ctype.value"
                                    >
                                        {{ ctype.label }}
                                    </option>
                                </select>
                                <p v-if="form.errors.customer_type" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ form.errors.customer_type }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="inquiry-name" class="font-label text-label-sm text-muted uppercase">
                                    Nama Lengkap / Nama PIC *
                                </label>
                                <input
                                    id="inquiry-name"
                                    v-model="form.name"
                                    type="text"
                                    required
                                    placeholder="Contoh: Budi Santoso"
                                    class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                                <p v-if="form.errors.name" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ form.errors.name }}
                                </p>
                            </div>

                            <div
                                v-if="requiresOrganization || form.customer_type === 'umkm'"
                                class="md:col-span-2 flex flex-col gap-1.5"
                            >
                                <label for="inquiry-org" class="font-label text-label-sm text-muted uppercase">
                                    Nama Instansi / Sekolah / Perusahaan {{ requiresOrganization ? '*' : '(Opsional)' }}
                                </label>
                                <input
                                    id="inquiry-org"
                                    v-model="form.organization_name"
                                    type="text"
                                    :required="requiresOrganization"
                                    placeholder="Contoh: SMA Negeri 1 Bogor / PT Maju Bersama"
                                    class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                                <p v-if="form.errors.organization_name" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ form.errors.organization_name }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="inquiry-whatsapp" class="font-label text-label-sm text-muted uppercase">
                                    Nomor WhatsApp Aktif *
                                </label>
                                <input
                                    id="inquiry-whatsapp"
                                    v-model="form.whatsapp"
                                    type="tel"
                                    required
                                    placeholder="081234567890"
                                    class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                                <p v-if="form.errors.whatsapp" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ form.errors.whatsapp }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="inquiry-email" class="font-label text-label-sm text-muted uppercase">
                                    Alamat Email (Opsional)
                                </label>
                                <input
                                    id="inquiry-email"
                                    v-model="form.email"
                                    type="email"
                                    placeholder="nama@instansi.id"
                                    class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                                <p v-if="form.errors.email" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ form.errors.email }}
                                </p>
                            </div>

                            <div class="md:col-span-2 flex flex-col gap-1.5">
                                <label for="inquiry-address" class="font-label text-label-sm text-muted uppercase">
                                    Alamat / Kota Domisili (Opsional)
                                </label>
                                <input
                                    id="inquiry-address"
                                    v-model="form.address"
                                    type="text"
                                    placeholder="Contoh: Kota Bogor, Jawa Barat"
                                    class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                            </div>
                        </div>
                    </section>

                    <!-- Step 3: Dynamic Service Questions -->
                    <section
                        v-if="selectedService && selectedService.form_fields && selectedService.form_fields.length > 0"
                        class="bg-surface border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-4"
                    >
                        <div class="flex items-center justify-between border-b border-border pb-3">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">03</span>
                                <h2 class="font-title text-title-lg text-on-surface">
                                    Detail Kebutuhan {{ selectedService.name }}
                                </h2>
                            </div>
                            <span class="font-mono text-label-sm text-muted uppercase">Spesifikasi</span>
                        </div>

                        <div class="flex flex-col gap-4">
                            <div
                                v-for="field in selectedService.form_fields"
                                :key="field.id"
                                class="flex flex-col gap-1.5"
                            >
                                <label
                                    :for="`dynamic-field-${field.id}`"
                                    class="font-label text-label-sm text-on-surface uppercase"
                                >
                                    {{ field.label }} <span v-if="field.is_required">*</span>
                                </label>

                                <p v-if="field.help_text" class="font-body text-body-sm text-muted">
                                    {{ field.help_text }}
                                </p>

                                <!-- Short Text -->
                                <input
                                    v-if="field.field_type === 'short_text'"
                                    :id="`dynamic-field-${field.id}`"
                                    v-model="form.answers[field.id]"
                                    type="text"
                                    :required="field.is_required"
                                    :placeholder="field.placeholder || ''"
                                    class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >

                                <!-- Long Text -->
                                <textarea
                                    v-else-if="field.field_type === 'long_text'"
                                    :id="`dynamic-field-${field.id}`"
                                    v-model="form.answers[field.id]"
                                    rows="3"
                                    :required="field.is_required"
                                    :placeholder="field.placeholder || ''"
                                    class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                />

                                <!-- Number -->
                                <input
                                    v-else-if="field.field_type === 'number'"
                                    :id="`dynamic-field-${field.id}`"
                                    v-model="form.answers[field.id]"
                                    type="number"
                                    :required="field.is_required"
                                    :placeholder="field.placeholder || ''"
                                    class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >

                                <!-- Date -->
                                <input
                                    v-else-if="field.field_type === 'date'"
                                    :id="`dynamic-field-${field.id}`"
                                    v-model="form.answers[field.id]"
                                    type="date"
                                    :required="field.is_required"
                                    class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >

                                <!-- Single Choice -->
                                <select
                                    v-else-if="field.field_type === 'single_choice'"
                                    :id="`dynamic-field-${field.id}`"
                                    v-model="form.answers[field.id]"
                                    :required="field.is_required"
                                    class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                >
                                    <option value="">— Pilih salah satu opsi —</option>
                                    <option
                                        v-for="opt in field.options"
                                        :key="opt"
                                        :value="opt"
                                    >
                                        {{ opt }}
                                    </option>
                                </select>

                                <!-- Multiple Choice -->
                                <div
                                    v-else-if="field.field_type === 'multiple_choice'"
                                    class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1"
                                >
                                    <label
                                        v-for="opt in field.options"
                                        :key="opt"
                                        class="min-h-[44px] border border-border bg-surface-container rounded-sm px-3 py-2.5 flex items-center gap-2.5 cursor-pointer"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="(form.answers[field.id] || []).includes(opt)"
                                            class="rounded-xs border-border text-primary focus:ring-primary"
                                            @change="toggleMultipleChoice(field.id, opt)"
                                        >
                                        <span class="font-body text-body-sm text-on-surface">{{ opt }}</span>
                                    </label>
                                </div>

                                <p
                                    v-if="form.errors[`answers.${field.id}`]"
                                    class="font-body text-body-sm text-on-surface font-medium"
                                >
                                    {{ form.errors[`answers.${field.id}`] }}
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- Step 4: Additional Notes & Google Drive Link -->
                    <section class="bg-surface border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-4">
                        <div class="flex items-center justify-between border-b border-border pb-3">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">
                                    {{ selectedService?.form_fields?.length ? '04' : '03' }}
                                </span>
                                <h2 class="font-title text-title-lg text-on-surface">
                                    Catatan Tambahan &amp; Tautan Berkas Referensi
                                </h2>
                            </div>
                            <span class="font-mono text-label-sm text-muted uppercase">Opsional</span>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="inquiry-message" class="font-label text-label-sm text-muted uppercase">
                                Catatan / Deskripsi Tambahan
                            </label>
                            <textarea
                                id="inquiry-message"
                                v-model="form.message"
                                rows="3"
                                placeholder="Tuliskan catatan khusus, target waktu selesai, atau pertanyaan tambahan..."
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            />
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="inquiry-drive-url" class="font-label text-label-sm text-muted uppercase">
                                Tautan Google Drive / Folder Referensi (Opsional)
                            </label>
                            <input
                                id="inquiry-drive-url"
                                v-model="form.drive_url"
                                type="url"
                                placeholder="https://drive.google.com/drive/folders/..."
                                class="min-h-[44px] bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                            <p class="font-body text-body-sm text-muted">
                                Berkas brief, logo, atau aset referensi dibagikan melalui tautan Google Drive (pastikan akses link aktif) atau dikirim langsung saat diskusi WhatsApp.
                            </p>
                            <p v-if="form.errors.drive_url" class="font-body text-body-sm text-on-surface font-medium">
                                {{ form.errors.drive_url }}
                            </p>
                        </div>
                    </section>

                    <div class="flex flex-wrap items-center justify-end gap-3">
                        <Link
                            href="/layanan"
                            class="min-h-[48px] inline-flex items-center justify-center px-5 py-3 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-container"
                        >
                            Batal
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="min-h-[48px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary rounded-sm px-6 py-3 font-label text-label-lg hover:bg-secondary disabled:opacity-50"
                        >
                            <span>{{ form.processing ? 'Mengirim Pengajuan...' : 'Kirim Pengajuan Layanan' }}</span>
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>
                        </button>
                    </div>
                </form>

                <!-- Right Summary Card -->
                <aside class="lg:col-span-4 bg-surface-container border border-border rounded-sm p-6 flex flex-col gap-5 lg:sticky lg:top-24">
                    <div class="flex flex-col gap-1 border-b border-border pb-4">
                        <span class="font-mono text-mono-sm text-muted uppercase">
                            Ringkasan Layanan Terpilih
                        </span>
                        <h2 class="font-title text-title-lg text-on-surface">
                            {{ selectedService?.name ?? 'Pilih Layanan' }}
                        </h2>
                        <p v-if="selectedService" class="font-mono text-mono-sm text-muted">
                            {{ selectedService.code }} • {{ selectedService.category_name }}
                        </p>
                    </div>

                    <p v-if="selectedService?.summary" class="font-body text-body-sm text-secondary">
                        {{ selectedService.summary }}
                    </p>

                    <div v-if="selectedService" class="bg-surface border border-border rounded-sm p-4 flex flex-col gap-1">
                        <span class="font-label text-label-sm text-muted uppercase">Estimasi Biaya</span>
                        <span class="font-headline text-title-lg text-on-surface tabular-nums">
                            {{ selectedService.formatted_price }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-2 font-body text-body-sm text-secondary border-t border-border pt-4">
                        <span class="font-label text-label-sm text-on-surface uppercase">Alur Setelah Pengajuan:</span>
                        <ol class="list-decimal list-inside flex flex-col gap-1.5">
                            <li>Anda menerima nomor referensi pengajuan.</li>
                            <li>Admin meninjau spesifikasi dan menghubungi Anda via WhatsApp.</li>
                            <li>Surat penawaran resmi (PDF) diterbitkan bila diperlukan.</li>
                            <li>Pesanan diproses sesuai tahapan kerja layanan.</li>
                        </ol>
                    </div>
                </aside>
            </div>
        </div>
    </component>
</template>