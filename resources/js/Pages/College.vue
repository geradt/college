<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import SectorBadge from '@/Components/SectorBadge.vue';
import PhotoCredit from '@/Components/PhotoCredit.vue';
import { num, orUnknown, UNKNOWN, useFlorida } from '@/composables/useFlorida';

const props = defineProps({
    collegeId: { type: String, required: true },
    detail: { type: Object, required: true },
});

const {
    college, degreesAt, signedIn, home, milesFromHome, tuitionLabel, tuitionLine, admitLine, testLine, planDegree,
    admitParagraph, costParagraph, isSavedCollege, toggleSaveCollege,
} = useFlorida();

const c = computed(() => college(props.collegeId));
const saved = computed(() => isSavedCollege(props.collegeId));
const mine = computed(() => degreesAt(props.collegeId));
// this college's own program names for each degree, e.g. "Nursing (BSN) - Accelerated"
const programsByDegree = computed(() => {
    const out = {};
    props.detail.programs.forEach((p) => (out[p.degreeId] ||= []).push(p));
    return out;
});
const degQuery = ref('');
const shown = computed(() => {
    const k = degQuery.value.trim().toLowerCase();
    if (!k) return mine.value;
    return mine.value.filter((d) =>
        [d.name, d.field, d.credential, ...(programsByDegree.value[d.id] || []).map((p) => p.name)].join(' ').toLowerCase().includes(k),
    );
});

const facts = computed(() => [
    { k: 'Where', v: c.value.city + ', FL' },
    { k: 'From home', v: signedIn.value ? `${milesFromHome(c.value)} mi from ${home.value.city}` : '—' },
    { k: 'Students', v: num(c.value.enrollment) },
    { k: 'Setting', v: orUnknown(c.value.setting) },
    { k: tuitionLabel(c.value), v: tuitionLine(c.value) },
    { k: 'Admissions', v: admitLine(c.value) },
    { k: 'SAT, ACT or CLT score', v: testLine(c.value) },
]);

const photos = computed(() => props.detail.photos);
const termLabel = { fall: 'Fall', spring: 'Spring', summer: 'Summer' };
const kindLabel = { early_decision: 'Early decision', early_action: 'Early action', priority: 'Priority', regular: 'Regular', final: 'Final' };
const dateFmt = new Intl.DateTimeFormat('en-US', { month: 'long', day: 'numeric', year: 'numeric', timeZone: 'UTC' });
const deadlines = computed(() =>
    props.detail.deadlines.map((d) => ({
        ...d,
        what: `${termLabel[d.term]} ${d.year} · ${d.label || kindLabel[d.kind]}`,
        when: dateFmt.format(new Date(d.dueOn + 'T00:00:00Z')),
    })),
);
// Open and rolling admission explain a missing deadline, so say what to do
// instead of "Unknown". Dated deadlines still show if a college has them.
const whenToApply = computed(() => {
    if (c.value.openAdmission) {
        return {
            heading: 'When to apply',
            body: "There's no competitive deadline. Apply before the term you want to start, ideally a few months ahead so financial aid, orientation and registration are done in time. Programs with their own application, like nursing, set their own dates.",
        };
    }
    if (c.value.rollingAdmission) {
        return {
            heading: 'When to apply',
            body: 'Rolling admission: applications are reviewed as they arrive, with no single deadline. Applying early gives you the best shot at housing and scholarships.',
        };
    }
    return { heading: 'Application deadlines', body: UNKNOWN };
});
const testNote = computed(
    () =>
        ({
            required: 'You need an SAT, ACT or CLT score to apply.',
            optional: 'You can apply without an SAT, ACT or CLT score, and send one if it helps.',
            not_required: "You don't need an SAT, ACT or CLT score to get in.",
        })[c.value.testPolicy],
);
const programLine = (p) => [p.name, p.credential, p.credits ? `${p.credits} credits` : null, p.online ? 'online' : null].filter(Boolean).join(' · ');
</script>

<template>
    <Head :title="c.name" />
    <div class="mx-auto max-w-[1280px] px-5 pt-5">
        <Link :href="`/map?campus=${c.id}`" class="btn btn-ghost mb-[14px] pl-0 hover:no-underline">&larr; Back to the map</Link>

        <div class="grid gap-8 border-b border-divider pb-[22px] md:grid-cols-[minmax(0,1fr)_minmax(260px,0.5fr)]">
            <div>
                <div class="mb-3 flex flex-wrap items-center gap-[9px]">
                    <SectorBadge :college="c" size="md" />
                    <span class="muted text-xs">{{ c.region }} Florida</span>
                    <button
                        v-if="signedIn"
                        type="button"
                        class="chip"
                        :class="{ 'is-on': saved }"
                        @click="toggleSaveCollege(c.id)"
                    >{{ saved ? '✓ Saved' : 'Save this campus' }}</button>
                    <button v-else type="button" class="btn btn-secondary text-[12.5px]" @click="toggleSaveCollege(c.id)">Save this campus</button>
                </div>
                <h1 class="mb-3 text-[clamp(32px,4.6vw,56px)] leading-none tracking-[-0.025em]">{{ c.name }}</h1>
                <p class="m-0 max-w-[40em] text-[17px] leading-normal">{{ c.vibe }}</p>
                <p class="muted mt-3 mb-0 text-[13px]">
                    <template v-if="detail.street">{{ detail.street }}, {{ c.city }}, FL {{ detail.zip }}</template>
                    <template v-if="detail.phone"> &middot; {{ detail.phone }}</template>
                    <template v-if="detail.website"> &middot; <a :href="detail.website" target="_blank" rel="noopener">Website</a></template>
                </p>
            </div>
            <div>
                <div v-for="f in facts" :key="f.k" class="flex justify-between gap-3 border-b border-divider py-2">
                    <span class="muted text-[11px] tracking-[0.02em]">{{ f.k }}</span>
                    <span class="text-right font-heading text-[13.5px] font-semibold">{{ f.v }}</span>
                </div>
            </div>
        </div>

        <div v-if="photos.length" class="my-[22px] grid grid-cols-2 gap-3 md:grid-cols-4">
            <figure
                v-for="(p, i) in photos"
                :key="p.url"
                class="m-0"
                :class="i === 0 ? 'col-span-2 md:row-span-2' : ''"
            >
                <img
                    :src="p.url"
                    :alt="p.alt"
                    :width="p.width"
                    :height="p.height"
                    loading="lazy"
                    class="block h-auto w-full rounded-sm object-cover"
                    :class="i === 0 ? 'aspect-[3/2]' : 'aspect-[4/3]'"
                />
                <figcaption class="mt-1 text-[11px] leading-snug">
                    <span v-if="p.caption || p.campus" class="block font-semibold">{{ [p.caption, p.campus].filter(Boolean).join(' · ') }}</span>
                    <PhotoCredit :photo="p" />
                </figcaption>
            </figure>
        </div>
        <div v-else class="ph my-[22px] flex h-[200px] items-end p-[10px]">
            <span class="bg-bg px-[6px] py-[3px] font-mono text-[10.5px]">No campus photo yet</span>
        </div>

        <div class="grid grid-cols-[repeat(auto-fit,minmax(280px,1fr))] gap-8 border-t border-divider pt-[22px]">
            <div>
                <h3 class="mb-2">Living there</h3>
                <p class="mb-[14px] text-sm leading-[1.6]">{{ orUnknown(c.housing) }}</p>
                <h3 class="mt-[18px] mb-2">Getting in</h3>
                <p class="m-0 text-sm leading-[1.6]">{{ admitParagraph(c) }}</p>
                <h4 class="mt-[14px] mb-1 text-[13px]">{{ deadlines.length ? 'Application deadlines' : whenToApply.heading }}</h4>
                <ul v-if="deadlines.length" class="m-0 list-none p-0 text-[13px]">
                    <li v-for="d in deadlines" :key="d.what + d.dueOn" class="flex justify-between gap-3 border-b border-divider py-[5px]">
                        <span>{{ d.what }}</span>
                        <a v-if="d.sourceUrl" :href="d.sourceUrl" target="_blank" rel="noopener" class="whitespace-nowrap">{{ d.when }}</a>
                        <span v-else class="whitespace-nowrap">{{ d.when }}</span>
                    </li>
                </ul>
                <p v-else class="m-0 text-[13px] leading-[1.6]">{{ whenToApply.body }}</p>
                <template v-if="testNote">
                    <h4 class="mt-[14px] mb-1 text-[13px]">Test scores</h4>
                    <p class="m-0 text-[13px] leading-[1.6]">
                        {{ testNote }} Bright Futures needs an ACT, CLT or SAT score either way.
                        <Link v-if="planDegree" href="/plan#tests">See test dates on your plan</Link>
                    </p>
                </template>
                <h3 class="mt-[18px] mb-2">Paying for it</h3>
                <p class="m-0 text-sm leading-[1.6]">{{ costParagraph(c) }}</p>
                <p v-if="detail.netPriceUrl" class="mt-2 mb-0 text-[13px]">
                    <a :href="detail.netPriceUrl" target="_blank" rel="noopener">Estimate your cost with the net price calculator</a>
                </p>
                <template v-if="detail.campuses.length">
                    <h3 class="mt-[18px] mb-2">Other campuses</h3>
                    <ul class="m-0 list-none p-0 text-[13px]">
                        <li v-for="b in detail.campuses" :key="b.name" class="border-b border-divider py-[6px]">
                            <span class="font-semibold">{{ b.name }}</span>
                            <span class="muted block">{{ b.street }}, {{ b.city }} {{ b.zip }}<template v-if="b.phone"> &middot; {{ b.phone }}</template></span>
                        </li>
                    </ul>
                </template>
            </div>
            <div>
                <h3 class="mb-[10px]">{{ mine.length }} degrees mapped here</h3>
                <input v-model="degQuery" class="input mb-[10px]" placeholder="Search this school’s degrees…" aria-label="Search this school’s degrees" />
                <Link
                    v-for="d in shown"
                    :key="d.id"
                    :href="`/degrees/${d.id}`"
                    class="rowlink mb-[6px] flex w-full items-center justify-between gap-4 rounded-sm border border-divider px-4 py-3 text-left text-ink hover:text-ink hover:no-underline"
                >
                    <span>
                        <span class="font-heading text-[14.5px] font-semibold">{{ d.name }}</span>
                        <span class="muted ml-1 text-xs">{{ d.credential }}</span>
                        <span v-for="p in programsByDegree[d.id] || []" :key="p.name + p.credential" class="muted block text-[11.5px]">{{ programLine(p) }}</span>
                    </span>
                    <span class="muted text-xs whitespace-nowrap">{{ d.field }}</span>
                </Link>
            </div>
        </div>
    </div>
</template>
