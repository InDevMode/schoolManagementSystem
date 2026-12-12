<template>
    <article class="card p-4">
        <div class="flex items-start justify-between">
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ label }}</p>
            <span :class="['grid h-7 w-7 place-items-center rounded-lg', TONES[tone]]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="icon"></svg></span>
        </div>
        <p class="mt-3 text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ value }}<span v-if="unit" class="ml-1 text-sm font-medium text-gray-400">{{ unit }}</span></p>
        <div v-if="male !== undefined && female !== undefined" class="mt-2">
            <div class="flex h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                <div class="bg-sky-500" :style="{ width: malePct + '%' }"></div><div class="bg-pink-500" :style="{ width: (100 - malePct) + '%' }"></div>
            </div>
            <p class="mt-1 flex justify-between text-[11px] text-gray-400"><span><b class="text-sky-600">{{ male }}</b> {{ one(male, maleLabel) }}</span><span><b class="text-pink-600">{{ female }}</b> {{ one(female, femaleLabel) }}</span></p>
        </div>
        <p v-else class="mt-1 text-xs text-gray-400">{{ sub }}</p>
    </article>
</template>

<script setup lang="ts">
import { computed } from 'vue';
const props = withDefaults(defineProps<{
    label: string; value: string | number; unit?: string; sub?: string; icon: string;
    tone?: 'primary' | 'sky' | 'emerald' | 'amber' | 'rose';
    male?: number; female?: number; maleLabel?: string; femaleLabel?: string;
}>(), { tone: 'primary', maleLabel: 'garçons', femaleLabel: 'filles' });
// « 1 homme », « 2 hommes »
const one = (n: number, label: string) => n === 1 ? label.replace(/s$/, '') : label;
const malePct = computed(() => { const t = (props.male ?? 0) + (props.female ?? 0); return t ? (props.male! / t) * 100 : 50; });
const TONES: Record<string, string> = {
    primary: 'bg-primary-50 text-primary-600 dark:bg-primary-900/20', sky: 'bg-sky-50 text-sky-600 dark:bg-sky-900/20',
    emerald: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20', amber: 'bg-amber-50 text-amber-500 dark:bg-amber-900/20',
    rose: 'bg-rose-50 text-rose-500 dark:bg-rose-900/20',
};
</script>
