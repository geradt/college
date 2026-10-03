<script setup>
import { ref } from 'vue';
import { useDismiss } from '@/composables/useDismiss';

// One toolbar filter: a button showing the current choice, and a popover of
// options. `options` items: { key, name, on, dot? }.
defineProps({
    label: { type: String, required: true },
    summary: { type: String, required: true },
    options: { type: Array, required: true },
    // checkbox squares (multi-select) or plain check marks (single choice)
    boxes: { type: Boolean, default: false },
});
const emit = defineEmits(['pick']);

const open = ref(false);
const root = ref(null);
useDismiss(root, () => open.value, () => (open.value = false));

function pick(opt) {
    emit('pick', opt.key);
}
</script>

<template>
    <div ref="root" class="relative">
        <button type="button" class="pop-btn" :class="{ 'is-open': open }" :aria-expanded="open" @click="open = !open">
            <span class="muted">{{ label }}</span>
            <span class="font-heading font-semibold">{{ summary }}</span>
            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 9 7 7 7-7" /></svg>
        </button>
        <div v-if="open" class="pop-panel" role="listbox">
            <button
                v-for="o in options"
                :key="o.key"
                type="button"
                role="option"
                :aria-selected="o.on"
                class="pop-row rowlink"
                :class="{ 'is-on': o.on }"
                @click="pick(o); if (!boxes) open = false"
            >
                <span
                    v-if="boxes"
                    class="grid size-[15px] flex-none place-items-center rounded-[3px] text-[10px] text-white"
                    :style="o.on
                        ? { border: `1px solid ${o.dot || 'var(--color-accent)'}`, background: o.dot || 'var(--color-accent)' }
                        : { border: '1px solid var(--color-neutral-400)', background: 'transparent' }"
                >{{ o.on ? '✓' : '' }}</span>
                <span v-else class="w-[13px] flex-none text-[11px] text-accent">{{ o.on ? '✓' : '' }}</span>
                <span>{{ o.name }}</span>
            </button>
        </div>
    </div>
</template>
