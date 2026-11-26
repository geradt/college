<script setup>
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    what: { type: String, required: true },
    on: { type: Boolean, required: true },
    // the signed URL to POST to; null once they're off
    action: { type: String, default: null },
});

const turnOff = () => router.post(props.action, {}, { preserveScroll: true });
</script>

<template>
    <Head title="Email settings" />
    <div class="mx-auto max-w-[520px] px-5 pt-14 pb-20">
        <template v-if="on">
            <h1 class="mb-3 text-[32px]">Turn off {{ what }}?</h1>
            <p class="muted mb-6 text-[15px]">We'll stop sending them. You can turn them back on any time in Settings.</p>
            <button type="button" class="btn btn-primary" @click="turnOff">Turn them off</button>
        </template>
        <template v-else>
            <h1 class="mb-3 text-[32px]">Done. {{ what.charAt(0).toUpperCase() + what.slice(1) }} are off.</h1>
            <p class="muted mb-6 text-[15px]">Changed your mind? Turn them back on in Settings.</p>
            <Link href="/settings" class="btn btn-secondary">Go to Settings</Link>
        </template>
    </div>
</template>
