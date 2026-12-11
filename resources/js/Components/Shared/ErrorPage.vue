<template>
    <div class="min-h-screen flex items-center justify-center p-6 bg-[#F3F1FA] dark:bg-[#12091F] relative overflow-hidden">
        <!-- Halos décoratifs -->
        <div class="pointer-events-none absolute -top-32 -left-32 w-[28rem] h-[28rem] rounded-full bg-primary-400/20 blur-3xl" />
        <div class="pointer-events-none absolute -bottom-40 -right-32 w-[30rem] h-[30rem] rounded-full bg-primary-600/20 blur-3xl" />

        <div class="relative w-full max-w-lg text-center rounded-[2rem] bg-white/80 dark:bg-white/5 backdrop-blur border border-white dark:border-white/10 shadow-[0_20px_60px_-20px_rgba(25,11,46,0.35)] px-8 py-12">
            <div :class="['mx-auto mb-6 w-20 h-20 rounded-full flex items-center justify-center text-white shadow-lg', tone]">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" :d="iconPath" />
                </svg>
            </div>

            <h1 class="text-7xl font-black tracking-tight bg-gradient-to-br from-primary-500 to-primary-800 bg-clip-text text-transparent">{{ code }}</h1>
            <h2 class="mt-2 text-xl font-bold text-gray-900 dark:text-white">{{ title }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-gray-500 dark:text-gray-400">{{ description }}</p>
            <p v-if="message" class="mt-4 inline-block max-w-full text-xs font-mono px-3 py-2 rounded-xl bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300 break-words">{{ message }}</p>

            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <button type="button"
                        class="px-5 py-2.5 rounded-full border border-gray-200 dark:border-white/15 text-sm font-semibold text-gray-700 dark:text-gray-200 bg-white dark:bg-transparent hover:bg-gray-50 dark:hover:bg-white/10 shadow-sm transition-colors"
                        @click="back">
                    ← Retour
                </button>
                <button v-if="retry" type="button"
                        class="px-5 py-2.5 rounded-full border border-gray-200 dark:border-white/15 text-sm font-semibold text-gray-700 dark:text-gray-200 bg-white dark:bg-transparent hover:bg-gray-50 dark:hover:bg-white/10 shadow-sm transition-colors"
                        @click="reload">
                    Réessayer
                </button>
                <a href="/"
                   class="px-5 py-2.5 rounded-full text-sm font-semibold text-white shadow-lg shadow-primary-600/30 bg-gradient-to-br from-primary-500 to-primary-700 hover:from-primary-600 hover:to-primary-800 transition-colors">
                    Accueil
                </a>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useDark } from '@vueuse/core';

const props = defineProps<{
    code: number | string;
    title: string;
    description: string;
    message?: string;
    retry?: boolean;
    icon?: 'lock' | 'search' | 'alert' | 'clock' | 'wrench';
}>();

useDark(); // applique la classe "dark" selon le thème de l'utilisateur

const ICONS: Record<string, string> = {
    lock:   'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4',
    search: 'M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0zM9 11h4',
    alert:  'M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z',
    clock:  'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
    wrench: 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
};
const iconPath = computed(() => ICONS[props.icon ?? 'alert']);
const tone = computed(() => ({
    lock: 'bg-gradient-to-br from-amber-400 to-orange-500',
    search: 'bg-gradient-to-br from-primary-400 to-primary-700',
    clock: 'bg-gradient-to-br from-sky-400 to-blue-600',
    wrench: 'bg-gradient-to-br from-sky-400 to-blue-600',
    alert: 'bg-gradient-to-br from-rose-400 to-red-600',
}[props.icon ?? 'alert']));

const back = () => (window.history.length > 1 ? window.history.back() : (window.location.href = '/'));
const reload = () => window.location.reload();
</script>
