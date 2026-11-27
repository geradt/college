<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { listReturn } from '@/composables/useListState';
import { outlookLabel, useFlorida } from '@/composables/useFlorida';

const props = defineProps({
    careerId: { type: String, required: true },
    desc: { type: String, default: '' },
    day: { type: String, default: '' },
    whys: { type: Object, default: () => ({}) },
});

const { career, degreesFor, careerPay, hasPay, payWhere, usPay, hourly } = useFlorida();
const c = computed(() => career(props.careerId));
const ways = computed(() => degreesFor(props.careerId));
const facts = computed(() => [
    {
        k: hasPay(c.value) ? `Typical pay ${payWhere(c.value)}` + (c.value.payYear ? ` (${c.value.payYear})` : '') : 'Typical pay',
        v: careerPay(c.value).replace(' (US)', ''),
        note: c.value.payHourly
            ? `Estimated for full-time work. The BLS reports this job by the hour (${hourly(c.value.payLow)} to ${hourly(c.value.payHigh)}), and many people in it work part-time or project to project.`
            : usPay(c.value)
            ? "The BLS doesn't publish Florida pay for this job, so this is the national figure."
            : null,
    },
    { k: c.value.outlookNote ? `Outlook · ${c.value.outlookNote}` : 'Outlook', v: outlookLabel(c.value) },
    { k: 'Ways in', v: ways.value.length + ' degrees' },
]);

// back to the list as it was left: same sort, filters and rows, with this one highlighted
const back = computed(() => listReturn('careers', '/careers', props.careerId));
</script>

<template>
    <Head :title="c.title" />
    <div class="mx-auto max-w-[1000px] px-5 pt-5">
        <Link :href="back.url" class="btn btn-ghost mb-[14px] pl-0 hover:no-underline" @click="back.mark()">&larr; All careers</Link>
        <div class="kicker mb-[10px]">A job you could have</div>
        <h1 class="mb-[14px] text-[clamp(36px,6vw,64px)] leading-[0.98] tracking-[-0.03em]">{{ c.title }}</h1>
        <p class="mb-5 max-w-[36em] text-[18px] leading-normal">{{ desc }}</p>
        <div class="grid grid-cols-[repeat(auto-fit,minmax(160px,1fr))] gap-2">
            <div v-for="f in facts" :key="f.k" class="rounded-md border border-divider bg-white p-4">
                <div class="font-heading text-[22px] leading-[1.05] font-extrabold">{{ f.v }}</div>
                <div class="muted mt-[5px] text-[11px] tracking-[0.02em]">{{ f.k }}</div>
                <div v-if="f.note" class="muted mt-[6px] text-[11px] leading-snug">{{ f.note }}</div>
            </div>
        </div>
        <h2 class="mt-[26px] mb-[10px] text-[25px]">What the day is like</h2>
        <p class="mb-2 max-w-[38em] text-[15px] leading-[1.6]">{{ day }}</p>
        <hr class="hr mt-[26px] mb-4" />
        <h2 class="mb-3 text-[25px]">How you get there</h2>
        <p v-if="!ways.length" class="text-[14px] leading-[1.6]">
            None of the degrees on this site is mapped to this job yet. It usually takes a degree in a related field, on-the-job training or a license.
        </p>
        <Link
            v-for="d in ways"
            :key="d.id"
            :href="`/degrees/${d.id}`"
            class="rowlink mb-2 grid w-full grid-cols-[minmax(0,1fr)_auto] items-center gap-6 rounded-md border border-divider px-5 py-4 text-left text-ink hover:text-ink hover:no-underline"
        >
            <span>
                <span class="block font-heading text-[18px] font-extrabold">{{ d.name }} <span class="muted text-[13px]">{{ d.credential }}</span></span>
                <span class="mt-[3px] block text-[13.5px] leading-[1.45] opacity-70">{{ whys[d.id] }}</span>
            </span>
            <span class="text-right text-[12.5px] whitespace-nowrap opacity-70">{{ d.colleges.length }} campuses</span>
        </Link>
        <div class="h-10"></div>
    </div>
</template>
