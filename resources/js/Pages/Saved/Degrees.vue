<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { orUnknown, useFlorida } from '@/composables/useFlorida';

const { account, degree, payLine, toggleSaveDegree, togglePlan } = useFlorida();

const saved = computed(() => account.value.savedDegrees.map(degree).filter(Boolean));
const groups = computed(() => {
    const byField = {};
    saved.value.forEach((d) => (byField[d.field] ||= []).push(d));
    return Object.keys(byField)
        .sort()
        .map((label) => ({ label, items: byField[label] }));
});
const isPlan = (id) => account.value.planDegree === id;
</script>

<template>
    <Head title="Saved degrees" />
    <div class="mx-auto max-w-[1000px] px-5 pt-[30px] pb-[60px]">
        <h1 class="mb-[6px] text-[30px]">{{ saved.length ? `${saved.length} saved degrees` : 'No saved degrees yet' }}</h1>
        <p class="muted mb-[22px] max-w-[42em] text-[15px] leading-[1.55]">
            {{ saved.length
                ? 'Grouped by field. Set one as your plan and we will build a checklist around it.'
                : 'Open any degree and press Save to keep it here.' }}
        </p>

        <div v-if="!saved.length" class="rounded-md border border-divider bg-white p-[26px]">
            <p class="mb-[14px] text-[15px]">Browse the degrees and press Save on anything that sounds like you.</p>
            <Link href="/degrees" class="btn btn-primary hover:text-white hover:no-underline">See all degrees</Link>
        </div>

        <div v-for="g in groups" :key="g.label" class="mb-[26px]">
            <div class="mb-[10px] flex items-baseline justify-between gap-3 border-b border-divider pb-[7px]">
                <span class="font-heading text-[13px] font-bold text-accent">{{ g.label }}</span>
                <span class="muted text-xs">{{ g.items.length }} {{ g.items.length === 1 ? 'degree' : 'degrees' }}</span>
            </div>
            <div v-for="d in g.items" :key="d.id" class="mb-2 rounded-md border border-divider bg-white px-[18px] py-[15px]">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="font-heading text-[17px] font-bold">{{ d.name }} <span class="muted text-[13px]">{{ d.credential }}</span></div>
                        <div class="muted mt-[3px] text-[13px]">{{ orUnknown(d.years) }} &middot; {{ payLine(d) }} &middot; {{ d.colleges.length }} campuses</div>
                    </div>
                    <div class="flex flex-none flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="mini"
                            :class="{ 'is-on': isPlan(d.id) }"
                            :title="isPlan(d.id) ? 'Clear this as my plan' : `Make ${d.name} my plan`"
                            @click="togglePlan(d.id)"
                        >{{ isPlan(d.id) ? '✓ Your plan' : 'Make this my plan' }}</button>
                        <Link :href="`/degrees/${d.id}`" class="btn btn-secondary text-[13px] hover:no-underline">Open</Link>
                        <button type="button" class="btn btn-ghost text-[13px]" @click="toggleSaveDegree(d.id)">Remove</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
