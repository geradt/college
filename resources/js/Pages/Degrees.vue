<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import FilterPopover from '@/Components/FilterPopover.vue';
import { orUnknown, useFlorida, yearsNum } from '@/composables/useFlorida';
import { useListState } from '@/composables/useListState';

const { catalog, degrees, colleges, payLine, payLow, payHigh, jobTitles, isSavedDegree, toggleSaveDegree } = useFlorida();

const PAGE = 24;

// fields in their set order (Health first), not A–Z
const fields = computed(() => ['All', ...catalog.value.fields.map((f) => f.name)]);
const fieldPos = computed(() => Object.fromEntries(catalog.value.fields.map((f, i) => [f.name, i])));
// unknown pay and length sort last
const last = (n, fallback) => (n === null || n === undefined ? fallback : n);
// Field, sort and rows loaded live in the URL (/degrees?field=health&sort=pay&show=48),
// so Back from a degree returns to the same spot. The field is its id.
const sortNames = { relevance: 'By field', pay: 'Highest pay', fastest: 'Quickest to finish', campuses: 'Most campuses', az: 'A–Z' };
const sorters = {
    relevance: (a, b) => fieldPos.value[a.field] - fieldPos.value[b.field] || a.name.localeCompare(b.name),
    pay: (a, b) => last(payHigh(b), -1) - last(payHigh(a), -1) || last(payLow(b), -1) - last(payLow(a), -1) || a.name.localeCompare(b.name),
    fastest: (a, b) => last(yearsNum(a), 99) - last(yearsNum(b), 99) || a.name.localeCompare(b.name),
    campuses: (a, b) => b.colleges.length - a.colleges.length || a.name.localeCompare(b.name),
    az: (a, b) => a.name.localeCompare(b.name),
};

const { state, lastOpened, remember } = useListState(
    'degrees',
    { field: 'all', sort: 'az', show: PAGE },
    { field: (v) => v === 'all' || catalog.value.fields.some((f) => f.id === v), sort: (v) => v in sortNames },
);
// the filter shows names; the URL keeps ids
const field = computed(() => catalog.value.fields.find((f) => f.id === state.field)?.name ?? 'All');
const sort = computed(() => state.sort);
const fieldId = (name) => (name === 'All' ? 'all' : catalog.value.fields.find((f) => f.name === name)?.id ?? 'all');

// sort before batching, so "load more" walks a stable order
const sorted = computed(() =>
    (field.value === 'All' ? degrees.value : degrees.value.filter((d) => d.field === field.value))
        .slice()
        .sort(sorters[state.sort]),
);
const shown = computed(() => sorted.value.slice(0, state.show));
const remaining = computed(() => sorted.value.length - shown.value.length);
const showingLabel = computed(() => `Showing ${shown.value.length} of ${sorted.value.length} ${sorted.value.length === 1 ? 'degree' : 'degrees'}`);
const hasFilter = computed(() => field.value !== 'All' || sort.value !== 'az');

function setField(name) {
    state.field = fieldId(name);
    state.show = PAGE;
}
function setSort(s) {
    state.sort = s;
    state.show = PAGE;
}
function reset() {
    state.field = 'all';
    state.sort = 'az';
    state.show = PAGE;
}
</script>

<template>
    <Head title="Degrees" />
    <div class="mx-auto max-w-[1280px] px-5 pt-[22px]">
        <h1 class="mb-[6px] text-[34px]">What you could study</h1>
        <p class="mb-4 text-sm opacity-70">
            {{ degrees.length }} programs across {{ colleges.length }} Florida campuses. Every one lists the jobs it leads to and the campuses that offer it.
        </p>
        <div class="flex flex-wrap items-center gap-2 border-y border-divider py-3">
            <FilterPopover
                label="Field"
                :summary="field === 'All' ? 'All fields' : field"
                :options="fields.map((f) => ({ key: f, name: f === 'All' ? 'All fields' : f, on: field === f }))"
                @pick="setField"
            />
            <FilterPopover
                label="Sort"
                :summary="sortNames[sort]"
                :options="Object.keys(sortNames).map((k) => ({ key: k, name: sortNames[k], on: sort === k }))"
                @pick="setSort"
            />
            <div class="min-w-[30px] flex-1"></div>
            <span class="muted text-[12.5px]">{{ showingLabel }}</span>
            <button v-if="hasFilter" type="button" class="btn btn-ghost text-[12.5px]" @click="reset">Reset</button>
        </div>

        <div class="mt-4 grid grid-cols-[repeat(auto-fill,minmax(310px,1fr))] gap-2">
            <div v-for="d in shown" :key="d.id" class="relative flex" :data-list-id="d.id">
                <Link
                    :href="`/degrees/${d.id}`"
                    class="lift flex min-w-0 flex-1 flex-col gap-[9px] border border-divider p-[18px] text-left transition-colors duration-700"
                    :class="lastOpened === d.id ? 'border-sun! bg-sun-100!' : ''"
                    @click="remember(d.id)"
                >
                    <span class="block pr-[82px] font-heading text-[11px] font-semibold tracking-[0.1em] text-accent-500 uppercase">{{ d.field }}</span>
                    <span class="block pr-[82px] font-heading text-[21px] leading-[1.1] font-extrabold">{{ d.name }}</span>
                    <span class="muted block text-[12.5px]">{{ d.credential }}</span>
                    <span class="muted block text-[13px] leading-[1.45]">{{ jobTitles(d) ? `Leads to ${jobTitles(d)}.` : 'A broad base for many careers or a further degree.' }}</span>
                    <span class="mt-auto block pt-3">
                        <span class="flex items-baseline justify-between gap-3 border-t border-divider pt-[9px]">
                            <span class="muted text-[11.5px]">Typical pay</span>
                            <span class="text-right font-heading text-[13.5px] font-bold text-accent-700">{{ payLine(d) }}</span>
                        </span>
                        <span class="mt-[6px] flex items-baseline justify-between gap-3 border-t border-divider pt-[7px]">
                            <span class="muted text-[11.5px]">Time to finish</span>
                            <span class="text-right font-heading text-[13.5px] font-bold">{{ orUnknown(d.years) }}</span>
                        </span>
                        <span class="mt-[6px] flex items-baseline justify-between gap-3 border-t border-divider pt-[7px]">
                            <span class="muted text-[11.5px]">Florida campuses</span>
                            <span class="text-right font-heading text-[13.5px] font-bold">{{ d.colleges.length }}</span>
                        </span>
                    </span>
                </Link>
                <button
                    type="button"
                    class="save-mark absolute top-3 right-3"
                    :class="{ 'is-on': isSavedDegree(d.id) }"
                    :title="isSavedDegree(d.id) ? `Remove ${d.name} from saved degrees` : `Save ${d.name}`"
                    :aria-label="isSavedDegree(d.id) ? `Remove ${d.name} from saved degrees` : `Save ${d.name}`"
                    @click="toggleSaveDegree(d.id)"
                >{{ isSavedDegree(d.id) ? '✓ Saved' : '+ Save' }}</button>
            </div>
        </div>

        <div v-if="remaining > 0" class="flex flex-col items-center gap-2 pt-[26px] pb-2">
            <button type="button" class="btn btn-secondary" @click="state.show += PAGE">Load {{ Math.min(PAGE, remaining) }} more</button>
            <span class="muted text-xs">{{ showingLabel }}</span>
        </div>
        <div v-else-if="sorted.length > PAGE" class="muted pt-[26px] pb-2 text-center text-[12.5px]">
            That is every degree that matches. Narrow it with a field or a sort to find your way in.
        </div>
    </div>
</template>
