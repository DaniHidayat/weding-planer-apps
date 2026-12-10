export function createRevealObserver(): {
    observeAll: () => void;
    disconnect: () => void;
} {
    if (typeof window === 'undefined') {
        return { observeAll: () => undefined, disconnect: () => undefined };
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduceMotion || typeof IntersectionObserver === 'undefined') {
        return {
            observeAll: () => {
                document.querySelectorAll<HTMLElement>('.inv-reveal').forEach((element) => {
                    element.classList.add('is-visible');
                });
            },
            disconnect: () => undefined,
        };
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });

    return {
        observeAll: () => {
            document.querySelectorAll<HTMLElement>('.inv-reveal:not(.is-visible)').forEach((element) => {
                observer.observe(element);
            });
        },
        disconnect: () => observer.disconnect(),
    };
}
