<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import SectorBadge from '@/Components/SectorBadge.vue';
import { num, usd, useFlorida } from '@/composables/useFlorida';

const { account, college, home, milesFromHome, degreesAt, toggleSaveCollege, admitLine } = useFlorida();

// closest to home first
const saved = computed(() =>
    account.value.savedColleges
        .map(college)
        .filter(Boolean)
        .sort((a, b) => milesFromHome(a) - milesFromHome(b)),
);
</script>

<template>
    <Head title="Saved campuses" />
    <div class="mx-auto max-w-[1000px] px-5 pt-[30px] pb-[60px]">
        <h1 class="mb-[6px] text-[30px]">{{ saved.length ? `${saved.length} saved campuses` : 'No saved campuses yet' }}</h1>
        <p class="muted mb-[22px] max-w-[42em] text-[15px] leading-[1.55]">
            {{ saved.length
                ? 'Your shortlist, closest to home first. Removing one here does not remove it from the map.'
                : 'Open any campus and press Save to start a shortlist you can compare later.' }}
        </p>

        <div v-if="!saved.length" class="rounded-md border border-divider bg-white p-[26px]">
            <p class="mb-[14px] text-[15px]">Start with the map — open a campus that looks interesting and press Save.</p>
            <Link href="/map" class="btn btn-primary hover:text-white hover:no-underline">Open the campus map</Link>
        </div>

        <div v-for="c in saved" :key="c.id" class="mb-[10px] rounded-md border border-divider bg-white px-[18px] py-4">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-[9px]">
                        <span class="font-heading text-[18px] font-bold">{{ c.name }}</span>
                        <SectorBadge :college="c" />
                    </div>
                    <div class="muted mt-[3px] text-[13px]">
                        {{ milesFromHome(c) }} mi from {{ home.city }} &middot; {{ num(c.enrollment) }} students &middot; {{ usd(c.tuition) }} / yr
                    </div>
                </div>
                <div class="flex flex-none gap-2">
                    <Link :href="`/colleges/${c.id}`" class="btn btn-secondary text-[13px] hover:no-underline">Open</Link>
                    <button type="button" class="btn btn-ghost text-[13px]" @click="toggleSaveCollege(c.id)">Remove</button>
                </div>
            </div>
            <div class="muted mt-3 flex flex-wrap gap-[18px] border-t border-divider pt-[10px] text-[12.5px]">
                <span>{{ admitLine(c) }}</span>
                <span>{{ degreesAt(c.id).length }} degrees offered</span>
            </div>
        </div>
    </div>
</template>
