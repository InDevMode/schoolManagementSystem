<template>
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div class="min-w-0">
            <nav class="flex items-center gap-1.5 text-xs text-gray-400 dark:text-gray-500 mb-2" aria-label="Fil d'Ariane">
                <span>Pilotage</span>
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                <span class="text-gray-600 dark:text-gray-300">Tableau de bord</span>
            </nav>
            <h1 class="text-3xl font-semibold tracking-tight text-gray-900 dark:text-white">
                {{ greeting }}<template v-if="firstName">, {{ firstName }}</template>
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1.5 flex items-center gap-2 flex-wrap">
                <span v-if="subtitle">{{ subtitle }}</span>
                <span class="first-letter:uppercase">{{ dateLabel }}</span>
                <span v-if="period" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium"
                      :class="tile">
                    <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    {{ period }}
                </span>
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <slot name="actions" />
            <span v-if="role" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full text-sm font-medium border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 shadow-sm">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                {{ role }}
            </span>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { tileByName } from '@/Utils/tile';

const props = withDefaults(defineProps<{
    role?: string;
    subtitle?: string;
    period?: string | null;
    color?: string;
}>(), { color: 'primary' });

const page      = usePage();
const firstName = computed(() => (page.props.auth as any)?.user?.name ?? '');
const hour      = new Date().getHours();
const greeting  = hour < 18 ? 'Bonjour' : 'Bonsoir';
const dateLabel = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const tile      = computed(() => tileByName(props.color));
</script>
