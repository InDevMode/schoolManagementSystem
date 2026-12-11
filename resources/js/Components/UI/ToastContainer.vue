<template>
    <Teleport to="body">
        <div class="fixed top-4 left-1/2 -translate-x-1/2 z-[99999] flex flex-col items-center gap-3 pointer-events-none w-[calc(100vw-2rem)] max-w-[460px]">
            <TransitionGroup
                enter-active-class="transition duration-500 ease-out"
                enter-from-class="opacity-0 -translate-y-6 scale-95"
                enter-to-class="opacity-100 translate-y-0 scale-100"
                leave-active-class="transition duration-300 ease-in"
                leave-from-class="opacity-100 translate-y-0 scale-100"
                leave-to-class="opacity-0 -translate-y-4 scale-95"
                move-class="transition duration-300"
            >
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    class="pointer-events-auto w-full flex items-center gap-3 pl-3 pr-4 py-2.5 rounded-full border border-white/80 dark:border-white/10 bg-gradient-to-b from-white to-gray-100 dark:from-[#2A1A4D] dark:to-[#1E1238] shadow-[0_10px_30px_-8px_rgba(25,11,46,0.28)] text-sm"
                >
                    <!-- Icône pleine -->
                    <span :class="['flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center text-white', iconBg(toast.type)]">
                        <svg v-if="toast.type === 'success'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                        <svg v-else-if="toast.type === 'error'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18" /></svg>
                        <svg v-else-if="toast.type === 'warning'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 4h.01" /></svg>
                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 11v6m0-10h.01" /></svg>
                    </span>

                    <p class="flex-1 min-w-0 leading-snug font-semibold text-gray-700 dark:text-gray-100">{{ toast.message }}</p>

                    <button class="flex-shrink-0 text-gray-400 hover:text-gray-700 dark:hover:text-white transition-colors" aria-label="Fermer" @click="remove(toast.id)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>

<script setup lang="ts">
import { useToast } from '@/Composables/useToast';

const { toasts, remove } = useToast();

const iconBg = (type: string) => ({
    success: 'bg-emerald-500',
    error:   'bg-red-600',
    warning: 'bg-amber-500',
    info:    'bg-blue-600',
}[type] ?? 'bg-gray-500');
</script>
