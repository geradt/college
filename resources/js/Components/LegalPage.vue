<script setup>
import { Head } from '@inertiajs/vue3';

// Shared frame for the Privacy Policy and Terms: title, last-updated date,
// a short summary box, then the sections in the default slot.
const props = defineProps({
    title: { type: String, required: true },
    updated: { type: String, required: true },
});
const date = new Date(props.updated + 'T00:00:00').toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
</script>

<template>
    <Head :title="title" />
    <article class="legal mx-auto max-w-[760px] px-5 pt-[30px] pb-[70px]">
        <h1 class="mb-2 text-[32px]">{{ title }}</h1>
        <p class="muted mb-6 text-[13px]">Last updated {{ date }}</p>
        <div v-if="$slots.summary" class="mb-8 rounded-md border border-accent-300 bg-accent-100 px-5 py-4">
            <div class="mb-2 font-heading text-[13px] font-bold text-accent">The short version</div>
            <slot name="summary" />
        </div>
        <slot />
    </article>
</template>

<style scoped>
.legal :deep(h2) { margin: 2rem 0 0.6rem; font-size: 20px; }
.legal :deep(p), .legal :deep(li) { font-size: 15px; line-height: 1.65; max-width: 42em; }
.legal :deep(p) { margin: 0 0 0.8rem; }
.legal :deep(ul) { margin: 0 0 0.9rem; padding-left: 1.2rem; list-style: disc; }
.legal :deep(li) { margin-bottom: 0.35rem; }
</style>
