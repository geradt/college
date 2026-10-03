<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import SectorBadge from '@/Components/SectorBadge.vue';
import { num, usd, useFlorida } from '@/composables/useFlorida';

const props = defineProps({ collegeId: { type: String, required: true } });

const {
    college, degreesAt, signedIn, home, milesFromHome, tuitionLabel,
    admitParagraph, costParagraph, isSavedCollege, toggleSaveCollege,
} = useFlorida();

const c = computed(() => college(props.collegeId));
const saved = computed(() => isSavedCollege(props.collegeId));
const mine = computed(() => degreesAt(props.collegeId));
const degQuery = ref('');
const shown = computed(() => {
    const k = degQuery.value.trim().toLowerCase();
    return k ? mine.value.filter((d) => `${d.name} ${d.field} ${d.credential}`.toLowerCase().includes(k)) : mine.value;
});

const facts = computed(() => [
    { k: 'Where', v: c.value.city + ', FL' },
    { k: 'From home', v: signedIn.value ? `${milesFromHome(c.value)} mi from ${home.value.city}` : '—' },
    { k: 'Students', v: num(c.value.students) },
    { k: 'Setting', v: c.value.setting },
    { k: tuitionLabel(c.value), v: usd(c.value.tuition) + ' / year' },
    { k: 'Admissions', v: c.value.admit },
]);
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
            </div>
            <div>
                <div v-for="f in facts" :key="f.k" class="flex justify-between gap-3 border-b border-divider py-2">
                    <span class="muted text-[11px] tracking-[0.02em]">{{ f.k }}</span>
                    <span class="text-right font-heading text-[13.5px] font-semibold">{{ f.v }}</span>
                </div>
            </div>
        </div>

        <div class="my-[22px] grid auto-rows-[200px] grid-cols-2 gap-2 md:grid-cols-4">
            <figure class="grayscale-photo col-span-2 m-0 h-full">
                <img src="/images/campus-reference.jpg" alt="Campus reference photograph" class="size-full object-cover" />
            </figure>
            <div v-for="label in ['dorm room photo', 'the town nearby']" :key="label" class="ph flex h-full items-end p-[10px]">
                <span class="bg-bg px-[6px] py-[3px] font-mono text-[10.5px]">{{ label }}</span>
            </div>
            <div class="ph col-span-2 flex h-full items-end p-[10px] md:col-span-4">
                <span class="bg-bg px-[6px] py-[3px] font-mono text-[10.5px]">campus video tour — full width</span>
            </div>
        </div>

        <div class="grid grid-cols-[repeat(auto-fit,minmax(280px,1fr))] gap-8 border-t border-divider pt-[22px]">
            <div>
                <h3 class="mb-2">Living there</h3>
                <p class="mb-[14px] text-sm leading-[1.6]">{{ c.housing }}</p>
                <h3 class="mt-[18px] mb-2">Getting in</h3>
                <p class="m-0 text-sm leading-[1.6]">{{ admitParagraph(c) }}</p>
                <h3 class="mt-[18px] mb-2">Paying for it</h3>
                <p class="m-0 text-sm leading-[1.6]">{{ costParagraph(c) }}</p>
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
                    </span>
                    <span class="muted text-xs whitespace-nowrap">{{ d.field }}</span>
                </Link>
            </div>
        </div>
    </div>
</template>
