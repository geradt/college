<script setup>
import { computed, defineComponent, h } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import BrandMark from '@/Components/BrandMark.vue';
import SiteFooter from '@/Components/SiteFooter.vue';

// Its own light frame instead of AppLayout: an error can happen before the
// catalog the full layout needs has loaded.
defineOptions({ layout: defineComponent((_, { slots }) => () => h('div', slots.default())) });

const props = defineProps({ status: { type: Number, required: true } });
const signedIn = computed(() => !!usePage().props.account);

const COPY = {
    404: { title: "We can't find that page.", body: 'The link may be old, or the page may have moved. Try one of these instead.' },
    403: { title: "That page isn't open to you.", body: "You're signed in, but this part of the site is for the people who run it." },
    429: { title: 'Slow down a little.', body: 'That was a lot of requests in a short time. Wait a minute, then try again.' },
    500: { title: 'Something broke on our end.', body: "It's not you. The error was logged, and trying again in a minute often works." },
    503: { title: "We'll be right back.", body: 'The site is down for a few minutes of maintenance. Check back soon.' },
};
const copy = computed(() => COPY[props.status] ?? COPY[500]);

const yourStuff = [
    { label: 'Saved campuses', href: '/saved/colleges' },
    { label: 'Saved degrees', href: '/saved/degrees' },
    { label: 'My plan', href: '/plan' },
    { label: 'Account settings', href: '/settings' },
];

const links = [
    { label: 'Find a campus', href: '/map', note: 'Every Florida college on one map' },
    { label: 'Browse degrees', href: '/degrees', note: 'What you can study, and how long it takes' },
    { label: 'Explore careers', href: '/careers', note: 'Jobs, pay and the degrees that lead there' },
];
</script>

<template>
    <Head :title="copy.title" />
    <div class="flex min-h-screen flex-col bg-bg text-ink">
        <header class="border-b border-divider">
            <div class="mx-auto flex max-w-[1280px] items-center px-5 py-3">
                <Link href="/" class="text-[20px] text-ink hover:text-ink hover:no-underline" aria-label="Florida Career Paths home"><BrandMark /></Link>
            </div>
        </header>

        <main class="mx-auto w-full max-w-[760px] px-5 pt-16">
            <p class="kicker mb-2 font-heading font-bold">Error {{ status }}</p>
            <h1 class="mb-3 text-[clamp(32px,5vw,48px)]">{{ copy.title }}</h1>
            <p class="muted mb-8 max-w-[34em] text-[16px] leading-[1.6]">{{ copy.body }}</p>

            <div v-if="status !== 503" class="grid gap-3 sm:grid-cols-3">
                <Link v-for="l in links" :key="l.href" :href="l.href" class="lift block rounded-md border border-divider bg-white p-4 text-ink">
                    <span class="block font-heading text-[16px] font-bold">{{ l.label }} &rarr;</span>
                    <span class="muted mt-1 block text-[13px]">{{ l.note }}</span>
                </Link>
            </div>
            <Link href="/" class="btn btn-primary mt-8">Go to the homepage</Link>
        </main>

        <SiteFooter :signed-in="signedIn" :menu="yourStuff" />
    </div>
</template>
