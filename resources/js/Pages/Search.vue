<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import SectorBadge from '@/Components/SectorBadge.vue';
import { num, orUnknown, outlookLabel, useFlorida } from '@/composables/useFlorida';

const props = defineProps({
    q: { type: String, required: true },
    results: { type: Object, required: true },
    from: { type: String, default: '/' },
});

const { college, degree, career, careerPay, hasPay, payWhere } = useFlorida();

// only groups that actually matched
const groups = computed(() =>
    [
        {
            label: 'Campuses',
            items: props.results.colleges.map(college).filter(Boolean).map((c) => ({
                id: c.id, title: c.name, sub: `${c.city} · ${num(c.enrollment)} students`, college: c, kind: 'campus', href: `/colleges/${c.id}`,
            })),
        },
        {
            label: 'Degrees',
            items: props.results.degrees.map(degree).filter(Boolean).map((d) => ({
                id: d.id, title: `${d.name} ${d.credential}`, sub: `${d.field} · ${orUnknown(d.years)} · ${d.colleges.length} campuses`, kind: 'degree', href: `/degrees/${d.id}`,
            })),
        },
        {
            label: 'Careers',
            items: props.results.careers.map(career).filter(Boolean).map((c) => ({
                id: c.id, title: c.title, sub: `${careerPay(c).replace(' (US)', '')}${hasPay(c) ? ' ' + payWhere(c) : ''} · ${outlookLabel(c)}`, kind: 'career', href: `/careers/${c.id}`,
            })),
        },
    ].filter((g) => g.items.length),
);
const total = computed(() => groups.value.reduce((n, g) => n + g.items.length, 0));
const suggestions = ['Nursing', 'Engineering', 'Tampa', 'Software'];
const trySuggestion = (t) => router.get('/search', { q: t, from: props.from }, { replace: true });
</script>

<template>
    <Head :title="`Search: ${q}`" />
    <div class="mx-auto max-w-[1000px] px-5 pt-[30px] pb-[60px]">
        <div class="mb-[22px] flex flex-wrap items-baseline gap-[10px]">
            <h1 class="m-0 text-[28px]">{{ total ? total + (total === 1 ? ' result' : ' results') : 'No results' }}</h1>
            <span class="muted text-sm">for “{{ q }}”</span>
        </div>

        <div v-for="g in groups" :key="g.label" class="mb-[26px]">
            <div class="mb-1 flex items-baseline justify-between gap-3 border-b border-divider pb-[7px]">
                <span class="font-heading text-[13px] font-bold text-accent">{{ g.label }}</span>
                <span class="muted text-xs">{{ g.items.length }} {{ g.items.length === 1 ? 'match' : 'matches' }}</span>
            </div>
            <Link
                v-for="it in g.items"
                :key="it.id"
                :href="it.href"
                class="rowlink grid w-full grid-cols-[minmax(0,1fr)_auto] items-center gap-4 border-b border-divider py-[11px] pr-[10px] pl-2 text-left text-ink hover:text-ink hover:no-underline"
            >
                <span class="min-w-0">
                    <span class="block font-heading text-[15.5px] font-semibold">{{ it.title }}</span>
                    <span class="mt-[2px] flex flex-wrap items-center gap-[7px]">
                        <SectorBadge v-if="it.college" :college="it.college" />
                        <span class="muted text-[12.5px]">{{ it.sub }}</span>
                    </span>
                </span>
                <span class="muted text-[13px] whitespace-nowrap">{{ it.kind }} &rarr;</span>
            </Link>
        </div>

        <div v-if="!total" class="rounded-md border border-divider bg-white p-[26px]">
            <p class="mb-[6px] text-[15px] leading-[1.55]">
                Nothing matched that. Try a job title like <strong>nurse</strong>, a subject like <strong>engineering</strong>, or a city like <strong>Tampa</strong>.
            </p>
            <div class="mt-[14px] flex flex-wrap gap-2">
                <button v-for="t in suggestions" :key="t" type="button" class="btn btn-secondary text-[13px]" @click="trySuggestion(t)">{{ t }}</button>
            </div>
        </div>
    </div>
</template>
