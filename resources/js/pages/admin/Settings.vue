<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import AdminDesktopLayout from '../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    settings: {
        type: Object,
        required: true,
    },
    settingItems: {
        type: Array,
        required: true,
    },
});

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();

const authUser = computed(() => page.props.auth?.user ?? null);
const permissions = computed(() => page.props.auth?.permissions ?? []);

const canUpdate = computed(() => {
    if (authUser.value?.is_super_admin || permissions.value.includes('*')) {
        return true;
    }

    return permissions.value.includes('settings.update');
});

const flashStatus = computed(() => page.props.flash?.status ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);

const placeholderItems = computed(() =>
    props.settingItems.filter((item) => Boolean(item.is_placeholder))
);

const form = useForm({
    studio_name: props.settings.studio_name ?? 'Raffaw Studio',
    studio_tagline: props.settings.studio_tagline ?? 'One Stop Creative & Digital Solutions',
    whatsapp_number: props.settings.whatsapp_number ?? '',
    submission_email: props.settings.submission_email ?? '',
    studio_address: props.settings.studio_address ?? '',
    client_file_instructions: props.settings.client_file_instructions ?? '',
    digital_products_store_url: props.settings.digital_products_store_url ?? '',
});

const isSafeExternalUrl = computed(() =>
    /^https?:\/\//i.test(String(form.digital_products_store_url || '').trim())
);

const submit = () => {
    if (!canUpdate.value) {
        return;
    }

    form.put('/admin/settings', {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Pengaturan Studio" />

    <component :is="isMobileLayout ? AdminMobileLayout : AdminDesktopLayout">
        <div class="flex flex-col gap-6 lg:gap-8">
            <!-- Module Header -->
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Konfigurasi Sistem &amp; Publik
                    </span>
                    <h1 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface text-balance">
                        Pengaturan Identitas Studio &amp; Operasional
                    </h1>
                </div>

                <span class="px-2.5 py-1 border border-outline bg-surface rounded-xs font-mono text-label-sm text-on-surface">
                    {{ placeholderItems.length > 0 ? `${placeholderItems.length} Kontak Placeholder` : 'Kontak Terkonfirmasi' }}
                </span>
            </div>

            <!-- Flash Status / Error -->
            <div
                v-if="flashStatus || flashError"
                class="border border-deep-black bg-surface rounded-sm p-3.5 flex items-center justify-between gap-3"
                role="status"
            >
                <span class="font-body text-body-sm text-on-surface">
                    {{ flashStatus || flashError }}
                </span>
                <span class="font-mono text-label-sm text-muted uppercase">Tersimpan</span>
            </div>

            <!-- Placeholder Reminder Banner -->
            <div
                v-if="placeholderItems.length > 0"
                class="bg-surface-container border border-dashed border-outline rounded-sm p-4 flex flex-col gap-1"
            >
                <span class="font-label text-label-md text-on-surface">
                    Catatan Kontak Placeholder Aktif
                </span>
                <p class="font-body text-body-sm text-secondary">
                    Beberapa kolom kontak masih menggunakan nilai sementara ({{ placeholderItems.map((item) => item.label).join(', ') }}). Perbarui dengan kontak resmi studio saat sudah siap dipublikasikan.
                </p>
            </div>

            <!-- STUDIO SETTINGS FORM CARD -->
            <form
                class="bg-surface border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-6"
                @submit.prevent="submit"
            >
                <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-border">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-[20px] text-on-surface" aria-hidden="true">
                            settings
                        </span>
                        <div>
                            <h2 class="font-headline text-headline-sm text-on-surface">
                                Parameter Identitas &amp; Kanal Komunikasi
                            </h2>
                            <p class="font-body text-body-sm text-muted">
                                Konfigurasi informasi kontak publik, instruksi pengiriman materi klien, dan tautan produk digital.
                            </p>
                        </div>
                    </div>

                    <button
                        v-if="canUpdate"
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-md hover:bg-secondary disabled:opacity-60 transition-colors duration-state-change"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">save</span>
                        <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <!-- Nama Studio -->
                    <div class="flex flex-col gap-1.5">
                        <label for="setting-studio-name" class="font-label text-label-sm text-muted uppercase">
                            Nama Studio
                        </label>
                        <input
                            id="setting-studio-name"
                            v-model="form.studio_name"
                            type="text"
                            required
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-75"
                        >
                        <span v-if="form.errors.studio_name" class="font-body text-body-sm text-on-surface font-medium">
                            {{ form.errors.studio_name }}
                        </span>
                    </div>

                    <!-- WhatsApp Resmi Studio -->
                    <div class="flex flex-col gap-1.5">
                        <label for="setting-whatsapp" class="font-label text-label-sm text-muted uppercase">
                            WhatsApp Resmi Studio
                        </label>
                        <input
                            id="setting-whatsapp"
                            v-model="form.whatsapp_number"
                            type="text"
                            required
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface tabular-nums focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-75"
                        >
                        <span v-if="form.errors.whatsapp_number" class="font-body text-body-sm text-on-surface font-medium">
                            {{ form.errors.whatsapp_number }}
                        </span>
                    </div>

                    <!-- Email Penerimaan Materi -->
                    <div class="flex flex-col gap-1.5">
                        <label for="setting-submission-email" class="font-label text-label-sm text-muted uppercase">
                            Email Penerimaan Materi
                        </label>
                        <input
                            id="setting-submission-email"
                            v-model="form.submission_email"
                            type="text"
                            required
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-75"
                        >
                        <span v-if="form.errors.submission_email" class="font-body text-body-sm text-on-surface font-medium">
                            {{ form.errors.submission_email }}
                        </span>
                    </div>

                    <!-- Tagline Studio -->
                    <div class="md:col-span-2 flex flex-col gap-1.5">
                        <label for="setting-tagline" class="font-label text-label-sm text-muted uppercase">
                            Tagline Studio
                        </label>
                        <input
                            id="setting-tagline"
                            v-model="form.studio_tagline"
                            type="text"
                            required
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-75"
                        >
                        <span v-if="form.errors.studio_tagline" class="font-body text-body-sm text-on-surface font-medium">
                            {{ form.errors.studio_tagline }}
                        </span>
                    </div>

                    <!-- Alamat / Kota Operasional -->
                    <div class="flex flex-col gap-1.5">
                        <label for="setting-address" class="font-label text-label-sm text-muted uppercase">
                            Alamat / Kota Operasional
                        </label>
                        <input
                            id="setting-address"
                            v-model="form.studio_address"
                            type="text"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-75"
                        >
                        <span v-if="form.errors.studio_address" class="font-body text-body-sm text-on-surface font-medium">
                            {{ form.errors.studio_address }}
                        </span>
                    </div>

                    <!-- Instruksi Pengiriman Berkas Klien -->
                    <div class="md:col-span-2 flex flex-col gap-1.5">
                        <label for="setting-file-instructions" class="font-label text-label-sm text-muted uppercase">
                            Instruksi Pengiriman Berkas Klien (Halaman Ajukan Layanan)
                        </label>
                        <textarea
                            id="setting-file-instructions"
                            v-model="form.client_file_instructions"
                            rows="2"
                            required
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-75"
                        />
                        <span
                            v-if="form.errors.client_file_instructions"
                            class="font-body text-body-sm text-on-surface font-medium"
                        >
                            {{ form.errors.client_file_instructions }}
                        </span>
                    </div>

                    <!-- Tautan Toko Produk Digital -->
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="setting-digital-store" class="font-label text-label-sm text-muted uppercase">
                                Tautan Toko Produk Digital
                            </label>
                            <a
                                v-if="isSafeExternalUrl"
                                :href="form.digital_products_store_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 font-mono text-label-sm text-secondary hover:text-on-surface underline"
                            >
                                <span>Buka</span>
                                <span class="material-symbols-outlined text-[13px]" aria-hidden="true">open_in_new</span>
                            </a>
                        </div>
                        <input
                            id="setting-digital-store"
                            v-model="form.digital_products_store_url"
                            type="url"
                            required
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-75"
                        >
                        <span
                            v-if="form.errors.digital_products_store_url"
                            class="font-body text-body-sm text-on-surface font-medium"
                        >
                            {{ form.errors.digital_products_store_url }}
                        </span>
                    </div>
                </div>
            </form>
        </div>
    </component>
</template>