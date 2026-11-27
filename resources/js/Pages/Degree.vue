<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { listReturn } from '@/composables/useListState';
import SectorBadge from '@/Components/SectorBadge.vue';
import { orUnknown, outlookLabel, useFlorida } from '@/composables/useFlorida';

const props = defineProps({
    degreeId: { type: String, required: true },
    why: { type: String, default: '' },
    careerDescs: { type: Object, default: () => ({}) },
    programs: { type: Object, default: () => ({}) },
    nextDegrees: { type: Array, default: () => [] },
    previousDegrees: { type: Array, default: () => [] },
    story: { type: Object, default: null },
});

const {
    degree, careersOf, collegesOf, careerPay, payLine, costLine, related, admitLine,
    signedIn, isSavedDegree, toggleSaveDegree, account, togglePlan,
} = useFlorida();

const d = computed(() => degree(props.degreeId));
const camp = computed(() => collegesOf(d.value));
const saved = computed(() => isSavedDegree(props.degreeId));
const isPlan = computed(() => account.value?.planDegree === props.degreeId);
const pathways = computed(() => [
    { label: 'Leads on to', list: props.nextDegrees.map(degree).filter(Boolean) },
    { label: 'Comes after', list: props.previousDegrees.map(degree).filter(Boolean) },
].filter((p) => p.list.length));
const programLine = (p) => [p.name, p.credits ? `${p.credits} credits` : null, p.online ? 'online' : null].filter(Boolean).join(' · ');
const keyFacts = computed(() => [
    { k: 'Time', v: orUnknown(d.value.years) },
    { k: 'Credential', v: d.value.credential },
    { k: 'Typical pay', v: payLine(d.value) },
    { k: 'Florida campuses', v: String(d.value.colleges.length) },
]);

// back to the list as it was left: same sort, filters and rows, with this one highlighted
const back = computed(() => listReturn('degrees', '/degrees', props.degreeId));
</script>

<template>
    <Head :title="`${d.name} ${d.credential}`" />
    <div class="mx-auto max-w-[1000px] px-5 pt-5">
        <Link :href="back.url" class="btn btn-ghost mb-[14px] pl-0 hover:no-underline" @click="back.mark()">&larr; All degrees</Link>
        <div class="kicker mb-[10px]">{{ d.field }} &middot; {{ d.credential }}</div>
        <h1 class="mb-[14px] text-[clamp(36px,6vw,64px)] leading-[0.98] tracking-[-0.03em]">{{ d.name }}</h1>
        <p class="mb-4 max-w-[36em] text-[18px] leading-normal">{{ why }}</p>

        <div v-if="signedIn" class="mb-[22px] flex flex-wrap gap-2">
            <button type="button" class="chip" :class="{ 'is-on': saved }" @click="toggleSaveDegree(d.id)">{{ saved ? '✓ Saved' : 'Save this degree' }}</button>
            <button
                type="button"
                class="mini"
                :class="{ 'is-on': isPlan }"
                :title="isPlan ? 'Clear this as my plan' : `Make ${d.name} my plan`"
                @click="togglePlan(d.id)"
            >{{ isPlan ? '✓ This is my plan' : 'Make this my plan' }}</button>
        </div>
        <div v-else class="mb-[22px] flex flex-wrap items-center gap-[10px]">
            <button type="button" class="btn btn-secondary text-[13px]" @click="toggleSaveDegree(d.id)">Save this degree</button>
            <span class="muted text-[12.5px]">Free account — keeps your shortlist and plan.</span>
        </div>

        <div class="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-2">
            <div v-for="f in keyFacts" :key="f.k" class="rounded-md border border-divider bg-white p-[14px]">
                <div class="font-heading text-[20px] leading-[1.1] font-extrabold">{{ f.v }}</div>
                <div class="muted mt-1 text-[11px] tracking-[0.02em]">{{ f.k }}</div>
            </div>
        </div>

        <hr class="hr mt-[30px] mb-[18px]" />
        <h2 class="mb-3 text-[25px]">Jobs this leads to</h2>
        <p v-if="!careersOf(d).length" class="text-[14px] leading-[1.6]">
            This degree doesn’t lead to one job in particular. It’s a broad base that people take into many careers or a further degree.
        </p>
        <Link
            v-for="j in careersOf(d)"
            :key="j.id"
            :href="`/careers/${j.id}`"
            class="rowlink mb-2 grid w-full grid-cols-[minmax(0,1fr)_auto] items-center gap-6 rounded-md border border-divider px-5 py-4 text-left text-ink hover:text-ink hover:no-underline"
        >
            <span>
                <span class="block font-heading text-[18px] font-extrabold">{{ j.title }}</span>
                <span class="mt-[3px] block text-[13.5px] leading-[1.45] opacity-70">{{ careerDescs[j.id] }}</span>
            </span>
            <span class="text-right whitespace-nowrap">
                <span class="block font-heading text-[19px] font-extrabold text-accent-700">{{ careerPay(j) }}</span>
                <span class="muted block text-[11.5px]">{{ outlookLabel(j) }}</span>
            </span>
        </Link>

        <h2 class="mt-[34px] mb-[6px] text-[25px]">Where you can study it — {{ camp.length }} campuses</h2>
        <p class="mb-3 text-[13.5px] opacity-70">These are the schools to target if this is your plan.</p>
        <Link :href="`/map?degree=${d.id}`" class="btn btn-secondary mb-[14px] hover:no-underline">Show these on the map</Link>
        <div class="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-2">
            <Link
                v-for="c in camp"
                :key="c.id"
                :href="`/colleges/${c.id}`"
                class="rowlink card-line p-[14px] hover:text-ink hover:no-underline"
            >
                <div class="font-heading text-[15px] font-semibold">{{ c.name }}</div>
                <div class="mt-[5px] mb-1"><SectorBadge :college="c" /></div>
                <div class="muted text-xs">{{ c.city }} &middot; {{ admitLine(c) }}</div>
                <div v-for="p in programs[c.id] || []" :key="p.name + p.credential" class="muted mt-1 text-[11.5px]">{{ programLine(p) }}</div>
            </Link>
        </div>

        <hr class="hr mt-[30px] mb-[18px]" />
        <div class="grid grid-cols-[repeat(auto-fit,minmax(260px,1fr))] gap-8">
            <div>
                <h2 class="mb-3 text-[25px]">Time and cost</h2>
                <p class="mb-3 text-sm leading-[1.6]">{{ costLine(d) }}</p>
                <p class="muted m-0 text-[13px] leading-[1.6]">
                    None of these are the number you will actually pay. Every school on this page has an aid office and a
                    net-price calculator — use them early, not late.
                </p>
            </div>
        </div>

        <template v-if="pathways.length">
            <hr class="hr mt-[30px] mb-[18px]" />
            <div v-for="p in pathways" :key="p.label" class="mb-4">
                <h2 class="mb-3 text-[25px]">{{ p.label }}</h2>
                <div class="grid grid-cols-[repeat(auto-fill,minmax(230px,1fr))] gap-2">
                    <Link v-for="x in p.list" :key="x.id" :href="`/degrees/${x.id}`" class="rowlink card-line p-[14px] hover:text-ink hover:no-underline">
                        <div class="font-heading text-[15px] font-semibold">{{ x.name }}</div>
                        <div class="muted text-xs">{{ x.credential }} &middot; {{ orUnknown(x.years) }}</div>
                    </Link>
                </div>
            </div>
        </template>

        <template v-if="story">
            <hr class="hr mt-[30px] mb-[18px]" />
            <div class="rounded-md bg-surface p-7">
                <div class="mb-3 text-[11px] tracking-[0.02em] opacity-85">Someone who did it</div>
                <p class="mb-[14px] max-w-[26em] font-heading text-[clamp(20px,3vw,30px)] leading-[1.18] font-extrabold tracking-[-0.02em]">“{{ story.quote }}”</p>
                <div class="text-[13px]">{{ story.name }} &middot; from {{ story.from }}<template v-if="story.school"> &middot; {{ story.school }}</template></div>
                <div class="text-[13px] opacity-85">Now: {{ story.now }}</div>
            </div>
        </template>

        <hr class="hr mt-[30px] mb-[18px]" />
        <h2 class="mb-3 text-[25px]">If you like this, also look at</h2>
        <div class="mb-10 grid grid-cols-[repeat(auto-fill,minmax(230px,1fr))] gap-2">
            <Link
                v-for="r in related(d)"
                :key="r.id"
                :href="`/degrees/${r.id}`"
                class="rowlink card-line p-[14px] hover:text-ink hover:no-underline"
            >
                <div class="font-heading text-[15px] font-semibold">{{ r.name }}</div>
                <div class="muted text-xs">{{ r.credential }} &middot; {{ r.field }} &middot; {{ r.colleges.length }} campuses</div>
            </Link>
        </div>
    </div>
</template>
