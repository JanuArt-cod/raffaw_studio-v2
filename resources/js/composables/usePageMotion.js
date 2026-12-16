import { nextTick, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';

export function usePageMotion(containerRef) {
    let intersectionObserver = null;
    let mutationObserver = null;
    let removeFinishListener = null;
    let failsafeTimer = null;

    const prefersReducedMotion = () =>
        typeof window !== 'undefined' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const isInsideDialog = (el) => Boolean(el?.closest?.('[role="dialog"]'));

    const revealElement = (el) => {
        if (!el) {
            return;
        }
        el.classList.add('is-visible');
        if (intersectionObserver) {
            intersectionObserver.unobserve(el);
        }
    };

    const scanAndObserve = () => {
        const root = containerRef?.value;
        if (!root || typeof window === 'undefined') {
            return;
        }

        const reduced = prefersReducedMotion();
        const sections = Array.from(
            root.querySelectorAll('section, aside, [data-motion-section]')
        ).filter((el) => !isInsideDialog(el));

        const cards = Array.from(
            root.querySelectorAll('article, .raffaw-stagger-item, [data-motion-stagger]')
        ).filter((el) => !isInsideDialog(el));

        const targets = [...sections, ...cards];
        const viewportHeight = window.innerHeight || 800;

        sections.forEach((section, index) => {
            if (!section.dataset.motionBound) {
                section.dataset.motionBound = '1';
                section.classList.add('raffaw-reveal');
                const rect = section.getBoundingClientRect();

                if (reduced || index === 0 || rect.top < viewportHeight * 0.9) {
                    section.style.setProperty('--raffaw-delay', '0ms');
                    requestAnimationFrame(() => revealElement(section));
                } else {
                    section.style.setProperty('--raffaw-delay', '40ms');
                    intersectionObserver?.observe(section);
                }
            }
        });

        // Kelompokkan kartu berdasarkan parent grid agar stagger rapi per baris
        const parentGroups = new Map();
        cards.forEach((card) => {
            const parent = card.parentElement || root;
            if (!parentGroups.has(parent)) {
                parentGroups.set(parent, []);
            }
            parentGroups.get(parent).push(card);
        });

        parentGroups.forEach((groupCards) => {
            groupCards.forEach((card, idx) => {
                if (!card.dataset.motionBound) {
                    card.dataset.motionBound = '1';
                    card.classList.add('raffaw-reveal');
                    const staggerMs = Math.min(idx * 65, 390);
                    card.style.setProperty('--raffaw-delay', `${staggerMs}ms`);

                    const rect = card.getBoundingClientRect();
                    if (reduced || rect.top < viewportHeight * 0.92) {
                        requestAnimationFrame(() => revealElement(card));
                    } else {
                        intersectionObserver?.observe(card);
                    }
                }
            });
        });

        // Failsafe: pastikan semua elemen tampil penuh maksimal 1.4 detik setelah scan
        if (failsafeTimer) {
            clearTimeout(failsafeTimer);
        }
        failsafeTimer = setTimeout(() => {
            targets.forEach((el) => revealElement(el));
        }, 1400);
    };

    const refreshMotion = () => {
        nextTick(() => {
            requestAnimationFrame(() => {
                scanAndObserve();
            });
        });
    };

    onMounted(() => {
        if (typeof window === 'undefined') {
            return;
        }

        if ('IntersectionObserver' in window) {
            intersectionObserver = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            revealElement(entry.target);
                        }
                    });
                },
                {
                    threshold: 0.08,
                    rootMargin: '0px 0px -32px 0px',
                }
            );
        }

        refreshMotion();

        const root = containerRef?.value;
        if (root && 'MutationObserver' in window) {
            mutationObserver = new MutationObserver(() => {
                scanAndObserve();
            });
            mutationObserver.observe(root, {
                childList: true,
                subtree: true,
            });
        }

        removeFinishListener = router.on('finish', () => {
            refreshMotion();
        });
    });

    onUnmounted(() => {
        if (intersectionObserver) {
            intersectionObserver.disconnect();
        }
        if (mutationObserver) {
            mutationObserver.disconnect();
        }
        if (typeof removeFinishListener === 'function') {
            removeFinishListener();
        }
        if (failsafeTimer) {
            clearTimeout(failsafeTimer);
        }
    });

    return {
        refreshMotion,
    };
}