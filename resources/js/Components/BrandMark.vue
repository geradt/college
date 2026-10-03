<script setup>
// The orange wordmark. Each word gets its own colour: ink, teal, coral.
// `onDark` swaps in lighter tints for the dark footer.
defineProps({
    onDark: { type: Boolean, default: false },
    size: { type: Number, default: 30 },
});
</script>

<template>
    <span class="flex items-center gap-2 font-heading font-extrabold tracking-[-0.03em]">
        <svg aria-hidden="true" :width="size" :height="size" viewBox="0 0 32 32">
            <circle cx="16" cy="18" r="12" fill="#ff8a1f" />
            <circle cx="12" cy="14" r="3" fill="#ffb15c" />
            <path d="M16 7c0-3 1.5-5 4-5" fill="none" :stroke="onDark ? '#fff' : '#3b2a1a'" stroke-width="2" stroke-linecap="round" />
            <path d="M17 6c3-4 9-4 11-1-4 2-8 3-11 1Z" :fill="onDark ? 'var(--color-accent-400)' : 'var(--color-accent)'" />
        </svg>
        <!-- gap, not spaces: Vue drops whitespace between these spans -->
        <span class="inline-flex gap-[0.25em] whitespace-nowrap">
            <span>Florida</span>
            <span :class="onDark ? 'text-accent-300' : 'text-accent'">Career</span>
            <span :class="onDark ? 'text-coral-400' : 'text-coral-600'">Paths</span>
        </span>
    </span>
</template>
