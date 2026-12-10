<template>
    <span :class="classes">
        <span v-if="dot" :class="['w-1.5 h-1.5 rounded-full mr-1.5 shrink-0', dotColor]" />
        <slot />
    </span>
</template>

<script setup lang="ts">
import { computed } from 'vue';

interface Props {
    variant?: 'primary' | 'secondary' | 'success' | 'danger' | 'warning' | 'info' | 'gray' | 'purple' | 'cyan' | 'amber';
    size?: 'sm' | 'md';
    dot?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'gray',
    size: 'md',
    dot: false,
});

// Classes écrites en toutes lettres pour le JIT Tailwind
const variantMap: Record<string, string> = {
    primary:   'bg-primary-50 text-primary-700 ring-primary-200 dark:bg-primary-500/10 dark:text-primary-300 dark:ring-primary-500/25',
    secondary: 'bg-indigo-50 text-indigo-700 ring-indigo-200 dark:bg-indigo-500/10 dark:text-indigo-300 dark:ring-indigo-500/25',
    success:   'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/25',
    danger:    'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-500/25',
    warning:   'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/25',
    info:      'bg-sky-50 text-sky-700 ring-sky-200 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-500/25',
    gray:      'bg-gray-50 text-gray-600 ring-gray-200 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10',
    purple:    'bg-violet-50 text-violet-700 ring-violet-200 dark:bg-violet-500/10 dark:text-violet-300 dark:ring-violet-500/25',
    cyan:      'bg-cyan-50 text-cyan-700 ring-cyan-200 dark:bg-cyan-500/10 dark:text-cyan-300 dark:ring-cyan-500/25',
    amber:     'bg-orange-50 text-orange-700 ring-orange-200 dark:bg-orange-500/10 dark:text-orange-300 dark:ring-orange-500/25',
};

const dotColorMap: Record<string, string> = {
    primary: 'bg-primary-500', secondary: 'bg-indigo-500',
    success: 'bg-emerald-500', danger: 'bg-rose-500',
    warning: 'bg-amber-500', info: 'bg-sky-500', gray: 'bg-gray-400',
    purple:  'bg-violet-500',  cyan: 'bg-cyan-500',  amber: 'bg-orange-500',
};

const sizeMap: Record<string, string> = {
    sm: 'px-2.5 py-0.5 text-[11px]',
    md: 'px-3 py-1 text-xs',
};

const classes = computed(() => [
    'badge inline-flex items-center font-semibold rounded-full ring-1 ring-inset whitespace-nowrap shadow-sm shadow-gray-900/[0.03]',
    variantMap[props.variant],
    sizeMap[props.size],
]);

const dotColor = computed(() => dotColorMap[props.variant]);
</script>
