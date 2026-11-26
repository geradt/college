<script setup>
import { Link } from '@inertiajs/vue3';
import BrandMark from '@/Components/BrandMark.vue';

defineProps({
    signedIn: { type: Boolean, required: true },
    // the account menu entries, reused as "Your stuff" links
    menu: { type: Array, required: true },
});

const explore = [
    { label: 'Campus map', href: '/map' },
    { label: 'Degrees', href: '/degrees' },
    { label: 'Careers', href: '/careers' },
];
const linkClass = 'py-1 text-[15px] font-semibold text-white hover:text-accent-300 hover:no-underline';
</script>

<template>
    <footer class="mt-auto pt-[72px]">
        <div class="relative overflow-hidden bg-night text-white">
            <svg aria-hidden="true" viewBox="0 0 1200 60" preserveAspectRatio="none" class="absolute -top-px left-0 block h-11 w-full">
                <path d="M0 0h1200v22c-100 24-200 24-300 0s-200-24-300 0-200 24-300 0S100-2 0 22Z" fill="var(--color-bg)" />
            </svg>
            <svg aria-hidden="true" viewBox="0 0 200 200" class="pointer-events-none absolute top-10 -right-[60px] size-[220px] opacity-90">
                <circle cx="100" cy="100" r="54" fill="var(--color-sun)" />
                <g stroke="var(--color-sun)" stroke-width="8" stroke-linecap="round"><path d="M100 26V8" /><path d="M26 100H8" /><path d="M48 48 35 35" /><path d="M152 48l13-13" /><path d="M48 152l-13 13" /></g>
            </svg>

            <div class="relative mx-auto flex w-full max-w-[1280px] flex-wrap gap-x-14 gap-y-9 px-5 pt-[76px] pb-7">
                <div class="mr-auto max-w-[440px] min-w-0 flex-[1_1_320px]">
                    <div class="mb-[14px] text-[24px]"><BrandMark on-dark :size="34" /></div>
                    <p class="mb-5 text-base leading-normal text-[#d6e4e8]">
                        Florida's public and private colleges and universities, in one place. Figure out what you want to do, then find the
                        campus that gets you there.
                    </p>
                    <Link v-if="!signedIn" href="/register" class="btn btn-sun shadow-[0_3px_0_var(--color-orange)] hover:no-underline">Create free account &rarr;</Link>
                </div>
                <div class="flex flex-wrap gap-14 pr-[clamp(0px,12vw,160px)]">
                    <nav class="flex min-w-[140px] flex-col gap-1" aria-label="Explore">
                        <div class="mb-2 font-heading text-[13px] font-extrabold tracking-[0.06em] text-sun uppercase">Explore</div>
                        <Link v-for="l in explore" :key="l.href" :href="l.href" :class="linkClass">{{ l.label }}</Link>
                    </nav>
                    <nav class="flex min-w-[140px] flex-col gap-1" aria-label="Your stuff">
                        <div class="mb-2 font-heading text-[13px] font-extrabold tracking-[0.06em] text-sun uppercase">Your stuff</div>
                        <template v-if="signedIn">
                            <Link v-for="m in menu" :key="m.href" :href="m.href" :class="linkClass">{{ m.label }}</Link>
                        </template>
                        <template v-else>
                            <Link href="/login" :class="linkClass">Log in</Link>
                            <Link href="/register" :class="linkClass">Create an account</Link>
                        </template>
                    </nav>
                </div>
            </div>
            <div class="relative z-[1] mx-auto flex w-full max-w-[1280px] flex-wrap justify-between gap-3 border-t border-white/15 px-5 pt-[18px] pb-7 text-[13px] text-[#a9c1c8]">
                <span>Made for Florida high schoolers. Not affiliated with any college.</span>
                <span>Pay and program data are estimates. Always check with the school. </span>
                <nav class="flex gap-4" aria-label="Legal">
                    <Link href="/privacy" class="text-[#a9c1c8] underline hover:text-white">Privacy</Link>
                    <Link href="/terms" class="text-[#a9c1c8] underline hover:text-white">Terms</Link>
                    <Link href="/credits" class="text-[#a9c1c8] underline hover:text-white">Photo credits</Link>
                </nav>
            </div>
        </div>
    </footer>
</template>
