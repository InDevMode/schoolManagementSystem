<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-300 ease-out"
            leave-active-class="transition-opacity duration-200 ease-in"
            enter-from-class="opacity-0" enter-to-class="opacity-100"
            leave-from-class="opacity-100" leave-to-class="opacity-0"
        >
            <div v-if="modelValue" class="fixed inset-0 z-[10000] flex justify-end">
                <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="close" />

                <Transition
                    appear
                    enter-active-class="transition-transform duration-300 ease-out"
                    leave-active-class="transition-transform duration-200 ease-in"
                    enter-from-class="translate-x-full" enter-to-class="translate-x-0"
                    leave-from-class="translate-x-0" leave-to-class="translate-x-full"
                >
                    <aside v-if="modelValue" role="dialog" :aria-label="title"
                           :class="['relative w-full h-full bg-white dark:bg-gray-900 shadow-2xl flex flex-col sm:rounded-l-3xl overflow-hidden', sizeClass]">
                        <div class="pointer-events-none absolute inset-0 modal-bg-illustration" aria-hidden="true" />

                        <header class="relative z-10 flex items-center justify-between gap-3 px-6 py-5 border-b border-gray-100 dark:border-gray-800 flex-shrink-0">
                            <div class="flex items-center gap-3 min-w-0">
                                <div v-if="$slots.icon" class="w-10 h-10 rounded-2xl bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-300 flex items-center justify-center flex-shrink-0 [&_svg]:!text-current">
                                    <slot name="icon" />
                                </div>
                                <div class="min-w-0">
                                    <h2 class="text-lg font-semibold tracking-tight text-gray-900 dark:text-white truncate">{{ title }}</h2>
                                    <p v-if="subtitle" class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ subtitle }}</p>
                                </div>
                            </div>
                            <button type="button" aria-label="Fermer" @click="close"
                                    class="p-2 rounded-full bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-500 hover:text-gray-800 dark:text-gray-300 transition-colors flex-shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </header>

                        <div class="relative z-10 flex-1 overflow-y-auto px-6 py-5">
                            <slot />
                        </div>

                        <footer v-if="$slots.footer" class="relative z-10 px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex items-center gap-2 flex-shrink-0">
                            <slot name="footer" />
                        </footer>
                    </aside>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted } from 'vue';

const props = withDefaults(defineProps<{
    modelValue: boolean;
    title?: string;
    subtitle?: string;
    size?: 'sm' | 'md' | 'lg';
    persistent?: boolean;
}>(), { title: '', size: 'sm', persistent: false });

const emit = defineEmits<{ 'update:modelValue': [value: boolean] }>();

const sizeClass = computed(() => ({ sm: 'max-w-sm', md: 'max-w-lg', lg: 'max-w-2xl' }[props.size]));
function close() { if (!props.persistent) emit('update:modelValue', false); }

const onKey = (e: KeyboardEvent) => { if (e.key === 'Escape' && props.modelValue) close(); };
onMounted(() => document.addEventListener('keydown', onKey));
onBeforeUnmount(() => document.removeEventListener('keydown', onKey));
</script>
