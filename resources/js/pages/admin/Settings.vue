<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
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
    publicContentStats: {
        type: Object,
        default: () => ({
            services_total: 0,
            services_active: 0,
            digital_products_total: 0,
            digital_products_published: 0,
            portfolios_total: 0,
            portfolios_published: 0,
        }),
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
const localSavedNotice = ref('');

const placeholderItems = computed(() =>
    props.settingItems.filter((item) => Boolean(item.is_placeholder))
);

const cleanValue = (val) =>
    String(val ?? '')
        .replace(/\s*\(placeholder\)\s*$/i, '')
        .trim();

const ALLOWED_THUMBNAIL_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_THUMBNAIL_BYTES = 2 * 1024 * 1024;
let nextVideoUid = 1;

const createVideoRow = (data = {}) => ({
    uid: nextVideoUid++,
    title: String(data.title || '').trim(),
    url: String(data.url || '').trim(),
    thumbnail_path: String(data.thumbnail_path || '').trim(),
    thumbnail_url: String(data.thumbnail_url || '').trim(),
    thumbnailFile: null,
    previewUrl: '',
    thumbnailFailed: false,
    clientError: '',
});

const revokeVideoPreview = (video) => {
    if (video?.previewUrl && String(video.previewUrl).startsWith('blob:')) {
        URL.revokeObjectURL(video.previewUrl);
    }
};

const revokeAllPreviewUrls = () => {
    tiktokVideos.value.forEach((video) => revokeVideoPreview(video));
};

const parseInitialVideos = (raw) => {
    if (!raw) {
        return [];
    }

    let list = [];
    if (Array.isArray(raw)) {
        list = raw;
    } else if (typeof raw === 'string') {
        const trimmed = raw.trim();
        if (!trimmed) {
            return [];
        }

        try {
            const decoded = JSON.parse(trimmed);
            if (Array.isArray(decoded)) {
                list = decoded;
            }
        } catch {
            list = trimmed
                .split(/\r?\n/)
                .map((line) => line.trim())
                .filter(Boolean)
                .map((url) => ({ url, title: '' }));
        }
    }

    return list
        .map((item) => {
            if (typeof item === 'string') {
                return createVideoRow({ url: item });
            }
            if (item && typeof item === 'object') {
                return createVideoRow({
                    title: item.title || item.caption || '',
                    url: item.url || item.video_url || '',
                    thumbnail_path: item.thumbnail_path || '',
                    thumbnail_url: item.thumbnail_url || item.cover_url || item.poster_url || '',
                });
            }
            return null;
        })
        .filter((item) => item && (item.url !== '' || item.title !== ''));
};

const tiktokVideos = ref(parseInitialVideos(props.settings.tiktok_videos_json));
const lastSubmittedIndexMap = ref({});

onBeforeUnmount(() => {
    revokeAllPreviewUrls();
});

const addTiktokVideo = () => {
    tiktokVideos.value.push(createVideoRow());
};

const removeTiktokVideo = (index) => {
    const target = tiktokVideos.value[index];
    if (target) {
        revokeVideoPreview(target);
    }
    tiktokVideos.value.splice(index, 1);
    lastSubmittedIndexMap.value = {};
};

const getVideoPreviewSrc = (video) => {
    if (video.thumbnailFailed) {
        return '';
    }
    return video.previewUrl || video.thumbnail_url || '';
};

const handleTiktokThumbnailChange = (video, event) => {
    const input = event.target;
    const file = input?.files?.[0] ?? null;

    if (!file) {
        return;
    }

    if (!ALLOWED_THUMBNAIL_TYPES.includes(file.type)) {
        video.clientError = 'Format file harus JPG, PNG, atau WEBP.';
        input.value = '';
        return;
    }

    if (file.size > MAX_THUMBNAIL_BYTES) {
        video.clientError = 'Ukuran gambar maksimal 2 MB.';
        input.value = '';
        return;
    }

    revokeVideoPreview(video);
    video.clientError = '';
    video.thumbnailFailed = false;
    video.thumbnailFile = file;
    video.previewUrl = URL.createObjectURL(file);
    input.value = '';
};

const removeTiktokThumbnail = (video) => {
    revokeVideoPreview(video);
    video.thumbnailFile = null;
    video.previewUrl = '';
    video.thumbnail_path = '';
    video.thumbnail_url = '';
    video.thumbnailFailed = false;
    video.clientError = '';
};

const handleVideoPreviewError = (video) => {
    video.thumbnailFailed = true;
};

const form = useForm({
    studio_name: props.settings.studio_name ?? 'Raffaw Studio',
    studio_tagline: props.settings.studio_tagline ?? 'One Stop Creative & Digital Solutions',
    whatsapp_number: cleanValue(props.settings.whatsapp_number),
    submission_email: cleanValue(props.settings.submission_email),
    studio_address: cleanValue(props.settings.studio_address),
    operational_hours: props.settings.operational_hours ?? 'Senin – Sabtu, 09.00 – 17.00 WIB',
    google_maps_embed_url: cleanValue(props.settings.google_maps_embed_url),
    tiktok_url: cleanValue(props.settings.tiktok_url),
    instagram_url: cleanValue(props.settings.instagram_url),
    youtube_url: cleanValue(props.settings.youtube_url),
    linkedin_url: cleanValue(props.settings.linkedin_url),
    client_file_instructions:
        props.settings.client_file_instructions ??
        'Kirim tautan Google Drive (akses lihat) atau kirim berkas ukuran besar ke email resmi dengan subjek nomor referensi.',
    digital_products_store_url:
        cleanValue(props.settings.digital_products_store_url) || 'https://lynk.id/raffawstudio',
    running_text_enabled: Boolean(
        props.settings.running_text_enabled === true ||
            props.settings.running_text_enabled === 1 ||
            props.settings.running_text_enabled === '1'
    ),
    running_text_items: props.settings.running_text_items ?? '',
    tiktok_videos_json: props.settings.tiktok_videos_json ?? '[]',
});

const getServerThumbnailError = (uid) => {
    const mappedIndex = lastSubmittedIndexMap.value[uid];
    if (mappedIndex === undefined) {
        return '';
    }
    return form.errors[`tiktok_thumbnails.${mappedIndex}`] ?? '';
};

const validationErrorList = computed(() => Object.values(form.errors || {}));

const isSafeExternalUrl = computed(() =>
    /^https?:\/\//i.test(String(form.digital_products_store_url || '').trim())
);

const normalizeMapsInput = () => {
    const raw = String(form.google_maps_embed_url || '').trim();
    const match = raw.match(/<iframe[^>]+src=["']([^"']+)["']/i);
    if (match?.[1]) {
        form.google_maps_embed_url = match[1].trim();
    }
};

const submit = () => {
    if (!canUpdate.value || form.processing) {
        return;
    }

    normalizeMapsInput();
    localSavedNotice.value = '';

    let hasMissingUrlWithThumbnail = false;
    tiktokVideos.value.forEach((item) => {
        const url = String(item.url || '').trim();
        if (!url && item.thumbnailFile instanceof File) {
            item.clientError = 'Isi URL Video TikTok terlebih dahulu agar gambar thumbnail ini ikut tersimpan.';
            hasMissingUrlWithThumbnail = true;
        }
    });

    if (hasMissingUrlWithThumbnail) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return;
    }

    const cleanedVideos = [];
    const thumbnailFiles = {};
    const indexMap = {};

    tiktokVideos.value.forEach((item) => {
        const url = String(item.url || '').trim();
        if (!url) {
            return;
        }

        const targetIndex = cleanedVideos.length;
        indexMap[item.uid] = targetIndex;

        const entry = {
            title: String(item.title || '').trim(),
            url,
        };

        if (item.thumbnail_path) {
            entry.thumbnail_path = String(item.thumbnail_path).trim();
        }
        if (item.thumbnail_url && !item.thumbnailFile) {
            entry.thumbnail_url = String(item.thumbnail_url).trim();
        }

        cleanedVideos.push(entry);

        if (item.thumbnailFile instanceof File) {
            thumbnailFiles[targetIndex] = item.thumbnailFile;
        }
    });

    lastSubmittedIndexMap.value = indexMap;
    form.tiktok_videos_json = cleanedVideos.length > 0 ? JSON.stringify(cleanedVideos) : '[]';

    const hasFiles = Object.keys(thumbnailFiles).length > 0;

    form.transform((data) => ({
        ...data,
        _method: 'put',
        running_text_enabled: data.running_text_enabled ? 1 : 0,
        ...(hasFiles ? { tiktok_thumbnails: thumbnailFiles } : {}),
    })).post('/admin/settings', {
        forceFormData: hasFiles,
        preserveScroll: true,
        onSuccess: (updatedPage) => {
            revokeAllPreviewUrls();
            lastSubmittedIndexMap.value = {};
            tiktokVideos.value = parseInitialVideos(
                updatedPage.props.settings?.tiktok_videos_json
            );
            localSavedNotice.value = 'Pengaturan studio berhasil disimpan dan diperbarui.';
        },
        onError: () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
    });
};

// --- RESET KONTEN PUBLIK ---
const resetTargets = computed(() => [
    {
        key: 'services',
        title: 'Layanan Publik',
        icon: 'design_services',
        countLabel: `${props.publicContentStats.services_active ?? 0} aktif / ${props.publicContentStats.services_total ?? 0} total`,
        description:
            'Menghapus katalog layanan, struktur harga, dan pertanyaan form builder yang belum memiliki transaksi (layanan bertransaksi otomatis disembunyikan dari publik).',
        buttonLabel: 'Reset Layanan',
    },
    {
        key: 'digital_products',
        title: 'Produk Digital',
        icon: 'inventory_2',
        countLabel: `${props.publicContentStats.digital_products_published ?? 0} terbit / ${props.publicContentStats.digital_products_total ?? 0} total`,
        description:
            'Menghapus seluruh katalog produk digital, daftar fitur, tautan marketplace eksternal, serta file thumbnail lokal.',
        buttonLabel: 'Reset Produk Digital',
    },
    {
        key: 'portfolios',
        title: 'Portofolio Karya',
        icon: 'photo_library',
        countLabel: `${props.publicContentStats.portfolios_published ?? 0} terbit / ${props.publicContentStats.portfolios_total ?? 0} total`,
        description:
            'Menghapus seluruh item etalase portofolio proyek dan berkas gambar galeri yang tersimpan di server.',
        buttonLabel: 'Reset Portofolio',
    },
]);

const totalPublicContentItems = computed(
    () =>
        Number(props.publicContentStats.services_total ?? 0) +
        Number(props.publicContentStats.digital_products_total ?? 0) +
        Number(props.publicContentStats.portfolios_total ?? 0)
);

const activeResetModal = ref(null);
const resetForm = useForm({
    target: '',
    confirmation_text: '',
});

const openResetModal = (targetOption) => {
    if (!canUpdate.value) {
        return;
    }

    resetForm.reset();
    resetForm.clearErrors();
    resetForm.target = targetOption.key;
    activeResetModal.value = targetOption;
};

const closeResetModal = () => {
    if (resetForm.processing) {
        return;
    }

    activeResetModal.value = null;
    resetForm.reset();
    resetForm.clearErrors();
};

const confirmResetPublicContent = () => {
    if (!canUpdate.value || resetForm.processing || resetForm.confirmation_text !== 'RESET') {
        return;
    }

    localSavedNotice.value = '';

    resetForm.post('/admin/settings/reset-public-content', {
        preserveScroll: true,
        onSuccess: () => {
            activeResetModal.value = null;
            resetForm.reset();
        },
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
                v-if="flashStatus || localSavedNotice || flashError"
                class="border border-deep-black bg-surface rounded-sm p-3.5 flex items-center justify-between gap-3"
                role="status"
            >
                <span class="font-body text-body-sm text-on-surface font-medium">
                    {{ flashStatus || localSavedNotice || flashError }}
                </span>
                <span class="font-mono text-label-sm text-muted uppercase">Tersimpan</span>
            </div>

            <!-- Validation Error Summary -->
            <div
                v-if="validationErrorList.length > 0"
                class="border-2 border-deep-black bg-surface-container rounded-sm p-4 flex flex-col gap-1.5"
                role="alert"
            >
                <span class="font-label text-label-md text-on-surface font-semibold">
                    Pengaturan belum tersimpan — periksa isian berikut:
                </span>
                <ul class="list-disc pl-5 font-body text-body-sm text-on-surface">
                    <li v-for="(err, idx) in validationErrorList" :key="idx">
                        {{ err }}
                    </li>
                </ul>
            </div>

            <!-- STUDIO SETTINGS FORM CARD -->
            <form
                novalidate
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
                                Konfigurasi kontak publik, lokasi Google Maps, sosial media, teks berjalan, dan video showcase.
                            </p>
                        </div>
                    </div>

                    <button
                        v-if="canUpdate"
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2.5 font-label text-label-md hover:bg-secondary disabled:opacity-60 transition-colors cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">save</span>
                        <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}</span>
                    </button>
                </div>

                <!-- Identitas & Kontak Utama -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div class="flex flex-col gap-1.5">
                        <label for="setting-studio-name" class="font-label text-label-sm text-muted uppercase">
                            Nama Studio *
                        </label>
                        <input
                            id="setting-studio-name"
                            v-model="form.studio_name"
                            type="text"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="form.errors.studio_name" class="font-body text-body-sm text-on-surface font-semibold">
                            {{ form.errors.studio_name }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="setting-whatsapp" class="font-label text-label-sm text-muted uppercase">
                            WhatsApp Resmi Studio *
                        </label>
                        <input
                            id="setting-whatsapp"
                            v-model="form.whatsapp_number"
                            type="text"
                            placeholder="+6281234567890"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface tabular-nums focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="form.errors.whatsapp_number" class="font-body text-body-sm text-on-surface font-semibold">
                            {{ form.errors.whatsapp_number }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="setting-submission-email" class="font-label text-label-sm text-muted uppercase">
                            Email Resmi / Penerimaan Materi *
                        </label>
                        <input
                            id="setting-submission-email"
                            v-model="form.submission_email"
                            type="email"
                            placeholder="halo@raffawstudio.id"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="form.errors.submission_email" class="font-body text-body-sm text-on-surface font-semibold">
                            {{ form.errors.submission_email }}
                        </span>
                    </div>

                    <div class="md:col-span-2 flex flex-col gap-1.5">
                        <label for="setting-tagline" class="font-label text-label-sm text-muted uppercase">
                            Tagline Studio *
                        </label>
                        <input
                            id="setting-tagline"
                            v-model="form.studio_tagline"
                            type="text"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="form.errors.studio_tagline" class="font-body text-body-sm text-on-surface font-semibold">
                            {{ form.errors.studio_tagline }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="setting-hours" class="font-label text-label-sm text-muted uppercase">
                            Jam Operasional
                        </label>
                        <input
                            id="setting-hours"
                            v-model="form.operational_hours"
                            type="text"
                            placeholder="Senin – Sabtu, 09.00 – 17.00 WIB"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                    </div>

                    <div class="md:col-span-2 flex flex-col gap-1.5">
                        <label for="setting-address" class="font-label text-label-sm text-muted uppercase">
                            Alamat / Kota Operasional
                        </label>
                        <input
                            id="setting-address"
                            v-model="form.studio_address"
                            type="text"
                            placeholder="Kota Bogor, Jawa Barat - Indonesia"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="setting-digital-store" class="font-label text-label-sm text-muted uppercase">
                                Tautan Toko Produk Digital *
                            </label>
                            <a
                                v-if="isSafeExternalUrl"
                                :href="form.digital_products_store_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 font-mono text-label-sm text-secondary hover:text-on-surface underline"
                            >
                                <span>Buka</span>
                            </a>
                        </div>
                        <input
                            id="setting-digital-store"
                            v-model="form.digital_products_store_url"
                            type="text"
                            placeholder="https://lynk.id/raffawstudio"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span
                            v-if="form.errors.digital_products_store_url"
                            class="font-body text-body-sm text-on-surface font-semibold"
                        >
                            {{ form.errors.digital_products_store_url }}
                        </span>
                    </div>

                    <div class="md:col-span-3 flex flex-col gap-1.5">
                        <label for="setting-file-instructions" class="font-label text-label-sm text-muted uppercase">
                            Instruksi Pengiriman Berkas Klien (Halaman Ajukan Layanan) *
                        </label>
                        <textarea
                            id="setting-file-instructions"
                            v-model="form.client_file_instructions"
                            rows="2"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        />
                        <span
                            v-if="form.errors.client_file_instructions"
                            class="font-body text-body-sm text-on-surface font-semibold"
                        >
                            {{ form.errors.client_file_instructions }}
                        </span>
                    </div>
                </div>

                <!-- Google Maps & Sosial Media -->
                <div class="pt-5 border-t border-border grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="md:col-span-2 flex flex-col gap-1.5">
                        <label for="setting-maps" class="font-label text-label-sm text-muted uppercase">
                            URL Embed Google Maps (atau tempel kode &lt;iframe&gt; dari Google Maps)
                        </label>
                        <input
                            id="setting-maps"
                            v-model="form.google_maps_embed_url"
                            type="text"
                            placeholder="https://www.google.com/maps/embed?pb=..."
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            @blur="normalizeMapsInput"
                        >
                        <span v-if="form.errors.google_maps_embed_url" class="font-body text-body-sm text-on-surface font-semibold">
                            {{ form.errors.google_maps_embed_url }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="setting-tiktok" class="font-label text-label-sm text-muted uppercase">
                            URL Profil TikTok
                        </label>
                        <input
                            id="setting-tiktok"
                            v-model="form.tiktok_url"
                            type="text"
                            placeholder="https://www.tiktok.com/@raffaw_studio"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="form.errors.tiktok_url" class="font-body text-body-sm text-on-surface font-semibold">
                            {{ form.errors.tiktok_url }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="setting-instagram" class="font-label text-label-sm text-muted uppercase">
                            URL Profil Instagram
                        </label>
                        <input
                            id="setting-instagram"
                            v-model="form.instagram_url"
                            type="text"
                            placeholder="https://www.instagram.com/raffawstudio"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="form.errors.instagram_url" class="font-body text-body-sm text-on-surface font-semibold">
                            {{ form.errors.instagram_url }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="setting-youtube" class="font-label text-label-sm text-muted uppercase">
                            URL Channel YouTube (Opsional)
                        </label>
                        <input
                            id="setting-youtube"
                            v-model="form.youtube_url"
                            type="text"
                            placeholder="https://www.youtube.com/@raffawstudio"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="form.errors.youtube_url" class="font-body text-body-sm text-on-surface font-semibold">
                            {{ form.errors.youtube_url }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="setting-linkedin" class="font-label text-label-sm text-muted uppercase">
                            URL Halaman LinkedIn (Opsional)
                        </label>
                        <input
                            id="setting-linkedin"
                            v-model="form.linkedin_url"
                            type="text"
                            placeholder="https://www.linkedin.com/company/raffawstudio"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="form.errors.linkedin_url" class="font-body text-body-sm text-on-surface font-semibold">
                            {{ form.errors.linkedin_url }}
                        </span>
                    </div>
                </div>

                <!-- Teks Berjalan (Marquee Banner) -->
                <div class="pt-5 border-t border-border flex flex-col gap-4">
                    <div class="flex items-center gap-3">
                        <input
                            id="setting-marquee-enabled"
                            v-model="form.running_text_enabled"
                            type="checkbox"
                            :disabled="!canUpdate"
                            class="w-4 h-4 accent-black"
                        >
                        <label for="setting-marquee-enabled" class="font-label text-label-md text-on-surface">
                            Aktifkan Teks Berjalan (Marquee Banner di Seluruh Halaman Publik)
                        </label>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="setting-marquee-items" class="font-label text-label-sm text-muted uppercase">
                            Isi Teks Berjalan (Pisahkan item dengan tanda | )
                        </label>
                        <input
                            id="setting-marquee-items"
                            v-model="form.running_text_items"
                            type="text"
                            placeholder="RAFFAW STUDIO | DESAIN GRAFIS | PENGELOLAAN SISTEM | PENGEMBANGAN WEBSITE & APLIKASI"
                            :disabled="!canUpdate"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                    </div>
                </div>

                <!-- Video Showcase TikTok -->
                <div class="pt-5 border-t border-border flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-headline text-headline-sm text-on-surface">
                                Video Showcase TikTok
                            </h3>
                            <p class="font-body text-body-sm text-muted">
                                Tambahkan tautan video TikTok dan unggah gambar thumbnail preview (opsional) untuk halaman Beranda mode <em>click-to-load</em>.
                            </p>
                        </div>

                        <button
                            v-if="canUpdate"
                            type="button"
                            class="inline-flex items-center gap-1.5 border border-deep-black bg-surface text-on-surface rounded-sm px-3.5 py-2 font-label text-label-sm hover:bg-surface-inverse hover:text-on-surface-inverse transition-colors cursor-pointer"
                            @click="addTiktokVideo"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
                            <span>Tambah Video</span>
                        </button>
                    </div>

                    <div
                        v-if="tiktokVideos.length === 0"
                        class="bg-surface-container border border-dashed border-border rounded-sm p-4 font-body text-body-sm text-muted"
                    >
                        Belum ada video TikTok yang ditambahkan. Klik tombol <strong>+ Tambah Video</strong> untuk menambahkan video showcase.
                    </div>

                    <div v-else class="flex flex-col gap-3">
                        <div
                            v-for="(video, index) in tiktokVideos"
                            :key="video.uid"
                            class="bg-surface-container border border-border rounded-sm p-4 flex flex-col gap-4"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-label-sm text-muted uppercase">
                                    Video #{{ index + 1 }}
                                </span>

                                <button
                                    v-if="canUpdate"
                                    type="button"
                                    class="inline-flex items-center gap-1 font-label text-label-sm text-secondary hover:text-on-surface underline cursor-pointer"
                                    @click="removeTiktokVideo(index)"
                                >
                                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">delete</span>
                                    <span>Hapus</span>
                                </button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                <div class="md:col-span-4 flex flex-col gap-1">
                                    <label :for="`video-title-${video.uid}`" class="font-label text-label-sm text-muted uppercase">
                                        Judul Video
                                    </label>
                                    <input
                                        :id="`video-title-${video.uid}`"
                                        v-model="video.title"
                                        type="text"
                                        placeholder="Contoh: Style Vietnam Promo Design"
                                        :disabled="!canUpdate"
                                        class="bg-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:border-primary focus:outline-none"
                                    >
                                </div>

                                <div class="md:col-span-8 flex flex-col gap-1">
                                    <label :for="`video-url-${video.uid}`" class="font-label text-label-sm text-muted uppercase">
                                        URL Video TikTok
                                    </label>
                                    <input
                                        :id="`video-url-${video.uid}`"
                                        v-model="video.url"
                                        type="text"
                                        placeholder="https://www.tiktok.com/@raffaw_studio/video/..."
                                        :disabled="!canUpdate"
                                        class="bg-surface border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:border-primary focus:outline-none"
                                        @input="video.clientError = ''"
                                    >
                                </div>
                            </div>

                            <!-- Thumbnail Preview Upload -->
                            <div class="pt-3 border-t border-border flex flex-col sm:flex-row sm:items-center gap-4">
                                <div class="w-16 aspect-[9/16] shrink-0 bg-surface border border-border rounded-xs overflow-hidden flex items-center justify-center">
                                    <img
                                        v-if="getVideoPreviewSrc(video)"
                                        :src="getVideoPreviewSrc(video)"
                                        :alt="`Preview thumbnail ${video.title || `Video #${index + 1}`}`"
                                        class="w-full h-full object-cover grayscale"
                                        @error="handleVideoPreviewError(video)"
                                    >
                                    <span
                                        v-else
                                        class="material-symbols-outlined text-[22px] text-muted"
                                        aria-hidden="true"
                                    >
                                        image
                                    </span>
                                </div>

                                <div class="flex flex-col gap-1.5 min-w-0 flex-1">
                                    <span class="font-label text-label-sm text-muted uppercase">
                                        Gambar Thumbnail Preview (Opsional · Rasio 9:16 disarankan)
                                    </span>
                                    <p class="font-body text-body-sm text-secondary">
                                        <template v-if="video.previewUrl">
                                            Gambar baru dipilih — klik <strong>Simpan Pengaturan</strong> untuk mengunggah.
                                        </template>
                                        <template v-else-if="video.thumbnail_url && !video.thumbnailFailed">
                                            Thumbnail tersimpan dan tampil di halaman Beranda (otomatis monokrom).
                                        </template>
                                        <template v-else-if="video.thumbnail_url && video.thumbnailFailed">
                                            Gambar thumbnail tersimpan gagal dimuat. Pastikan <code>storage:link</code> aktif atau unggah ulang.
                                        </template>
                                        <template v-else>
                                            Belum ada thumbnail. Format JPG, PNG, atau WEBP (maks. 2 MB).
                                        </template>
                                    </p>

                                    <div v-if="canUpdate" class="flex flex-wrap items-center gap-2.5 mt-1">
                                        <label
                                            :for="`video-thumb-${video.uid}`"
                                            class="relative overflow-hidden inline-flex items-center gap-1.5 border border-deep-black bg-surface text-on-surface rounded-sm px-3 py-1.5 font-label text-label-sm hover:bg-surface-inverse hover:text-on-surface-inverse focus-within:ring-2 focus-within:ring-deep-black transition-colors cursor-pointer"
                                        >
                                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">upload</span>
                                            <span>{{ getVideoPreviewSrc(video) ? 'Ganti Gambar' : 'Pilih Gambar' }}</span>
                                            <input
                                                :id="`video-thumb-${video.uid}`"
                                                type="file"
                                                accept="image/jpeg,image/png,image/webp"
                                                :disabled="!canUpdate || form.processing"
                                                class="sr-only top-0 left-0"
                                                @change="handleTiktokThumbnailChange(video, $event)"
                                            >
                                        </label>

                                        <button
                                            v-if="video.previewUrl || video.thumbnail_url || video.thumbnail_path"
                                            type="button"
                                            :disabled="form.processing"
                                            class="inline-flex items-center gap-1 font-label text-label-sm text-secondary hover:text-on-surface underline cursor-pointer disabled:opacity-50"
                                            @click="removeTiktokThumbnail(video)"
                                        >
                                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">hide_image</span>
                                            <span>Hapus Thumbnail</span>
                                        </button>
                                    </div>

                                    <span
                                        v-if="video.clientError || getServerThumbnailError(video.uid)"
                                        class="font-body text-body-sm text-on-surface font-semibold"
                                    >
                                        {{ video.clientError || getServerThumbnailError(video.uid) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="canUpdate" class="pt-4 border-t border-border flex justify-end">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-5 py-2.5 font-label text-label-md hover:bg-secondary disabled:opacity-60 transition-colors cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">save</span>
                        <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}</span>
                    </button>
                </div>
            </form>

            <!-- ZONA RESET KONTEN PUBLIK -->
            <section
                aria-labelledby="public-content-reset-heading"
                class="bg-surface border-2 border-deep-black rounded-sm p-5 lg:p-6 flex flex-col gap-5"
            >
                <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-border">
                    <div class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-[20px] text-on-surface mt-0.5" aria-hidden="true">
                            restart_alt
                        </span>
                        <div>
                            <span class="font-mono text-label-sm text-muted uppercase tracking-wider">
                                Pembersihan Etalase Publik
                            </span>
                            <h2 id="public-content-reset-heading" class="font-headline text-headline-sm text-on-surface">
                                Reset Konten Halaman Publik
                            </h2>
                            <p class="font-body text-body-sm text-muted mt-0.5">
                                Hapus data awal/dummy atau bersihkan konten etalase website publik secara terpisah maupun sekaligus sebelum mengisi katalog produksi.
                            </p>
                        </div>
                    </div>

                    <button
                        v-if="canUpdate"
                        type="button"
                        class="inline-flex items-center gap-1.5 bg-surface-inverse text-on-surface-inverse border border-deep-black rounded-sm px-4 py-2.5 font-label text-label-md hover:bg-secondary transition-colors cursor-pointer"
                        @click="
                            openResetModal({
                                key: 'all',
                                title: 'Seluruh Konten Publik',
                                countLabel: `${totalPublicContentItems} total item`,
                                description:
                                    'Menghapus seluruh data Layanan (yang belum bertransaksi), Produk Digital, dan Portofolio Karya dari halaman publik sekaligus.',
                                buttonLabel: 'Hapus Semua Konten Publik',
                            })
                        "
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete_sweep</span>
                        <span>Reset Semua ({{ totalPublicContentItems }})</span>
                    </button>
                </div>

                <!-- 3 Kartu Modul Konten Publik -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <article
                        v-for="item in resetTargets"
                        :key="item.key"
                        class="bg-surface-container border border-border rounded-sm p-4 flex flex-col justify-between gap-4"
                    >
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px] text-on-surface" aria-hidden="true">
                                        {{ item.icon }}
                                    </span>
                                    <h3 class="font-title text-title-md text-on-surface">
                                        {{ item.title }}
                                    </h3>
                                </div>
                                <span class="px-2 py-0.5 bg-surface border border-outline rounded-xs font-mono text-label-sm text-on-surface tabular-nums">
                                    {{ item.countLabel }}
                                </span>
                            </div>

                            <p class="font-body text-body-sm text-secondary">
                                {{ item.description }}
                            </p>
                        </div>

                        <button
                            v-if="canUpdate"
                            type="button"
                            class="w-full inline-flex items-center justify-center gap-1.5 border border-deep-black bg-surface text-on-surface rounded-sm px-3.5 py-2 font-label text-label-sm hover:bg-primary hover:text-on-primary transition-colors cursor-pointer"
                            @click="openResetModal(item)"
                        >
                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">delete_forever</span>
                            <span>{{ item.buttonLabel }}</span>
                        </button>
                    </article>
                </div>
            </section>
        </div>

        <!-- MODAL KONFIRMASI RESET KONTEN PUBLIK -->
        <div
            v-if="activeResetModal"
            class="fixed inset-0 z-50 bg-pure-black/60 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="reset-modal-title"
        >
            <div class="w-full max-w-md bg-surface border-2 border-deep-black rounded-sm p-5 lg:p-6 flex flex-col gap-4">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-border">
                    <div>
                        <span class="font-mono text-label-sm text-muted uppercase tracking-wider">
                            Konfirmasi Tindakan Permanen
                        </span>
                        <h3 id="reset-modal-title" class="font-headline text-headline-sm text-on-surface mt-0.5">
                            Reset {{ activeResetModal.title }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup dialog"
                        class="w-8 h-8 inline-flex items-center justify-center border border-border rounded-xs text-secondary hover:text-on-surface hover:border-deep-black cursor-pointer"
                        @click="closeResetModal"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
                    </button>
                </div>

                <p class="font-body text-body-sm text-on-surface">
                    {{ activeResetModal.description }}
                </p>

                <div class="bg-surface-container border border-border rounded-sm p-3 flex flex-col gap-1">
                    <span class="font-mono text-label-sm text-muted uppercase">Target Penghapusan</span>
                    <span class="font-label text-label-md text-on-surface">
                        {{ activeResetModal.title }} ({{ activeResetModal.countLabel }})
                    </span>
                </div>

                <form class="flex flex-col gap-4" @submit.prevent="confirmResetPublicContent">
                    <div class="flex flex-col gap-1.5">
                        <label for="reset-confirmation-input" class="font-label text-label-sm text-on-surface">
                            Ketik <strong class="font-mono">RESET</strong> untuk melanjutkan:
                        </label>
                        <input
                            id="reset-confirmation-input"
                            v-model="resetForm.confirmation_text"
                            type="text"
                            autocomplete="off"
                            placeholder="RESET"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface uppercase focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="resetForm.errors.confirmation_text" class="font-body text-body-sm text-on-surface font-semibold">
                            {{ resetForm.errors.confirmation_text }}
                        </span>
                        <span v-if="resetForm.errors.target" class="font-body text-body-sm text-on-surface font-semibold">
                            {{ resetForm.errors.target }}
                        </span>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-border">
                        <button
                            type="button"
                            :disabled="resetForm.processing"
                            class="px-4 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-sm hover:border-deep-black cursor-pointer"
                            @click="closeResetModal"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="resetForm.processing || resetForm.confirmation_text !== 'RESET'"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary disabled:opacity-40 transition-colors cursor-pointer"
                        >
                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">delete_forever</span>
                            <span>{{ resetForm.processing ? 'Memproses...' : 'Ya, Reset Sekarang' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </component>
</template>