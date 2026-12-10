<template>
    <div class="mb-1">
        <!-- Fil d'Ariane -->
        <nav v-if="breadcrumb?.length" class="flex items-center gap-1.5 text-xs text-gray-400 dark:text-gray-500 mb-2" aria-label="Fil d'Ariane">
            <template v-for="(b, i) in breadcrumb" :key="i">
                <component :is="b.href ? Link : 'span'" :href="b.href"
                           :class="b.href ? 'hover:text-primary-600 transition-colors' : 'text-gray-600 dark:text-gray-300'">
                    {{ b.label }}
                </component>
                <svg v-if="i < breadcrumb.length - 1" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </template>
        </nav>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
                <div
                    class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0 [&_svg]:!text-current"
                    :class="tileClass"
                >
                    <slot name="icon">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </slot>
                </div>
                <div class="min-w-0">
                    <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-white truncate">{{ title }}</h1>
                    <p v-if="subtitle" class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ subtitle }}</p>
                </div>
            </div>
            <div v-if="$slots.actions" class="flex items-center gap-2 flex-wrap">
                <slot name="actions"/>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { tileByName } from '@/Utils/tile';

const props = withDefaults(defineProps<{
    title: string;
    subtitle?: string;
    /** Teinte de la tuile : primary | emerald | violet | amber | red | cyan | indigo | blue */
    color?: string;
    breadcrumb?: { label: string; href?: string }[];
}>(), {
    color: 'primary',
});

const tileClass = computed(() => tileByName(props.color));
</script>
