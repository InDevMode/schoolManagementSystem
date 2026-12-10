<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
            enter-from-class="opacity-0 translate-y-6" enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-300 ease-in"
            leave-from-class="opacity-100 translate-y-0" leave-to-class="opacity-0 translate-y-6"
        >
            <div v-if="count > 0"
                 class="fixed bottom-6 left-1/2 -translate-x-1/2 z-[10001] max-w-[calc(100vw-1.5rem)] overflow-x-auto
                        flex items-center gap-2 pl-4 pr-3 py-3 rounded-full
                        text-gray-800 dark:text-white
                        bg-white dark:bg-[#2A1A4D]
                        border border-gray-200 dark:border-primary-400/40
                        shadow-2xl shadow-gray-900/20 dark:shadow-primary-500/25 dark:ring-1 dark:ring-white/10">
                <button type="button" aria-label="Annuler la sélection" @click="$emit('clear')"
                        class="w-8 h-8 shrink-0 inline-flex items-center justify-center rounded-full text-gray-400 hover:text-gray-700 hover:bg-gray-100 dark:text-white/50 dark:hover:text-white dark:hover:bg-white/10 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                <span class="min-w-[1.75rem] h-7 px-2 shrink-0 inline-flex items-center justify-center rounded-full bg-primary-50 text-primary-700 dark:bg-white/15 dark:text-white text-xs font-bold tabular-nums">{{ count }}</span>
                <span class="text-sm font-medium whitespace-nowrap pr-2">élément{{ count > 1 ? 's' : '' }} sélectionné{{ count > 1 ? 's' : '' }}</span>
                <slot :btn="BTN" :danger="DANGER" />
            </div>
        </Transition>
    </Teleport>
</template>

<script setup lang="ts">
/** Barre flottante d'actions groupées (claire en mode clair, violette en mode sombre). */
defineProps<{ count: number }>();
defineEmits<{ clear: [] }>();

// Classes écrites en toutes lettres pour le JIT Tailwind
const BTN = 'inline-flex items-center gap-2 h-10 px-4 shrink-0 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-700 dark:bg-white/10 dark:hover:bg-white/20 dark:text-white text-sm font-semibold whitespace-nowrap transition-colors';
const DANGER = 'inline-flex items-center gap-2 h-10 px-5 shrink-0 rounded-full bg-rose-500 hover:bg-rose-600 text-white text-sm font-semibold whitespace-nowrap shadow-lg shadow-rose-500/30 transition-colors';
</script>
