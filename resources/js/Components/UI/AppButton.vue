<template>
    <component
        :is="href ? Link : 'button'"
        :href="href"
        :type="href ? undefined : type"
        :disabled="disabled || loading"
        :class="classes"
        v-bind="$attrs"
    >
        <span v-if="loading" class="mr-2 inline-flex">
            <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
            </svg>
        </span>
        <span v-if="$slots.icon && !loading" class="mr-2 inline-flex items-center">
            <slot name="icon" />
        </span>
        <slot />
    </component>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

interface Props {
    variant?: 'primary' | 'secondary' | 'danger' | 'success' | 'warning' | 'ghost' | 'outline' | 'close';
    size?: 'xs' | 'sm' | 'md' | 'lg';
    type?: 'button' | 'submit' | 'reset';
    disabled?: boolean;
    loading?: boolean;
    href?: string;
    block?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'primary',
    size: 'md',
    type: 'button',
    disabled: false,
    loading: false,
    block: false,
});

const base = 'inline-flex items-center justify-center font-semibold rounded-full transition-all duration-300 ease-out focus:outline-none focus:ring-4 active:translate-y-px active:shadow-md disabled:opacity-50 disabled:cursor-not-allowed disabled:shadow-none disabled:hover:translate-y-0 hover:-translate-y-0.5';

// Classes écrites en toutes lettres pour le JIT Tailwind
const variants: Record<string, string> = {
    primary:   'bg-gradient-to-br from-primary-600 to-primary-400 hover:from-primary-700 hover:to-primary-500 text-white focus:ring-primary-500/30 shadow-lg shadow-primary-500/35 hover:shadow-xl hover:shadow-primary-500/45',
    secondary: 'bg-white dark:bg-gray-800 text-primary-700 dark:text-primary-300 border border-primary-100 dark:border-gray-700 hover:bg-primary-50 dark:hover:bg-gray-700 focus:ring-primary-500/20 shadow-lg shadow-gray-900/10 hover:shadow-xl',
    danger:    'bg-gradient-to-br from-rose-600 to-rose-400 hover:from-rose-700 hover:to-rose-500 text-white focus:ring-rose-500/30 shadow-lg shadow-rose-500/35 hover:shadow-xl hover:shadow-rose-500/45',
    success:   'bg-gradient-to-br from-emerald-600 to-emerald-400 hover:from-emerald-700 hover:to-emerald-500 text-white focus:ring-emerald-500/30 shadow-lg shadow-emerald-500/35 hover:shadow-xl hover:shadow-emerald-500/45',
    warning:   'bg-gradient-to-br from-amber-500 to-amber-400 hover:from-amber-600 hover:to-amber-500 text-white focus:ring-amber-500/30 shadow-lg shadow-amber-500/35 hover:shadow-xl hover:shadow-amber-500/45',
    ghost:     'bg-transparent hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 focus:ring-gray-400/30 hover:translate-y-0',
    close:     'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 focus:ring-gray-400/30 shadow-md shadow-gray-900/10 hover:shadow-lg',
    outline:   'bg-white dark:bg-gray-800 border-2 border-primary-500 text-primary-600 dark:text-primary-300 hover:bg-primary-50 dark:hover:bg-primary-900/20 focus:ring-primary-500/25 shadow-md shadow-primary-500/10 hover:shadow-lg',
};

const sizes: Record<string, string> = {
    xs: 'px-3.5 py-2 text-xs gap-1.5',
    sm: 'px-5 py-2.5 text-sm gap-2',
    md: 'px-7 py-3.5 text-sm gap-2.5',
    lg: 'px-9 py-4 text-base gap-3',
};

const classes = computed(() => [
    base,
    variants[props.variant],
    sizes[props.size],
    props.block ? 'w-full' : '',
]);
</script>
