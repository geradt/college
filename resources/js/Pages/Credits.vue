<script setup>
import { Head } from '@inertiajs/vue3';
import PhotoCredit from '@/Components/PhotoCredit.vue';

// Every campus photo, grouped by college, with the credit its licence asks
// for. Photos are shown under their own pages too; this is the full list.
defineProps({ photos: { type: Object, required: true } });
</script>

<template>
    <Head title="Photo credits" />
    <div class="mx-auto max-w-[820px] px-5 pt-[30px] pb-[60px]">
        <h1 class="mb-2 text-[30px]">Photo credits</h1>
        <p class="mb-6 max-w-[40em] text-[14px] leading-[1.6]">
            Campus photos come from Wikimedia Commons under Creative Commons or public domain licences, or from the
            college with its permission. Each one links to its licence and to the page it came from.
        </p>
        <section v-for="(list, college) in photos" :key="college" class="mb-5 border-b border-divider pb-4">
            <h2 class="mb-2 text-[17px]">{{ college }}</h2>
            <ul class="m-0 list-none p-0 text-[13px]">
                <li v-for="p in list" :key="p.sourceUrl || p.url" class="py-[3px]">
                    <span class="font-semibold">{{ p.caption || p.alt }}</span>
                    <PhotoCredit :photo="p" />
                </li>
            </ul>
        </section>
    </div>
</template>
