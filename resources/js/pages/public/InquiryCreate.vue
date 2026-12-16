<script setup>
import { computed, ref, watch } from 'vue';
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
const copiedReference = ref(false);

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

const showDriveField = computed(() => {
    if (!selectedService.value) {
        return true;
    }

    return selectedService.value.show_drive_link_field !== false;
});

watch(
    () => form.service_id,
    (nextServiceId) => {
        const nextService = props.services.find((s) => Number(s.id) === Number(nextServiceId));
        form.answers = buildInitialAnswers(nextService);
    }
);

const normalizeFieldOptions = (options) => {
    if (!Array.isArray(options)) {
        return [];
    }

    return options
        .map((opt) => {
            if (typeof opt === 'string') {
                return { label: opt, value: opt };
            }
            if (opt && typeof opt === 'object') {
                const label = String(opt.label ?? opt.value ?? '').trim();
                const value = String(opt.value ?? opt.label ?? '').trim();
                return label !== '' ? { label, value } : null;
            }
            return null;
        })
        .filter(Boolean);
};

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
    const rawWa = String(
        siteSettings.value.whatsapp_number || siteSettings.value.whatsapp || ''
    ).replace(/\D+/g, '');

    if (!rawWa || !props.submittedInquiry) {
        return null;
    }

    const normalized = rawWa.startsWith('0') ? `62${rawWa.slice(1)}` : rawWa;
    const text = encodeURIComponent(
        `Halo Raffaw Studio, saya baru mengajukan layanan ${props.submittedInquiry.service_name} dengan nomor referensi ${props.submittedInquiry.reference_number}.`
    );

    return `https://wa.me/${normalized}?text=${text}`;
});

const copyReferenceNumber = async (reference) => {
    if (!reference || typeof navigator === 'undefined' || !navigator.clipboard) {
        return;
    }

    try {
        await navigator.clipboard.writeText(String(reference));
        copiedReference.value = true;
        window.setTimeout(() => {
            copiedReference.value = false;
        }, 2500);
    } catch {
        // Ignore clipboard restriction
    }
};
</script>

<template>
    <Head title="Ajukan Layanan — Raffaw Studio" />

    <component :is="isMobileLayout ? PublicMobileLayout : PublicDesktopLayout">
        <div class="max-w-7xl mx-auto px-5 lg:px-8 py-8 lg:py-16 flex flex-col gap-8">
            <!-- 1. HEADER -->
            <section
                data-motion-section
                class="border-b border-border pb-6 flex flex-col lg:flex-row lg:items-end justify-between gap-4"
            >
                <div class="flex flex-col gap-2 max-w-2xl">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Formulir Pengajuan • Tanpa Login
                    </span>
                    <h1 class="font-display text-display-md-mobile lg:text-display-lg text-on-surface text-balance">
                        Ajukan Kebutuhan Layanan Anda.
                    </h1>
                    <p class="font-body text-body-md text-secondary">
                        Satu pengajuan berlaku untuk satu layanan agar estimasi biaya, alur kerja, dan penawaran resmi disusun secara akurat.
                    </p>
                </div>

                <Link
                    href="/layanan"
                    class="inline-flex items-center gap-1.5 font-label text-label-md text-on-surface underline shrink-0"
                >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
                    <span>Kembali ke Katalog Layanan</span>
                </Link>
            </section>

            <!-- 2. BUKTI KONFIRMASI PENGIRIMAN (JIKA BARU SUBMIT) -->
            <section
                v-if="submittedInquiry"
                data-motion-section
                aria-label="Konfirmasi Pengajuan Berhasil"
                class="bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm p-6 lg:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6"
            >
                <div class="flex flex-col gap-2.5 max-w-2xl">
                    <div class="inline-flex items-center gap-2 font-mono text-mono-sm text-light-gray uppercase tracking-widest">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
                        <span>Pengajuan Berhasil Diterima</span>
                    </div>
                    <h2 class="font-headline text-headline-lg-mobile lg:text-headline-md text-pure-white">
                        Nomor Referensi:
                        <span class="font-mono underline">{{ submittedInquiry.reference_number }}</span>
                    </h2>
                    <p class="font-body text-body-sm lg:text-body-md text-light-gray">
                        Permintaan untuk layanan <strong class="text-pure-white">{{ submittedInquiry.service_name }}</strong> atas nama <strong class="text-pure-white">{{ submittedInquiry.submitted_name }}</strong> telah masuk ke antrean peninjauan tim {{ siteSettings.studio_name || 'Raffaw Studio' }}. Simpan nomor referensi ini untuk komunikasi lanjutan.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row lg:flex-col gap-2.5 shrink-0">
                    <a
                        v-if="whatsappConfirmationUrl"
                        :href="whatsappConfirmationUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="min-h-[44px] inline-flex items-center justify-center gap-2 bg-pure-white text-pure-black rounded-sm px-5 py-2.5 font-label text-label-md hover:bg-light-gray"
                    >
                        <span>Konfirmasi via WhatsApp</span>
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                    </a>
                    <button
                        type="button"
                        class="min-h-[42px] inline-flex items-center justify-center gap-1.5 border border-light-gray text-pure-white rounded-sm px-4 py-2 font-label text-label-sm hover:bg-dark-gray"
                        @click="copyReferenceNumber(submittedInquiry.reference_number)"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">content_copy</span>
                        <span>{{ copiedReference ? 'Nomor Referensi Tersalin' : 'Salin Nomor Referensi' }}</span>
                    </button>
                </div>
            </section>

            <!-- 3. FORMULIR PENGAJUAN & RINGKASAN LAYANAN -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Kolom Form -->
                <form
                    data-motion-section
                    class="lg:col-span-8 flex flex-col gap-6"
                    @submit.prevent="submitInquiry"
                >
                    <!-- Langkah 01: Pilih Satu Layanan -->
                    <div
                        data-motion-stagger
                        class="bg-surface border border-border rounded-sm p-5 lg:p-7 flex flex-col gap-4 transition-colors duration-200 hover:border-deep-black"
                    >
                        <div class="border-b border-border pb-3 flex items-center justify-between gap-2">
                            <div>
                                <span class="font-mono text-mono-sm text-muted uppercase">Langkah 01</span>
                                <h2 class="font-title text-title-lg text-on-surface mt-0.5">
                                    Pilih Layanan yang Diajukan
                                </h2>
                            </div>
                            <span class="font-mono text-mono-sm text-muted">1 Layanan / Form</span>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="service_id" class="font-label text-label-md text-on-surface">
                                Layanan Utama <span class="text-on-surface">*</span>
                            </label>
                            <select
                                id="service_id"
                                v-model="form.service_id"
                                required
                                class="w-full min-h-[44px] px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                            >
                                <option
                                    v-for="srv in services"
                                    :key="srv.id"
                                    :value="srv.id"
                                >
                                    [{{ srv.category_name }}] {{ srv.name }} — {{ srv.formatted_price }}
                                </option>
                            </select>
                            <p v-if="form.errors.service_id" class="font-body text-body-sm text-on-surface font-semibold">
                                {{ form.errors.service_id }}
                            </p>
                        </div>
                    </div>

                    <!-- Langkah 02: Identitas Pemohon -->
                    <div
                        data-motion-stagger
                        class="bg-surface border border-border rounded-sm p-5 lg:p-7 flex flex-col gap-5 transition-colors duration-200 hover:border-deep-black"
                    >
                        <div class="border-b border-border pb-3">
                            <span class="font-mono text-mono-sm text-muted uppercase">Langkah 02</span>
                            <h2 class="font-title text-title-lg text-on-surface mt-0.5">
                                Identitas Pemohon / PIC
                            </h2>
                        </div>

                        <!-- Jenis Pelanggan -->
                        <div class="flex flex-col gap-2">
                            <span class="font-label text-label-md text-on-surface">
                                Jenis Pelanggan <span class="text-on-surface">*</span>
                            </span>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                <label
                                    v-for="ctype in customerTypes"
                                    :key="ctype.value"
                                    :class="[
                                        'min-h-[44px] px-3.5 py-2.5 border rounded-sm flex items-center gap-2 cursor-pointer font-label text-label-md transition-colors duration-150',
                                        form.customer_type === ctype.value
                                            ? 'border-deep-black bg-surface-inverse text-on-surface-inverse'
                                            : 'border-border bg-surface text-on-surface hover:border-deep-black',
                                    ]"
                                >
                                    <input
                                        v-model="form.customer_type"
                                        type="radio"
                                        :value="ctype.value"
                                        class="sr-only"
                                    >
                                    <span>{{ ctype.label }}</span>
                                </label>
                            </div>
                            <p v-if="form.errors.customer_type" class="font-body text-body-sm text-on-surface font-semibold">
                                {{ form.errors.customer_type }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Nama / PIC -->
                            <div class="flex flex-col gap-1.5">
                                <label for="name" class="font-label text-label-md text-on-surface">
                                    Nama Lengkap / PIC <span class="text-on-surface">*</span>
                                </label>
                                <input
                                    id="name"
                                    v-model="form.name"
                                    type="text"
                                    required
                                    placeholder="Contoh: Budi Santoso"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                                >
                                <p v-if="form.errors.name" class="font-body text-body-sm text-on-surface font-semibold">
                                    {{ form.errors.name }}
                                </p>
                            </div>

                            <!-- WhatsApp -->
                            <div class="flex flex-col gap-1.5">
                                <label for="whatsapp" class="font-label text-label-md text-on-surface">
                                    Nomor WhatsApp Aktif <span class="text-on-surface">*</span>
                                </label>
                                <input
                                    id="whatsapp"
                                    v-model="form.whatsapp"
                                    type="tel"
                                    required
                                    placeholder="Contoh: 081234567890"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                                >
                                <p v-if="form.errors.whatsapp" class="font-body text-body-sm text-on-surface font-semibold">
                                    {{ form.errors.whatsapp }}
                                </p>
                            </div>
                        </div>

                        <!-- Nama Instansi (Muncul & Wajib jika Sekolah / Perusahaan / Organisasi) -->
                        <div v-if="requiresOrganization" class="flex flex-col gap-1.5">
                            <label for="organization_name" class="font-label text-label-md text-on-surface">
                                Nama Sekolah / Perusahaan / Organisasi <span class="text-on-surface">*</span>
                            </label>
                            <input
                                id="organization_name"
                                v-model="form.organization_name"
                                type="text"
                                :required="requiresOrganization"
                                placeholder="Tuliskan nama resmi instansi atau badan usaha"
                                class="w-full min-h-[44px] px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                            >
                            <p
                                v-if="form.errors.organization_name"
                                class="font-body text-body-sm text-on-surface font-semibold"
                            >
                                {{ form.errors.organization_name }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Email Opsional -->
                            <div class="flex flex-col gap-1.5">
                                <label for="email" class="font-label text-label-md text-on-surface">
                                    Email (Opsional)
                                </label>
                                <input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    placeholder="nama@domain.com"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                                >
                                <p v-if="form.errors.email" class="font-body text-body-sm text-on-surface font-semibold">
                                    {{ form.errors.email }}
                                </p>
                            </div>

                            <!-- Alamat Opsional -->
                            <div class="flex flex-col gap-1.5">
                                <label for="address" class="font-label text-label-md text-on-surface">
                                    Kota / Alamat Pengiriman (Opsional)
                                </label>
                                <input
                                    id="address"
                                    v-model="form.address"
                                    type="text"
                                    placeholder="Alamat singkat atau kota domisili"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                                >
                                <p v-if="form.errors.address" class="font-body text-body-sm text-on-surface font-semibold">
                                    {{ form.errors.address }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Langkah 03: Pertanyaan Spesifikasi Dinamis per Layanan -->
                    <div
                        v-if="selectedService && selectedService.form_fields?.length > 0"
                        data-motion-stagger
                        class="bg-surface border border-border rounded-sm p-5 lg:p-7 flex flex-col gap-5 transition-colors duration-200 hover:border-deep-black"
                    >
                        <div class="border-b border-border pb-3">
                            <span class="font-mono text-mono-sm text-muted uppercase">Langkah 03</span>
                            <h2 class="font-title text-title-lg text-on-surface mt-0.5">
                                Spesifikasi Teknis — {{ selectedService.name }}
                            </h2>
                        </div>

                        <div
                            v-for="field in selectedService.form_fields"
                            :key="field.id"
                            class="flex flex-col gap-1.5"
                        >
                            <label
                                :for="`field_${field.id}`"
                                class="font-label text-label-md text-on-surface"
                            >
                                {{ field.label }}
                                <span v-if="field.is_required" class="text-on-surface">*</span>
                            </label>

                            <!-- Short Text -->
                            <input
                                v-if="field.field_type === 'short_text'"
                                :id="`field_${field.id}`"
                                v-model="form.answers[field.id]"
                                type="text"
                                :required="field.is_required"
                                :placeholder="field.placeholder || ''"
                                class="w-full min-h-[44px] px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                            >

                            <!-- Long Text -->
                            <textarea
                                v-else-if="field.field_type === 'long_text'"
                                :id="`field_${field.id}`"
                                v-model="form.answers[field.id]"
                                rows="3"
                                :required="field.is_required"
                                :placeholder="field.placeholder || ''"
                                class="w-full px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                            />

                            <!-- Number -->
                            <input
                                v-else-if="field.field_type === 'number'"
                                :id="`field_${field.id}`"
                                v-model="form.answers[field.id]"
                                type="number"
                                :required="field.is_required"
                                :placeholder="field.placeholder || ''"
                                class="w-full min-h-[44px] px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                            >

                            <!-- Date -->
                            <input
                                v-else-if="field.field_type === 'date'"
                                :id="`field_${field.id}`"
                                v-model="form.answers[field.id]"
                                type="date"
                                :required="field.is_required"
                                class="w-full min-h-[44px] px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                            >

                            <!-- Dropdown -->
                            <select
                                v-else-if="field.field_type === 'dropdown'"
                                :id="`field_${field.id}`"
                                v-model="form.answers[field.id]"
                                :required="field.is_required"
                                class="w-full min-h-[44px] px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                            >
                                <option value="">
                                    {{ field.placeholder || 'Pilih salah satu opsi' }}
                                </option>
                                <option
                                    v-for="opt in normalizeFieldOptions(field.options)"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>

                            <!-- Single Choice -->
                            <div
                                v-else-if="field.field_type === 'single_choice'"
                                class="grid grid-cols-1 sm:grid-cols-2 gap-2.5"
                            >
                                <label
                                    v-for="opt in normalizeFieldOptions(field.options)"
                                    :key="opt.value"
                                    :class="[
                                        'min-h-[42px] px-3.5 py-2.5 border rounded-sm flex items-center gap-2.5 cursor-pointer font-body text-body-sm transition-colors duration-150',
                                        form.answers[field.id] === opt.value
                                            ? 'border-deep-black bg-surface-container text-on-surface font-semibold'
                                            : 'border-border bg-surface text-secondary hover:border-deep-black',
                                    ]"
                                >
                                    <input
                                        v-model="form.answers[field.id]"
                                        type="radio"
                                        :name="`field_${field.id}`"
                                        :value="opt.value"
                                        class="accent-black"
                                    >
                                    <span>{{ opt.label }}</span>
                                </label>
                            </div>

                            <!-- Multiple Choice -->
                            <div
                                v-else-if="field.field_type === 'multiple_choice'"
                                class="grid grid-cols-1 sm:grid-cols-2 gap-2.5"
                            >
                                <label
                                    v-for="opt in normalizeFieldOptions(field.options)"
                                    :key="opt.value"
                                    :class="[
                                        'min-h-[42px] px-3.5 py-2.5 border rounded-sm flex items-center gap-2.5 cursor-pointer font-body text-body-sm transition-colors duration-150',
                                        Array.isArray(form.answers[field.id]) && form.answers[field.id].includes(opt.value)
                                            ? 'border-deep-black bg-surface-container text-on-surface font-semibold'
                                            : 'border-border bg-surface text-secondary hover:border-deep-black',
                                    ]"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="Array.isArray(form.answers[field.id]) && form.answers[field.id].includes(opt.value)"
                                        class="accent-black"
                                        @change="toggleMultipleChoice(field.id, opt.value)"
                                    >
                                    <span>{{ opt.label }}</span>
                                </label>
                            </div>

                            <p v-if="field.help_text" class="font-body text-body-sm text-muted">
                                {{ field.help_text }}
                            </p>
                            <p
                                v-if="form.errors[`answers.${field.id}`]"
                                class="font-body text-body-sm text-on-surface font-semibold"
                            >
                                {{ form.errors[`answers.${field.id}`] }}
                            </p>
                        </div>
                    </div>

                    <!-- Langkah Terakhir: Tautan Google Drive & Catatan Tambahan -->
                    <div
                        data-motion-stagger
                        class="bg-surface border border-border rounded-sm p-5 lg:p-7 flex flex-col gap-5 transition-colors duration-200 hover:border-deep-black"
                    >
                        <div class="border-b border-border pb-3">
                            <span class="font-mono text-mono-sm text-muted uppercase">
                                {{ selectedService?.form_fields?.length > 0 ? 'Langkah 04' : 'Langkah 03' }}
                            </span>
                            <h2 class="font-title text-title-lg text-on-surface mt-0.5">
                                Berkas Pendukung &amp; Catatan Tambahan
                            </h2>
                        </div>

                        <div v-if="showDriveField" class="flex flex-col gap-1.5">
                            <label for="drive_url" class="font-label text-label-md text-on-surface">
                                Tautan Folder / Berkas Google Drive (Opsional)
                            </label>
                            <input
                                id="drive_url"
                                v-model="form.drive_url"
                                type="url"
                                placeholder="https://drive.google.com/..."
                                class="w-full min-h-[44px] px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                            >
                            <p class="font-body text-body-sm text-muted">
                                Demi keamanan, berkas tidak diunggah langsung ke server. Pastikan akses tautan Google Drive diatur ke <em>Anyone with the link</em> atau kirim lampiran melalui email resmi studio.
                            </p>
                            <p v-if="form.errors.drive_url" class="font-body text-body-sm text-on-surface font-semibold">
                                {{ form.errors.drive_url }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="message" class="font-label text-label-md text-on-surface">
                                Catatan Kebutuhan / Tenggat Waktu (Opsional)
                            </label>
                            <textarea
                                id="message"
                                v-model="form.message"
                                rows="4"
                                placeholder="Jelaskan ringkasan kebutuhan, target waktu selesai, atau detail tambahan lainnya..."
                                class="w-full px-3.5 py-2.5 border border-border bg-surface text-on-surface rounded-sm font-body text-body-md focus:border-deep-black focus:outline-none"
                            />
                            <p v-if="form.errors.message" class="font-body text-body-sm text-on-surface font-semibold">
                                {{ form.errors.message }}
                            </p>
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full min-h-[50px] inline-flex items-center justify-center gap-2 bg-primary text-on-primary rounded-sm px-6 py-3.5 font-label text-label-lg transition-colors duration-200 hover:bg-secondary disabled:opacity-60"
                            >
                                <span>{{ form.processing ? 'Mengirim Pengajuan...' : 'Kirim Pengajuan Layanan' }}</span>
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Kolom Sticky Summary Sidebar -->
                <aside
                    data-motion-section
                    aria-label="Ringkasan Layanan Terpilih"
                    class="lg:col-span-4 lg:sticky lg:top-24 flex flex-col gap-5"
                >
                    <div
                        v-if="selectedService"
                        class="bg-surface-container border border-deep-black rounded-sm p-6 flex flex-col gap-4"
                    >
                        <div class="flex items-center justify-between border-b border-border pb-3">
                            <span class="font-mono text-mono-sm text-muted uppercase">
                                Ringkasan Layanan
                            </span>
                            <span class="font-mono text-mono-sm text-on-surface">
                                {{ selectedService.code }}
                            </span>
                        </div>

                        <div>
                            <span class="font-label text-label-sm text-muted uppercase">
                                {{ selectedService.category_name }}
                            </span>
                            <h2 class="font-title text-title-lg text-on-surface mt-1">
                                {{ selectedService.name }}
                            </h2>
                            <p v-if="selectedService.summary" class="font-body text-body-sm text-secondary mt-2">
                                {{ selectedService.summary }}
                            </p>
                        </div>

                        <div class="border-t border-border pt-3">
                            <span class="font-label text-label-sm text-muted uppercase block">
                                Estimasi Biaya
                            </span>
                            <span class="font-headline text-headline-sm text-on-surface tabular-nums mt-0.5 block">
                                {{ selectedService.formatted_price }}
                            </span>
                        </div>

                        <div class="border-t border-border pt-3 flex items-center justify-between">
                            <Link
                                :href="`/layanan/${selectedService.slug}`"
                                class="inline-flex items-center gap-1 font-label text-label-md text-on-surface underline"
                            >
                                <span>Detail Layanan</span>
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_outward</span>
                            </Link>
                        </div>
                    </div>

                    <div class="bg-surface border border-border rounded-sm p-6 flex flex-col gap-3">
                        <h3 class="font-title text-title-md text-on-surface">
                            Alur Setelah Pengajuan
                        </h3>
                        <ol class="flex flex-col gap-2.5 font-body text-body-sm text-secondary">
                            <li class="flex items-start gap-2.5">
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">01.</span>
                                <span>Sistem menerbitkan nomor referensi unik (<span class="font-mono">INQ-YYYYMM-XXXX</span>) tanpa perlu membuat akun.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">02.</span>
                                <span>Tim studio meninjau spesifikasi dan menghubungi nomor WhatsApp Anda.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="font-mono text-mono-sm text-on-surface font-semibold">03.</span>
                                <span>Penawaran harga resmi diterbitkan sebelum proses produksi dimulai.</span>
                            </li>
                        </ol>
                    </div>
                </aside>
            </div>
        </div>
    </component>
</template>