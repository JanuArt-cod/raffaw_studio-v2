<script setup>
import { computed, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const showPassword = ref(false);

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
    <main class="h-full overflow-y-auto flex flex-col justify-between px-5 py-8 bg-surface-container text-on-surface">
        <!-- Top Brand Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 bg-primary text-on-primary flex items-center justify-center font-display text-title-md">
                    R
                </div>
                <div class="flex flex-col">
                    <span class="font-display text-label-md tracking-wider text-on-surface uppercase">
                        RAFFAW STUDIO
                    </span>
                    <span class="font-mono text-label-sm text-muted">
                        Admin Mobile (PWA)
                    </span>
                </div>
            </div>

            <Link
                href="/"
                class="px-2.5 py-1 border border-outline bg-surface rounded-xs font-mono text-label-sm text-on-surface hover:bg-surface-container transition-colors duration-state-change"
            >
                Situs Publik
            </Link>
        </div>

        <!-- Centered Login Card -->
        <section class="bg-surface border border-border rounded-sm p-6 flex flex-col gap-6 my-auto">
            <div class="flex flex-col gap-1.5">
                <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                    Akses Staf &amp; Owner
                </span>
                <h1 class="font-headline text-headline-lg-mobile text-on-surface text-balance">
                    Masuk ke Workspace Operasional
                </h1>
                <p class="font-body text-body-sm text-secondary text-pretty">
                    Kelola permintaan klien, progres pesanan, dan pencatatan pembayaran langsung dari ponsel Anda.
                </p>
            </div>

            <div
                v-if="flashError || flashStatus"
                class="border border-deep-black bg-surface-container rounded-sm p-3 font-body text-body-sm text-on-surface"
                role="alert"
            >
                {{ flashError || flashStatus }}
            </div>

            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <div class="flex flex-col gap-1.5">
                    <label for="pwa-email" class="font-label text-label-sm text-on-surface uppercase">
                        Email Kerja
                    </label>
                    <div class="relative">
                        <span
                            class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                            aria-hidden="true"
                        >
                            mail
                        </span>
                        <input
                            id="pwa-email"
                            v-model="form.email"
                            type="email"
                            required
                            autocomplete="email"
                            placeholder="nama@raffawstudio.id"
                            class="w-full bg-surface-container border border-border rounded-sm pl-10 pr-3 py-2.5 font-body text-body-md text-on-surface placeholder:text-outline-variant focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                        >
                    </div>
                    <p v-if="form.errors.email" class="font-body text-body-sm text-on-surface font-medium">
                        {{ form.errors.email }}
                    </p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center justify-between">
                        <label for="pwa-password" class="font-label text-label-sm text-on-surface uppercase">
                            Kata Sandi
                        </label>
                        <span class="font-label text-label-sm text-muted">
                            Reset via Owner
                        </span>
                    </div>
                    <div class="relative">
                        <span
                            class="material-symbols-outlined text-[18px] text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                            aria-hidden="true"
                        >
                            lock
                        </span>
                        <input
                            id="pwa-password"
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            class="w-full bg-surface-container border border-border rounded-sm pl-10 pr-10 py-2.5 font-body text-body-md text-on-surface placeholder:text-outline-variant focus:bg-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                        >
                        <button
                            type="button"
                            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-muted hover:text-on-surface"
                            @click="showPassword = !showPassword"
                        >
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">
                                {{ showPassword ? 'visibility_off' : 'visibility' }}
                            </span>
                        </button>
                    </div>
                    <p v-if="form.errors.password" class="font-body text-body-sm text-on-surface font-medium">
                        {{ form.errors.password }}
                    </p>
                </div>

                <label class="flex items-center gap-2.5 cursor-pointer">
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
                    class="w-full mt-2 bg-primary text-on-primary rounded-sm py-3 px-4 font-label text-label-lg flex items-center justify-center gap-2 hover:bg-secondary disabled:opacity-60 transition-colors duration-state-change"
                >
                    <span>{{ form.processing ? 'Memproses...' : 'Masuk ke Workspace' }}</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </button>
            </form>
        </section>

        <!-- Bottom Security Note -->
        <div class="text-center flex flex-col gap-1">
            <p class="font-mono text-mono-sm text-muted">
                Koneksi Terenkripsi • Khusus Tim Internal
            </p>
            <p class="font-body text-body-sm text-muted">
                Raffaw Studio — One Stop Creative &amp; Digital Solutions
            </p>
        </div>
    </main>
</template>