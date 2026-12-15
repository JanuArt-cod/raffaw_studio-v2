<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import AdminDesktopLayout from '../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    services: {
        type: Array,
        required: true,
    },
    selectedServiceId: {
        type: Number,
        default: null,
    },
});

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();

const authUser = computed(() => page.props.auth?.user ?? null);
const permissions = computed(() => page.props.auth?.permissions ?? []);

const hasPermission = (permissionKey) => {
    if (authUser.value?.is_super_admin || permissions.value.includes('*')) {
        return true;
    }

    return permissions.value.includes(permissionKey);
};

const canUpdate = computed(() => hasPermission('workflows.update'));

const flashStatus = computed(() => page.props.flash?.status ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);
const serverErrors = computed(() => page.props.errors ?? {});

const searchQuery = ref('');
const currentServiceId = ref(props.selectedServiceId ?? props.services[0]?.id ?? null);

watch(
    () => props.selectedServiceId,
    (nextId) => {
        if (nextId !== null && props.services.some((item) => item.id === nextId)) {
            currentServiceId.value = nextId;
        }
    }
);

watch(
    () => props.services,
    (nextServices) => {
        if (nextServices.length === 0) {
            currentServiceId.value = null;
            return;
        }

        if (!nextServices.some((item) => item.id === currentServiceId.value)) {
            currentServiceId.value = nextServices[0].id;
        }
    }
);

const filteredServices = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();
    if (!query) {
        return props.services;
    }

    return props.services.filter((service) => {
        const versionLabels = (service.versions || [])
            .map((v) => v.version_label.toLowerCase())
            .join(' ');

        return (
            service.name.toLowerCase().includes(query) ||
            service.code.toLowerCase().includes(query) ||
            service.category_name.toLowerCase().includes(query) ||
            versionLabels.includes(query)
        );
    });
});

const selectedService = computed(() => {
    return (
        props.services.find((item) => item.id === currentServiceId.value) ??
        filteredServices.value[0] ??
        props.services[0] ??
        null
    );
});

const activeWorkflow = computed(() => selectedService.value?.active_workflow ?? null);

// --- Local Draft Stages State for Next Version Publishing ---
const draftStages = ref([]);
const changeSummary = ref('');
const isDirty = ref(false);
const isPublishing = ref(false);

const showAddStageForm = ref(false);
const newStage = ref({
    name: '',
    description: '',
    estimated_days: '',
});

const editingStageIndex = ref(null);
const editStageDraft = ref({
    name: '',
    description: '',
    estimated_days: '',
});

const cloneStagesFromActive = (service) => {
    const sourceStages = service?.active_workflow?.stages ?? [];
    draftStages.value = sourceStages.map((stage, idx) => ({
        tempKey: `${stage.id ?? 'stage'}-${idx}`,
        name: stage.name,
        description: stage.description ?? '',
        estimated_days: stage.estimated_days ?? '',
    }));
    changeSummary.value = '';
    isDirty.value = false;
    showAddStageForm.value = false;
    editingStageIndex.value = null;
};

watch(
    selectedService,
    (service) => {
        cloneStagesFromActive(service);
    },
    { immediate: true }
);

const selectService = (serviceId) => {
    if (serviceId === currentServiceId.value) {
        return;
    }

    if (
        isDirty.value &&
        !window.confirm('Ada perubahan tahapan yang belum diterbitkan pada layanan ini. Pindah layanan dan batalkan perubahan draft?')
    ) {
        return;
    }

    currentServiceId.value = serviceId;
};

const padStageNumber = (index) => String(index + 1).padStart(2, '0');

const openAddStage = () => {
    newStage.value = {
        name: '',
        description: '',
        estimated_days: '',
    };
    editingStageIndex.value = null;
    showAddStageForm.value = true;
};

const appendNewStage = () => {
    const trimmedName = newStage.value.name.trim();
    if (!trimmedName) {
        return;
    }

    draftStages.value.push({
        tempKey: `new-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
        name: trimmedName,
        description: newStage.value.description.trim(),
        estimated_days:
            newStage.value.estimated_days === '' || newStage.value.estimated_days === null
                ? ''
                : Number(newStage.value.estimated_days),
    });

    isDirty.value = true;
    showAddStageForm.value = false;
    newStage.value = { name: '', description: '', estimated_days: '' };
};

const startEditStage = (index) => {
    const stage = draftStages.value[index];
    if (!stage) {
        return;
    }

    showAddStageForm.value = false;
    editingStageIndex.value = index;
    editStageDraft.value = {
        name: stage.name,
        description: stage.description ?? '',
        estimated_days: stage.estimated_days ?? '',
    };
};

const applyEditStage = (index) => {
    const trimmedName = editStageDraft.value.name.trim();
    if (!trimmedName || !draftStages.value[index]) {
        return;
    }

    draftStages.value[index] = {
        ...draftStages.value[index],
        name: trimmedName,
        description: editStageDraft.value.description.trim(),
        estimated_days:
            editStageDraft.value.estimated_days === '' || editStageDraft.value.estimated_days === null
                ? ''
                : Number(editStageDraft.value.estimated_days),
    };

    isDirty.value = true;
    editingStageIndex.value = null;
};

const moveStage = (index, direction) => {
    const targetIndex = direction === 'up' ? index - 1 : index + 1;
    if (targetIndex < 0 || targetIndex >= draftStages.value.length) {
        return;
    }

    const updated = [...draftStages.value];
    const [moved] = updated.splice(index, 1);
    updated.splice(targetIndex, 0, moved);
    draftStages.value = updated;
    editingStageIndex.value = null;
    isDirty.value = true;
};

const removeStage = (index) => {
    const target = draftStages.value[index];
    if (!target) {
        return;
    }

    if (!window.confirm(`Hapus tahapan "${target.name}" dari draft versi baru?`)) {
        return;
    }

    draftStages.value.splice(index, 1);
    editingStageIndex.value = null;
    isDirty.value = true;
};

const publishNewVersion = () => {
    if (!selectedService.value || !canUpdate.value || isPublishing.value) {
        return;
    }

    isPublishing.value = true;

    router.post(
        `/admin/services/${selectedService.value.id}/workflows`,
        {
            change_summary: changeSummary.value.trim() || null,
            stages: draftStages.value.map((stage) => ({
                name: stage.name,
                description: stage.description || null,
                estimated_days:
                    stage.estimated_days === '' || stage.estimated_days === null
                        ? null
                        : Number(stage.estimated_days),
            })),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                isDirty.value = false;
                changeSummary.value = '';
            },
            onFinish: () => {
                isPublishing.value = false;
            },
        }
    );
};
</script>

<template>
    <Head title="Manajemen Alur Kerja" />

    <component :is="isMobileLayout ? AdminMobileLayout : AdminDesktopLayout">
        <div class="flex flex-col gap-6">
            <!-- Module Header & Top Controls -->
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Manajemen Alur Kerja Berversi
                    </span>
                    <h1 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface text-balance">
                        Template Tahapan Kerja per Layanan
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
                    <div class="relative flex-1 sm:w-72">
                        <span
                            class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                            aria-hidden="true"
                        >
                            search
                        </span>
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari alur kerja layanan atau versi..."
                            aria-label="Cari alur kerja"
                            class="w-full bg-surface text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                    </div>

                    <button
                        v-if="canUpdate && selectedService"
                        type="button"
                        :disabled="isPublishing || draftStages.length < 2"
                        class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-md hover:bg-secondary disabled:opacity-50 transition-colors duration-state-change"
                        @click="publishNewVersion"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">publish</span>
                        <span>
                            {{
                                isPublishing
                                    ? 'Menerbitkan...'
                                    : `Terbitkan Versi Baru (${selectedService.next_version_label})`
                            }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Flash / Validation Status -->
            <div
                v-if="flashStatus || flashError || serverErrors.stages"
                class="border border-deep-black bg-surface rounded-sm p-3.5 flex items-center justify-between gap-3"
                role="status"
            >
                <span class="font-body text-body-sm text-on-surface">
                    {{ flashStatus || flashError || serverErrors.stages }}
                </span>
                <span class="font-mono text-label-sm text-muted uppercase">Status</span>
            </div>

            <!-- MASTER-DETAIL WORKSPACE -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left: Workflow Templates List (4 cols) -->
                <section class="lg:col-span-4 bg-surface border border-border rounded-sm overflow-hidden">
                    <div class="px-4 py-3 border-b border-border bg-surface-container flex items-center justify-between">
                        <span class="font-label text-label-md text-on-surface">Layanan &amp; Alur Kerja</span>
                        <span class="font-mono text-mono-sm text-muted tabular-nums">
                            {{ filteredServices.length }} Template
                        </span>
                    </div>

                    <div v-if="filteredServices.length === 0" class="p-6 text-center flex flex-col gap-1">
                        <span class="font-title text-title-md text-on-surface">Template tidak ditemukan</span>
                        <p class="font-body text-body-sm text-muted">
                            Ubah kata kunci pencarian layanan atau versi template.
                        </p>
                    </div>

                    <div v-else class="divide-y divide-border">
                        <button
                            v-for="service in filteredServices"
                            :key="service.id"
                            type="button"
                            class="w-full text-left p-4 flex flex-col gap-1.5 transition-colors duration-state-change"
                            :class="
                                selectedService?.id === service.id
                                    ? 'bg-surface-container border-l-4 border-primary'
                                    : 'bg-surface hover:bg-surface-container'
                            "
                            @click="selectService(service.id)"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    class="font-mono text-mono-sm"
                                    :class="selectedService?.id === service.id ? 'text-on-surface' : 'text-muted'"
                                >
                                    {{ service.code }} • {{ service.active_workflow?.version_label ?? 'Belum Ada' }}
                                </span>
                                <span
                                    v-if="service.is_active"
                                    class="px-2 py-0.5 bg-surface-inverse text-on-surface-inverse rounded-xs font-label text-label-sm"
                                >
                                    Aktif
                                </span>
                                <span
                                    v-else
                                    class="px-2 py-0.5 border border-border border-dashed bg-surface-container rounded-xs font-label text-label-sm text-muted"
                                >
                                    Nonaktif
                                </span>
                            </div>

                            <p class="font-title text-title-md text-on-surface">
                                {{ service.name }}
                            </p>

                            <div class="flex items-center justify-between text-muted font-mono text-label-sm pt-1 tabular-nums">
                                <span>{{ service.active_workflow?.stages?.length ?? 0 }} Tahapan</span>
                                <span>{{ service.active_orders_count }} Pesanan Berjalan</span>
                            </div>
                        </button>
                    </div>
                </section>

                <!-- Right: Stages Editor & Versioning History (8 cols) -->
                <section v-if="selectedService" class="lg:col-span-8 flex flex-col gap-6">
                    <!-- Version Policy Banner -->
                    <div class="p-4 bg-surface border border-primary rounded-sm flex items-start gap-3">
                        <span class="material-symbols-outlined text-[20px] text-on-surface mt-0.5" aria-hidden="true">
                            info
                        </span>
                        <div class="flex flex-col gap-1">
                            <span class="font-label text-label-md text-on-surface">
                                Isolasi Versi Alur Kerja Aktif
                            </span>
                            <p class="font-body text-body-sm text-secondary text-pretty">
                                Pesanan yang sedang berjalan tetap mempertahankan versi alur kerja saat pesanan dibuat
                                <span v-if="activeWorkflow">({{ activeWorkflow.version_label }})</span>.
                                Menyimpan dan menerbitkan perubahan akan membuat versi
                                <strong>{{ selectedService.next_version_label }}</strong>
                                untuk pesanan baru tanpa mengganggu pesanan lama.
                            </p>
                        </div>
                    </div>

                    <!-- Stage Editor Card -->
                    <div class="bg-surface border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-5">
                        <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-border">
                            <div class="flex flex-col gap-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono text-mono-sm text-on-surface">
                                        {{ selectedService.code }} •
                                        {{
                                            activeWorkflow
                                                ? `Versi Aktif ${activeWorkflow.version_label}`
                                                : 'Belum Diterbitkan'
                                        }}
                                    </span>
                                    <span
                                        v-if="activeWorkflow?.published_at"
                                        class="px-2 py-0.5 bg-surface-inverse text-on-surface-inverse rounded-xs font-label text-label-sm"
                                    >
                                        Diterbitkan {{ activeWorkflow.published_at }}
                                    </span>
                                    <span
                                        v-if="isDirty"
                                        class="px-2 py-0.5 border border-primary bg-surface-container rounded-xs font-label text-label-sm text-on-surface"
                                    >
                                        Draft Perubahan Belum Diterbitkan
                                    </span>
                                </div>
                                <h2 class="font-headline text-headline-sm lg:text-headline-md text-on-surface">
                                    {{ selectedService.name }}
                                </h2>
                            </div>

                            <div v-if="canUpdate" class="flex items-center gap-2">
                                <button
                                    v-if="isDirty"
                                    type="button"
                                    class="inline-flex items-center gap-1 border border-border bg-surface text-muted rounded-sm px-3 py-2 font-label text-label-md hover:text-on-surface hover:bg-surface-container"
                                    @click="cloneStagesFromActive(selectedService)"
                                >
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">undo</span>
                                    <span>Reset Draft</span>
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 border border-primary bg-surface text-on-surface rounded-sm px-3.5 py-2 font-label text-label-md hover:bg-surface-inverse hover:text-on-surface-inverse transition-colors duration-state-change"
                                    @click="openAddStage"
                                >
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
                                    <span>Tambah Tahapan</span>
                                </button>
                            </div>
                        </div>

                        <!-- Release Note Input for Next Version -->
                        <div v-if="canUpdate" class="flex flex-col gap-1.5">
                            <label for="workflow-change-summary" class="font-label text-label-sm text-muted uppercase">
                                Ringkasan Perubahan untuk Versi {{ selectedService.next_version_label }} (Opsional)
                            </label>
                            <input
                                id="workflow-change-summary"
                                v-model="changeSummary"
                                type="text"
                                placeholder="Contoh: Penambahan tahap validasi proofing cetak sebelum produksi massal"
                                class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                            >
                        </div>

                        <!-- Add New Stage Form -->
                        <form
                            v-if="showAddStageForm && canUpdate"
                            class="border-2 border-primary bg-surface-container rounded-sm p-4 flex flex-col gap-4"
                            @submit.prevent="appendNewStage"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-title text-title-md text-on-surface">Tambah Tahapan Baru</span>
                                <button
                                    type="button"
                                    class="font-label text-label-sm text-muted hover:text-on-surface"
                                    @click="showAddStageForm = false"
                                >
                                    Tutup
                                </button>
                            </div>

                            <div class="bg-surface border border-border rounded-sm p-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="md:col-span-2 flex flex-col gap-1.5">
                                    <label for="new-stage-name" class="font-label text-label-sm text-muted uppercase">
                                        Nama Tahapan
                                    </label>
                                    <input
                                        id="new-stage-name"
                                        v-model="newStage.name"
                                        type="text"
                                        required
                                        placeholder="Contoh: Uji Coba & Revisi Internal"
                                        class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                    >
                                </div>

                                <div class="flex flex-col gap-1.5">
                                    <label for="new-stage-days" class="font-label text-label-sm text-muted uppercase">
                                        Estimasi (Hari Kerja)
                                    </label>
                                    <input
                                        id="new-stage-days"
                                        v-model="newStage.estimated_days"
                                        type="number"
                                        min="1"
                                        max="365"
                                        placeholder="Contoh: 3"
                                        class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface tabular-nums focus:bg-surface focus:border-primary focus:outline-none"
                                    >
                                </div>

                                <div class="md:col-span-3 flex flex-col gap-1.5">
                                    <label for="new-stage-description" class="font-label text-label-sm text-muted uppercase">
                                        Keterangan / Output Tahapan
                                    </label>
                                    <input
                                        id="new-stage-description"
                                        v-model="newStage.description"
                                        type="text"
                                        placeholder="Contoh: Persetujuan pratinjau desain oleh klien"
                                        class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                    >
                                </div>

                                <div class="md:col-span-3 flex justify-end gap-2">
                                    <button
                                        type="button"
                                        class="px-3 py-1.5 border border-border bg-surface text-on-surface rounded-sm font-label text-label-sm hover:bg-surface-container"
                                        @click="showAddStageForm = false"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="submit"
                                        class="px-3.5 py-1.5 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary"
                                    >
                                        Tambahkan ke Daftar
                                    </button>
                                </div>
                            </div>
                        </form>

                        <!-- Empty Stages State -->
                        <div
                            v-if="draftStages.length === 0"
                            class="border border-dashed border-border bg-surface-container rounded-sm p-6 text-center flex flex-col gap-1"
                        >
                            <span class="font-title text-title-md text-on-surface">Belum ada tahapan kerja</span>
                            <p class="font-body text-body-sm text-muted">
                                Tambahkan minimal 2 tahapan pengerjaan sebelum menerbitkan versi alur kerja.
                            </p>
                        </div>

                        <!-- Ordered Stages List -->
                        <div v-else class="flex flex-col gap-3">
                            <div
                                v-for="(stage, index) in draftStages"
                                :key="stage.tempKey"
                                class="border border-border bg-surface-container rounded-sm p-4 flex flex-col gap-3"
                            >
                                <div class="flex items-center justify-between gap-4">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <span class="material-symbols-outlined text-[18px] text-muted shrink-0" aria-hidden="true">
                                            drag_indicator
                                        </span>
                                        <span
                                            class="w-7 h-7 bg-primary text-on-primary rounded-xs flex items-center justify-center font-mono text-label-sm tabular-nums shrink-0"
                                        >
                                            {{ padStageNumber(index) }}
                                        </span>
                                        <div class="flex flex-col min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-title text-title-md text-on-surface">
                                                    {{ stage.name }}
                                                </span>
                                                <span
                                                    v-if="index === 0"
                                                    class="px-1.5 py-0.5 border border-outline bg-surface rounded-xs font-mono text-label-sm text-on-surface"
                                                >
                                                    Awal
                                                </span>
                                                <span
                                                    v-if="index === draftStages.length - 1"
                                                    class="px-1.5 py-0.5 bg-surface-inverse text-on-surface-inverse rounded-xs font-mono text-label-sm"
                                                >
                                                    Final
                                                </span>
                                            </div>
                                            <span class="font-mono text-label-sm text-muted tabular-nums">
                                                {{
                                                    stage.estimated_days
                                                        ? `Estimasi: ${stage.estimated_days} hari kerja`
                                                        : 'Estimasi fleksibel'
                                                }}
                                                <template v-if="stage.description">
                                                    • {{ stage.description }}
                                                </template>
                                            </span>
                                        </div>
                                    </div>

                                    <div v-if="canUpdate" class="flex items-center gap-1.5 shrink-0">
                                        <button
                                            type="button"
                                            aria-label="Pindah ke atas"
                                            :disabled="index === 0"
                                            class="p-1.5 border border-border bg-surface rounded-xs text-muted hover:text-on-surface disabled:opacity-40"
                                            @click="moveStage(index, 'up')"
                                        >
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_upward</span>
                                        </button>
                                        <button
                                            type="button"
                                            aria-label="Pindah ke bawah"
                                            :disabled="index === draftStages.length - 1"
                                            class="p-1.5 border border-border bg-surface rounded-xs text-muted hover:text-on-surface disabled:opacity-40"
                                            @click="moveStage(index, 'down')"
                                        >
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_downward</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="px-2.5 py-1 border border-border bg-surface rounded-xs font-label text-label-sm text-on-surface hover:bg-surface-inverse hover:text-on-surface-inverse"
                                            @click="startEditStage(index)"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            aria-label="Hapus tahap"
                                            class="p-1.5 border border-border bg-surface rounded-xs text-muted hover:text-on-surface"
                                            @click="removeStage(index)"
                                        >
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Inline Stage Edit Form -->
                                <form
                                    v-if="editingStageIndex === index && canUpdate"
                                    class="bg-surface border border-border rounded-sm p-4 grid grid-cols-1 md:grid-cols-3 gap-4"
                                    @submit.prevent="applyEditStage(index)"
                                >
                                    <div class="md:col-span-2 flex flex-col gap-1.5">
                                        <label :for="`edit-stage-name-${index}`" class="font-label text-label-sm text-muted uppercase">
                                            Nama Tahapan
                                        </label>
                                        <input
                                            :id="`edit-stage-name-${index}`"
                                            v-model="editStageDraft.name"
                                            type="text"
                                            required
                                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                        >
                                    </div>

                                    <div class="flex flex-col gap-1.5">
                                        <label :for="`edit-stage-days-${index}`" class="font-label text-label-sm text-muted uppercase">
                                            Estimasi (Hari Kerja)
                                        </label>
                                        <input
                                            :id="`edit-stage-days-${index}`"
                                            v-model="editStageDraft.estimated_days"
                                            type="number"
                                            min="1"
                                            max="365"
                                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface tabular-nums focus:bg-surface focus:border-primary focus:outline-none"
                                        >
                                    </div>

                                    <div class="md:col-span-3 flex flex-col gap-1.5">
                                        <label :for="`edit-stage-desc-${index}`" class="font-label text-label-sm text-muted uppercase">
                                            Keterangan / Output Tahapan
                                        </label>
                                        <input
                                            :id="`edit-stage-desc-${index}`"
                                            v-model="editStageDraft.description"
                                            type="text"
                                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                        >
                                    </div>

                                    <div class="md:col-span-3 flex justify-end gap-2">
                                        <button
                                            type="button"
                                            class="px-3 py-1.5 border border-border bg-surface text-on-surface rounded-sm font-label text-label-sm hover:bg-surface-container"
                                            @click="editingStageIndex = null"
                                        >
                                            Batal
                                        </button>
                                        <button
                                            type="submit"
                                            class="px-3.5 py-1.5 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary"
                                        >
                                            Terapkan Tahap
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Bottom Publish Bar -->
                        <div
                            v-if="canUpdate"
                            class="pt-3 border-t border-border flex flex-wrap items-center justify-between gap-3"
                        >
                            <span class="font-mono text-label-sm text-muted">
                                {{
                                    draftStages.length < 2
                                        ? 'Minimal 2 tahapan diperlukan untuk menerbitkan versi baru.'
                                        : `Total ${draftStages.length} tahapan siap diterbitkan sebagai ${selectedService.next_version_label}.`
                                }}
                            </span>
                            <button
                                type="button"
                                :disabled="isPublishing || draftStages.length < 2"
                                class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-md hover:bg-secondary disabled:opacity-50"
                                @click="publishNewVersion"
                            >
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">publish</span>
                                <span>
                                    {{
                                        isPublishing
                                            ? 'Menerbitkan...'
                                            : `Terbitkan Versi Baru (${selectedService.next_version_label})`
                                    }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <!-- Version History Table -->
                    <div class="bg-surface border border-border rounded-sm overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-border bg-surface-container flex items-center justify-between">
                            <h3 class="font-title text-title-md text-on-surface">Riwayat Versi Alur Kerja</h3>
                            <span class="font-mono text-mono-sm text-muted tabular-nums">
                                {{ selectedService.versions.length }} Versi Tercatat
                            </span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-border bg-surface text-muted font-label text-label-sm uppercase">
                                        <th class="py-3 px-4">Versi</th>
                                        <th class="py-3 px-4">Tanggal Terbit</th>
                                        <th class="py-3 px-4">Ringkasan Perubahan</th>
                                        <th class="py-3 px-4 text-right">Pesanan Terkait</th>
                                        <th class="py-3 px-4">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border font-body text-body-sm">
                                    <tr v-for="version in selectedService.versions" :key="version.id">
                                        <td
                                            class="py-3 px-4 font-mono text-mono-sm"
                                            :class="version.is_active ? 'text-on-surface' : 'text-muted'"
                                        >
                                            {{ version.version_label }}
                                        </td>
                                        <td
                                            class="py-3 px-4 font-mono text-mono-sm tabular-nums"
                                            :class="version.is_active ? 'text-secondary' : 'text-muted'"
                                        >
                                            {{ version.published_at || '—' }}
                                        </td>
                                        <td
                                            class="py-3 px-4"
                                            :class="version.is_active ? 'text-on-surface' : 'text-secondary'"
                                        >
                                            {{ version.change_summary || 'Pembaruan alur kerja' }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono text-mono-sm tabular-nums">
                                            {{ version.orders_count }} Pesanan
                                        </td>
                                        <td class="py-3 px-4">
                                            <span
                                                v-if="version.is_active"
                                                class="px-2 py-0.5 bg-surface-inverse text-on-surface-inverse rounded-xs font-label text-label-sm"
                                            >
                                                Aktif
                                            </span>
                                            <span
                                                v-else-if="version.orders_count > 0"
                                                class="px-2 py-0.5 border border-outline bg-surface rounded-xs font-label text-label-sm text-on-surface"
                                            >
                                                Arsip (Dipertahankan)
                                            </span>
                                            <span
                                                v-else
                                                class="px-2 py-0.5 border border-border bg-surface-container rounded-xs font-label text-label-sm text-muted"
                                            >
                                                Arsip
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </component>
</template>