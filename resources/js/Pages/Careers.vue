<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { outlookLabel, useFlorida } from '@/composables/useFlorida';
import { useListState } from '@/composables/useListState';

const { careers, degreesFor, careerPay } = useFlorida();

const PAGE = 30;

// unknown outlook and unpublished pay sort after everything else
const outlookRank = (c) => c.outlookRank ?? 99;
const payOr = (n) => n ?? -1;
const cmp = {
    title: (a, b) => a.title.localeCompare(b.title),
    pay: (a, b) => payOr(b.payHigh) - payOr(a.payHigh) || payOr(b.payLow) - payOr(a.payLow) || a.title.localeCompare(b.title),
    growth: (a, b) => outlookRank(a) - outlookRank(b) || a.title.localeCompare(b.title),
    degrees: (a, b) => degreesFor(b.id).length - degreesFor(a.id).length || a.title.localeCompare(b.title),
};
// Sort, direction and rows loaded live in the URL (/careers?sort=pay&show=90),
// so Back from a career returns to the same spot. Each column has a natural
// direction, A→Z for the title and high→low for the rest; `dir` appears only
// when it's flipped.
const { state, lastOpened, remember } = useListState(
    'careers',
    { sort: 'title', dir: '', show: PAGE },
    { sort: (v) => v in cmp, dir: (v) => ['', 'asc', 'desc'].includes(v) },
);
const flip = computed(() => (state.dir ? -1 : 1));
const sorted = computed(() => careers.value.slice().sort((a, b) => cmp[state.sort](a, b) * flip.value));
const shown = computed(() => sorted.value.slice(0, state.show));
const remaining = computed(() => sorted.value.length - shown.value.length);
const showingLabel = computed(() => `Showing ${shown.value.length} of ${sorted.value.length} jobs`);

const cols = [
    { k: 'title', label: 'Job', cls: '' },
    { k: 'pay', label: 'Typical pay', cls: 'w-[20%]' },
    { k: 'growth', label: 'Outlook', cls: 'w-[20%]' },
    { k: 'degrees', label: 'Degrees that lead here', cls: 'w-[24%]' },
];
// the arrow follows the comparator, not the raw direction
const ascending = (k) => (k === 'title' ? flip.value === 1 : flip.value === -1);
function sortBy(k) {
    if (state.sort === k) state.dir = state.dir ? '' : k === 'title' ? 'desc' : 'asc';
    else {
        state.sort = k;
        state.dir = '';
    }
    state.show = PAGE;
}
function open(c) {
    remember(c.id);
    router.visit(`/careers/${c.id}`);
}

// this column sorts by full count, so a truncated list says how many it hides
function degreeLine(c) {
    const all = degreesFor(c.id);
    const names = all.slice(0, 2).map((d) => d.name).join(', ');
    return all.length > 2 ? `${names} +${all.length - 2} more` : names;
}
</script>

<template>
    <Head title="Careers" />
    <div class="mx-auto max-w-[1280px] px-5 pt-[22px]">
        <h1 class="mb-[6px] text-[34px]">Who you could be</h1>
        <p class="mb-[18px] text-sm opacity-70">
            {{ careers.length }} jobs you can reach from a Florida campus. Tap a column to sort, or a row to see the degrees.
        </p>
        <div class="overflow-x-auto">
            <table class="table min-w-[640px]">
                <thead>
                    <tr>
                        <th
                            v-for="col in cols"
                            :key="col.k"
                            :class="[col.cls, { 'text-accent!': state.sort === col.k }]"
                            class="cursor-pointer select-none"
                            :aria-sort="state.sort === col.k ? (ascending(col.k) ? 'ascending' : 'descending') : 'none'"
                            @click="sortBy(col.k)"
                        >
                            <span class="inline-flex items-baseline gap-[5px]">
                                <span>{{ col.label }}</span>
                                <span class="text-[11px]">{{ state.sort === col.k ? (ascending(col.k) ? '↑' : '↓') : '' }}</span>
                            </span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="c in shown"
                        :key="c.id"
                        class="rowlink cursor-pointer transition-colors duration-700"
                        :class="lastOpened === c.id ? 'bg-sun-100' : ''"
                        :data-list-id="c.id"
                        @click="open(c)"
                    >
                        <td class="font-heading text-[15px] font-semibold">
                            <a :href="`/careers/${c.id}`" class="text-ink hover:text-ink" @click.prevent>{{ c.title }}</a>
                        </td>
                        <td class="font-heading font-bold text-accent-700">{{ careerPay(c) }}</td>
                        <td class="text-[13px] opacity-75">{{ outlookLabel(c) }}</td>
                        <td class="text-[13px] opacity-75">{{ degreeLine(c) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="remaining > 0" class="flex flex-col items-center gap-2 pt-[26px] pb-2">
            <button type="button" class="btn btn-secondary" @click="state.show += PAGE">Load {{ Math.min(PAGE, remaining) }} more</button>
            <span class="muted text-xs">{{ showingLabel }}</span>
        </div>
        <div v-else-if="sorted.length > PAGE" class="muted pt-[26px] pb-2 text-center text-[12.5px]">
            That is every job on the list. Sort by pay or outlook to see it a different way.
        </div>
    </div>
</template>
