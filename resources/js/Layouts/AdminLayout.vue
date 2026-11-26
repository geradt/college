<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import BrandMark from '@/Components/BrandMark.vue';

// Admin pages get their own frame: a sidebar of every table and no student
// chrome. Each page passes `nav` from App\Admin\Registry.
const page = usePage();
const nav = computed(() => page.props.nav || []);
const account = computed(() => page.props.account);
const status = computed(() => page.props.flash?.status);
const navOpen = ref(false);
watch(() => page.url, () => (navOpen.value = false));

const current = (href) => page.url === href || page.url.startsWith(href + '/') || page.url.startsWith(href + '?');
</script>

<template>
    <div class="min-h-screen bg-bg">
        <header class="sticky top-0 z-40 flex h-14 items-center gap-3 border-b border-divider bg-bg/95 px-4 backdrop-blur">
            <button type="button" class="btn btn-ghost lg:hidden" :aria-expanded="navOpen" aria-label="Tables" @click="navOpen = !navOpen">☰</button>
            <Link href="/admin" class="flex items-center gap-2 font-heading font-extrabold text-ink no-underline">
                <BrandMark :size="24" class="hidden sm:flex" />
                <span class="chip">Admin</span>
            </Link>
            <span class="flex-1"></span>
            <span v-if="account" class="muted hidden text-[13px] sm:inline">{{ account.name }}</span>
            <Link href="/" class="btn btn-ghost text-[13px]">Back to the site</Link>
        </header>

        <div class="mx-auto flex max-w-[1400px]">
            <nav
                class="fixed inset-y-14 left-0 z-30 w-[230px] flex-none overflow-y-auto border-r border-divider bg-bg px-3 py-4 lg:sticky lg:top-14 lg:block lg:h-[calc(100vh-3.5rem)]"
                :class="navOpen ? 'block' : 'hidden'"
                aria-label="Admin"
            >
                <Link href="/admin" class="rowlink block rounded-sm px-3 py-[6px] text-[13.5px] font-semibold" :class="page.url === '/admin' ? 'bg-accent-100' : ''">
                    Dashboard
                </Link>
                <div v-for="g in nav" :key="g.group" class="mt-4">
                    <div class="kicker mb-1 px-3 font-heading font-bold uppercase">{{ g.group }}</div>
                    <Link
                        v-for="item in g.items"
                        :key="item.slug"
                        :href="`/admin/${item.slug}`"
                        class="rowlink block rounded-sm px-3 py-[5px] text-[13.5px]"
                        :class="current(`/admin/${item.slug}`) ? 'bg-accent-100 font-semibold' : ''"
                    >
                        {{ item.label }}
                    </Link>
                </div>
            </nav>

            <main class="min-w-0 flex-1 px-4 pt-6 pb-16 sm:px-6">
                <div v-if="status" role="status" class="mb-4 rounded-sm border border-accent-300 bg-accent-100 px-4 py-2 text-[13.5px]">{{ status }}</div>
                <slot />
            </main>
        </div>
    </div>
</template>
