<template>
    <div class="relative inline-flex shrink-0 items-center justify-center" :style="{ width: size + 'px', height: size + 'px' }">
        <svg :width="size" :height="size" :viewBox="`0 0 ${size} ${size}`" class="-rotate-90">
            <circle :cx="size / 2" :cy="size / 2" :r="r" fill="none" :stroke-width="stroke" class="stroke-gray-100 dark:stroke-gray-700"/>
            <circle :cx="size / 2" :cy="size / 2" :r="r" fill="none" :stroke-width="stroke" stroke-linecap="round"
                    :stroke="hex" :stroke-dasharray="c" :stroke-dashoffset="offset" style="transition: stroke-dashoffset .7s ease"/>
        </svg>
        <span v-if="showValue" class="absolute font-bold text-gray-900 dark:text-white" :style="{ fontSize: Math.max(9, size / 4) + 'px' }">
            <slot>{{ clamped }}%</slot>
        </span>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(defineProps<{
    percent: number;
    size?: number;
    stroke?: number;
    color?: 'primary' | 'success' | 'warning' | 'danger' | 'info' | 'violet';
    showValue?: boolean;
}>(), { size: 44, stroke: 5, color: 'primary', showValue: true });

const HEX: Record<string, string> = { primary: '#8B4AE3', violet: '#8B5CF6', info: '#8B5CF6', success: '#10B981', warning: '#F59E0B', danger: '#EF4444' };
const clamped = computed(() => Math.min(100, Math.max(0, Math.round(props.percent || 0))));
const r = computed(() => (props.size - props.stroke) / 2);
const c = computed(() => 2 * Math.PI * r.value);
const offset = computed(() => c.value * (1 - clamped.value / 100));
const hex = computed(() => HEX[props.color]);
</script>
