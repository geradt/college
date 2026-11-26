<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    users: { type: Object, required: true },
    signups: { type: Array, required: true },
    popular: { type: Object, required: true },
    tasks: { type: Array, required: true },
    gradYears: { type: Array, required: true },
    tables: { type: Array, required: true },
    sectors: { type: Array, required: true },
    sectorColours: { type: Object, required: true },
    gaps: { type: Array, required: true },
});

const n = (v) => Number(v).toLocaleString();
const people = (c) => `${n(c)} ${c === 1 ? 'user' : 'users'}`;
const pct = (part, whole) => (whole ? Math.round((part / whole) * 100) + '%' : '—');

const tiles = computed(() => [
    { k: 'Users', v: n(props.users.total), note: `${n(props.users.admins)} ${props.users.admins === 1 ? 'admin' : 'admins'}` },
    { k: 'New this week', v: n(props.users.week), note: `${n(props.users.month)} in the last 30 days` },
    { k: 'Picked a school', v: pct(props.users.withSchool, props.users.total), note: people(props.users.withSchool) },
    { k: 'Saved something', v: pct(props.users.savedAny, props.users.total), note: people(props.users.savedAny) },
    { k: 'Set a plan', v: pct(props.users.withPlan, props.users.total), note: people(props.users.withPlan) },
]);

const emails = computed(() => [
    { label: 'Deadline reminders', count: props.users.deadlines },
    { label: 'Open houses', count: props.users.openHouses },
]);

const TASK_LABELS = { bright: 'Check Bright Futures', visit: 'Visit a campus', courses: 'Line up courses', talk: 'Talk to someone in the job', apply: 'Note application deadlines' };

// one series, one hue: bar height is the week's count
const maxSignups = computed(() => Math.max(1, ...props.signups.map((s) => s.count)));
const weekLabel = (iso) => new Date(iso + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric' });

const max = (list) => Math.max(1, ...list.map((r) => Number(r.count)));
const lists = computed(() => [
    { title: 'Most saved colleges', rows: props.popular.colleges, href: (r) => `/admin/colleges/${r.id}/edit` },
    { title: 'Most saved degrees', rows: props.popular.degrees, href: (r) => `/admin/degrees/${r.id}/edit` },
    { title: 'Most common plans', rows: props.popular.plans, href: (r) => `/admin/degrees/${r.id}/edit` },
]);
const groups = computed(() => {
    const out = {};
    for (const t of props.tables) (out[t.group] ||= []).push(t);
    return out;
});
const collegeTotal = computed(() => props.sectors.reduce((a, s) => a + Number(s.count), 0));
</script>

<template>
    <Head title="Dashboard · Admin" />
    <h1 class="mb-5 text-[28px]">Dashboard</h1>

    <h2 class="mb-3 text-[18px]">Users</h2>
    <div class="mb-6 grid grid-cols-[repeat(auto-fill,minmax(170px,1fr))] gap-3">
        <div v-for="t in tiles" :key="t.k" class="rounded-md border border-divider bg-white p-4">
            <div class="muted text-[12.5px]">{{ t.k }}</div>
            <div class="mt-1 font-heading text-[28px] font-extrabold">{{ t.v }}</div>
            <div class="muted text-xs">{{ t.note }}</div>
        </div>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-[2fr_1fr]">
        <section class="rounded-md border border-divider bg-white p-4">
            <h3 class="mb-3 text-[15px]">Sign-ups per week</h3>
            <div class="flex h-[150px] items-end gap-[2px]" role="img" :aria-label="`Sign-ups per week for the last ${signups.length} weeks`">
                <div v-for="s in signups" :key="s.week" class="group relative flex h-full flex-1 flex-col justify-end">
                    <div
                        class="min-h-[2px] rounded-t-[4px] bg-accent"
                        :class="s.count ? '' : 'bg-neutral-300'"
                        :style="{ height: (s.count / maxSignups) * 100 + '%' }"
                    ></div>
                    <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 hidden -translate-x-1/2 rounded-sm bg-ink px-2 py-1 text-xs whitespace-nowrap text-white group-hover:block">
                        Week of {{ weekLabel(s.week) }}: {{ s.count }}
                    </div>
                </div>
            </div>
            <div class="muted mt-1 flex justify-between text-[11px]">
                <span>{{ weekLabel(signups[0].week) }}</span>
                <span>This week</span>
            </div>
            <table class="sr-only">
                <tr v-for="s in signups" :key="s.week"><td>{{ s.week }}</td><td>{{ s.count }}</td></tr>
            </table>
        </section>

        <section class="rounded-md border border-divider bg-white p-4">
            <h3 class="mb-3 text-[15px]">Emails turned on</h3>
            <div v-for="e in emails" :key="e.label" class="flex justify-between border-b border-divider py-2 text-[13.5px]">
                <span>{{ e.label }}</span>
                <span class="font-semibold">{{ n(e.count) }} <span class="muted font-normal">· {{ pct(e.count, users.total) }}</span></span>
            </div>
            <h3 class="mt-4 mb-2 text-[15px]">Graduating class</h3>
            <div v-if="!gradYears.length" class="muted text-[13px]">Nobody has picked one yet.</div>
            <div v-for="g in gradYears" :key="g.label" class="flex justify-between py-1 text-[13.5px]">
                <span>Class of {{ g.label }}</span>
                <span class="font-semibold">{{ n(g.count) }}</span>
            </div>
        </section>
    </div>

    <div class="mb-8 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <section v-for="l in lists" :key="l.title" class="rounded-md border border-divider bg-white p-4">
            <h3 class="mb-3 text-[15px]">{{ l.title }}</h3>
            <div v-if="!l.rows.length" class="muted text-[13px]">Nothing yet.</div>
            <Link v-for="r in l.rows" :key="r.id" :href="l.href(r)" class="rowlink -mx-2 block rounded-sm px-2 py-[5px] text-[13px] no-underline" :title="`${r.label}: ${r.count}`">
                <span class="flex justify-between gap-2"><span class="truncate">{{ r.label }}</span><span class="font-semibold">{{ r.count }}</span></span>
                <span class="mt-1 block h-[6px] rounded-[4px] bg-accent" :style="{ width: (r.count / max(l.rows)) * 100 + '%' }"></span>
            </Link>
        </section>
        <section class="rounded-md border border-divider bg-white p-4">
            <h3 class="mb-3 text-[15px]">Plan tasks ticked</h3>
            <div v-for="t in tasks" :key="t.task" class="py-[5px] text-[13px]" :title="`${TASK_LABELS[t.task]}: ${t.count}`">
                <span class="flex justify-between gap-2"><span class="truncate">{{ TASK_LABELS[t.task] }}</span><span class="font-semibold">{{ t.count }}</span></span>
                <span class="mt-1 block h-[6px] rounded-[4px] bg-neutral-200"><span v-if="t.count" class="block h-full rounded-[4px] bg-accent" :style="{ width: (t.count / max(tasks)) * 100 + '%' }"></span></span>
            </div>
        </section>
    </div>

    <h2 class="mb-3 text-[18px]">Data</h2>
    <div class="mb-6 grid gap-4 lg:grid-cols-[1fr_1fr]">
        <section class="rounded-md border border-divider bg-white p-4">
            <h3 class="mb-1 text-[15px]">Missing facts</h3>
            <p class="muted mb-3 text-xs">The site shows these as Unknown.</p>
            <Link v-for="g in gaps" :key="g.label" :href="`/admin/${g.slug}`" class="rowlink -mx-2 flex justify-between gap-3 rounded-sm px-2 py-[6px] text-[13.5px] no-underline">
                <span>{{ g.label }}</span>
                <span class="whitespace-nowrap"><span class="font-semibold">{{ n(g.count) }}</span> <span class="muted">of {{ n(g.of) }}</span></span>
            </Link>
        </section>
        <section class="rounded-md border border-divider bg-white p-4">
            <h3 class="mb-3 text-[15px]">Colleges by sector</h3>
            <div v-for="s in sectors" :key="s.id" class="py-[5px] text-[13px]" :title="`${s.label}: ${s.count}`">
                <span class="flex justify-between gap-2">
                    <span class="flex items-center gap-2"><span class="size-[10px] rounded-full" :style="{ background: (sectorColours[s.id] || sectorColours.default).color }"></span>{{ s.label }}</span>
                    <span class="font-semibold">{{ s.count }} <span class="muted font-normal">· {{ pct(s.count, collegeTotal) }}</span></span>
                </span>
            </div>
        </section>
    </div>

    <section class="rounded-md border border-divider bg-white p-4">
        <h3 class="mb-3 text-[15px]">Rows by table</h3>
        <div class="grid gap-x-8 gap-y-4 sm:grid-cols-2 xl:grid-cols-3">
            <div v-for="(items, group) in groups" :key="group">
                <div class="kicker mb-1 font-heading font-bold uppercase">{{ group }}</div>
                <Link v-for="t in items" :key="t.slug" :href="`/admin/${t.slug}`" class="rowlink -mx-2 flex justify-between rounded-sm px-2 py-[4px] text-[13.5px] no-underline">
                    <span>{{ t.label }}</span>
                    <span class="font-semibold">{{ n(t.count) }}</span>
                </Link>
            </div>
        </div>
    </section>
</template>
