import { reactive, watch } from 'vue';

// Two-campus comparison. Lives outside any page so the tray at the bottom of
// the layout keeps its picks while the student browses.
const KEY = 'ff.compare';

function load() {
    try {
        const ids = JSON.parse(sessionStorage.getItem(KEY) || '[]');
        return Array.isArray(ids) ? ids.slice(0, 2) : [];
    } catch {
        return [];
    }
}

export const compare = reactive({
    ids: load(),
    open: false,

    has(id) {
        return this.ids.includes(id);
    },
    toggle(id) {
        if (this.has(id)) {
            this.ids = this.ids.filter((x) => x !== id);
        } else {
            // a third pick bumps the oldest
            this.ids = [...this.ids, id].slice(-2);
        }
        if (this.ids.length < 2) this.open = false;
    },
    remove(id) {
        this.ids = this.ids.filter((x) => x !== id);
        this.open = false;
    },
    clear() {
        this.ids = [];
        this.open = false;
    },
});

watch(
    () => compare.ids,
    (ids) => {
        try {
            sessionStorage.setItem(KEY, JSON.stringify(ids));
        } catch {
            // storage blocked: the tray still works for this page view
        }
    },
);
