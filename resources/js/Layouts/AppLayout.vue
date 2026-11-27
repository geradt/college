<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { num, orUnknown, UNKNOWN, usd, useFlorida } from '@/composables/useFlorida';
import { useDismiss } from '@/composables/useDismiss';
import { compare } from '@/stores/compare';
import BrandMark from '@/Components/BrandMark.vue';
import SiteFooter from '@/Components/SiteFooter.vue';

const page = usePage();
const { account, signedIn, college, sector, isPrivate, admitLine, degreesAt, planDegree } = useFlorida();

// The sticky header's and compare tray's heights, as --header-h and --tray-h
// on <html>, so a page can fill exactly the space between them (the map).
const headerEl = ref(null);
const trayEl = ref(null);
let sizeObserver = null;
const publishSizes = () => {
    const root = document.documentElement.style;
    root.setProperty('--header-h', `${headerEl.value?.offsetHeight ?? 0}px`);
    root.setProperty('--tray-h', `${trayEl.value?.offsetHeight ?? 0}px`);
};
onMounted(() => {
    sizeObserver = new ResizeObserver(publishSizes);
    if (headerEl.value) sizeObserver.observe(headerEl.value);
    publishSizes();
});
watch(trayEl, (el, old) => {
    if (old) sizeObserver?.unobserve(old);
    if (el) sizeObserver?.observe(el);
    publishSizes();
});
onBeforeUnmount(() => sizeObserver?.disconnect());

// ——— global search ———
// Results take over the page instead of stacking on top of the old view;
// clearing returns to wherever the search started.
const q = ref(page.component === 'Search' ? page.props.q : '');
const from = ref(page.component === 'Search' ? page.props.from : page.url);
let timer = null;

watch(
    () => page.component,
    (component) => {
        if (component !== 'Search') {
            q.value = '';
            from.value = page.url;
        }
    },
);
watch(
    () => page.url,
    (url) => {
        if (page.component !== 'Search') from.value = url;
    },
);
// a suggestion button on the results page changes the query; reflect it,
// but never overwrite what the student is still typing
const searchEl = ref(null);
watch(
    () => page.props.q,
    (term) => {
        if (page.component === 'Search' && document.activeElement !== searchEl.value) q.value = term;
    },
);

function onSearch() {
    clearTimeout(timer);
    timer = setTimeout(() => {
        const term = q.value.trim();
        if (term.length > 1) {
            router.get('/search', { q: term, from: from.value }, {
                preserveState: true,
                replace: page.component === 'Search',
            });
        } else if (page.component === 'Search') {
            router.visit(from.value);
        }
    }, 220);
}
function clearSearch() {
    clearTimeout(timer);
    q.value = '';
    if (page.component === 'Search') router.visit(from.value);
}

// a one-time note from the server, e.g. after deleting an account
const dismissed = ref(null);
const status = computed(() => {
    const s = page.props.flash?.status;
    return s && s !== dismissed.value ? s : null;
});

// ——— account menu ———
const menuOpen = ref(false);
const menuEl = ref(null);
useDismiss(menuEl, () => menuOpen.value, () => (menuOpen.value = false));
watch(() => page.url, () => (menuOpen.value = false));

const firstName = computed(() => account.value?.firstName || 'You');
const initials = computed(
    () =>
        [account.value?.firstName, account.value?.lastName]
            .filter(Boolean)
            .map((w) => w[0])
            .join('')
            .toUpperCase() || 'YOU',
);
const detail = computed(() => {
    const a = account.value;
    if (!a) return '';
    return (a.gradYear ? 'Class of ' + a.gradYear + ' · ' : '') + (a.school?.name || a.home.city);
});
const menu = computed(() => [
    { label: 'Saved campuses', meta: String(account.value?.savedColleges.length ?? 0), href: '/saved/colleges' },
    { label: 'Saved degrees', meta: String(account.value?.savedDegrees.length ?? 0), href: '/saved/degrees' },
    { label: 'My plan', meta: planDegree.value?.name || 'Pick one', href: '/plan' },
    { label: 'Account settings', meta: '', href: '/settings' },
    ...(account.value?.isAdmin ? [{ label: 'Admin', meta: '', href: '/admin' }] : []),
]);

// ——— compare tray ———
const picked = computed(() => compare.ids.map(college).filter(Boolean));
const trayRows = computed(() =>
    [
        ['Type', (c) => sector(c).label],
        ['Where', (c) => c.city + ', ' + c.region],
        ['Students', (c) => num(c.enrollment)],
        ['Setting', (c) => orUnknown(c.setting)],
        ['Tuition / year', (c) => (c.tuition === null ? UNKNOWN : usd(c.tuition) + (isPrivate(c) ? ' sticker' : ' in-state'))],
        ['Admissions', (c) => admitLine(c)],
        ['Degrees here', (c) => degreesAt(c.id).length + ' programs mapped'],
        ['Housing', (c) => orUnknown(c.housing)],
    ].map(([k, fn]) => ({ k, cells: picked.value.map(fn) })),
);

const navLinks = [
    { label: 'Campuses', href: '/map' },
    { label: 'Degrees', href: '/degrees' },
    { label: 'Careers', href: '/careers' },
];
</script>

<template>
    <!-- the page's description from its controller (App\Support\Seo), kept up to date as students move around -->
    <Head v-if="page.props.meta"><meta head-key="description" name="description" :content="page.props.meta.description" /></Head>
    <div class="flex min-h-screen flex-col bg-bg text-ink">
        <header ref="headerEl" class="sticky top-0 z-30 border-b border-divider bg-[color-mix(in_srgb,color-mix(in_srgb,var(--color-bg)_92%,#1f4c5c)_92%,transparent)] backdrop-blur-md">
            <div class="mx-auto flex w-full max-w-[1280px] flex-wrap items-center gap-x-4 gap-y-3 px-5 py-3 lg:gap-x-5 xl:gap-x-6">
                <Link href="/" class="text-[20px] text-ink hover:text-ink hover:no-underline" aria-label="Florida Career Paths home">
                    <BrandMark />
                </Link>
                <nav class="flex items-center gap-2">
                    <Link
                        v-for="l in navLinks"
                        :key="l.href"
                        :href="l.href"
                        class="rounded-full px-[10px] py-[7px] text-sm font-bold whitespace-nowrap text-ink hover:bg-sun-100 hover:text-ink hover:no-underline"
                    >{{ l.label }}</Link>
                </nav>
                <!-- Right group: search plus account. It shrinks as a unit, and when the
                     row runs out of room it drops to its own line, still right-aligned. -->
                <div class="ml-auto flex w-full flex-wrap items-center justify-end gap-x-4 gap-y-3 sm:w-auto sm:flex-1 sm:flex-nowrap lg:gap-x-5 xl:gap-x-6">
                    <!-- capped so the nav and account buttons get the room; full width on phones -->
                    <div class="flex w-full items-center gap-2 sm:w-auto sm:min-w-[240px] sm:flex-[0_1_300px]">
                        <input
                            ref="searchEl"
                            v-model="q"
                            type="search"
                            class="input"
                            placeholder="Search schools, degrees, jobs…"
                            aria-label="Search"
                            @input="onSearch"
                        />
                        <button v-if="q.trim().length > 1" type="button" class="btn btn-secondary flex-none" @click="clearSearch">Clear</button>
                    </div>

                    <div v-if="!signedIn" class="flex flex-none items-center gap-2">
                        <Link href="/login" class="btn btn-ghost text-[13px] hover:no-underline">Log in</Link>
                        <Link href="/register" class="btn btn-primary text-[13px] hover:text-white hover:no-underline">Create free account</Link>
                    </div>

                    <div v-else ref="menuEl" class="relative flex-none">
                        <button
                            type="button"
                            class="flex items-center gap-[9px] rounded-full border border-divider bg-white py-[5px] pr-3 pl-[5px] hover:border-neutral-400"
                            :aria-expanded="menuOpen"
                            @click="menuOpen = !menuOpen"
                        >
                            <span class="grid size-[27px] place-items-center rounded-full bg-accent font-heading text-[11.5px] font-bold tracking-[0.02em] text-bg">{{ initials }}</span>
                            <span class="font-heading text-[13px] font-semibold">{{ firstName }}</span>
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 9 7 7 7-7" /></svg>
                        </button>
                        <div v-if="menuOpen" class="absolute top-[calc(100%+7px)] right-0 z-50 w-[232px] overflow-hidden rounded-md border border-divider bg-bg shadow-lg">
                            <div class="border-b border-divider px-[14px] py-3">
                                <div class="font-heading text-[13.5px] font-bold">{{ account.name }}</div>
                                <div class="muted text-xs">{{ detail }}</div>
                            </div>
                            <Link
                                v-for="m in menu"
                                :key="m.href"
                                :href="m.href"
                                class="rowlink flex w-full justify-between gap-[10px] border-b border-divider px-[14px] py-[10px] text-left text-[13.5px] text-ink hover:text-ink hover:no-underline"
                            >
                                <span>{{ m.label }}</span>
                                <span class="muted text-xs">{{ m.meta }}</span>
                            </Link>
                            <Link
                                href="/logout"
                                method="post"
                                as="button"
                                class="rowlink block w-full px-[14px] py-[10px] text-left text-[13.5px]"
                            >Log out</Link>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div v-if="status" role="status" class="border-b border-accent-300 bg-accent-100">
            <div class="mx-auto flex max-w-[1280px] items-center justify-between gap-3 px-5 py-2 text-[13.5px]">
                <span>{{ status }}</span>
                <button type="button" class="btn btn-ghost text-xs" @click="dismissed = status">Close</button>
            </div>
        </div>

        <main>
            <slot />
        </main>

        <div class="h-[120px]"></div>

        <div v-if="picked.length" ref="trayEl" class="fixed inset-x-0 bottom-0 z-[60] border-t border-divider bg-bg shadow-lg">
            <div v-if="compare.open && picked.length === 2" class="mx-auto max-h-[56vh] max-w-[1280px] overflow-auto px-5 pt-4">
                <table class="table">
                    <thead>
                        <tr>
                            <th class="w-[22%]"></th>
                            <th v-for="c in picked" :key="c.id">{{ c.name }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in trayRows" :key="r.k">
                            <td class="muted text-[11.5px]">{{ r.k }}</td>
                            <td v-for="(v, i) in r.cells" :key="i" class="text-[13.5px]">{{ v }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mx-auto flex max-w-[1280px] flex-wrap items-center gap-[14px] px-5 py-3">
                <span class="font-heading text-[13.5px] font-bold whitespace-nowrap">Compare</span>
                <div class="flex min-w-[180px] flex-1 flex-wrap gap-2">
                    <template v-for="i in [0, 1]" :key="i">
                        <div
                            v-if="picked[i]"
                            class="flex items-center gap-[2px] rounded-md border border-accent bg-accent px-[10px] py-[5px] font-heading text-[12.5px] font-semibold text-bg"
                        >
                            <span>{{ picked[i].short }}</span>
                            <button type="button" title="Remove" class="pl-1 text-[15px] leading-none" @click="compare.remove(picked[i].id)">&times;</button>
                        </div>
                        <div v-else class="muted rounded-md border border-dashed border-neutral-400 px-[10px] py-[5px] font-heading text-[12.5px] font-semibold">
                            pick a second campus
                        </div>
                    </template>
                </div>
                <div class="flex items-center gap-2">
                    <button v-if="picked.length === 2" type="button" class="btn btn-primary" @click="compare.open = !compare.open">
                        {{ compare.open ? 'Hide comparison' : 'Compare these two' }}
                    </button>
                    <button type="button" class="btn btn-ghost" @click="compare.clear()">Clear</button>
                </div>
            </div>
        </div>

        <SiteFooter :signed-in="signedIn" :menu="menu" />
    </div>
</template>
