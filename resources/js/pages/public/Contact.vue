<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useViewportLayout } from '../../composables/useViewportLayout';
import PublicDesktopLayout from '../../layouts/public/PublicDesktopLayout.vue';
import PublicMobileLayout from '../../layouts/public/PublicMobileLayout.vue';

const { isMobileLayout } = useViewportLayout(1024);
const page = usePage();

const siteSettings = computed(() => page.props.siteSettings ?? {});
const copiedField = ref('');

const whatsappUrl = computed(() => {
    const digits = String(siteSettings.value.whatsapp || '').replace(/\D+/g, '');
    if (!digits) {
        return null;
    }

    const normalized = digits.startsWith('0') ? `62${digits.slice(1)}` : digits;
    const message = encodeURIComponent(
        'Halo Raffaw Studio, saya ingin berkonsultasi mengenai kebutuhan layanan.'
    );

    return `https://wa.me/${normalized}?text=${message}`;
});

const copyValue = async (label, value) => {
    if (!value || typeof navigator === 'undefined' || !navigator.clipboard) {
        return;
    }

    try {
        await navigator.clipboard.writeText(String(value));
        copiedField.value = label;
        window.setTimeout(() => {
            if (copiedField.value === label) {
                copiedField.value = '';
            }
        }, 2500);
    } catch {
        // Ignore clipboard denial on restricted contexts
    }
};
</script>

<template>
    <Head title="Kontak Resmi — Raffaw Studio" />

    <component :is="isMobileLayout ? PublicMobileLayout : PublicDesktopLayout">
        <div class="max-w-7xl mx-auto px-5 lg:px-8 py-8 lg:py-16 flex flex-col gap-8">
            <!-- Header -->
            <div class="border-b border-border pb-6 flex flex-col gap-2">
                <span class="font-mono text-mono-sm text-muted uppercase tracking-widest">
                    Hubungi Kami
                </span>
                <h1 class="font-display text-display-md-mobile lg:text-display-lg text-on-surface text-balance">
                    Kanal Komunikasi Resmi {{ siteSettings.studio_name || 'Raffaw Studio' }}.
                </h1>
                <p class="font-body text-body-md text-secondary max-w-2xl">
                    Untuk pengajuan proyek baru yang terstruktur beserta estimasi biaya resmi, gunakan formulir pengajuan layanan. Anda juga dapat menghubungi kami langsung melalui WhatsApp atau email resmi berikut.
                </p>
            </div>

            <!-- Contact Channels Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                <!-- WhatsApp Card -->
                <article class="lg:col-span-4 bg-surface border border-deep-black rounded-sm p-6 flex flex-col justify-between gap-5">
                    <div class="flex flex-col gap-2">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-mono-sm text-muted uppercase">01 • Respon Cepat</span>
                            <span class="material-symbols-outlined text-[20px] text-on-surface" aria-hidden="true">
                                chat
                            </span>
                        </div>
                        <h2 class="font-title text-title-lg text-on-surface">WhatsApp Studio</h2>
                        <p class="font-mono text-mono-sm text-on-surface font-semibold pt-1">
                            {{ siteSettings.whatsapp || 'Belum dikonfigurasi' }}
                        </p>
                        <p class="font-body text-body-sm text-secondary">
                            Konsultasi awal, konfirmasi nomor referensi pengajuan, serta diskusi teknis pekerjaan.
                        </p>
                    </div>

                    <div class="flex flex-col gap-2 pt-3 border-t border-border">
                        <a
                            v-if="whatsappUrl"
                            :href="whatsappUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="w-full min-h-[44px] inline-flex items-center justify-center gap-1.5 bg-primary text-on-primary rounded-sm px-4 py-2.5 font-label text-label-md hover:bg-secondary"
                        >
                            <span>Chat via WhatsApp</span>
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                        </a>
                        <button
                            v-if="siteSettings.whatsapp"
                            type="button"
                            class="w-full min-h-[40px] border border-border bg-surface text-on-surface rounded-sm px-3 py-2 font-label text-label-sm hover:bg-surface-container"
                            @click="copyValue('whatsapp', siteSettings.whatsapp)"
                        >
                            {{ copiedField === 'whatsapp' ? 'Nomor Tersalin' : 'Salin Nomor WhatsApp' }}
                        </button>
                    </div>
                </article>

                <!-- Email Card -->
                <article class="lg:col-span-4 bg-surface border border-border rounded-sm p-6 flex flex-col justify-between gap-5">
                    <div class="flex flex-col gap-2">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-mono-sm text-muted uppercase">02 • Dokumen &amp; Surat</span>
                            <span class="material-symbols-outlined text-[20px] text-on-surface" aria-hidden="true">
                                mail
                            </span>
                        </div>
                        <h2 class="font-title text-title-lg text-on-surface">Email Resmi</h2>
                        <p class="font-mono text-mono-sm text-on-surface font-semibold pt-1 break-all">
                            {{ siteSettings.email || 'Belum dikonfigurasi' }}
                        </p>
                        <p class="font-body text-body-sm text-secondary">
                            Pengiriman dokumen administrasi instansi, korespondensi penawaran resmi, dan lampiran arsip.
                        </p>
                    </div>

                    <div class="flex flex-col gap-2 pt-3 border-t border-border">
                        <a
                            v-if="siteSettings.email"
                            :href="`mailto:${siteSettings.email}`"
                            class="w-full min-h-[44px] inline-flex items-center justify-center gap-1.5 border border-primary bg-surface text-on-surface rounded-sm px-4 py-2.5 font-label text-label-md hover:bg-surface-inverse hover:text-on-surface-inverse"
                        >
                            <span>Kirim Email</span>
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_outward</span>
                        </a>
                        <button
                            v-if="siteSettings.email"
                            type="button"
                            class="w-full min-h-[40px] border border-border bg-surface text-on-surface rounded-sm px-3 py-2 font-label text-label-sm hover:bg-surface-container"
                            @click="copyValue('email', siteSettings.email)"
                        >
                            {{ copiedField === 'email' ? 'Email Tersalin' : 'Salin Alamat Email' }}
                        </button>
                    </div>
                </article>

                <!-- Studio Location & Hours Card -->
                <article class="lg:col-span-4 bg-surface-container border border-border rounded-sm p-6 flex flex-col justify-between gap-5">
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-mono-sm text-muted uppercase">03 • Operasional</span>
                            <span class="material-symbols-outlined text-[20px] text-on-surface" aria-hidden="true">
                                location_on
                            </span>
                        </div>
                        <h2 class="font-title text-title-lg text-on-surface">Alamat &amp; Jam Kerja</h2>

                        <div class="flex flex-col gap-1">
                            <span class="font-label text-label-sm text-muted uppercase">Alamat Studio</span>
                            <p class="font-body text-body-sm text-on-surface">
                                {{ siteSettings.address || 'Indonesia' }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-1">
                            <span class="font-label text-label-sm text-muted uppercase">Jam Operasional</span>
                            <p class="font-mono text-mono-sm text-secondary">
                                {{ siteSettings.operational_hours || 'Senin – Sabtu, 09.00 – 17.00 WIB' }}
                            </p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-border">
                        <a
                            v-if="siteSettings.digital_store_url"
                            :href="siteSettings.digital_store_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="w-full min-h-[44px] inline-flex items-center justify-center gap-1.5 border border-border bg-surface text-on-surface rounded-sm px-4 py-2.5 font-label text-label-md hover:bg-surface-container"
                        >
                            <span>Kunjungi Toko Digital Eksternal</span>
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
                        </a>
                    </div>
                </article>
            </div>

            <!-- Structured Inquiry Callout -->
            <section class="bg-surface-inverse text-on-surface-inverse rounded-sm p-6 lg:p-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="flex flex-col gap-2 max-w-2xl">
                    <span class="font-mono text-mono-sm text-light-gray uppercase tracking-widest">
                        Pengajuan Layanan Terstruktur
                    </span>
                    <h2 class="font-headline text-headline-lg-mobile lg:text-headline-lg text-pure-white">
                        Siap Mengajukan Permintaan Proyek?
                    </h2>
                    <p class="font-body text-body-sm lg:text-body-md text-light-gray">
                        Isi formulir pengajuan layanan untuk mendapatkan nomor referensi resmi dan ditindaklanjuti langsung oleh tim kami.
                    </p>
                </div>

                <Link
                    href="/ajukan"
                    class="min-h-[48px] inline-flex items-center justify-center gap-2 bg-pure-white text-pure-black rounded-sm px-6 py-3.5 font-label text-label-lg hover:bg-light-gray shrink-0"
                >
                    <span>Buka Form Ajukan Layanan</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </Link>
            </section>
        </div>
    </component>
</template>