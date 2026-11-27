import { nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

/**
 * A browse list's sort, filters and how many rows are loaded, kept in the
 * URL, e.g. /careers?sort=pay&show=90. Going to a row and pressing Back,
 * refreshing, or opening a shared link all land on the same list, and
 * Inertia puts the scroll position back because the rows are there again.
 *
 * `defaults` maps each query key to its default; a value equal to its
 * default stays out of the URL. `valid` can veto a value read from the URL
 * (an old or hand-typed link) so it falls back to the default.
 *
 * The URL changes with a client-side replace: no request, no new history
 * entry for every "Load more".
 */
export function useListState(key, defaults, valid = {}) {
    const page = usePage();
    const params = new URL(page.url, 'http://local').searchParams;

    const state = reactive({});
    for (const [k, def] of Object.entries(defaults)) {
        const raw = params.get(k);
        let value = raw === null ? def : typeof def === 'number' ? Number.parseInt(raw, 10) : raw;
        if (typeof def === 'number' && !(value > 0)) value = def;
        if (valid[k] && !valid[k](value)) value = def;
        state[k] = value;
    }

    watch(
        () => ({ ...state }),
        (s) => {
            const q = new URLSearchParams();
            for (const [k, def] of Object.entries(defaults)) {
                if (s[k] !== def) q.set(k, String(s[k]));
            }
            const path = page.url.split('?')[0];
            const url = path + (q.size ? `?${q}` : '');
            if (url !== page.url) router.replace({ url, preserveScroll: true, preserveState: true });
            saveUrl(url);
        },
    );

    // the list's latest URL, for the detail pages' "All careers" link back to it
    const saveUrl = (url) => {
        try {
            sessionStorage.setItem(`list-url:${key}`, url);
        } catch {
            // storage blocked: the link goes to the plain list
        }
    };

    // The row the student opened last, highlighted for a moment on the way
    // back so they can see where they were. Back restores the scroll position
    // itself; the detail page's "All careers" link is a fresh visit that
    // starts at the top, so scroll that row into view when it's off screen.
    // Rows carry data-list-id. Session storage only; it's a convenience and
    // the page works without it.
    const storageKey = `list-last:${key}`;
    const lastOpened = ref(null);
    let timer = null;
    onMounted(() => {
        saveUrl(page.url);
        try {
            lastOpened.value = sessionStorage.getItem(storageKey);
            sessionStorage.removeItem(storageKey);
        } catch {
            lastOpened.value = null;
        }
        if (!lastOpened.value) return;
        timer = setTimeout(() => (lastOpened.value = null), 2500);
        // after Back, Inertia restores the scroll first; only step in if the row isn't visible
        nextTick(() =>
            requestAnimationFrame(() => {
                const el = document.querySelector(`[data-list-id="${CSS.escape(lastOpened.value ?? '')}"]`);
                const box = el?.getBoundingClientRect();
                if (box && (box.top < 0 || box.bottom > window.innerHeight)) el.scrollIntoView({ block: 'center' });
            }),
        );
    });
    onUnmounted(() => clearTimeout(timer));
    const remember = (id) => {
        try {
            sessionStorage.setItem(storageKey, id);
        } catch {
            // private mode or blocked storage: no highlight, nothing else changes
        }
    };

    return { state, lastOpened, remember };
}

/**
 * Where a detail page's "All careers" / "All degrees" link should go: the
 * list as the student left it (its URL, sort, filters and rows), or the
 * plain list when they didn't come from it. A row they open again is marked
 * so the list highlights it on the way back.
 */
export function listReturn(key, fallback, id) {
    let url = fallback;
    try {
        url = sessionStorage.getItem(`list-url:${key}`) || fallback;
    } catch {
        // storage blocked: the plain list
    }
    const mark = () => {
        try {
            sessionStorage.setItem(`list-last:${key}`, id);
        } catch {
            // no highlight
        }
    };
    return { url, mark };
}

