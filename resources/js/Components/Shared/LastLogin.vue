<template>
    <span v-if="seen.online" class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 dark:text-blue-400">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/>
        </svg>
        En ligne
    </span>
    <span v-else :class="['text-xs', seen.never ? 'text-gray-400 dark:text-gray-500 italic' : 'text-gray-500 dark:text-gray-400']">{{ seen.label }}</span>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { lastSeen } from '@/Utils/lastSeen';

const props = defineProps<{ lastLogin?: string | null; online?: boolean }>();
const seen = computed(() => lastSeen(props.lastLogin, props.online));
</script>
