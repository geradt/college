<script setup>
import { computed, nextTick, ref } from 'vue';

// Select2-style typeahead: type to filter, ↑↓ to move, Enter to pick,
// Esc or a click outside to close. `items` are { key, name, sub? }.
const props = defineProps({
    items: { type: Array, required: true },
    selectedKey: { type: [String, Number], default: null },
    placeholder: { type: String, default: '' },
    noMatch: { type: String, default: 'No matches.' },
    hint: { type: String, default: '↑↓ to move, Enter to pick, Esc to close' },
    label: { type: String, required: true },
    startOpen: { type: Boolean, default: false },
    // red border, for a form field that failed validation
    invalid: { type: Boolean, default: false },
});
const emit = defineEmits(['pick']);

const LIMIT = 40;
const query = ref('');
const open = ref(props.startOpen);
const active = ref(0);
const box = ref(null);
const input = ref(null);

const matches = computed(() => {
    const q = query.value.trim().toLowerCase();
    const list = q ? props.items.filter((i) => `${i.name} ${i.sub || ''}`.toLowerCase().includes(q)) : props.items;
    return list.slice(0, LIMIT);
});
const note = computed(() => {
    const n = matches.value.length;
    if (!n) return '';
    return (n === LIMIT ? `${LIMIT}+ matches` : `${n} ${n === 1 ? 'match' : 'matches'}`) + ' · ' + props.hint;
});

function show() {
    open.value = true;
    query.value = '';
    active.value = 0;
}
function close() {
    open.value = false;
    query.value = '';
    active.value = 0;
}
function pick(item) {
    emit('pick', item.key);
    close();
    input.value?.blur();
}
function onKey(e) {
    const max = matches.value.length - 1;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        open.value = true;
        if (e.key === 'ArrowDown') active.value = active.value >= max ? 0 : active.value + 1;
        else active.value = active.value <= 0 ? Math.max(max, 0) : active.value - 1;
        nextTick(() => box.value?.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' }));
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const item = matches.value[active.value];
        if (item) pick(item);
    } else if (e.key === 'Escape') {
        e.preventDefault();
        close();
    }
}
// close when focus lands outside the whole widget
function onBlur() {
    setTimeout(() => {
        if (box.value && !box.value.contains(document.activeElement)) close();
    }, 120);
}
defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <div ref="box" class="relative max-w-[460px]" @focusout="onBlur">
        <input
            ref="input"
            v-model="query"
            class="input"
            :class="{ 'border-danger!': invalid }"
            :aria-invalid="invalid || undefined"
            role="combobox"
            :aria-label="label"
            :aria-expanded="open"
            aria-autocomplete="list"
            :placeholder="placeholder"
            @focus="show"
            @input="open = true; active = 0"
            @keydown="onKey"
        />
        <div
            v-if="open"
            role="listbox"
            class="absolute inset-x-0 top-[calc(100%+5px)] z-40 max-h-[264px] overflow-auto rounded-md border border-divider bg-bg shadow-lg"
        >
            <button
                v-for="(m, i) in matches"
                :key="m.key"
                type="button"
                role="option"
                :aria-selected="i === active"
                class="rowlink block w-full border-b border-divider px-3 py-[9px] text-left text-[13.5px]"
                :class="i === active ? 'bg-accent-200' : m.key === selectedKey ? 'bg-accent-100' : ''"
                @mousedown.prevent
                @click="pick(m)"
            >
                <span class="block font-heading font-semibold">{{ m.name }}</span>
                <span v-if="m.sub" class="muted block text-xs">{{ m.sub }}</span>
            </button>
            <div v-if="!matches.length" class="muted px-3 py-[14px] text-[13px]">{{ noMatch }}</div>
            <div class="flex items-center justify-between gap-[10px] border-t border-divider px-3 py-2">
                <span class="muted text-[11.5px]">{{ note }}</span>
                <button type="button" class="btn btn-ghost text-xs" @mousedown.prevent @click="close">Close</button>
            </div>
        </div>
    </div>
</template>
