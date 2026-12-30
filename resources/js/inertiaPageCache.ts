import type { Page } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';

type CachedPage = {
    page: Page;
    scrollY: number;
};

type SharedPageProps = {
    auth?: {
        user?: {
            id?: string | number | null;
        } | null;
    };
    weddingHasMultipleMembers?: unknown;
};

const pageCache = new Map<string, CachedPage>();
const maxCachedPages = 12;
let cacheOwnerKey: string | null = null;
let cacheDisabled = false;

function sharedProps(page: Page): SharedPageProps {
    return page.props as SharedPageProps;
}

function ownerKey(page: Page): string {
    const id = sharedProps(page).auth?.user?.id;
    return id === null || id === undefined ? 'guest' : String(id);
}

function isMultiMemberWedding(page: Page): boolean {
    return sharedProps(page).weddingHasMultipleMembers === true;
}

function syncCacheScope(page: Page): void {
    const nextOwnerKey = ownerKey(page);

    if (cacheOwnerKey !== null && cacheOwnerKey !== nextOwnerKey) {
        pageCache.clear();
    }

    cacheOwnerKey = nextOwnerKey;
    cacheDisabled = isMultiMemberWedding(page);

    if (cacheDisabled) {
        pageCache.clear();
    }
}

export function clearInertiaPageCache(): void {
    pageCache.clear();
}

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
    syncCacheScope(page);

    if (cacheDisabled || !isPlannerPage(page)) {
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
        syncCacheScope(activePage);
        if (event.detail.type !== 'history') {
            cachePage(activePage, window.scrollY);
        }
    });

    router.on('clientVisit', (event) => {
        activePage = event.detail.page;
        syncCacheScope(activePage);
    });

    router.on('success', (event) => {
        activePage = event.detail.page;
        cachePage(activePage, window.scrollY);
    });

    router.on('before', (event) => {
        const { visit } = event.detail;
        syncCacheScope(activePage);

        if (visit.method !== 'get') {
            pageCache.clear();
            return;
        }

        if (cacheDisabled) {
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
