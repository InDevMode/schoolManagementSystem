<template>
    <div class="space-y-5">
        <!-- Tab bar — centré, bien aligné, dégradé sur actif -->
        <div class="flex justify-center">
            <div class="inline-flex items-center gap-2 p-2 rounded-full
                        bg-white dark:bg-gray-800
                        border border-gray-100 dark:border-gray-700
                        shadow-lg shadow-gray-900/[0.06] overflow-x-auto scrollbar-none max-w-full">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    @click="active = tab.key"
                    :class="[
                        'relative flex items-center gap-2.5 px-6 py-3 rounded-full text-sm font-semibold',
                        'transition-[box-shadow,transform,opacity,background-color,border-color] duration-300 ease-in-out whitespace-nowrap select-none',
                        active === tab.key
                            ? 'text-white shadow-lg shadow-primary-500/40'
                            : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-700/50',
                    ]"
                    :style="active === tab.key
                        ? 'background: linear-gradient(135deg, #8B4AE3, #A874EC)'
                        : ''"
                >
                    <!-- Icône -->
                    <NavIcon v-if="tab.icon" :name="tab.icon" class="w-4 h-4 flex-shrink-0" />
                    <span>{{ tab.label }}</span>
                    <!-- Badge -->
                    <span v-if="tab.badge !== undefined && tab.badge > 0"
                        :class="[
                            'ml-0.5 min-w-[18px] h-[18px] px-1 text-[10px] font-bold rounded-full flex items-center justify-center',
                            active === tab.key
                                ? 'bg-white/25 text-white'
                                : 'bg-primary-100 dark:bg-primary-900/40 text-primary-700 dark:text-primary-400',
                        ]"
                    >{{ tab.badge }}</span>
                </button>
            </div>
        </div>

        <!-- Tab content avec transition douce -->
        <div>
            <Transition
                enter-active-class="transition-all duration-400 ease-out"
                enter-from-class="opacity-0 translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                mode="out-in"
            >
                <div :key="active">
                    <slot :active="active" />
                </div>
            </Transition>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import NavIcon from '@/Components/Layout/NavIcon.vue';

interface Tab { key: string; label: string; icon?: string; badge?: number }

const props = defineProps<{ tabs: Tab[]; defaultTab?: string }>();
const active = ref(props.defaultTab ?? props.tabs[0]?.key ?? '');
</script>
