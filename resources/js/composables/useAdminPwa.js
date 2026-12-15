import { onMounted, onUnmounted, ref } from 'vue';

export function useAdminPwa() {
    const canInstall = ref(false);
    const isInstalled = ref(false);
    const deferredPrompt = ref(null);

    const detectStandaloneMode = () => {
        if (typeof window === 'undefined') {
            return false;
        }

        return (
            window.matchMedia('(display-mode: standalone)').matches ||
            window.navigator.standalone === true
        );
    };

    const handleBeforeInstallPrompt = (event) => {
        event.preventDefault();
        deferredPrompt.value = event;
        canInstall.value = true;
    };

    const handleAppInstalled = () => {
        deferredPrompt.value = null;
        canInstall.value = false;
        isInstalled.value = true;
    };

    const promptInstall = async () => {
        if (!deferredPrompt.value) {
            return false;
        }

        deferredPrompt.value.prompt();
        const choiceResult = await deferredPrompt.value.userChoice;
        deferredPrompt.value = null;
        canInstall.value = false;

        if (choiceResult && choiceResult.outcome === 'accepted') {
            isInstalled.value = true;
            return true;
        }

        return false;
    };

    const clearAdminPwaCache = async () => {
        if (typeof window === 'undefined') {
            return;
        }

        if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
            navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_ADMIN_CACHE' });
        }

        if ('caches' in window) {
            const keys = await window.caches.keys();
            await Promise.all(
                keys
                    .filter((key) => key.startsWith('raffaw-admin-'))
                    .map((key) => window.caches.delete(key))
            );
        }
    };

    onMounted(() => {
        if (typeof window === 'undefined') {
            return;
        }

        isInstalled.value = detectStandaloneMode();

        window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
        window.addEventListener('appinstalled', handleAppInstalled);

        if ('serviceWorker' in navigator && window.location.pathname.startsWith('/admin')) {
            navigator.serviceWorker
                .register('/admin-sw.js', { scope: '/admin' })
                .catch(() => {
                    // Tetap berjalan normal secara online jika browser membatasi SW (mis. mode privat)
                });
        }
    });

    onUnmounted(() => {
        if (typeof window === 'undefined') {
            return;
        }

        window.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
        window.removeEventListener('appinstalled', handleAppInstalled);
    });

    return {
        canInstall,
        isInstalled,
        promptInstall,
        clearAdminPwaCache,
    };
}