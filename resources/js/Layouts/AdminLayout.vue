<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import BrandMark from '@/Components/BrandMark.vue';

// Admin pages get their own frame: a dark sidebar of every table and no
// student chrome. Each page passes `nav` from App\Admin\Registry.
const page = usePage();
const nav = computed(() => page.props.nav || []);
const account = computed(() => page.props.account);
const status = computed(() => page.props.flash?.status);
const navOpen = ref(false);
watch(() => page.url, () => (navOpen.value = false));

const path = computed(() => page.url.split('?')[0]);
const current = (href) => (href === '/admin' ? path.value === '/admin' : path.value === href || path.value.startsWith(href + '/'));
const link = (href) =>
    'relative block rounded-[8px] px-3 py-[6px] text-[13.5px] hover:no-underline ' +
    (current(href)
        ? 'bg-white/12 font-semibold text-white before:absolute before:inset-y-[6px] before:-left-3 before:w-[3px] before:rounded-r before:bg-sun'
        : 'text-white/70 hover:bg-white/8 hover:text-white');
</script>

<template>
    <div class="min-h-screen bg-bg lg:flex">
        <!-- phones and tablets: a top bar that opens the sidebar -->
        <header class="sticky top-0 z-40 flex h-14 items-center gap-3 bg-night px-4 text-white lg:hidden">
            <button type="button" class="rounded-[8px] px-2 py-1 text-lg hover:bg-white/10" :aria-expanded="navOpen" aria-label="Menu" @click="navOpen = !navOpen">☰</button>
            <Link href="/admin" class="text-[17px] text-white hover:text-white hover:no-underline"><BrandMark on-dark :size="22" /></Link>
            <span class="rounded-full bg-sun px-2 py-[2px] font-heading text-[11px] font-bold text-ink">Admin</span>
        </header>

        <aside
            class="fixed inset-y-0 left-0 z-50 w-[248px] flex-none flex-col bg-night text-white lg:sticky lg:top-0 lg:flex lg:h-screen"
            :class="navOpen ? 'flex' : 'hidden'"
        >
            <div class="flex items-center gap-2 px-5 pt-5 pb-4">
                <Link href="/admin" class="text-[16px] text-white hover:text-white hover:no-underline"><BrandMark on-dark :size="24" /></Link>
            </div>
            <div class="px-5 pb-3">
                <span class="rounded-full bg-sun px-2 py-[2px] font-heading text-[11px] font-bold text-ink">Admin</span>
            </div>

            <nav class="min-h-0 flex-1 overflow-y-auto px-5 pb-6" aria-label="Admin">
                <Link href="/admin" :class="link('/admin')">Dashboard</Link>
                <div v-for="g in nav" :key="g.group" class="mt-5">
                    <div class="mb-1 px-3 font-heading text-[11px] font-bold tracking-[0.08em] text-white/45 uppercase">{{ g.group }}</div>
                    <Link v-for="item in g.items" :key="item.slug" :href="`/admin/${item.slug}`" :class="link(`/admin/${item.slug}`)">
                        {{ item.label }}
                    </Link>
                </div>
            </nav>

            <div class="border-t border-white/10 px-5 py-4 text-[13px]">
                <div v-if="account" class="mb-2 truncate text-white/60">{{ account.name }}</div>
                <Link href="/" class="font-semibold text-white hover:text-sun hover:no-underline">&larr; Back to the site</Link>
            </div>
        </aside>
        <div v-if="navOpen" class="fixed inset-0 z-40 bg-black/30 lg:hidden" @click="navOpen = false"></div>

        <main class="min-w-0 flex-1 px-4 pt-6 pb-16 sm:px-8 lg:pt-8">
            <div class="mx-auto max-w-[1240px]">
                <div v-if="status" role="status" class="mb-4 rounded-sm border border-accent-300 bg-accent-100 px-4 py-2 text-[13.5px]">{{ status }}</div>
                <slot />
            </div>
        </main>
    </div>
</template>
