import { onMounted, onUnmounted, ref } from 'vue';

export function useViewportLayout(breakpoint = 1024) {
    const query = `(max-width: ${breakpoint - 1}px)`;
    const isMobileLayout = ref(
        typeof window !== 'undefined' ? window.matchMedia(query).matches : false
    );

    let mediaQueryList = null;

    const handleChange = (event) => {
        isMobileLayout.value = event.matches;
    };

    onMounted(() => {
        mediaQueryList = window.matchMedia(query);
        isMobileLayout.value = mediaQueryList.matches;
        mediaQueryList.addEventListener('change', handleChange);
    });

    onUnmounted(() => {
        if (mediaQueryList) {
            mediaQueryList.removeEventListener('change', handleChange);
        }
    });

    return {
        isMobileLayout,
    };
}