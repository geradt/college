<script setup>
const perks = [
    { k: 'Save campuses and degrees', v: 'Keep a shortlist you can come back to.' },
    { k: 'Pick a plan', v: 'One degree at one school, with the steps to get there.' },
    { k: 'See distance from home', v: 'Every campus, measured from your town.' },
];
</script>

<template>
    <aside class="relative overflow-hidden rounded-lg bg-accent px-[26px] pt-7 pb-[30px] text-white">
        <svg aria-hidden="true" viewBox="0 0 200 200" class="pointer-events-none absolute -top-[60px] -right-[60px] size-[190px]">
            <circle cx="100" cy="100" r="52" fill="var(--color-sun)" />
            <g stroke="var(--color-sun)" stroke-width="9" stroke-linecap="round"><path d="M100 30V12" /><path d="M100 170v18" /><path d="M30 100H12" /><path d="M170 100h18" /><path d="M50 50 37 37" /><path d="M150 150l13 13" /><path d="M150 50l13-13" /><path d="M50 150l-13 13" /></g>
        </svg>
        <div class="relative mb-4 inline-flex rounded-full bg-white/15 px-3 py-[5px] font-heading text-xs font-bold tracking-[0.06em] uppercase">What an account gets you</div>
        <div v-for="p in perks" :key="p.k" class="relative flex items-start gap-3 py-[10px]">
            <span class="mt-px grid size-6 flex-none place-items-center rounded-full bg-sun text-[13px] font-extrabold text-ink" aria-hidden="true">&#10003;</span>
            <span>
                <span class="block font-heading text-base font-bold">{{ p.k }}</span>
                <span class="mt-[2px] block text-sm leading-[1.45] text-white/90">{{ p.v }}</span>
            </span>
        </div>
        <div class="relative mt-[14px] border-t border-white/20 pt-[14px] text-[13px] leading-normal text-white">
            Always free. Nothing you save is shared with a college, and we never sell it.
        </div>
    </aside>
</template>
