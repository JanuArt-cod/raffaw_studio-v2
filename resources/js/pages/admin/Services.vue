<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import AdminDesktopLayout from '../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    categories: {
        type: Array,
        required: true,
    },
    services: {
        type: Array,
        required: true,
    },
    selectedServiceId: {
        type: Number,
        default: null,
    },
    pricingModes: {
        type: Array,
        required: true,
    },
    audienceOptions: {
        type: Array,
        required: true,
    },
    fieldTypes: {
        type: Array,
        required: true,
    },
    optionFieldTypes: {
        type: Array,
        required: true,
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

const canCreate = computed(() => hasPermission('services.create'));
const canUpdate = computed(() => hasPermission('services.update'));
const canManageCategories = computed(() => canCreate.value || canUpdate.value);

const flashStatus = computed(() => page.props.flash?.status ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);

const pricingModeLabels = {
    fixed: 'Harga tetap',
    starting_from: 'Mulai dari',
    consultation: 'Konsultasi',
    hide_price: 'Sembunyikan harga',
};

const fieldTypeLabels = {
    short_text: 'Teks Pendek',
    long_text: 'Teks Panjang',
    number: 'Angka',
    dropdown: 'Pilihan Dropdown',
    single_choice: 'Pilihan Tunggal (Radio)',
    multiple_choice: 'Pilihan Ganda (Checkbox)',
    date: 'Tanggal',
};

const activeCategorySlug = ref('all');
const searchQuery = ref('');
const currentServiceId = ref(props.selectedServiceId ?? props.services[0]?.id ?? null);
const showCreateModal = ref(false);
const showAddFieldForm = ref(false);
const editingFieldId = ref(null);
const togglingFeaturedId = ref(null);

const getDefaultCategoryId = () => {
    const preferred =
        props.categories.find((category) => category.is_active) ??
        props.categories[0] ??
        null;

    return preferred ? preferred.id : '';
};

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

watch(
    () => props.categories,
    (nextCategories) => {
        if (
            activeCategorySlug.value !== 'all' &&
            !nextCategories.some((category) => category.slug === activeCategorySlug.value)
        ) {
            activeCategorySlug.value = 'all';
        }
    }
);

const categoryTabs = computed(() => {
    const countsByCategory = props.services.reduce((acc, service) => {
        acc[service.category_slug] = (acc[service.category_slug] || 0) + 1;
        return acc;
    }, {});

    return [
        {
            slug: 'all',
            label: `Semua Layanan (${props.services.length})`,
        },
        ...props.categories.map((category) => ({
            slug: category.slug,
            label: `${category.name}${category.is_active ? '' : ' [Nonaktif]'} (${countsByCategory[category.slug] || 0})`,
        })),
    ];
});

const filteredServices = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.services.filter((service) => {
        const matchesCategory =
            activeCategorySlug.value === 'all' || service.category_slug === activeCategorySlug.value;

        if (!matchesCategory) {
            return false;
        }

        if (!query) {
            return true;
        }

        const fieldLabels = (service.form_fields || [])
            .map((field) => field.label.toLowerCase())
            .join(' ');

        return (
            service.name.toLowerCase().includes(query) ||
            service.code.toLowerCase().includes(query) ||
            service.category_name.toLowerCase().includes(query) ||
            fieldLabels.includes(query)
        );
    });
});

const activeCount = computed(() => props.services.filter((item) => item.is_active).length);
const featuredCount = computed(
    () => props.services.filter((item) => item.is_active && item.is_featured).length
);
const inactiveCount = computed(() => props.services.filter((item) => !item.is_active).length);

const selectedService = computed(() => {
    return (
        props.services.find((item) => item.id === currentServiceId.value) ??
        filteredServices.value[0] ??
        props.services[0] ??
        null
    );
});

const selectService = (serviceId) => {
    currentServiceId.value = serviceId;
    editingFieldId.value = null;
    showAddFieldForm.value = false;
};

const requiresPriceAmount = (mode) => mode === 'fixed' || mode === 'starting_from';
const requiresFieldOptions = (fieldType) => props.optionFieldTypes.includes(fieldType);

const parseOptionsText = (rawText) =>
    String(rawText || '')
        .split(/[\n,]+/)
        .map((item) => item.trim())
        .filter((item) => item.length > 0);

// --- Edit Selected Service Form ---
const editServiceForm = useForm({
    category_id: selectedService.value?.category_id ?? getDefaultCategoryId(),
    code: selectedService.value?.code ?? '',
    name: selectedService.value?.name ?? '',
    description: selectedService.value?.description ?? '',
    pricing_mode: selectedService.value?.pricing_mode ?? 'consultation',
    price_amount: selectedService.value?.price_amount ?? '',
    target_audiences: [...(selectedService.value?.target_audiences ?? [])],
    show_drive_link_field: selectedService.value?.show_drive_link_field ?? true,
    is_featured: selectedService.value?.is_featured ?? false,
    is_active: selectedService.value?.is_active ?? true,
});

const syncEditServiceForm = (service) => {
    if (!service) {
        return;
    }

    editServiceForm.clearErrors();
    editServiceForm.category_id = service.category_id;
    editServiceForm.code = service.code;
    editServiceForm.name = service.name;
    editServiceForm.description = service.description ?? '';
    editServiceForm.pricing_mode = service.pricing_mode;
    editServiceForm.price_amount = service.price_amount ?? '';
    editServiceForm.target_audiences = [...(service.target_audiences ?? [])];
    editServiceForm.show_drive_link_field = Boolean(service.show_drive_link_field);
    editServiceForm.is_featured = Boolean(service.is_featured);
    editServiceForm.is_active = Boolean(service.is_active);
};

watch(
    () => selectedService.value?.id,
    () => {
        syncEditServiceForm(selectedService.value);
    },
    { immediate: true }
);

const toggleEditAudience = (audience) => {
    if (!canUpdate.value) {
        return;
    }

    const exists = editServiceForm.target_audiences.includes(audience);
    editServiceForm.target_audiences = exists
        ? editServiceForm.target_audiences.filter((item) => item !== audience)
        : [...editServiceForm.target_audiences, audience];
};

const submitUpdateService = () => {
    if (!selectedService.value || !canUpdate.value) {
        return;
    }

    editServiceForm
        .transform((data) => ({
            ...data,
            price_amount: requiresPriceAmount(data.pricing_mode)
                ? (data.price_amount === '' || data.price_amount === null ? null : Number(data.price_amount))
                : null,
        }))
        .put(`/admin/services/${selectedService.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                syncEditServiceForm(selectedService.value);
            },
        });
};

const toggleServiceStatus = () => {
    if (!selectedService.value || !canUpdate.value) {
        return;
    }

    router.patch(
        `/admin/services/${selectedService.value.id}/toggle-status`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                syncEditServiceForm(selectedService.value);
            },
        }
    );
};

const toggleServiceFeatured = () => {
    if (
        !selectedService.value ||
        !canUpdate.value ||
        togglingFeaturedId.value === selectedService.value.id
    ) {
        return;
    }

    const serviceId = selectedService.value.id;
    togglingFeaturedId.value = serviceId;

    router.patch(
        `/admin/services/${serviceId}/toggle-featured`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                editServiceForm.is_featured = Boolean(selectedService.value?.is_featured);
            },
            onFinish: () => {
                togglingFeaturedId.value = null;
            },
        }
    );
};

// --- Create Service Form ---
const createServiceForm = useForm({
    category_id: getDefaultCategoryId(),
    code: '',
    name: '',
    description: '',
    pricing_mode: 'starting_from',
    price_amount: '',
    target_audiences: ['UMKM', 'Perusahaan'],
    show_drive_link_field: true,
    is_featured: false,
    is_active: true,
});

const openCreateModal = () => {
    if (!canCreate.value) {
        return;
    }

    createServiceForm.reset();
    createServiceForm.clearErrors();
    createServiceForm.category_id = getDefaultCategoryId();
    createServiceForm.target_audiences = ['UMKM', 'Perusahaan'];
    createServiceForm.show_drive_link_field = true;
    createServiceForm.is_featured = false;
    createServiceForm.is_active = true;
    showCreateModal.value = true;
};

const toggleCreateAudience = (audience) => {
    const exists = createServiceForm.target_audiences.includes(audience);
    createServiceForm.target_audiences = exists
        ? createServiceForm.target_audiences.filter((item) => item !== audience)
        : [...createServiceForm.target_audiences, audience];
};

const submitCreateService = () => {
    if (!canCreate.value) {
        return;
    }

    createServiceForm
        .transform((data) => ({
            ...data,
            price_amount: requiresPriceAmount(data.pricing_mode)
                ? (data.price_amount === '' || data.price_amount === null ? null : Number(data.price_amount))
                : null,
        }))
        .post('/admin/services', {
            preserveScroll: true,
            onSuccess: () => {
                showCreateModal.value = false;
            },
        });
};

// --- Dynamic Form Builder: Create Field ---
const createFieldForm = useForm({
    label: '',
    field_type: 'short_text',
    placeholder: '',
    options_text: '',
    is_required: true,
});

const openAddFieldForm = () => {
    createFieldForm.reset();
    createFieldForm.clearErrors();
    createFieldForm.field_type = 'short_text';
    createFieldForm.is_required = true;
    editingFieldId.value = null;
    showAddFieldForm.value = true;
};

const submitCreateField = () => {
    if (!selectedService.value || !canUpdate.value) {
        return;
    }

    createFieldForm
        .transform((data) => ({
            label: data.label,
            field_type: data.field_type,
            placeholder: data.placeholder,
            is_required: Boolean(data.is_required),
            options: requiresFieldOptions(data.field_type) ? parseOptionsText(data.options_text) : [],
        }))
        .post(`/admin/services/${selectedService.value.id}/fields`, {
            preserveScroll: true,
            onSuccess: () => {
                showAddFieldForm.value = false;
                createFieldForm.reset();
            },
        });
};

// --- Dynamic Form Builder: Edit Field ---
const editFieldForm = useForm({
    label: '',
    field_type: 'short_text',
    placeholder: '',
    options_text: '',
    is_required: false,
});

const startEditField = (field) => {
    if (!canUpdate.value) {
        return;
    }

    showAddFieldForm.value = false;
    editingFieldId.value = field.id;
    editFieldForm.clearErrors();
    editFieldForm.label = field.label;
    editFieldForm.field_type = field.field_type;
    editFieldForm.placeholder = field.placeholder ?? '';
    editFieldForm.options_text = (field.options || []).map((opt) => opt.label).join(', ');
    editFieldForm.is_required = Boolean(field.is_required);
};

const cancelEditField = () => {
    editingFieldId.value = null;
    editFieldForm.clearErrors();
};

const submitUpdateField = (fieldId) => {
    if (!selectedService.value || !canUpdate.value) {
        return;
    }

    editFieldForm
        .transform((data) => ({
            label: data.label,
            field_type: data.field_type,
            placeholder: data.placeholder,
            is_required: Boolean(data.is_required),
            options: requiresFieldOptions(data.field_type) ? parseOptionsText(data.options_text) : [],
        }))
        .put(`/admin/services/${selectedService.value.id}/fields/${fieldId}`, {
            preserveScroll: true,
            onSuccess: () => {
                editingFieldId.value = null;
            },
        });
};

const reorderField = (fieldId, direction) => {
    if (!selectedService.value || !canUpdate.value) {
        return;
    }

    router.patch(
        `/admin/services/${selectedService.value.id}/fields/${fieldId}/reorder`,
        { direction },
        { preserveScroll: true }
    );
};

const deleteField = (field) => {
    if (!selectedService.value || !canUpdate.value) {
        return;
    }

    if (!window.confirm(`Hapus pertanyaan "${field.label}" dari formulir layanan ini?`)) {
        return;
    }

    router.delete(`/admin/services/${selectedService.value.id}/fields/${field.id}`, {
        preserveScroll: true,
    });
};

// --- Business Categories Modal ---
const showCategoryModal = ref(false);
const editingCategory = ref(null);
const categoryTargetForm = ref(null); // 'create' | 'edit' | null
const togglingCategoryId = ref(null);
const categoryFeedback = ref(null); // { type: 'status' | 'error', message: string }

const categoryForm = useForm({
    name: '',
    description: '',
    is_active: true,
});

const resetCategoryForm = () => {
    editingCategory.value = null;
    categoryForm.reset();
    categoryForm.clearErrors();
    categoryForm.is_active = true;
};

const openCategoryModal = (targetForm = null) => {
    if (targetForm !== null && !canCreate.value) {
        return;
    }

    if (targetForm === null && !canManageCategories.value) {
        return;
    }

    categoryTargetForm.value = targetForm;
    categoryFeedback.value = null;
    resetCategoryForm();
    showCategoryModal.value = true;
};

const closeCategoryModal = () => {
    showCategoryModal.value = false;
    categoryTargetForm.value = null;
    categoryFeedback.value = null;
    resetCategoryForm();
};

const startEditCategory = (category) => {
    if (!canUpdate.value) {
        return;
    }

    categoryFeedback.value = null;
    editingCategory.value = category;
    categoryForm.clearErrors();
    categoryForm.name = category.name;
    categoryForm.description = category.description ?? '';
    categoryForm.is_active = Boolean(category.is_active);
};

const cancelEditCategory = () => {
    resetCategoryForm();
};

const submitCategory = () => {
    categoryFeedback.value = null;

    if (editingCategory.value) {
        if (!canUpdate.value) {
            return;
        }

        const updatedName = categoryForm.name.trim();

        categoryForm.put(`/admin/service-categories/${editingCategory.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                resetCategoryForm();
                categoryFeedback.value = {
                    type: 'status',
                    message:
                        page.props.flash?.status ||
                        `Kategori bisnis "${updatedName}" berhasil diperbarui.`,
                };
            },
        });
        return;
    }

    if (!canCreate.value) {
        return;
    }

    const submittedRawName = categoryForm.name.trim();
    const submittedName = submittedRawName.toLowerCase();
    const targetForm = categoryTargetForm.value;

    categoryForm.post('/admin/service-categories', {
        preserveScroll: true,
        onSuccess: () => {
            const matched = props.categories.find(
                (item) => item.name.trim().toLowerCase() === submittedName
            );

            if (matched && targetForm === 'create') {
                createServiceForm.category_id = matched.id;
                closeCategoryModal();
                return;
            }

            if (matched && targetForm === 'edit') {
                editServiceForm.category_id = matched.id;
                closeCategoryModal();
                return;
            }

            resetCategoryForm();
            categoryFeedback.value = {
                type: 'status',
                message:
                    page.props.flash?.status ||
                    `Kategori bisnis "${submittedRawName}" berhasil ditambahkan.`,
            };
        },
    });
};

const toggleCategoryActive = (category) => {
    if (!canUpdate.value || togglingCategoryId.value === category.id) {
        return;
    }

    if (
        category.is_active &&
        category.services_count > 0 &&
        !window.confirm(
            `Kategori "${category.name}" memiliki ${category.services_count} layanan. Menonaktifkan kategori akan menyembunyikan seluruh layanan di dalamnya dari katalog publik. Lanjutkan?`
        )
    ) {
        return;
    }

    const nextActive = !category.is_active;
    togglingCategoryId.value = category.id;
    categoryFeedback.value = null;

    router.put(
        `/admin/service-categories/${category.id}`,
        {
            name: category.name,
            description: category.description ?? '',
            is_active: nextActive,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                if (editingCategory.value?.id === category.id) {
                    categoryForm.is_active = nextActive;
                }

                categoryFeedback.value = {
                    type: 'status',
                    message:
                        page.props.flash?.status ||
                        `Kategori "${category.name}" berhasil ${nextActive ? 'diaktifkan' : 'dinonaktifkan'}.`,
                };
            },
            onError: (errors) => {
                const firstError = Object.values(errors)[0];
                categoryFeedback.value = {
                    type: 'error',
                    message: firstError || 'Gagal memperbarui status kategori bisnis.',
                };
            },
            onFinish: () => {
                togglingCategoryId.value = null;
            },
        }
    );
};
</script>

<template>
    <Head title="Manajemen Layanan & Form Builder" />

    <component :is="isMobileLayout ? AdminMobileLayout : AdminDesktopLayout">
        <div class="flex flex-col gap-6">
            <!-- Module Header & Category Tabs -->
            <div class="flex flex-col gap-4">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                            Katalog &amp; Form Builder
                        </span>
                        <h1 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface mt-0.5 text-balance">
                            Manajemen Layanan &amp; Formulir Dinamis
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
                                placeholder="Cari nama layanan, kode, atau pertanyaan..."
                                aria-label="Cari layanan"
                                class="w-full bg-surface text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-9 pr-3 py-2 font-body text-body-sm focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                            >
                        </div>

                        <button
                            v-if="canManageCategories"
                            type="button"
                            class="inline-flex items-center gap-1.5 bg-surface text-on-surface border border-border rounded-sm px-3.5 py-2 font-label text-label-md hover:bg-surface-container transition-colors duration-state-change"
                            @click="openCategoryModal()"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">category</span>
                            <span>Kategori Bisnis</span>
                        </button>

                        <button
                            v-if="canCreate"
                            type="button"
                            class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                            @click="openCreateModal"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
                            <span>Tambah Layanan</span>
                        </button>
                    </div>
                </div>

                <!-- Category Filter Tabs -->
                <div
                    role="tablist"
                    aria-label="Filter Kategori Layanan"
                    class="flex items-center gap-6 border-b border-border overflow-x-auto"
                >
                    <button
                        v-for="tab in categoryTabs"
                        :key="tab.slug"
                        type="button"
                        role="tab"
                        :aria-selected="activeCategorySlug === tab.slug"
                        class="pb-2.5 border-b-2 font-label text-label-md whitespace-nowrap transition-colors duration-state-change"
                        :class="
                            activeCategorySlug === tab.slug
                                ? 'border-primary text-on-surface'
                                : 'border-transparent text-muted hover:text-on-surface'
                        "
                        @click="activeCategorySlug = tab.slug"
                    >
                        {{ tab.label }}
                    </button>
                </div>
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
                <span class="font-mono text-label-sm text-muted uppercase">Status</span>
            </div>

            <!-- MASTER-DETAIL WORKSPACE -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left: Service List (4 cols) -->
                <section class="lg:col-span-4 bg-surface border border-border rounded-sm overflow-hidden">
                    <div class="px-4 py-3 border-b border-border bg-surface-container flex items-center justify-between gap-2">
                        <span class="font-label text-label-md text-on-surface">Daftar Layanan</span>
                        <span class="font-mono text-mono-sm text-muted tabular-nums">
                            {{ activeCount }} Aktif • {{ featuredCount }} Unggulan • {{ inactiveCount }} Nonaktif
                        </span>
                    </div>

                    <div v-if="filteredServices.length === 0" class="p-6 text-center flex flex-col gap-2">
                        <span class="font-title text-title-md text-on-surface">Layanan tidak ditemukan</span>
                        <p class="font-body text-body-sm text-muted">
                            Ubah kata kunci pencarian atau pilih tab kategori lain.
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
                                    {{ service.code }}
                                </span>
                                <div class="flex items-center gap-1.5 flex-wrap justify-end">
                                    <span
                                        v-if="service.is_featured"
                                        class="inline-flex items-center gap-0.5 px-2 py-0.5 border border-deep-black bg-surface text-on-surface rounded-xs font-label text-label-sm"
                                    >
                                        <span class="material-symbols-outlined text-[12px]" aria-hidden="true">star</span>
                                        <span>Unggulan</span>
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
                            </div>

                            <p
                                class="font-title text-title-md"
                                :class="service.is_active ? 'text-on-surface' : 'text-muted'"
                            >
                                {{ service.name }}
                            </p>
                            <p
                                class="font-body text-body-sm"
                                :class="service.is_active ? 'text-secondary' : 'text-muted'"
                            >
                                {{ service.category_name }}
                            </p>

                            <div class="flex items-center justify-between text-muted font-mono text-label-sm pt-1 tabular-nums">
                                <span>{{ service.formatted_price }}</span>
                                <span>{{ service.form_fields.length }} Pertanyaan</span>
                            </div>
                        </button>
                    </div>
                </section>

                <!-- Right: Service Config + Dynamic Form Builder (8 cols) -->
                <section v-if="selectedService" class="lg:col-span-8 flex flex-col gap-6">
                    <!-- Service Metadata Card -->
                    <form
                        class="bg-surface border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-5"
                        @submit.prevent="submitUpdateService"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-border">
                            <div class="flex flex-col gap-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono text-mono-sm text-on-surface">
                                        {{ selectedService.code }}
                                    </span>
                                    <span
                                        v-if="selectedService.is_active"
                                        class="px-2 py-0.5 bg-surface-inverse text-on-surface-inverse rounded-xs font-label text-label-sm"
                                    >
                                        Aktif di Katalog Publik
                                    </span>
                                    <span
                                        v-else
                                        class="px-2 py-0.5 border border-border border-dashed bg-surface-container rounded-xs font-label text-label-sm text-muted"
                                    >
                                        Nonaktif di Katalog Publik
                                    </span>
                                    <span
                                        v-if="selectedService.is_featured"
                                        class="inline-flex items-center gap-0.5 px-2 py-0.5 border border-deep-black bg-surface text-on-surface rounded-xs font-label text-label-sm"
                                    >
                                        <span class="material-symbols-outlined text-[12px]" aria-hidden="true">star</span>
                                        <span>Unggulan di Beranda</span>
                                    </span>
                                </div>
                                <h2 class="font-headline text-headline-sm lg:text-headline-md text-on-surface">
                                    {{ selectedService.name }}
                                </h2>
                            </div>

                            <div v-if="canUpdate" class="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    :disabled="togglingFeaturedId === selectedService.id"
                                    class="inline-flex items-center gap-1.5 rounded-sm px-3 py-2 font-label text-label-md border transition-colors duration-state-change disabled:opacity-60"
                                    :class="
                                        selectedService.is_featured
                                            ? 'border-deep-black bg-surface-inverse text-on-surface-inverse hover:bg-secondary'
                                            : 'border-outline bg-surface text-on-surface hover:bg-surface-container'
                                    "
                                    @click="toggleServiceFeatured"
                                >
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">star</span>
                                    <span>
                                        {{
                                            togglingFeaturedId === selectedService.id
                                                ? 'Memproses...'
                                                : selectedService.is_featured
                                                    ? 'Lepas Unggulan'
                                                    : 'Unggulkan'
                                        }}
                                    </span>
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 border border-outline bg-surface text-on-surface rounded-sm px-3 py-2 font-label text-label-md hover:bg-surface-container"
                                    @click="toggleServiceStatus"
                                >
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">
                                        {{ selectedService.is_active ? 'visibility_off' : 'visibility' }}
                                    </span>
                                    <span>{{ selectedService.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                </button>
                                <button
                                    type="submit"
                                    :disabled="editServiceForm.processing"
                                    class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-3.5 py-2 font-label text-label-md hover:bg-secondary disabled:opacity-60"
                                >
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">save</span>
                                    <span>{{ editServiceForm.processing ? 'Menyimpan...' : 'Simpan Layanan' }}</span>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="flex flex-col gap-1.5">
                                <label for="edit-service-code" class="font-label text-label-sm text-muted uppercase">
                                    Kode Layanan
                                </label>
                                <input
                                    id="edit-service-code"
                                    v-model="editServiceForm.code"
                                    type="text"
                                    required
                                    :disabled="!canUpdate"
                                    class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface uppercase focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-75"
                                >
                                <span v-if="editServiceForm.errors.code" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ editServiceForm.errors.code }}
                                </span>
                            </div>

                            <div class="md:col-span-2 flex flex-col gap-1.5">
                                <label for="edit-service-name" class="font-label text-label-sm text-muted uppercase">
                                    Nama Layanan
                                </label>
                                <input
                                    id="edit-service-name"
                                    v-model="editServiceForm.name"
                                    type="text"
                                    required
                                    :disabled="!canUpdate"
                                    class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-75"
                                >
                                <span v-if="editServiceForm.errors.name" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ editServiceForm.errors.name }}
                                </span>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <label for="edit-service-category" class="font-label text-label-sm text-muted uppercase">
                                        Kategori Bisnis
                                    </label>
                                    <button
                                        v-if="canCreate"
                                        type="button"
                                        class="font-mono text-label-sm text-on-surface underline hover:text-secondary"
                                        @click="openCategoryModal('edit')"
                                    >
                                        + Baru
                                    </button>
                                </div>
                                <select
                                    id="edit-service-category"
                                    v-model="editServiceForm.category_id"
                                    required
                                    :disabled="!canUpdate || categories.length === 0"
                                    class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-75"
                                >
                                    <option v-if="categories.length === 0" value="" disabled>
                                        Belum ada kategori bisnis
                                    </option>
                                    <option v-for="category in categories" :key="category.id" :value="category.id">
                                        {{ category.name }}{{ category.is_active ? '' : ' (Nonaktif)' }}
                                    </option>
                                </select>
                                <span v-if="editServiceForm.errors.category_id" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ editServiceForm.errors.category_id }}
                                </span>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="edit-service-pricing-mode" class="font-label text-label-sm text-muted uppercase">
                                    Format Harga
                                </label>
                                <select
                                    id="edit-service-pricing-mode"
                                    v-model="editServiceForm.pricing_mode"
                                    :disabled="!canUpdate"
                                    class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-75"
                                >
                                    <option v-for="mode in pricingModes" :key="mode" :value="mode">
                                        {{ pricingModeLabels[mode] || mode }}
                                    </option>
                                </select>
                                <span v-if="editServiceForm.errors.pricing_mode" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ editServiceForm.errors.pricing_mode }}
                                </span>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="edit-service-amount" class="font-label text-label-sm text-muted uppercase">
                                    Nominal Acuan (Rp)
                                </label>
                                <input
                                    id="edit-service-amount"
                                    v-model="editServiceForm.price_amount"
                                    type="number"
                                    min="0"
                                    step="1000"
                                    :disabled="!canUpdate || !requiresPriceAmount(editServiceForm.pricing_mode)"
                                    :placeholder="requiresPriceAmount(editServiceForm.pricing_mode) ? 'Contoh: 2500000' : 'Tidak diperlukan'"
                                    class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface tabular-nums focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-60"
                                >
                                <span v-if="editServiceForm.errors.price_amount" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ editServiceForm.errors.price_amount }}
                                </span>
                            </div>

                            <div class="md:col-span-3 flex flex-col gap-1.5">
                                <label for="edit-service-description" class="font-label text-label-sm text-muted uppercase">
                                    Ringkasan &amp; Ruang Lingkup Layanan
                                </label>
                                <textarea
                                    id="edit-service-description"
                                    v-model="editServiceForm.description"
                                    rows="2"
                                    :disabled="!canUpdate"
                                    class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-75"
                                />
                            </div>
                        </div>

                        <div class="flex flex-col gap-2">
                            <span class="font-label text-label-sm text-muted uppercase">Audiens Target</span>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="audience in audienceOptions"
                                    :key="audience"
                                    type="button"
                                    :disabled="!canUpdate"
                                    class="px-2.5 py-1 rounded-xs font-label text-label-sm transition-colors duration-state-change"
                                    :class="
                                        editServiceForm.target_audiences.includes(audience)
                                            ? 'bg-surface-inverse text-on-surface-inverse'
                                            : 'border border-border bg-surface text-muted hover:text-on-surface'
                                    "
                                    @click="toggleEditAudience(audience)"
                                >
                                    {{ audience }}
                                </button>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-border flex flex-col gap-2">
                            <label class="inline-flex items-center gap-2 font-label text-label-md text-on-surface">
                                <input
                                    v-model="editServiceForm.show_drive_link_field"
                                    type="checkbox"
                                    :disabled="!canUpdate"
                                    class="rounded-xs border-outline text-primary focus:ring-primary"
                                >
                                <span>Tampilkan kolom tautan Google Drive materi klien pada formulir pengajuan layanan ini</span>
                            </label>
                            <label class="inline-flex items-center gap-2 font-label text-label-md text-on-surface">
                                <input
                                    v-model="editServiceForm.is_featured"
                                    type="checkbox"
                                    :disabled="!canUpdate"
                                    class="rounded-xs border-outline text-primary focus:ring-primary"
                                >
                                <span>Tampilkan di Layanan Unggulan (Beranda)</span>
                            </label>
                            <p class="font-body text-body-sm text-muted">
                                Beranda menampilkan 3 layanan aktif. Jika unggulan aktif kurang dari 3, slot sisa diisi acak otomatis; jika lebih dari 3, dipilih 3 secara acak.
                            </p>
                        </div>
                    </form>

                    <!-- Dynamic Form Builder Section -->
                    <div id="form-builder" class="bg-surface border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-5">
                        <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-border">
                            <div class="flex flex-col gap-0.5">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px] text-on-surface" aria-hidden="true">
                                        dynamic_form
                                    </span>
                                    <h3 class="font-title text-title-lg text-on-surface">
                                        Dynamic Form Builder (Formulir Pengajuan)
                                    </h3>
                                </div>
                                <p class="font-body text-body-sm text-muted">
                                    Pertanyaan khusus ini tampil otomatis saat pelanggan memilih layanan {{ selectedService.code }} pada halaman Ajukan Layanan.
                                </p>
                            </div>

                            <button
                                v-if="canUpdate"
                                type="button"
                                class="inline-flex items-center gap-1.5 border border-primary bg-surface text-on-surface rounded-sm px-3 py-1.5 font-label text-label-md hover:bg-surface-inverse hover:text-on-surface-inverse transition-colors duration-state-change"
                                @click="openAddFieldForm"
                            >
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
                                <span>Tambah Pertanyaan</span>
                            </button>
                        </div>

                        <!-- Add New Question Panel -->
                        <form
                            v-if="showAddFieldForm && canUpdate"
                            class="border-2 border-primary bg-surface-container rounded-sm p-4 flex flex-col gap-4"
                            @submit.prevent="submitCreateField"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-title text-title-md text-on-surface">Pertanyaan Baru</span>
                                <button
                                    type="button"
                                    class="font-label text-label-sm text-muted hover:text-on-surface"
                                    @click="showAddFieldForm = false"
                                >
                                    Tutup
                                </button>
                            </div>

                            <div class="bg-surface border border-border rounded-sm p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="flex flex-col gap-1.5">
                                    <label for="new-field-label" class="font-label text-label-sm text-muted uppercase">
                                        Label Pertanyaan
                                    </label>
                                    <input
                                        id="new-field-label"
                                        v-model="createFieldForm.label"
                                        type="text"
                                        required
                                        placeholder="Contoh: Ukuran Cetak / Jumlah Halaman"
                                        class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                    >
                                    <span v-if="createFieldForm.errors.label" class="font-body text-body-sm text-on-surface font-medium">
                                        {{ createFieldForm.errors.label }}
                                    </span>
                                </div>

                                <div class="flex flex-col gap-1.5">
                                    <label for="new-field-type" class="font-label text-label-sm text-muted uppercase">
                                        Tipe Field
                                    </label>
                                    <select
                                        id="new-field-type"
                                        v-model="createFieldForm.field_type"
                                        class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                    >
                                        <option v-for="type in fieldTypes" :key="type" :value="type">
                                            {{ fieldTypeLabels[type] || type }}
                                        </option>
                                    </select>
                                </div>

                                <div
                                    v-if="requiresFieldOptions(createFieldForm.field_type)"
                                    class="md:col-span-2 flex flex-col gap-1.5"
                                >
                                    <label for="new-field-options" class="font-label text-label-sm text-muted uppercase">
                                        Opsi Pilihan (pisahkan dengan koma, minimal 2 opsi)
                                    </label>
                                    <input
                                        id="new-field-options"
                                        v-model="createFieldForm.options_text"
                                        type="text"
                                        placeholder="Contoh: A4, A5, B5, Custom"
                                        class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                    >
                                    <span v-if="createFieldForm.errors.options" class="font-body text-body-sm text-on-surface font-medium">
                                        {{ createFieldForm.errors.options }}
                                    </span>
                                </div>

                                <div v-else class="md:col-span-2 flex flex-col gap-1.5">
                                    <label for="new-field-placeholder" class="font-label text-label-sm text-muted uppercase">
                                        Placeholder Input (Opsional)
                                    </label>
                                    <input
                                        id="new-field-placeholder"
                                        v-model="createFieldForm.placeholder"
                                        type="text"
                                        placeholder="Contoh: Masukkan perkiraan jumlah..."
                                        class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                    >
                                </div>

                                <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-3 pt-1">
                                    <label class="inline-flex items-center gap-2 font-label text-label-md text-on-surface">
                                        <input
                                            v-model="createFieldForm.is_required"
                                            type="checkbox"
                                            class="rounded-xs border-outline text-primary focus:ring-primary"
                                        >
                                        <span>Wajib diisi oleh pelanggan</span>
                                    </label>
                                    <button
                                        type="submit"
                                        :disabled="createFieldForm.processing"
                                        class="px-3.5 py-1.5 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary disabled:opacity-60"
                                    >
                                        {{ createFieldForm.processing ? 'Menyimpan...' : 'Simpan Pertanyaan' }}
                                    </button>
                                </div>
                            </div>
                        </form>

                        <!-- Empty Fields State -->
                        <div
                            v-if="selectedService.form_fields.length === 0"
                            class="border border-dashed border-border bg-surface-container rounded-sm p-6 text-center flex flex-col gap-1"
                        >
                            <span class="font-title text-title-md text-on-surface">Belum ada pertanyaan khusus</span>
                            <p class="font-body text-body-sm text-muted">
                                Klik "Tambah Pertanyaan" untuk menyusun formulir kebutuhan spesifik layanan {{ selectedService.code }}.
                            </p>
                        </div>

                        <!-- Ordered Questions List -->
                        <div v-else class="flex flex-col gap-3">
                            <div
                                v-for="(field, index) in selectedService.form_fields"
                                :key="field.id"
                                class="rounded-sm p-4 transition-colors duration-state-change"
                                :class="
                                    editingFieldId === field.id
                                        ? 'border-2 border-primary bg-surface-container flex flex-col gap-4'
                                        : 'border border-border bg-surface flex flex-col gap-3'
                                "
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <span class="material-symbols-outlined text-[18px] text-muted mt-0.5" aria-hidden="true">
                                            drag_indicator
                                        </span>
                                        <span
                                            class="w-6 h-6 rounded-xs flex items-center justify-center font-mono text-label-sm tabular-nums shrink-0"
                                            :class="
                                                editingFieldId === field.id
                                                    ? 'bg-primary text-on-primary'
                                                    : 'border border-outline bg-surface-container text-on-surface'
                                            "
                                        >
                                            {{ index + 1 }}
                                        </span>
                                        <div class="flex flex-col gap-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-title text-title-md text-on-surface">
                                                    {{ field.label }}
                                                </span>
                                                <span
                                                    v-if="field.is_required"
                                                    class="px-2 py-0.5 bg-surface-inverse text-on-surface-inverse rounded-xs font-label text-label-sm"
                                                >
                                                    Wajib
                                                </span>
                                                <span
                                                    v-else
                                                    class="px-2 py-0.5 border border-border border-dashed bg-surface rounded-xs font-label text-label-sm text-muted"
                                                >
                                                    Opsional
                                                </span>
                                                <span
                                                    class="px-2 py-0.5 border border-border bg-surface-container rounded-xs font-mono text-label-sm text-secondary"
                                                >
                                                    {{ fieldTypeLabels[field.field_type] || field.field_type }}
                                                </span>
                                            </div>

                                            <div v-if="field.options && field.options.length > 0" class="flex flex-wrap gap-1.5 pt-1">
                                                <span
                                                    v-for="opt in field.options"
                                                    :key="opt.id"
                                                    class="px-2 py-0.5 bg-surface-container border border-border rounded-xs font-body text-body-sm text-secondary"
                                                >
                                                    {{ opt.label }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div v-if="canUpdate" class="flex items-center gap-1 shrink-0">
                                        <button
                                            type="button"
                                            aria-label="Pindah ke atas"
                                            :disabled="index === 0"
                                            class="p-1 border border-border bg-surface rounded-xs text-muted hover:text-on-surface disabled:opacity-40"
                                            @click="reorderField(field.id, 'up')"
                                        >
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_upward</span>
                                        </button>
                                        <button
                                            type="button"
                                            aria-label="Pindah ke bawah"
                                            :disabled="index === selectedService.form_fields.length - 1"
                                            class="p-1 border border-border bg-surface rounded-xs text-muted hover:text-on-surface disabled:opacity-40"
                                            @click="reorderField(field.id, 'down')"
                                        >
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_downward</span>
                                        </button>
                                        <button
                                            v-if="editingFieldId !== field.id"
                                            type="button"
                                            class="px-2.5 py-1 border border-border rounded-xs font-label text-label-sm text-on-surface hover:bg-surface-container"
                                            @click="startEditField(field)"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            aria-label="Hapus pertanyaan"
                                            class="p-1 border border-border bg-surface rounded-xs text-muted hover:text-on-surface"
                                            @click="deleteField(field)"
                                        >
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Inline Question Editor -->
                                <form
                                    v-if="editingFieldId === field.id && canUpdate"
                                    class="bg-surface border border-border rounded-sm p-4 grid grid-cols-1 md:grid-cols-2 gap-4"
                                    @submit.prevent="submitUpdateField(field.id)"
                                >
                                    <div class="flex flex-col gap-1.5">
                                        <label :for="`edit-field-label-${field.id}`" class="font-label text-label-sm text-muted uppercase">
                                            Label Pertanyaan
                                        </label>
                                        <input
                                            :id="`edit-field-label-${field.id}`"
                                            v-model="editFieldForm.label"
                                            type="text"
                                            required
                                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                        >
                                        <span v-if="editFieldForm.errors.label" class="font-body text-body-sm text-on-surface font-medium">
                                            {{ editFieldForm.errors.label }}
                                        </span>
                                    </div>

                                    <div class="flex flex-col gap-1.5">
                                        <label :for="`edit-field-type-${field.id}`" class="font-label text-label-sm text-muted uppercase">
                                            Tipe Field
                                        </label>
                                        <select
                                            :id="`edit-field-type-${field.id}`"
                                            v-model="editFieldForm.field_type"
                                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                        >
                                            <option v-for="type in fieldTypes" :key="type" :value="type">
                                                {{ fieldTypeLabels[type] || type }}
                                            </option>
                                        </select>
                                    </div>

                                    <div
                                        v-if="requiresFieldOptions(editFieldForm.field_type)"
                                        class="md:col-span-2 flex flex-col gap-1.5"
                                    >
                                        <label :for="`edit-field-options-${field.id}`" class="font-label text-label-sm text-muted uppercase">
                                            Opsi Pilihan (pisahkan dengan koma)
                                        </label>
                                        <input
                                            :id="`edit-field-options-${field.id}`"
                                            v-model="editFieldForm.options_text"
                                            type="text"
                                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                        >
                                        <span v-if="editFieldForm.errors.options" class="font-body text-body-sm text-on-surface font-medium">
                                            {{ editFieldForm.errors.options }}
                                        </span>
                                    </div>

                                    <div v-else class="md:col-span-2 flex flex-col gap-1.5">
                                        <label :for="`edit-field-placeholder-${field.id}`" class="font-label text-label-sm text-muted uppercase">
                                            Placeholder Input (Opsional)
                                        </label>
                                        <input
                                            :id="`edit-field-placeholder-${field.id}`"
                                            v-model="editFieldForm.placeholder"
                                            type="text"
                                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                                        >
                                    </div>

                                    <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-3 pt-1">
                                        <label class="inline-flex items-center gap-2 font-label text-label-md text-on-surface">
                                            <input
                                                v-model="editFieldForm.is_required"
                                                type="checkbox"
                                                class="rounded-xs border-outline text-primary focus:ring-primary"
                                            >
                                            <span>Wajib diisi oleh pelanggan</span>
                                        </label>
                                        <div class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                class="px-3 py-1.5 border border-border bg-surface text-on-surface rounded-sm font-label text-label-sm hover:bg-surface-container"
                                                @click="cancelEditField"
                                            >
                                                Batal
                                            </button>
                                            <button
                                                type="submit"
                                                :disabled="editFieldForm.processing"
                                                class="px-3 py-1.5 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary disabled:opacity-60"
                                            >
                                                Terapkan Perubahan
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- CREATE SERVICE MODAL -->
        <div
            v-if="showCreateModal && canCreate"
            class="fixed inset-0 z-50 bg-pure-black/60 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-create-service-title"
            @click.self="showCreateModal = false"
        >
            <form
                class="w-full max-w-2xl bg-surface border border-deep-black rounded-sm p-6 flex flex-col gap-5 max-h-[90vh] overflow-y-auto"
                @submit.prevent="submitCreateService"
            >
                <div class="flex items-center justify-between pb-3 border-b border-border">
                    <div>
                        <span class="font-mono text-label-sm text-muted uppercase">Katalog Layanan Baru</span>
                        <h2 id="modal-create-service-title" class="font-headline text-headline-sm text-on-surface">
                            Tambah Layanan Studio
                        </h2>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup modal"
                        class="p-1 text-muted hover:text-on-surface"
                        @click="showCreateModal = false"
                    >
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label for="create-service-code" class="font-label text-label-sm text-muted uppercase">
                            Kode Layanan
                        </label>
                        <input
                            id="create-service-code"
                            v-model="createServiceForm.code"
                            type="text"
                            required
                            placeholder="Contoh: DES-02"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface uppercase focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="createServiceForm.errors.code" class="font-body text-body-sm text-on-surface font-medium">
                            {{ createServiceForm.errors.code }}
                        </span>
                    </div>

                    <div class="md:col-span-2 flex flex-col gap-1.5">
                        <label for="create-service-name" class="font-label text-label-sm text-muted uppercase">
                            Nama Layanan
                        </label>
                        <input
                            id="create-service-name"
                            v-model="createServiceForm.name"
                            type="text"
                            required
                            placeholder="Contoh: Desain Company Profile Perusahaan"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="createServiceForm.errors.name" class="font-body text-body-sm text-on-surface font-medium">
                            {{ createServiceForm.errors.name }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="create-service-category" class="font-label text-label-sm text-muted uppercase">
                                Kategori Bisnis
                            </label>
                            <button
                                v-if="canCreate"
                                type="button"
                                class="font-mono text-label-sm text-on-surface underline hover:text-secondary"
                                @click="openCategoryModal('create')"
                            >
                                Baru
                            </button>
                        </div>
                        <select
                            id="create-service-category"
                            v-model="createServiceForm.category_id"
                            required
                            :disabled="categories.length === 0"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none disabled:opacity-60"
                        >
                            <option v-if="categories.length === 0" value="" disabled>
                                Belum ada kategori bisnis
                            </option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">
                                {{ category.name }}{{ category.is_active ? '' : ' (Nonaktif)' }}
                            </option>
                        </select>
                        <span v-if="createServiceForm.errors.category_id" class="font-body text-body-sm text-on-surface font-medium">
                            {{ createServiceForm.errors.category_id }}
                        </span>
                        <span v-else-if="categories.length === 0" class="font-body text-body-sm text-muted">
                            Klik "+ Kategori Baru" terlebih dahulu untuk menambahkan kategori.
                        </span>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="create-service-pricing-mode" class="font-label text-label-sm text-muted uppercase">
                            Format Harga
                        </label>
                        <select
                            id="create-service-pricing-mode"
                            v-model="createServiceForm.pricing_mode"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                            <option v-for="mode in pricingModes" :key="mode" :value="mode">
                                {{ pricingModeLabels[mode] || mode }}
                            </option>
                        </select>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="create-service-amount" class="font-label text-label-sm text-muted uppercase">
                            Nominal Acuan (Rp)
                        </label>
                        <input
                            id="create-service-amount"
                            v-model="createServiceForm.price_amount"
                            type="number"
                            min="0"
                            step="1000"
                            :disabled="!requiresPriceAmount(createServiceForm.pricing_mode)"
                            :placeholder="requiresPriceAmount(createServiceForm.pricing_mode) ? '2500000' : 'Tidak diperlukan'"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface tabular-nums focus:bg-surface focus:border-primary focus:outline-none disabled:opacity-60"
                        >
                        <span v-if="createServiceForm.errors.price_amount" class="font-body text-body-sm text-on-surface font-medium">
                            {{ createServiceForm.errors.price_amount }}
                        </span>
                    </div>

                    <div class="md:col-span-3 flex flex-col gap-1.5">
                        <label for="create-service-description" class="font-label text-label-sm text-muted uppercase">
                            Deskripsi Layanan
                        </label>
                        <textarea
                            id="create-service-description"
                            v-model="createServiceForm.description"
                            rows="2"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        />
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <span class="font-label text-label-sm text-muted uppercase">Audiens Target</span>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="audience in audienceOptions"
                            :key="audience"
                            type="button"
                            class="px-2.5 py-1 rounded-xs font-label text-label-sm"
                            :class="
                                createServiceForm.target_audiences.includes(audience)
                                    ? 'bg-surface-inverse text-on-surface-inverse'
                                    : 'border border-border bg-surface text-muted'
                            "
                            @click="toggleCreateAudience(audience)"
                        >
                            {{ audience }}
                        </button>
                    </div>
                </div>

                <div class="flex flex-col gap-2 pt-2 border-t border-border">
                    <label class="inline-flex items-center gap-2 font-label text-label-md text-on-surface">
                        <input
                            v-model="createServiceForm.show_drive_link_field"
                            type="checkbox"
                            class="rounded-xs border-outline text-primary focus:ring-primary"
                        >
                        <span>Tampilkan kolom tautan Google Drive materi klien</span>
                    </label>
                    <label class="inline-flex items-center gap-2 font-label text-label-md text-on-surface">
                        <input
                            v-model="createServiceForm.is_active"
                            type="checkbox"
                            class="rounded-xs border-outline text-primary focus:ring-primary"
                        >
                        <span>Aktifkan langsung di katalog publik</span>
                    </label>
                    <label class="inline-flex items-center gap-2 font-label text-label-md text-on-surface">
                        <input
                            v-model="createServiceForm.is_featured"
                            type="checkbox"
                            class="rounded-xs border-outline text-primary focus:ring-primary"
                        >
                        <span>Tandai sebagai Layanan Unggulan di Beranda</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="px-4 py-2 border border-border bg-surface text-on-surface rounded-sm font-label text-label-md hover:bg-surface-container"
                        @click="showCreateModal = false"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="createServiceForm.processing || categories.length === 0"
                        class="px-4 py-2 bg-primary text-on-primary rounded-sm font-label text-label-md hover:bg-secondary disabled:opacity-60"
                    >
                        {{ createServiceForm.processing ? 'Menyimpan...' : 'Simpan Layanan Baru' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- MODAL KELOLA KATEGORI BISNIS -->
        <div
            v-if="showCategoryModal && canManageCategories"
            class="fixed inset-0 z-[60] bg-pure-black/60 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="category-modal-title"
            @click.self="closeCategoryModal"
        >
            <div class="w-full max-w-2xl bg-surface border border-deep-black rounded-sm flex flex-col max-h-[90vh] overflow-hidden">
                <div class="px-6 py-4 border-b border-border flex items-center justify-between gap-4">
                    <div>
                        <p class="font-mono text-label-sm text-muted uppercase tracking-wider">Master Kategori</p>
                        <h2 id="category-modal-title" class="font-headline text-headline-sm text-on-surface">
                            Kelola Kategori Bisnis
                        </h2>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup modal kategori"
                        class="p-1.5 text-muted hover:text-on-surface"
                        @click="closeCategoryModal"
                    >
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                    </button>
                </div>

                <div class="p-5 sm:p-6 overflow-y-auto flex flex-col gap-5">
                    <!-- Inline Feedback Inside Modal -->
                    <div
                        v-if="categoryFeedback"
                        class="border rounded-sm p-3 flex items-center justify-between gap-3"
                        :class="
                            categoryFeedback.type === 'error'
                                ? 'border-deep-black bg-surface-container'
                                : 'border-deep-black bg-surface'
                        "
                        role="status"
                    >
                        <span class="font-body text-body-sm text-on-surface">
                            {{ categoryFeedback.message }}
                        </span>
                        <span class="font-mono text-label-sm text-muted uppercase shrink-0">
                            {{ categoryFeedback.type === 'error' ? 'Gagal' : 'Status' }}
                        </span>
                    </div>

                    <!-- Form Tambah / Ubah Kategori -->
                    <form
                        v-if="editingCategory ? canUpdate : canCreate"
                        class="p-4 bg-surface-container border border-border rounded-sm flex flex-col gap-4"
                        @submit.prevent="submitCategory"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-label text-label-md text-on-surface">
                                {{ editingCategory ? `Ubah Kategori: ${editingCategory.name}` : 'Tambah Kategori Bisnis Baru' }}
                            </span>
                            <button
                                v-if="editingCategory"
                                type="button"
                                class="font-mono text-label-sm text-muted underline hover:text-on-surface"
                                @click="cancelEditCategory"
                            >
                                Batal Ubah
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="flex flex-col gap-1.5">
                                <label for="category-name" class="font-label text-label-sm text-on-surface uppercase">
                                    Nama Kategori
                                </label>
                                <input
                                    id="category-name"
                                    v-model="categoryForm.name"
                                    type="text"
                                    required
                                    maxlength="120"
                                    placeholder="Contoh: Desain Grafis"
                                    class="bg-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:border-primary focus:outline-none"
                                >
                                <span v-if="categoryForm.errors.name" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ categoryForm.errors.name }}
                                </span>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="category-description" class="font-label text-label-sm text-on-surface uppercase">
                                    Deskripsi Singkat (Opsional)
                                </label>
                                <input
                                    id="category-description"
                                    v-model="categoryForm.description"
                                    type="text"
                                    maxlength="500"
                                    placeholder="Cakupan layanan dalam kategori ini..."
                                    class="bg-surface border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:border-primary focus:outline-none"
                                >
                                <span v-if="categoryForm.errors.description" class="font-body text-body-sm text-on-surface font-medium">
                                    {{ categoryForm.errors.description }}
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                            <label for="category-is-active" class="inline-flex items-center gap-2 cursor-pointer">
                                <input
                                    id="category-is-active"
                                    v-model="categoryForm.is_active"
                                    type="checkbox"
                                    class="rounded-xs border-outline text-primary focus:ring-primary"
                                >
                                <span class="font-body text-body-sm text-on-surface">Aktifkan kategori pada katalog</span>
                            </label>

                            <button
                                type="submit"
                                :disabled="categoryForm.processing"
                                class="inline-flex items-center justify-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-md hover:bg-secondary disabled:opacity-50"
                            >
                                <span>
                                    {{
                                        categoryForm.processing
                                            ? 'Menyimpan...'
                                            : editingCategory
                                                ? 'Simpan Perubahan'
                                                : 'Simpan Kategori'
                                    }}
                                </span>
                            </button>
                        </div>
                    </form>

                    <div
                        v-else
                        class="p-3.5 bg-surface-container border border-dashed border-border rounded-sm font-body text-body-sm text-muted"
                    >
                        Pilih tombol <strong class="text-on-surface">Ubah</strong> pada daftar kategori di bawah untuk memperbarui data atau status kategori bisnis.
                    </div>

                    <!-- Daftar Kategori Terdaftar -->
                    <div class="flex flex-col gap-2">
                        <span class="font-mono text-label-sm text-muted uppercase tracking-wider">
                            Daftar Kategori Terdaftar ({{ categories.length }})
                        </span>

                        <div
                            v-if="categories.length === 0"
                            class="border border-dashed border-border bg-surface-container rounded-sm p-6 text-center flex flex-col gap-1"
                        >
                            <span class="font-title text-title-md text-on-surface">Belum ada kategori bisnis</span>
                            <p class="font-body text-body-sm text-muted">
                                Tambahkan kategori pertama melalui formulir di atas untuk mulai mengelompokkan layanan.
                            </p>
                        </div>

                        <div v-else class="border border-border rounded-sm divide-y divide-border">
                            <div
                                v-for="cat in categories"
                                :key="cat.id"
                                class="p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-surface"
                            >
                                <div class="min-w-0 flex flex-col gap-0.5">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-label text-label-md text-on-surface">{{ cat.name }}</span>
                                        <span class="px-1.5 py-0.5 bg-surface-container border border-border rounded-xs font-mono text-label-sm text-muted tabular-nums">
                                            {{ cat.services_count }} layanan
                                        </span>
                                        <span
                                            v-if="!cat.is_active"
                                            class="px-1.5 py-0.5 border border-border border-dashed bg-surface-container rounded-xs font-mono text-label-sm text-muted"
                                        >
                                            Nonaktif
                                        </span>
                                    </div>
                                    <p v-if="cat.description" class="font-body text-body-sm text-muted">
                                        {{ cat.description }}
                                    </p>
                                </div>

                                <div v-if="canUpdate" class="flex items-center gap-2 shrink-0">
                                    <button
                                        type="button"
                                        class="px-2.5 py-1 border border-border rounded-xs font-label text-label-sm text-on-surface hover:bg-surface-container"
                                        @click="startEditCategory(cat)"
                                    >
                                        Ubah
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="togglingCategoryId === cat.id"
                                        class="px-2.5 py-1 border border-border rounded-xs font-label text-label-sm text-on-surface hover:bg-surface-container disabled:opacity-50"
                                        @click="toggleCategoryActive(cat)"
                                    >
                                        {{
                                            togglingCategoryId === cat.id
                                                ? 'Memproses...'
                                                : cat.is_active
                                                    ? 'Nonaktifkan'
                                                    : 'Aktifkan'
                                        }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </component>
</template>