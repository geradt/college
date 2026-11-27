<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import SectorBadge from '@/Components/SectorBadge.vue';
import TestScores from '@/Components/TestScores.vue';
import { orUnknown, useFlorida } from '@/composables/useFlorida';

const props = defineProps({
    why: { type: String, default: '' },
    testDates: { type: Array, default: () => [] },
    deadlines: { type: Object, default: () => ({}) },
});

const {
    account, planDegree: pd, collegesOf, careersOf, payLine, costLine, admitLine,
    milesFromHome, isSavedCollege, toggleSaveCollege,
} = useFlorida();

const showAll = ref(false);
const byDistance = (arr) => arr.slice().sort((a, b) => milesFromHome(a) - milesFromHome(b));

const targets = computed(() => (pd.value ? collegesOf(pd.value) : []));
const savedTargets = computed(() => targets.value.filter((c) => isSavedCollege(c.id)));
const rows = computed(() =>
    showAll.value
        ? byDistance(targets.value)
        : savedTargets.value.length ? savedTargets.value : byDistance(targets.value).slice(0, 4),
);

const tasks = computed(() => {
    if (!pd.value) return [];
    // prefer the nearest campus the student actually saved; only fall back to
    // the nearest overall, and say so when we do
    const nearestSaved = byDistance(savedTargets.value)[0];
    const nearest = nearestSaved || byDistance(targets.value)[0];
    const visit = nearestSaved
        ? { label: `Visit ${nearestSaved.short} — the closest one on your list`, why: 'Nothing on a website tells you whether you can picture yourself living somewhere.' }
        : nearest
          ? { label: `Visit ${nearest.short} — the closest campus that offers it`, why: 'You have not saved any campuses for this degree yet. Start with the closest one; nothing on a website tells you whether you can picture yourself living there.' }
          : { label: 'Save a few campuses that offer this degree', why: 'Once you have a shortlist we will point you at the closest one to visit.' };
    return [
        { id: 'test', label: 'Get an SAT, ACT or CLT score', why: testWhy.value },
        { id: 'visit', ...visit },
        { id: 'courses', label: `Line up high school courses that feed ${pd.value.name} ${pd.value.credential}`, why: 'Ask your counselor which dual-enrollment or AP classes transfer toward this degree.' },
        { id: 'talk', label: 'Talk to someone doing this job', why: 'One honest conversation beats ten pages of salary data.' },
        // open-admission colleges have no competitive deadline, so the last
        // step is different when every campus for this degree is one
        targets.value.length && targets.value.every((t) => t.openAdmission)
            ? { id: 'apply', label: 'Apply a few months before the term you want to start', why: 'Every campus for this degree has open admission, so there is no competitive deadline. Applying early leaves time for financial aid and orientation.' }
            : { id: 'apply', label: 'Note application deadlines for your top three', why: 'Most Florida universities close applications in the fall of senior year.' },
    ];
});
// the campuses the test section and its task talk about
const testColleges = computed(() => (savedTargets.value.length ? savedTargets.value : targets.value));
const testWhy = computed(() => {
    const need = testColleges.value.filter((c) => c.testPolicy === 'required');
    if (!need.length) {
        return 'Bright Futures needs one for any Florida college, open admission included. The dates below show when you can take one.';
    }
    const who = need.length === 1 ? `${need[0].short} needs` : `${need.length} of these campuses need`;
    return `${who} one to apply, and Bright Futures needs one for any Florida college. Pick a date below that gets scores out before your first deadline.`;
});
const done = (id) => !!account.value.planDone[id];
const doneCount = computed(() => tasks.value.filter((t) => done(t.id)).length);
const toggleTask = (id) => router.post(`/plan/tasks/${id}`, {}, { preserveScroll: true, preserveState: true });

const stats = computed(() => [
    { k: 'Time', v: orUnknown(pd.value.years) },
    { k: 'Typical pay', v: payLine(pd.value) },
    { k: 'Campuses offering it', v: String(pd.value.colleges.length) },
    { k: 'On your shortlist', v: `${savedTargets.value.length} of ${pd.value.colleges.length}` },
]);
const targetsHeading = computed(() =>
    showAll.value
        ? 'Every campus that offers it'
        : savedTargets.value.length ? 'Your saved campuses that offer it' : 'Campuses to look at',
);
// only offer the toggle when it would change the list
const canToggle = computed(() => showAll.value || targets.value.length > (savedTargets.value.length || 4));
const toggleLabel = computed(() =>
    showAll.value
        ? savedTargets.value.length ? 'Show only my saved campuses' : 'Show fewer'
        : `Show all ${targets.value.length} campuses that offer it`,
);
const savedDegreeCount = computed(() => account.value.savedDegrees.length);
</script>

<template>
    <Head title="My plan" />
    <div class="mx-auto max-w-[1000px] px-5 pt-[30px] pb-[60px]">
        <div v-if="pd">
            <div class="mb-2 text-xs text-accent">My plan</div>
            <h1 class="mb-[10px] text-[clamp(30px,4.4vw,46px)] leading-[1.02] tracking-[-0.025em]">
                {{ pd.name }} <span class="muted text-[0.45em] tracking-normal">{{ pd.credential }}</span>
            </h1>
            <p class="mb-2 max-w-[40em] text-base leading-normal">{{ why }}</p>
            <p class="muted mb-[18px] text-sm">Leads to {{ careersOf(pd).map((c) => c.title).join(', ') }}.</p>
            <div class="mb-[22px] flex flex-wrap gap-2">
                <Link :href="`/degrees/${pd.id}`" class="btn btn-secondary hover:no-underline">Open the full degree page</Link>
                <Link href="/saved/degrees" class="btn btn-ghost hover:no-underline">Change my plan</Link>
            </div>

            <div class="mb-[30px] grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-2">
                <div v-for="s in stats" :key="s.k" class="rounded-md border border-divider bg-white p-[14px]">
                    <div class="font-heading text-[20px] leading-[1.1] font-extrabold">{{ s.v }}</div>
                    <div class="muted mt-1 text-[11.5px]">{{ s.k }}</div>
                </div>
            </div>

            <h2 class="mb-1 text-[22px]">What to do next</h2>
            <p class="muted mb-[14px] text-[13px]">{{ doneCount }} of {{ tasks.length }} done</p>
            <div v-for="t in tasks" :key="t.id" class="flex items-start gap-3 border-b border-divider py-[13px]">
                <button
                    type="button"
                    role="checkbox"
                    :aria-checked="done(t.id)"
                    :aria-label="t.label"
                    class="grid size-5 flex-none place-items-center rounded-sm border font-heading text-xs font-bold"
                    :class="done(t.id) ? 'border-accent bg-accent text-white' : 'border-neutral-400 bg-transparent text-transparent'"
                    @click="toggleTask(t.id)"
                >✓</button>
                <div class="min-w-0">
                    <div class="font-heading text-[15px] font-semibold">{{ t.label }}</div>
                    <div class="muted mt-[2px] text-[13px] leading-normal">{{ t.why }}</div>
                </div>
            </div>

            <TestScores
                :colleges="testColleges"
                :from-saved="savedTargets.length > 0"
                :test-dates="props.testDates"
                :deadlines="props.deadlines"
                :grad-year="account.gradYear"
            />

            <div class="mt-[30px] mb-[6px] flex flex-wrap items-baseline justify-between gap-[14px]">
                <h2 class="m-0 text-[22px]">{{ targetsHeading }}</h2>
                <button v-if="canToggle" type="button" class="mini" :class="{ 'is-on': showAll }" @click="showAll = !showAll">{{ toggleLabel }}</button>
            </div>
            <p v-if="showAll" class="muted mb-2 text-[13px]">Sorted by distance from home. Save any of these to add them to your shortlist.</p>
            <p v-else-if="!savedTargets.length" class="muted mb-2 text-[13px]">
                You haven't saved any campuses that offer this degree yet. {{ targets.length > 4 ? 'These are the closest to home.' : 'These are all of them.' }}
            </p>
            <ul class="m-0 list-none overflow-hidden rounded-md border border-divider bg-white p-0">
            <li v-for="c in rows" :key="c.id" class="flex items-center gap-[10px] border-b border-divider pr-4 last:border-b-0 hover:bg-accent-100">
                <Link :href="`/colleges/${c.id}`" class="min-w-0 flex-1 py-3 pr-2 pl-4 text-left text-ink hover:text-ink hover:no-underline">
                    <span class="flex flex-wrap items-center gap-[9px]">
                        <span class="font-heading text-[15.5px] font-semibold">{{ c.name }}</span>
                        <SectorBadge :college="c" />
                    </span>
                    <span class="muted mt-[2px] block text-[12.5px]">{{ c.city }} &middot; {{ milesFromHome(c) }} mi from home &middot; {{ admitLine(c) }}</span>
                </Link>
                <button
                    type="button"
                    class="save-mark"
                    :class="{ 'is-on': isSavedCollege(c.id) }"
                    :title="isSavedCollege(c.id) ? `Remove ${c.name} from saved campuses` : `Save ${c.name}`"
                    @click="toggleSaveCollege(c.id)"
                >{{ isSavedCollege(c.id) ? '✓ Saved' : '+ Save' }}</button>
            </li>
            </ul>

            <h2 class="mt-[30px] mb-[10px] text-[22px]">What it costs</h2>
            <p class="m-0 max-w-[44em] text-sm leading-[1.6]">{{ costLine(pd) }}</p>
        </div>

        <div v-else>
            <div class="mb-2 text-xs text-accent">My plan</div>
            <h1 class="mb-[10px] text-[clamp(28px,4vw,40px)] leading-[1.02] tracking-[-0.025em]">No plan set yet.</h1>
            <p class="mb-[22px] max-w-[38em] text-base leading-[1.55]">
                Pick one degree to aim at and this page turns into a checklist — the campuses to target, what to do before
                senior year, and what it will actually cost. You can change it any time, and picking one does not lock anything in.
            </p>
            <div class="mb-6 grid grid-cols-[repeat(auto-fit,minmax(230px,1fr))] gap-2">
                <div class="rounded-md border border-divider bg-white p-4">
                    <div class="mb-[5px] font-heading text-[15px] font-bold">1. Find a degree</div>
                    <p class="muted m-0 text-[13.5px] leading-normal">Browse by field, or start from a job you like and work backwards.</p>
                </div>
                <div class="rounded-md border border-divider bg-white p-4">
                    <div class="mb-[5px] font-heading text-[15px] font-bold">2. Press “Make this my plan”</div>
                    <p class="muted m-0 text-[13.5px] leading-normal">It sits at the top of any degree page, and on every degree you have saved.</p>
                </div>
                <div class="rounded-md border border-divider bg-white p-4">
                    <div class="mb-[5px] font-heading text-[15px] font-bold">3. Work the checklist</div>
                    <p class="muted m-0 text-[13.5px] leading-normal">We build the next steps around the degree and the campuses you saved.</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link href="/degrees" class="btn btn-primary hover:text-white hover:no-underline">Browse degrees</Link>
                <Link v-if="savedDegreeCount" href="/saved/degrees" class="btn btn-secondary hover:no-underline">
                    {{ `Pick from my ${savedDegreeCount} saved ${savedDegreeCount === 1 ? 'degree' : 'degrees'}` }}
                </Link>
                <Link href="/careers" class="btn btn-ghost hover:no-underline">Start from a job instead</Link>
            </div>
        </div>
    </div>
</template>
