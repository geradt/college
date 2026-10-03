<script setup>
import { computed } from 'vue';
import { useFlorida } from '@/composables/useFlorida';

const props = defineProps({
    college: { type: Object, required: true },
    // 'sm' uses the short label, as in lists; full size spells out the sector
    size: { type: String, default: 'sm' },
});

const { sector } = useFlorida();
const sc = computed(() => sector(props.college));
const small = computed(() => props.size === 'sm');
</script>

<template>
    <span
        class="inline-flex items-center gap-[5px] whitespace-nowrap rounded-full font-heading font-bold tracking-[0.01em]"
        :class="small ? 'px-[7px] py-[2px] text-[10.5px]' : 'px-[9px] py-[3px] text-[11.5px]'"
        :style="{ background: sc.tint, color: sc.textColor || sc.color, border: `1px solid ${sc.color}33` }"
    >
        {{ small ? sc.short : sc.label }}
    </span>
</template>
