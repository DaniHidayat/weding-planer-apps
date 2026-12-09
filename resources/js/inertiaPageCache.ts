import type { Page } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';

type CachedPage = {
    page: Page;
    scrollY: number;
};

const pageCache = new Map<string, CachedPage>();
const maxCachedPages = 12;

function isPlannerPage(page: Page): boolean {
    return page.component.startsWith('Planner/');
}

function cacheKey(value: string | URL): string {
    const url = new URL(value, window.location.origin);
    url.searchParams.delete('page');

    if (url.pathname === '/timeline') {
        if (url.searchParams.get('view') === 'list') {
            url.searchParams.delete('view');
        }

        if (url.searchParams.get('status') === 'all') {
            url.searchParams.delete('status');
        }
    }

    if (url.pathname === '/budget' && url.searchParams.get('event') === 'all') {
        url.searchParams.delete('event');
    }

    if (!url.searchParams.get('q')) {
        url.searchParams.delete('q');
    }

    url.searchParams.sort();

    return `${url.pathname}${url.search}`;
}

function clearFlashStatus(page: Page): Page {
    const flash = page.props.flash;

    if (typeof flash !== 'object' || flash === null || !('status' in flash)) {
        return page;
    }

    return {
        ...page,
        props: {
            ...page.props,
            flash: {
                ...flash,
                status: null,
            },
        },
    };
}

function cachePage(page: Page, scrollY: number): void {
    if (!isPlannerPage(page)) {
        return;
    }

    const key = cacheKey(page.url);
    pageCache.delete(key);
    pageCache.set(key, {
        page: clearFlashStatus(structuredClone(page)),
        scrollY,
    });

    while (pageCache.size > maxCachedPages) {
        const oldestKey = pageCache.keys().next().value;
        if (oldestKey === undefined) {
            break;
        }
        pageCache.delete(oldestKey);
    }
}

export function installInertiaPageCache(initialPage: Page): void {
    if (typeof window === 'undefined') {
        return;
    }

    let activePage = initialPage;
    cachePage(initialPage, window.scrollY);

    router.on('navigate', (event) => {
        activePage = event.detail.page;
        if (event.detail.type !== 'history') {
            cachePage(activePage, window.scrollY);
        }
    });

    router.on('clientVisit', (event) => {
        activePage = event.detail.page;
    });

    router.on('success', (event) => {
        activePage = event.detail.page;
        cachePage(activePage, window.scrollY);
    });

    router.on('before', (event) => {
        const { visit } = event.detail;

        if (visit.method !== 'get') {
            pageCache.clear();
            return;
        }

        if (visit.only.length > 0) {
            return;
        }

        const currentKey = cacheKey(activePage.url);
        cachePage(activePage, window.scrollY);

        const targetKey = cacheKey(visit.url);
        if (targetKey === currentKey) {
            return;
        }

        const cached = pageCache.get(targetKey);
        if (!cached) {
            return;
        }

        pageCache.delete(targetKey);
        pageCache.set(targetKey, cached);
        event.preventDefault();

        const targetUrl = `${visit.url.pathname}${visit.url.search}${visit.url.hash}`;

        router.push({
            ...cached.page,
            url: targetUrl,
            props: {
                ...cached.page.props,
                errors: {},
            },
            preserveScroll: true,
            onSuccess: () => {
                window.scrollTo({ top: cached.scrollY, left: 0 });
            },
        });
    });
}
