import { onMounted, onUnmounted, reactive, ref, watch } from 'vue';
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
        },
    );

    // The row the student opened last, highlighted for a moment on the way
    // back so they can see where they were. Session storage only; it's a
    // convenience and the page works without it.
    const storageKey = `list-last:${key}`;
    const lastOpened = ref(null);
    let timer = null;
    onMounted(() => {
        try {
            lastOpened.value = sessionStorage.getItem(storageKey);
            sessionStorage.removeItem(storageKey);
        } catch {
            lastOpened.value = null;
        }
        if (lastOpened.value) timer = setTimeout(() => (lastOpened.value = null), 2500);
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
