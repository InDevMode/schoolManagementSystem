<template>
    <span :class="['inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold ring-1 ring-inset whitespace-nowrap', tone]">
        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <template v-if="g === 'male'"><circle cx="10" cy="14" r="5" /><path stroke-linecap="round" d="M14 10l6-6m0 0h-4m4 0v4" /></template>
            <template v-else-if="g === 'female'"><circle cx="12" cy="9" r="5" /><path stroke-linecap="round" d="M12 14v8m-3-3h6" /></template>
            <circle v-else cx="12" cy="12" r="3" />
        </svg>
        {{ genderLabel(gender) }}
    </span>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { genderLabel, normalizeGender } from '@/Utils/gender';

const props = defineProps<{ gender?: string | null }>();
const g = computed(() => normalizeGender(props.gender));
const tone = computed(() => ({
    male:   'bg-sky-50 text-sky-700 ring-sky-200 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-500/25',
    female: 'bg-pink-50 text-pink-700 ring-pink-200 dark:bg-pink-500/10 dark:text-pink-300 dark:ring-pink-500/25',
    other:  'bg-gray-50 text-gray-600 ring-gray-200 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10',
    '':     'bg-gray-50 text-gray-400 ring-gray-200 dark:bg-white/5 dark:text-gray-500 dark:ring-white/10',
}[g.value]));
</script>
