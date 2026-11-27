<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import FloridaMap from '@/Components/FloridaMap.vue';
import FilterPopover from '@/Components/FilterPopover.vue';
import PhotoCredit from '@/Components/PhotoCredit.vue';
import SectorBadge from '@/Components/SectorBadge.vue';
import { num, orUnknown, useFlorida } from '@/composables/useFlorida';
import { compare } from '@/stores/compare';

const props = defineProps({
    // set when a degree page sends its campuses here
    highlight: { type: Object, default: null },
    selected: { type: String, default: null },
});

const {
    colleges, sectors, signedIn, home, milesFromHome, driveLine,
    isSavedCollege, toggleSaveCollege,
} = useFlorida();

const selectedId = ref(props.selected);
const sectorsOff = ref({});
const region = ref('All');
const size = ref('All');

const sectorKeys = computed(() => Object.keys(sectors.value));
const inScope = computed(() => colleges.value.filter((c) => !sectorsOff.value[c.sector]));

const regions = computed(() => ['All', ...new Set(inScope.value.map((c) => c.region))].sort((a, b) => (a === 'All' ? -1 : b === 'All' ? 1 : a.localeCompare(b))));
const sizes = ['All', 'Under 20k', '20k–45k', '45k+'];
// a college with unknown enrollment only shows under "All"
const sizeOk = (c) => {
    const n = c.enrollment;
    if (size.value === 'All') return true;
    if (n === null) return false;
    return (size.value === 'Under 20k' && n < 20000) ||
        (size.value === 'Under 20k' && n < 20000) ||
        (size.value === '20k–45k' && n >= 20000 && n < 45000) ||
        (size.value === '45k+' && n >= 45000);
};

const filterActive = computed(() => region.value !== 'All' || size.value !== 'All');
const highlightIds = computed(() => {
    if (props.highlight) return props.highlight.ids;
    if (!filterActive.value) return [];
    return inScope.value.filter((c) => (region.value === 'All' || c.region === region.value) && sizeOk(c)).map((c) => c.id);
});
const listed = computed(() =>
    highlightIds.value.length ? inScope.value.filter((c) => highlightIds.value.includes(c.id)) : inScope.value,
);
const listLabel = computed(() =>
    highlightIds.value.length
        ? `Showing ${listed.value.length} of ${inScope.value.length} campuses`
        : `${inScope.value.length} campuses shown`,
);

function toggleSector(k) {
    const next = { ...sectorsOff.value };
    if (next[k]) delete next[k];
    else next[k] = true;
    // never let every sector be switched off
    if (sectorKeys.value.every((x) => next[x])) return;
    sectorsOff.value = next;
    compare.clear();
}
function clearHighlight() {
    router.get('/map', selectedId.value ? { campus: selectedId.value } : {}, { preserveScroll: true });
}
function resetFilters() {
    sectorsOff.value = {};
    region.value = 'All';
    size.value = 'All';
}
const anyFilter = computed(() => Object.keys(sectorsOff.value).length > 0 || filterActive.value);

const activeSectors = computed(() => sectorKeys.value.filter((k) => !sectorsOff.value[k]));
const toolbar = computed(() => [
    {
        id: 'type', label: 'School type', boxes: true,
        summary: activeSectors.value.length === sectorKeys.value.length
            ? 'All types'
            : activeSectors.value.map((k) => sectors.value[k].label).join(', '),
        options: sectorKeys.value.map((k) => ({ key: k, name: sectors.value[k].label, on: !sectorsOff.value[k], dot: sectors.value[k].color })),
        pick: toggleSector,
    },
    {
        id: 'region', label: 'Region',
        summary: region.value === 'All' ? 'Anywhere in Florida' : region.value,
        options: regions.value.map((r) => ({ key: r, name: r, on: region.value === r })),
        pick: (r) => (region.value = r),
    },
    {
        id: 'size', label: 'Size',
        summary: size.value === 'All' ? 'Any size' : size.value,
        options: sizes.map((z) => ({ key: z, name: z, on: size.value === z })),
        pick: (z) => (size.value = z),
    },
]);

const legend = computed(() =>
    activeSectors.value.map((k) => ({
        key: k,
        label: sectors.value[k].label,
        color: sectors.value[k].color,
        count: colleges.value.filter((c) => c.sector === k).length,
    })),
);

const sel = computed(() => inScope.value.find((c) => c.id === selectedId.value));

// Picking a college far down the list (or a dot on a phone, where the card
// sits under the map) fills the "Selected campus" card out of sight. Bring it
// into view when it isn't already; leave the page alone when it is.
const selCard = ref(null);
const listEl = ref(null);
watch(selectedId, (id) => {
    if (!id) return;
    nextTick(() => {
        const el = selCard.value;
        if (!el) return;
        const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        // wide screens: the list scrolls on its own and the card sits at its top
        const list = listEl.value;
        if (list && getComputedStyle(list).overflowY === 'auto') {
            if (list.scrollTop > 0) list.scrollTo({ top: 0, behavior: smooth ? 'smooth' : 'auto' });
            return;
        }
        const box = el.getBoundingClientRect();
        const header = document.querySelector('header')?.getBoundingClientRect().bottom ?? 0;
        if (box.top < header || box.top > window.innerHeight - 120) {
            // land just under the sticky header, which is taller on phones
            window.scrollTo({ top: window.scrollY + box.top - header - 12, behavior: smooth ? 'smooth' : 'auto' });
        }
    });
});
const subtitle = computed(() =>
    signedIn.value
        ? 'Your hometown is marked with a house. Dot colour shows the kind of school, size shows enrollment — filter, then compare two campuses.'
        : 'Dot colour shows the kind of school and size shows enrollment. Filter by type, region or size, then compare two campuses.',
);
const metaLine = (c) =>
    signedIn.value
        ? `${c.city} · ${milesFromHome(c)} mi from home · ${num(c.enrollment)} students`
        : `${c.city} · ${num(c.enrollment)} students · ${orUnknown(c.setting)}`;
</script>

<template>
    <Head title="Campus map" />
    <!-- On wide screens the page fills the window under the header (and above
         the compare tray) and only the campus list scrolls; phones stack the
         map over the list and scroll the page as usual. -->
    <div class="mx-auto max-w-[1280px] px-5 pt-[22px] lg:flex lg:h-[calc(100dvh-var(--header-h,64px)-var(--tray-h,0px))] lg:flex-col">
        <div class="mb-[14px] flex flex-wrap items-baseline justify-between gap-5">
            <div>
                <h1 class="mb-1 text-[34px]">Where you could live</h1>
                <p class="m-0 text-sm opacity-70">{{ subtitle }}</p>
            </div>
            <button v-if="highlight" type="button" class="btn btn-secondary" @click="clearHighlight">Clear filter: {{ highlight.label }}</button>
        </div>

        <div class="mb-2 flex flex-wrap items-center gap-2 border-t border-divider pt-3 pb-1">
            <FilterPopover
                v-for="g in toolbar"
                :key="g.id"
                :label="g.label"
                :summary="g.summary"
                :options="g.options"
                :boxes="g.boxes"
                @pick="g.pick"
            />
            <div class="min-w-10 flex-1"></div>
            <span class="muted text-[12.5px]">{{ listLabel }}</span>
            <button v-if="anyFilter" type="button" class="btn btn-ghost text-[12.5px]" @click="resetFilters">Reset</button>
        </div>

        <div class="grid border-t border-divider lg:min-h-0 lg:flex-1 lg:grid-cols-[minmax(280px,0.85fr)_minmax(0,1.15fr)] lg:grid-rows-1">
            <div class="pt-[10px] pb-5 lg:order-2 lg:flex lg:min-h-0 lg:flex-col lg:pl-5">
                <div class="h-[460px] overflow-hidden rounded-lg border border-divider bg-white lg:h-auto lg:min-h-[320px] lg:flex-1">
                    <FloridaMap
                        :colleges="inScope"
                        :sectors="sectors"
                        mode="filter"
                        :highlight="highlightIds"
                        :selected="selectedId || ''"
                        :home="signedIn ? home : null"
                        @pick="selectedId = $event"
                    />
                </div>
                <div class="mt-1 mb-2 flex flex-wrap items-center gap-[14px]">
                    <span v-for="lg in legend" :key="lg.key" class="muted flex items-center gap-[6px] text-xs">
                        <span class="block size-[10px] rounded-full" :style="{ background: lg.color }"></span>
                        {{ lg.label }} <span>({{ lg.count }})</span>
                    </span>
                </div>
                <div class="muted font-mono text-[11px]">
                    dot area ∝ enrollment · geometry: us-atlas / natural earth &middot; drag to pan, double-click or +/− to zoom &middot; zoom in for every label
                </div>
            </div>

            <div ref="listEl" scroll-region class="pt-[10px] pb-5 lg:order-1 lg:min-h-0 lg:overflow-y-auto lg:overscroll-contain lg:border-r lg:border-divider lg:pr-5">
                <div v-if="sel" ref="selCard" class="relative mb-[18px] py-4">
                    <button
                        type="button"
                        class="absolute top-3 right-0 grid size-8 place-items-center rounded-full border border-divider bg-white text-ink transition-colors hover:border-neutral-400 hover:bg-neutral-100"
                        aria-label="Close selected campus"
                        title="Close"
                        @click="selectedId = null"
                    >
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg>
                    </button>
                    <div class="kicker mb-[6px] pr-10">Selected campus</div>
                    <div class="mb-[6px] pr-10 font-heading text-[22px] leading-[1.1] font-extrabold">{{ sel.name }}</div>
                    <div class="mb-[6px]"><SectorBadge :college="sel" size="md" /></div>
                    <div class="muted mb-2 text-[13px]">{{ sel.city }} &middot; {{ num(sel.enrollment) }} students &middot; {{ orUnknown(sel.setting) }}</div>
                    <div v-if="signedIn" class="mb-[10px] flex items-center gap-[7px]">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--color-accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="flex-none"><path d="M4 11 12 4l8 7" /><path d="M6 10v9h12v-9" /></svg>
                        <span class="font-heading text-[12.5px] font-semibold">{{ driveLine(sel) }}</span>
                    </div>
                    <figure v-if="sel.cover" class="m-0 mb-[10px]">
                        <img :src="sel.cover.url" :alt="sel.cover.alt" :width="sel.cover.width" :height="sel.cover.height" class="block aspect-[3/2] h-auto w-full rounded-sm object-cover" />
                        <figcaption class="mt-1 text-[10.5px]"><PhotoCredit :photo="sel.cover" /></figcaption>
                    </figure>
                    <div v-else class="ph mb-[10px] flex h-24 items-end p-2">
                        <span class="bg-bg px-[5px] py-[2px] font-mono text-[10px]">No campus photo yet</span>
                    </div>
                    <p class="mb-3 text-[13.5px] leading-normal">{{ sel.vibe }}</p>
                    <div class="flex flex-wrap gap-2">
                        <Link :href="`/colleges/${sel.id}`" class="btn btn-primary flex-1 hover:text-white hover:no-underline">Open full profile &rarr;</Link>
                        <button type="button" class="chip" :class="{ 'is-on': isSavedCollege(sel.id) }" @click="toggleSaveCollege(sel.id)">
                            {{ isSavedCollege(sel.id) ? '✓ Saved' : '+ Save' }}
                        </button>
                    </div>
                </div>

                <div class="muted mb-2 text-[11px] tracking-[0.02em]">{{ listLabel }}</div>
                <div
                    v-for="c in listed"
                    :key="c.id"
                    class="mb-[6px] flex items-center gap-2 rounded-sm border py-[2px] pr-[10px] pl-[14px] transition-[background-color,border-color,box-shadow] duration-150"
                    :class="selectedId === c.id
                        ? 'border-accent bg-accent-100'
                        : 'border-divider bg-white has-[.campus-pick:hover]:border-accent-300 has-[.campus-pick:hover]:bg-[color-mix(in_srgb,var(--color-accent-100)_55%,white)] has-[.campus-pick:hover]:shadow-sm has-[.campus-pick:focus-visible]:border-accent-300 has-[.campus-pick:focus-visible]:bg-[color-mix(in_srgb,var(--color-accent-100)_55%,white)]'"
                >
                    <!-- hover lights up the row only for this button, not for Compare -->
                    <button
                        type="button"
                        class="campus-pick min-w-0 flex-1 cursor-pointer bg-transparent py-2 pr-[6px] text-left"
                        :aria-pressed="selectedId === c.id"
                        :aria-label="`Show ${c.name}`"
                        @click="selectedId = c.id"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-heading text-[14.5px] font-semibold">{{ c.name }}</span>
                            <SectorBadge :college="c" />
                        </div>
                        <div class="muted text-xs">{{ metaLine(c) }}</div>
                    </button>
                    <button type="button" class="mini" :class="{ 'is-on': compare.has(c.id) }" @click="compare.toggle(c.id)">
                        {{ compare.has(c.id) ? 'Comparing' : 'Compare' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
