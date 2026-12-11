<template>
    <div class="flex items-center gap-3">
        <ProgressRing :percent="clampedPercent" :color="color" :size="46" :stroke="5" />
        <div class="min-w-0 flex-1">
            <p class="truncate text-xs font-medium text-gray-700 dark:text-gray-300">{{ label }}</p>
            <p class="text-sm font-bold" :class="valueClass">{{ displayValue }}</p>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import ProgressRing from './ProgressRing.vue';

interface Props {
    label: string;
    value: number;
    max?: number;
    percent?: number;
    color?: 'primary' | 'success' | 'warning' | 'danger' | 'info' | 'violet';
    suffix?: string;
}

const props = withDefaults(defineProps<Props>(), { color: 'primary', max: 100 });

const clampedPercent = computed(() => {
    const p = props.percent ?? (props.max > 0 ? (props.value / props.max) * 100 : 0);
    return Math.min(100, Math.max(0, Math.round(p)));
});

const displayValue = computed(() =>
    (props.percent !== undefined ? clampedPercent.value + '%' : props.value.toLocaleString('fr-FR') + (props.suffix ?? ''))
);

const textMap: Record<string, string> = {
    primary: 'text-primary-600 dark:text-primary-400',
    success: 'text-emerald-600 dark:text-emerald-400',
    warning: 'text-amber-600 dark:text-amber-400',
    danger:  'text-red-600 dark:text-red-400',
    info:    'text-violet-600 dark:text-violet-400',
    violet:  'text-violet-600 dark:text-violet-400',
};
const valueClass = computed(() => textMap[props.color]);
</script>
