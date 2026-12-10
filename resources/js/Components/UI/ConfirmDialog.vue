<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-500 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-300 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="modelValue" class="fixed inset-0 z-[10001] flex items-center justify-center p-4"
                 @keydown.esc="cancel">
                <div class="absolute inset-0 bg-gray-900/40 backdrop-blur-sm" @click="cancel" />

                <Transition appear
                    enter-active-class="transition duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
                    enter-from-class="opacity-0 scale-95 translate-y-3"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                >
                    <div role="alertdialog" aria-modal="true"
                         class="relative w-full max-w-sm bg-white dark:bg-gray-800 rounded-3xl shadow-2xl shadow-gray-900/20 overflow-hidden">
                        <!-- Halo teinté + illustration d'arrière-plan -->
                        <div class="pointer-events-none absolute inset-0 modal-bg-illustration" aria-hidden="true" />
                        <div :class="['pointer-events-none absolute -top-16 left-1/2 -translate-x-1/2 w-72 h-44 rounded-full blur-3xl opacity-70 dark:opacity-30', t.halo]" aria-hidden="true" />

                        <div class="relative z-10 flex flex-col items-center text-center px-7 pt-9 pb-7">
                            <!-- Icône dans un disque blanc -->
                            <div class="w-16 h-16 rounded-full bg-white dark:bg-gray-700 shadow-lg shadow-gray-900/10 flex items-center justify-center mb-5">
                                <svg :class="['w-7 h-7', t.icon]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path v-if="variant === 'danger'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    <path v-else-if="variant === 'warning'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    <path v-else-if="variant === 'success'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M5 13l4 4L19 7"/>
                                    <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>

                            <h3 class="text-lg font-bold text-gray-900 dark:text-white">{{ title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-gray-500 dark:text-gray-400">{{ message }}</p>
                        </div>

                        <!-- Boutons en pilule -->
                        <div class="relative z-10 flex items-center gap-3 px-6 pb-6">
                            <button type="button"
                                    :class="['flex-1 h-11 rounded-full text-sm font-semibold transition-colors', t.soft]"
                                    @click="cancel">
                                {{ cancelLabel }}
                            </button>
                            <a v-if="href" :href="href"
                               :class="['flex-1 h-11 inline-flex items-center justify-center rounded-full text-sm font-semibold text-white shadow-md transition-colors', t.solid]">
                                {{ confirmLabel }}
                            </a>
                            <button v-else type="button"
                                    :class="['flex-1 h-11 rounded-full text-sm font-semibold text-white shadow-md transition-colors', t.solid]"
                                    @click="confirm">
                                {{ confirmLabel }}
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup lang="ts">
import { computed } from 'vue';

interface Props {
    modelValue: boolean;
    title?: string;
    message?: string;
    confirmLabel?: string;
    cancelLabel?: string;
    variant?: 'danger' | 'warning' | 'info' | 'success';
    /** Si fourni, le bouton de confirmation est un lien (ex. déconnexion) */
    href?: string;
}

const props = withDefaults(defineProps<Props>(), {
    title:        'Confirmer l\'action',
    message:      'Êtes-vous sûr de vouloir effectuer cette action ?',
    confirmLabel: 'Confirmer',
    cancelLabel:  'Annuler',
    variant:      'danger',
});

const emit = defineEmits<{ confirm: []; cancel: []; 'update:modelValue': [value: boolean] }>();

const cancel  = () => { emit('update:modelValue', false); emit('cancel'); };
const confirm = () => { emit('update:modelValue', false); emit('confirm'); };

// Classes écrites en toutes lettres pour le JIT Tailwind
const THEMES = {
    danger:  { halo: 'bg-rose-300',    icon: 'text-rose-500',    soft: 'bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-900/20 dark:text-rose-300 dark:hover:bg-rose-900/30',       solid: 'bg-rose-500 hover:bg-rose-600 shadow-rose-500/30' },
    warning: { halo: 'bg-amber-300',   icon: 'text-amber-500',   soft: 'bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-900/20 dark:text-amber-300 dark:hover:bg-amber-900/30', solid: 'bg-amber-500 hover:bg-amber-600 shadow-amber-500/30' },
    info:    { halo: 'bg-primary-300', icon: 'text-primary-500', soft: 'bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-900/20 dark:text-primary-300 dark:hover:bg-primary-900/30', solid: 'bg-primary-500 hover:bg-primary-600 shadow-primary-500/30' },
    success: { halo: 'bg-emerald-300', icon: 'text-emerald-500', soft: 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900/20 dark:text-emerald-300 dark:hover:bg-emerald-900/30', solid: 'bg-emerald-500 hover:bg-emerald-600 shadow-emerald-500/30' },
} as const;
const t = computed(() => THEMES[props.variant]);
</script>
