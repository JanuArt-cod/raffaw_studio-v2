<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import AdminDesktopLayout from '../../layouts/admin/AdminDesktopLayout.vue';
import AdminMobileLayout from '../../layouts/admin/AdminMobileLayout.vue';

const props = defineProps({
    users: {
        type: Array,
        required: true,
    },
    roles: {
        type: Array,
        required: true,
    },
    permissionGroups: {
        type: Array,
        required: true,
    },
});

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();

const authUser = computed(() => page.props.auth?.user ?? null);
const permissions = computed(() => page.props.auth?.permissions ?? []);

const can = (permissionKey) => {
    if (authUser.value?.is_super_admin || permissions.value.includes('*')) {
        return true;
    }

    return permissions.value.includes(permissionKey);
};

const flashStatus = computed(() => page.props.flash?.status ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);

// Filter daftar pengguna
const userSearch = ref('');
const filteredUsers = computed(() => {
    const keyword = userSearch.value.trim().toLowerCase();
    if (!keyword) {
        return props.users;
    }

    return props.users.filter((user) => {
        const roleName = user.roles?.[0]?.name?.toLowerCase() ?? '';
        return (
            user.name.toLowerCase().includes(keyword) ||
            user.email.toLowerCase().includes(keyword) ||
            roleName.includes(keyword)
        );
    });
});

const activeUsersCount = computed(
    () => props.users.filter((user) => user.status === 'active').length
);

const getInitials = (name) => {
    const parts = String(name || '')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    if (parts.length === 0) {
        return 'US';
    }

    return parts
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() || '')
        .join('');
};

// Panel Tambah / Edit Pengguna
const showUserDrawer = ref(false);
const editingUser = ref(null);

const defaultEditableRoleId = computed(() => {
    const nonSystem = props.roles.find((role) => !role.is_system_role);
    return nonSystem ? nonSystem.id : (props.roles[0]?.id ?? '');
});

const userForm = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role_id: '',
    status: 'active',
});

const openCreateUser = () => {
    editingUser.value = null;
    userForm.clearErrors();
    userForm.name = '';
    userForm.email = '';
    userForm.password = '';
    userForm.password_confirmation = '';
    userForm.role_id = defaultEditableRoleId.value;
    userForm.status = 'active';
    showUserDrawer.value = true;
};

const openEditUser = (user) => {
    editingUser.value = user;
    userForm.clearErrors();
    userForm.name = user.name;
    userForm.email = user.email;
    userForm.password = '';
    userForm.password_confirmation = '';
    userForm.role_id = user.role_id ?? defaultEditableRoleId.value;
    userForm.status = user.status;
    showUserDrawer.value = true;
};

const closeUserDrawer = () => {
    showUserDrawer.value = false;
    editingUser.value = null;
    userForm.clearErrors();
};

const submitUser = () => {
    if (editingUser.value) {
        userForm.put(`/admin/users/${editingUser.value.id}`, {
            preserveScroll: true,
            onSuccess: () => closeUserDrawer(),
        });
        return;
    }

    userForm.post('/admin/users', {
        preserveScroll: true,
        onSuccess: () => closeUserDrawer(),
    });
};

// Panel Tambah Peran Baru
const showCreateRoleDrawer = ref(false);
const newRoleForm = useForm({
    name: '',
    description: '',
    permission_ids: [],
});

const openCreateRole = () => {
    newRoleForm.clearErrors();
    newRoleForm.reset();
    showCreateRoleDrawer.value = true;
};

const closeCreateRole = () => {
    showCreateRoleDrawer.value = false;
    newRoleForm.clearErrors();
};

const submitCreateRole = () => {
    newRoleForm.post('/admin/roles', {
        preserveScroll: true,
        onSuccess: () => {
            closeCreateRole();
            const latestRole = props.roles[props.roles.length - 1];
            if (latestRole) {
                selectedRoleId.value = latestRole.id;
            }
        },
    });
};

// Matriks Izin Peran Dinamis
const initialRoleId = computed(() => {
    const customRole = props.roles.find((role) => !role.is_system_role);
    return customRole ? customRole.id : (props.roles[0]?.id ?? null);
});

const selectedRoleId = ref(initialRoleId.value);

const selectedRole = computed(
    () => props.roles.find((role) => role.id === selectedRoleId.value) ?? props.roles[0] ?? null
);

const roleMatrixForm = useForm({
    name: '',
    description: '',
    permission_ids: [],
});

watch(
    selectedRole,
    (role) => {
        if (!role) {
            return;
        }
        roleMatrixForm.clearErrors();
        roleMatrixForm.name = role.name;
        roleMatrixForm.description = role.description ?? '';
        roleMatrixForm.permission_ids = [...(role.permission_ids ?? [])];
    },
    { immediate: true }
);

const actionLabelMap = {
    view: 'Lihat',
    create: 'Tambah',
    update: 'Ubah',
    delete: 'Hapus',
    export: 'Unduh PDF',
    convert: 'Konversi',
    reopen: 'Buka Kembali',
};

const formatActionLabel = (action) => actionLabelMap[action] ?? action;

const isGroupFullySelected = (group) => {
    const ids = group.permissions.map((permission) => permission.id);
    return ids.length > 0 && ids.every((id) => roleMatrixForm.permission_ids.includes(id));
};

const togglePermissionGroup = (group) => {
    if (!selectedRole.value || selectedRole.value.is_system_role) {
        return;
    }

    const ids = group.permissions.map((permission) => permission.id);
    if (isGroupFullySelected(group)) {
        roleMatrixForm.permission_ids = roleMatrixForm.permission_ids.filter((id) => !ids.includes(id));
    } else {
        const merged = new Set([...roleMatrixForm.permission_ids, ...ids]);
        roleMatrixForm.permission_ids = Array.from(merged);
    }
};

const saveRolePermissions = () => {
    if (!selectedRole.value || selectedRole.value.is_system_role) {
        return;
    }

    roleMatrixForm.put(`/admin/roles/${selectedRole.value.id}`, {
        preserveScroll: true,
    });
};

const deleteSelectedRole = () => {
    if (!selectedRole.value || selectedRole.value.is_system_role || selectedRole.value.users_count > 0) {
        return;
    }

    router.delete(`/admin/roles/${selectedRole.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            selectedRoleId.value = initialRoleId.value;
        },
    });
};
</script>

<template>
    <Head title="Pengguna & Peran Dinamis" />

    <component :is="isMobileLayout ? AdminMobileLayout : AdminDesktopLayout">
        <div class="flex flex-col gap-6 lg:gap-8">
            <!-- Module Header -->
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Administrasi Sistem &amp; Akses
                    </span>
                    <h1 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-on-surface text-balance">
                        Pengguna &amp; Peran Dinamis
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <button
                        v-if="can('roles.create')"
                        type="button"
                        class="inline-flex items-center gap-1.5 border border-deep-black bg-surface text-on-surface rounded-sm px-gutter-md py-2 font-label text-label-md hover:bg-surface-container transition-colors duration-state-change"
                        @click="openCreateRole"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add_moderator</span>
                        <span>Tambah Peran</span>
                    </button>

                    <button
                        v-if="can('users.create')"
                        type="button"
                        class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-gutter-md py-2 font-label text-label-md hover:bg-secondary transition-colors duration-state-change"
                        @click="openCreateUser"
                    >
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">person_add</span>
                        <span>Tambah Pengguna</span>
                    </button>
                </div>
            </div>

            <!-- Flash & Validation Feedback -->
            <div
                v-if="flashStatus || flashError || roleMatrixForm.errors.role"
                class="border border-deep-black bg-surface rounded-sm p-3.5 flex items-center justify-between gap-3"
                role="status"
            >
                <span class="font-body text-body-sm text-on-surface">
                    {{ flashStatus || flashError || roleMatrixForm.errors.role }}
                </span>
                <span class="font-mono text-label-sm text-muted uppercase">Sistem</span>
            </div>

            <!-- Drawer: Tambah / Kelola Pengguna Internal -->
            <section
                v-if="showUserDrawer"
                class="bg-surface border border-deep-black rounded-sm p-5 lg:p-6 flex flex-col gap-5"
            >
                <div class="flex items-center justify-between gap-4 pb-3 border-b border-border">
                    <div class="flex flex-col gap-0.5">
                        <span class="font-mono text-label-sm text-muted uppercase">
                            {{ editingUser ? 'Pembaruan Akun Internal' : 'Registrasi Akun Internal' }}
                        </span>
                        <h2 class="font-title text-title-lg text-on-surface">
                            {{ editingUser ? `Kelola Pengguna: ${editingUser.name}` : 'Tambah Pengguna Admin Baru' }}
                        </h2>
                        <p v-if="editingUser?.is_super_admin" class="font-body text-body-sm text-muted">
                            Peran Super Admin Utama dan status aktif terkunci untuk mencegah lockout. Anda dapat memperbarui nama, email login, dan kata sandi.
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup formulir pengguna"
                        class="w-8 h-8 inline-flex items-center justify-center border border-border rounded-xs text-muted hover:text-on-surface"
                        @click="closeUserDrawer"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
                    </button>
                </div>

                <form class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" @submit.prevent="submitUser">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label text-label-sm text-on-surface uppercase">Nama Lengkap</span>
                        <input
                            v-model="userForm.name"
                            type="text"
                            required
                            placeholder="Nama staf atau koordinator"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="userForm.errors.name" class="font-body text-body-sm text-on-surface font-medium">
                            {{ userForm.errors.name }}
                        </span>
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-label text-label-sm text-on-surface uppercase">Email Kerja</span>
                        <input
                            v-model="userForm.email"
                            type="email"
                            required
                            placeholder="staf@raffawstudio.id"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-mono text-mono-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="userForm.errors.email" class="font-body text-body-sm text-on-surface font-medium">
                            {{ userForm.errors.email }}
                        </span>
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-label text-label-sm text-on-surface uppercase">Peran Akses</span>
                        <select
                            v-model="userForm.role_id"
                            required
                            :disabled="Boolean(editingUser?.is_super_admin)"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none disabled:opacity-60"
                        >
                            <option
                                v-for="role in roles"
                                :key="role.id"
                                :value="role.id"
                                :disabled="role.is_system_role && !authUser?.is_super_admin"
                            >
                                {{ role.name }}
                            </option>
                        </select>
                        <span v-if="userForm.errors.role_id" class="font-body text-body-sm text-on-surface font-medium">
                            {{ userForm.errors.role_id }}
                        </span>
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-label text-label-sm text-on-surface uppercase">
                            {{ editingUser ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi Awal' }}
                        </span>
                        <input
                            v-model="userForm.password"
                            type="password"
                            :required="!editingUser"
                            placeholder="Minimal 8 karakter"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="userForm.errors.password" class="font-body text-body-sm text-on-surface font-medium">
                            {{ userForm.errors.password }}
                        </span>
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-label text-label-sm text-on-surface uppercase">Konfirmasi Kata Sandi</span>
                        <input
                            v-model="userForm.password_confirmation"
                            type="password"
                            :required="!editingUser || Boolean(userForm.password)"
                            placeholder="Ulangi kata sandi"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-label text-label-sm text-on-surface uppercase">Status Akun</span>
                        <select
                            v-model="userForm.status"
                            :disabled="Boolean(editingUser?.is_super_admin)"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none disabled:opacity-60"
                        >
                            <option value="active">Aktif (Dapat Masuk)</option>
                            <option value="inactive">Nonaktif (Akses Diblokir)</option>
                        </select>
                        <span v-if="userForm.errors.status" class="font-body text-body-sm text-on-surface font-medium">
                            {{ userForm.errors.status }}
                        </span>
                    </label>

                    <div class="md:col-span-2 lg:col-span-3 pt-2 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            class="px-4 py-2 border border-border rounded-sm font-label text-label-md text-secondary hover:text-on-surface"
                            @click="closeUserDrawer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="userForm.processing"
                            class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-md hover:bg-secondary disabled:opacity-60"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">save</span>
                            <span>{{ userForm.processing ? 'Menyimpan...' : 'Simpan Akun Pengguna' }}</span>
                        </button>
                    </div>
                </form>
            </section>

            <!-- Drawer: Tambah Peran Baru -->
            <section
                v-if="showCreateRoleDrawer"
                class="bg-surface border border-deep-black rounded-sm p-5 lg:p-6 flex flex-col gap-4"
            >
                <div class="flex items-center justify-between gap-4 pb-3 border-b border-border">
                    <div class="flex flex-col gap-0.5">
                        <span class="font-mono text-label-sm text-muted uppercase">RBAC Dinamis</span>
                        <h2 class="font-title text-title-lg text-on-surface">Buat Peran Baru</h2>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup formulir peran"
                        class="w-8 h-8 inline-flex items-center justify-center border border-border rounded-xs text-muted hover:text-on-surface"
                        @click="closeCreateRole"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
                    </button>
                </div>

                <form class="grid grid-cols-1 md:grid-cols-2 gap-4" @submit.prevent="submitCreateRole">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label text-label-sm text-on-surface uppercase">Nama Peran</span>
                        <input
                            v-model="newRoleForm.name"
                            type="text"
                            required
                            placeholder="Contoh: Koordinator Produksi"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                        <span v-if="newRoleForm.errors.name" class="font-body text-body-sm text-on-surface font-medium">
                            {{ newRoleForm.errors.name }}
                        </span>
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-label text-label-sm text-on-surface uppercase">Deskripsi Singkat</span>
                        <input
                            v-model="newRoleForm.description"
                            type="text"
                            placeholder="Ringkasan tanggung jawab peran"
                            class="bg-surface-container border border-border rounded-sm px-3 py-2 font-body text-body-sm text-on-surface focus:bg-surface focus:border-primary focus:outline-none"
                        >
                    </label>

                    <div class="md:col-span-2 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            class="px-4 py-2 border border-border rounded-sm font-label text-label-md text-secondary hover:text-on-surface"
                            @click="closeCreateRole"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="newRoleForm.processing"
                            class="inline-flex items-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2 font-label text-label-md hover:bg-secondary disabled:opacity-60"
                        >
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
                            <span>{{ newRoleForm.processing ? 'Membuat...' : 'Buat Peran' }}</span>
                        </button>
                    </div>
                </form>
            </section>

            <!-- SECTION 1: USER & ROLE MANAGEMENT -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left: Staff & Owner Accounts (6 cols) -->
                <section class="lg:col-span-6 bg-surface border border-border rounded-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-border bg-surface-container flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px] text-on-surface" aria-hidden="true">badge</span>
                            <h2 class="font-title text-title-md text-on-surface">Daftar Pengguna Admin</h2>
                        </div>
                        <span class="font-mono text-mono-sm text-muted tabular-nums">
                            {{ activeUsersCount }} Akun Aktif
                        </span>
                    </div>

                    <div class="p-3 border-b border-border bg-surface">
                        <input
                            v-model="userSearch"
                            type="search"
                            placeholder="Saring nama, email, atau peran..."
                            aria-label="Saring daftar pengguna"
                            class="w-full bg-surface-container border border-border rounded-sm px-3 py-1.5 font-body text-body-sm text-on-surface placeholder:text-outline-variant focus:bg-surface focus:border-primary focus:outline-none"
                        >
                    </div>

                    <div class="divide-y divide-border">
                        <div
                            v-for="user in filteredUsers"
                            :key="user.id"
                            :class="[
                                'p-4 flex items-center justify-between gap-3',
                                user.is_super_admin ? 'bg-surface-container' : 'bg-surface',
                            ]"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div
                                    :class="[
                                        'w-9 h-9 rounded-full flex items-center justify-center font-label text-label-sm shrink-0',
                                        user.is_super_admin
                                            ? 'bg-surface-inverse text-on-surface-inverse'
                                            : 'border border-outline bg-surface-container text-on-surface',
                                    ]"
                                >
                                    {{ getInitials(user.name) }}
                                </div>

                                <div class="flex flex-col min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-title text-title-md text-on-surface truncate">
                                            {{ user.name }}
                                        </span>
                                        <span
                                            :class="[
                                                'px-2 py-0.5 rounded-xs font-label text-label-sm',
                                                user.is_super_admin
                                                    ? 'bg-surface-inverse text-on-surface-inverse'
                                                    : 'border border-outline bg-surface text-on-surface',
                                            ]"
                                        >
                                            {{ user.is_super_admin ? 'Super Admin' : (user.roles?.[0]?.name || 'Tanpa Peran') }}
                                        </span>
                                        <span
                                            v-if="user.status !== 'active'"
                                            class="px-2 py-0.5 border border-dashed border-outline bg-surface-container rounded-xs font-mono text-label-sm text-muted"
                                        >
                                            Nonaktif
                                        </span>
                                    </div>
                                    <span class="font-mono text-mono-sm text-muted truncate">
                                        {{ user.email }}
                                    </span>
                                </div>
                            </div>

                            <button
                                v-if="user.is_super_admin ? Boolean(authUser?.is_super_admin) : can('users.update')"
                                type="button"
                                class="px-2.5 py-1 border border-border rounded-xs font-label text-label-sm text-on-surface hover:bg-surface-container shrink-0"
                                @click="openEditUser(user)"
                            >
                                Kelola
                            </button>

                            <span
                                v-else-if="user.is_super_admin"
                                class="font-mono text-label-sm text-muted shrink-0"
                            >
                                Akses Penuh Terkunci
                            </span>
                        </div>

                        <div v-if="filteredUsers.length === 0" class="p-6 text-center font-body text-body-sm text-muted">
                            Tidak ada pengguna yang sesuai dengan kata kunci pencarian.
                        </div>
                    </div>
                </section>

                <!-- Right: Dynamic Role Permissions Matrix (6 cols) -->
                <section
                    v-if="selectedRole"
                    class="lg:col-span-6 bg-surface border border-border rounded-sm p-5 lg:p-6 flex flex-col gap-5"
                >
                    <!-- Role Switcher Tabs -->
                    <div class="flex flex-wrap items-center gap-2 pb-3 border-b border-border">
                        <button
                            v-for="role in roles"
                            :key="role.id"
                            type="button"
                            :class="[
                                'px-3 py-1.5 rounded-xs font-label text-label-sm transition-colors duration-state-change',
                                selectedRole.id === role.id
                                    ? 'bg-primary text-on-primary'
                                    : 'border border-border bg-surface-container text-secondary hover:text-on-surface',
                            ]"
                            @click="selectedRoleId = role.id"
                        >
                            {{ role.name }}
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-border">
                        <div class="flex flex-col gap-0.5">
                            <span class="font-mono text-label-sm text-muted uppercase">
                                Matriks Izin Peran Dinamis
                            </span>
                            <h2 class="font-title text-title-lg text-on-surface">
                                Peran: {{ selectedRole.name }}
                            </h2>
                            <p v-if="selectedRole.description" class="font-body text-body-sm text-muted">
                                {{ selectedRole.description }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                v-if="!selectedRole.is_system_role && selectedRole.users_count === 0 && can('roles.delete')"
                                type="button"
                                class="px-3 py-1.5 border border-outline bg-surface text-on-surface rounded-sm font-label text-label-sm hover:bg-surface-container"
                                @click="deleteSelectedRole"
                            >
                                Hapus Peran
                            </button>

                            <button
                                v-if="!selectedRole.is_system_role && can('roles.update')"
                                type="button"
                                :disabled="roleMatrixForm.processing"
                                class="px-3 py-1.5 bg-primary text-on-primary rounded-sm font-label text-label-sm hover:bg-secondary disabled:opacity-60"
                                @click="saveRolePermissions"
                            >
                                {{ roleMatrixForm.processing ? 'Menyimpan...' : 'Simpan Izin' }}
                            </button>
                        </div>
                    </div>

                    <!-- System Role Locked State -->
                    <div
                        v-if="selectedRole.is_system_role"
                        class="p-4 bg-surface-container border border-dashed border-outline rounded-sm flex flex-col gap-1.5"
                    >
                        <span class="font-label text-label-md text-on-surface">
                            Peran Sistem Terkunci Penuh
                        </span>
                        <p class="font-body text-body-sm text-secondary">
                            Peran Super Admin dimiliki oleh Owner Studio dan secara otomatis memperoleh seluruh izin akses pada semua modul sistem.
                        </p>
                    </div>

                    <!-- Dynamic Module Permissions Checklist -->
                    <div v-else class="flex flex-col gap-3">
                        <div
                            v-for="group in permissionGroups"
                            :key="group.module"
                            class="p-3.5 bg-surface-container border border-border rounded-sm flex flex-col gap-2.5"
                        >
                            <div class="flex items-center justify-between gap-3">
                                <span class="font-label text-label-md text-on-surface">
                                    {{ group.label }}
                                </span>
                                <button
                                    type="button"
                                    class="font-mono text-label-sm text-muted hover:text-on-surface underline"
                                    @click="togglePermissionGroup(group)"
                                >
                                    {{ isGroupFullySelected(group) ? 'Kosongkan' : 'Pilih Semua' }}
                                </button>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 font-body text-body-sm">
                                <label
                                    v-for="permission in group.permissions"
                                    :key="permission.id"
                                    class="inline-flex items-center gap-1.5 cursor-pointer"
                                >
                                    <input
                                        v-model="roleMatrixForm.permission_ids"
                                        :value="permission.id"
                                        type="checkbox"
                                        class="rounded-xs border-outline text-primary focus:ring-primary"
                                    >
                                    <span>{{ formatActionLabel(permission.action) }}</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </component>
</template>