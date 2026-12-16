<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import { useAdminPwa } from '../../composables/useAdminPwa';
import { usePageMotion } from '../../composables/usePageMotion';
import AdminMobileLogin from '../../components/admin/auth/AdminMobileLogin.vue';

const { isMobileLayout } = useViewportLayout(1024);
useAdminPwa();

const page = usePage();
const showPassword = ref(false);

const loginContainerRef = ref(null);
usePageMotion(loginContainerRef);

const flashError = computed(() => page.props.flash?.error ?? null);
const flashStatus = computed(() => page.props.flash?.status ?? null);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/admin/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Masuk Admin" />

    <!-- ADMIN MOBILE PWA LOGIN -->
    <AdminMobileLogin v-if="isMobileLayout" />

    <!-- ADMIN DESKTOP LOGIN -->
    <div v-else ref="loginContainerRef" class="h-full overflow-y-auto flex flex-col justify-between bg-surface-container text-on-surface p-8">
        <header class="max-w-7xl w-full mx-auto flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-primary text-on-primary flex items-center justify-center font-display text-title-md">
                    R
                </div>
                <div class="flex flex-col">
                    <span class="font-display text-label-lg tracking-wider text-on-surface uppercase">
                        RAFFAW STUDIO
                    </span>
                    <span class="font-mono text-mono-sm text-muted">
                        Portal Administrasi Internal
                    </span>
                </div>
            </div>

            <Link
                href="/"
                class="inline-flex items-center gap-1.5 font-label text-label-md text-secondary hover:text-on-surface transition-colors duration-state-change"
            >
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
                <span>Kembali ke Situs Publik</span>
            </Link>
        </header>

        <!-- Centered Login Card -->
        <main class="w-full max-w-md mx-auto my-12">
            <div class="bg-surface border border-deep-black rounded-sm p-10 flex flex-col gap-gutter-lg">
                <header class="flex flex-col gap-1.5 border-b border-border pb-gutter-lg">
                    <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                        Autentikasi
                    </span>
                    <h1 class="font-headline text-headline-md text-on-surface">
                        Masuk ke Sistem Admin
                    </h1>
                    <p class="font-body text-body-sm text-secondary">
                        Gunakan kredensial akun internal Anda untuk mengelola permintaan, pesanan, dan operasional studio.
                    </p>
                </header>

                <div
                    v-if="flashError || flashStatus"
                    class="border border-deep-black bg-surface-container rounded-sm p-3 font-body text-body-sm text-on-surface"
                    role="alert"
                >
                    {{ flashError || flashStatus }}
                </div>

                <form class="flex flex-col gap-gutter-md" @submit.prevent="submit">
                    <!-- Email Kerja -->
                    <label class="flex flex-col gap-gutter-xs">
                        <span class="font-label text-label-md text-on-surface">Email Kerja</span>
                        <div class="relative flex items-center">
                            <span
                                class="material-symbols-outlined text-[18px] text-muted absolute left-3 pointer-events-none"
                                aria-hidden="true"
                            >
                                mail
                            </span>
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                autocomplete="email"
                                placeholder="nama@raffawstudio.id"
                                class="w-full bg-surface text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-10 pr-gutter-md py-2.5 font-body text-body-md focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                            >
                        </div>
                        <span v-if="form.errors.email" class="font-body text-body-sm text-on-surface font-medium">
                            {{ form.errors.email }}
                        </span>
                    </label>

                    <!-- Password with Visibility Toggle -->
                    <label class="flex flex-col gap-gutter-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-label text-label-md text-on-surface">Kata Sandi</span>
                            <span class="font-label text-label-sm text-muted">
                                Reset sandi melalui Owner
                            </span>
                        </div>
                        <div class="relative flex items-center">
                            <span
                                class="material-symbols-outlined text-[18px] text-muted absolute left-3 pointer-events-none"
                                aria-hidden="true"
                            >
                                lock
                            </span>
                            <input
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="w-full bg-surface text-on-surface placeholder:text-outline-variant border border-border rounded-sm pl-10 pr-11 py-2.5 font-body text-body-md focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                            >
                            <button
                                type="button"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                class="absolute right-2.5 w-8 h-8 inline-flex items-center justify-center text-muted hover:text-on-surface rounded-xs"
                                @click="showPassword = !showPassword"
                            >
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">
                                    {{ showPassword ? 'visibility_off' : 'visibility' }}
                                </span>
                            </button>
                        </div>
                        <span v-if="form.errors.password" class="font-body text-body-sm text-on-surface font-medium">
                            {{ form.errors.password }}
                        </span>
                    </label>

                    <label class="flex items-center gap-2.5 pt-1 cursor-pointer">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="rounded-xs border-outline text-primary focus:ring-primary"
                        >
                        <span class="font-body text-body-sm text-secondary">
                            Ingat sesi pada perangkat ini
                        </span>
                    </label>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full mt-2 inline-flex items-center justify-center gap-2 bg-primary text-on-primary border border-primary rounded-sm px-gutter-lg py-3 font-label text-label-lg hover:bg-secondary disabled:opacity-60 transition-colors duration-state-change"
                    >
                        <span>{{ form.processing ? 'Memproses...' : 'Masuk ke Dasbor' }}</span>
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
                    </button>
                </form>

                <footer class="pt-gutter-md border-t border-border flex items-center justify-between font-mono text-mono-sm text-muted">
                    <span>Akses Terbatas Internal</span>
                    <span>Raffaw Admin</span>
                </footer>
            </div>
        </main>

        <!-- Minimal Footer -->
        <footer class="max-w-7xl w-full mx-auto flex items-center justify-between font-body text-body-sm text-muted">
            <span>© 2026 Raffaw Studio. Sistem Manajemen Operasional.</span>
            <span class="font-mono text-mono-sm">Monochrome Admin UI</span>
        </footer>
    </div>
</template>