<script setup>
import { computed, ref } from "vue";

// The plan page's test section: whether the student's campuses need an SAT,
// ACT or CLT score, and which national test dates get a score out before
// their earliest deadline. Dates come from the test makers; a date they
// haven't published stays blank rather than estimated.
const props = defineProps({
    // the plan's campuses: the saved ones, or every one offering the degree
    colleges: { type: Array, required: true },
    fromSaved: { type: Boolean, default: false },
    testDates: { type: Array, default: () => [] },
    // college id => that college's next deadline for the student's class
    deadlines: { type: Object, default: () => ({}) },
    gradYear: { type: Number, default: null },
});

const TESTS = { sat: "SAT", act: "ACT", clt: "CLT" };
const BRIGHT_FUTURES_URL =
    "https://www.floridastudentfinancialaidsg.org/PDF/FAS-FMS.pdf";
const KIND = {
    early_decision: "early decision",
    early_action: "early action",
    priority: "priority",
    regular: "regular",
    final: "final",
};

const utc = (iso) => new Date(iso + "T00:00:00Z");
const fmt = (opts) =>
    new Intl.DateTimeFormat("en-US", { timeZone: "UTC", ...opts });
const monthDay = fmt({ month: "short", day: "numeric" });
const longDate = fmt({ month: "long", day: "numeric", year: "numeric" });
const weekday = fmt({ weekday: "long" });
const md = (iso) => monthDay.format(utc(iso));

const today = new Date().toLocaleDateString("en-CA", {
    timeZone: "America/New_York",
});

// "UF", "UF and FSU", "UF, FSU and 6 more"
function names(list) {
    const shown = list.slice(0, 3).map((c) => c.short);
    const more = list.length - shown.length;
    if (more > 0) return `${shown.join(", ")} and ${more} more`;
    return shown.length > 1
        ? `${shown.slice(0, -1).join(", ")} and ${shown.at(-1)}`
        : shown[0];
}

const byPolicy = computed(() => {
    const out = { required: [], optional: [], not_required: [], unknown: [] };
    for (const c of props.colleges)
        out[c.testPolicy in out ? c.testPolicy : "unknown"].push(c);
    return out;
});

const needRows = computed(() => {
    const g = byPolicy.value;
    const one = (list) => list.length === 1;
    return [
        {
            key: "required",
            tag: "Required",
            text: `${names(g.required)} ${one(g.required) ? "needs" : "need"} a score to apply.`,
        },
        {
            key: "optional",
            tag: "Optional",
            text: `${names(g.optional)} ${one(g.optional) ? "lets" : "let"} you apply without one.`,
        },
        {
            key: "not_required",
            tag: "Not needed",
            text: `${names(g.not_required)} ${one(g.not_required) ? "doesn't" : "don't"} need one to get in.`,
        },
        {
            key: "unknown",
            tag: "Unknown",
            text: `We don't know yet for ${names(g.unknown)}.`,
        },
    ].filter((r) => g[r.key].length);
});

// Bright Futures counts a test taken on or before August 31 of the
// graduation year. Later dates can't help with it, so they're left off.
const cutoff = computed(() =>
    props.gradYear ? `${props.gradYear}-08-31` : null,
);
const cutoffAhead = computed(() => cutoff.value && cutoff.value >= today);

// The earliest upcoming deadline at a campus that wants or takes a score.
const target = computed(() => {
    let best = null;
    for (const c of [...byPolicy.value.required, ...byPolicy.value.optional]) {
        const d = props.deadlines[c.id];
        if (d && (!best || d.dueOn < best.dueOn)) best = { ...d, college: c };
    }
    return best;
});
const targetName = computed(() => {
    const t = target.value;
    return t
        ? `${t.college.short} ${t.label || KIND[t.kind] || ""}`.trim()
        : "";
});

const test = ref("all");
const showAll = ref(false);

const dates = computed(() =>
    props.testDates.filter(
        (t) =>
            (test.value === "all" || t.test === test.value) &&
            (!cutoffAhead.value || t.testOn <= cutoff.value),
    ),
);

function fit(t) {
    const due = target.value?.dueOn;
    if (!due) return null;
    if (t.scoresBy && t.scoresBy <= due) return "in";
    if (t.testOn > due || (t.scoresBy && t.scoresBy > due)) return "late";
    return "maybe"; // before the deadline, but the score date isn't published yet
}
// the latest date whose published score date beats the deadline
const lastInTime = computed(() => {
    const t = [...dates.value].reverse().find((d) => fit(d) === "in");
    return t ? t.test + t.testOn : null;
});

// a year heading wherever the year changes, since the list can run two school years
const visible = computed(() =>
    (showAll.value ? dates.value : dates.value.slice(0, 6)).map(
        (t, i, all) => ({
            ...t,
            year:
                i === 0 ||
                all[i - 1].testOn.slice(0, 4) !== t.testOn.slice(0, 4)
                    ? t.testOn.slice(0, 4)
                    : null,
        }),
    ),
);
// once the regular deadline passes, only the late window matters
const regClosed = (t) => t.registerBy && t.registerBy < today;

const host = (url) =>
    url ? new URL(url).hostname.replace(/^(www|satsuite)\./, "") : null;
</script>

<template>
    <section id="tests" class="mt-[30px] scroll-mt-24">
        <h2 class="mb-1 text-[22px]">Test scores</h2>
        <p class="muted mt-0 mb-3 text-[13px]">
            {{
                fromSaved
                    ? "For your saved campuses that offer this degree."
                    : `For the ${colleges.length} campuses that offer this degree. Save a few to narrow this down.`
            }}
        </p>

        <div class="rounded-md border border-divider bg-white">
            <div
                v-for="r in needRows"
                :key="r.key"
                class="flex items-start gap-3 border-b border-divider px-4 py-[10px]"
            >
                <span class="test-tag" :class="`is-${r.key}`">{{ r.tag }}</span>
                <span class="text-[13.5px] leading-normal">{{ r.text }}</span>
            </div>
            <div class="flex items-start gap-3 px-4 py-[10px]">
                <span class="test-tag is-required">Bright Futures</span>
                <span class="text-[13.5px] leading-normal">
                    Needs an ACT, CLT or SAT score taken by
                    {{
                        gradYear
                            ? `August 31, ${gradYear}`
                            : "August 31 of your graduation year"
                    }}, whichever Florida college you pick, open admission
                    included.
                    <a :href="BRIGHT_FUTURES_URL" target="_blank" rel="noopener"
                        >Score requirements</a
                    >
                </span>
            </div>
        </div>

        <div
            class="mt-5 mb-2 flex flex-wrap items-baseline justify-between gap-3"
        >
            <h3 class="m-0 text-[16px]">Upcoming test dates</h3>
            <div
                class="flex flex-wrap gap-[6px]"
                role="group"
                aria-label="Which test"
            >
                <button
                    v-for="(label, id) in { all: 'All', ...TESTS }"
                    :key="id"
                    type="button"
                    class="mini"
                    :class="{ 'is-on': test === id }"
                    :aria-pressed="test === id"
                    @click="((test = id), (showAll = false))"
                >
                    {{ label }}
                </button>
            </div>
        </div>
        <p class="mt-0 mb-3 max-w-[44em] text-[13px] leading-normal">
            <template v-if="target">
                Your earliest deadline is <strong>{{ targetName }}</strong> on
                {{ longDate.format(utc(target.dueOn)) }}. Sending scores to a
                college takes a few more days after they come out, so don't cut
                it close.
            </template>
            <template
                v-else-if="byPolicy.required.length || byPolicy.optional.length"
            >
                We don't have upcoming deadlines for these campuses yet, so
                check each one's dates before you pick a test.
            </template>
            <template v-else>Any of these counts for Bright Futures.</template>
        </p>

        <p v-if="!dates.length" class="muted text-[13px]">
            No upcoming dates we know of. The test makers publish the next
            school year's calendar over the summer.
        </p>
        <ul
            v-else
            class="m-0 list-none overflow-hidden rounded-md border border-divider bg-white p-0"
        >
            <template v-for="t in visible" :key="t.test + t.testOn">
                <li
                    v-if="t.year"
                    class="border-b border-divider bg-bg px-4 py-[5px] font-heading text-[11px] font-bold tracking-[0.06em] text-neutral-700"
                >
                    {{ t.year }}
                </li>
                <li
                    class="flex items-start gap-[14px] border-b border-divider px-4 py-3 last:border-b-0"
                >
                    <div class="w-[68px] flex-none">
                        <div
                            class="font-heading text-[15px] leading-tight font-extrabold"
                        >
                            {{ md(t.testOn) }}
                        </div>
                        <div class="muted text-[11px]">
                            {{ weekday.format(utc(t.testOn)) }}
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-heading text-[15px] font-bold">{{
                                TESTS[t.test]
                            }}</span>
                            <span
                                v-if="t.test + t.testOn === lastInTime"
                                class="test-tag is-best"
                                >Latest confirmed in time</span
                            >
                            <span
                                v-if="fit(t) === 'in'"
                                class="text-[12px] font-semibold text-accent"
                                >✓ Scores out before
                                {{ target.college.short }}'s deadline</span
                            >
                            <span
                                v-else-if="fit(t) === 'late'"
                                class="text-[12px] font-semibold text-coral-700"
                                >Scores come after {{ target.college.short }}'s
                                deadline</span
                            >
                            <span
                                v-else-if="fit(t) === 'maybe'"
                                class="muted text-[12px] font-semibold"
                                >Before {{ target.college.short }}'s deadline,
                                score date not out yet</span
                            >
                        </div>
                        <div
                            class="muted mt-[2px] text-[12.5px] leading-normal"
                        >
                            <template v-if="regClosed(t)"
                                >Late registration until
                                {{ md(t.lateRegisterBy) }}</template
                            >
                            <template v-else-if="t.registerBy">
                                Register by {{ md(t.registerBy)
                                }}<template v-if="t.lateRegisterBy">
                                    (late until
                                    {{ md(t.lateRegisterBy) }})</template
                                >
                            </template>
                            <template v-else
                                >Registration dates not out yet</template
                            >
                            &middot;
                            <template v-if="t.scoresBy"
                                >Scores {{ md(t.scoresBy) }}</template
                            >
                            <template v-else>Score date not out yet</template>
                            <template v-if="t.sourceUrl">
                                &middot;
                                <a
                                    :href="t.sourceUrl"
                                    target="_blank"
                                    rel="noopener"
                                    >{{ host(t.sourceUrl) }}</a
                                ></template
                            >
                        </div>
                        <div v-if="t.note" class="muted mt-[2px] text-[12px]">
                            {{ t.note }}
                        </div>
                    </div>
                </li>
            </template>
        </ul>
        <button
            v-if="dates.length > 6"
            type="button"
            class="mini mt-2"
            @click="showAll = !showAll"
        >
            {{ showAll ? "Show fewer" : `Show all ${dates.length} dates` }}
        </button>
    </section>
</template>

<style scoped>
.test-tag {
    flex: none;
    min-width: 92px;
    margin-top: 1px;
    padding: 2px 8px;
    border-radius: 999px;
    text-align: center;
    font-family: var(--font-heading);
    font-size: 11px;
    font-weight: 700;
    background: var(--color-neutral-200);
    color: var(--color-neutral-800);
}
.test-tag.is-required {
    background: var(--color-accent-100);
    color: var(--color-accent-700);
}
.test-tag.is-optional {
    background: var(--color-sun-100);
    color: var(--color-neutral-800);
}
.test-tag.is-best {
    min-width: 0;
    background: var(--color-accent);
    color: #fff;
}
</style>
