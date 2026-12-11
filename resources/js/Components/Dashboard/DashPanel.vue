<template>
    <section class="card p-5">
        <header class="flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <span :class="['grid h-9 w-9 shrink-0 place-items-center rounded-xl', TONES[tone]]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="icon"></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ title }}</h2>
                    <p v-if="subtitle" class="truncate text-xs text-gray-400">{{ subtitle }}</p>
                </div>
            </div>
            <div class="shrink-0"><slot name="action" /></div>
        </header>
        <div class="mt-4"><slot /></div>
    </section>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
    title: string; subtitle?: string; icon: string;
    tone?: 'primary' | 'sky' | 'emerald' | 'amber' | 'rose' | 'slate';
}>(), { tone: 'primary' });

const TONES: Record<string, string> = {
    primary: 'bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-300',
    sky:     'bg-sky-50 text-sky-600 dark:bg-sky-900/20',
    emerald: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20',
    amber:   'bg-amber-50 text-amber-500 dark:bg-amber-900/20',
    rose:    'bg-rose-50 text-rose-500 dark:bg-rose-900/20',
    slate:   'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300',
};
</script>
