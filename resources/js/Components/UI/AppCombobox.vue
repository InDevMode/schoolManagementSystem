<template>
    <div ref="root" :class="block ? 'w-full' : ''">
        <label v-if="label" :for="inputId" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
            {{ label }}<span v-if="required" class="text-danger-500 ml-0.5">*</span>
        </label>
        <div class="relative">
            <input
                ref="inputRef"
                :id="inputId" type="text" autocomplete="off" role="combobox" :aria-expanded="open"
                :value="modelValue" :placeholder="placeholder" :disabled="disabled" :required="required"
                :class="[
                    'w-full rounded-xl border bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 pl-3.5 pr-9 py-2.5 text-sm',
                    'placeholder-gray-400 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent',
                    'disabled:opacity-50 disabled:cursor-not-allowed',
                    error ? 'border-danger-500' : 'border-gray-300 dark:border-gray-600',
                ]"
                @input="onInput" @focus="openList" @keydown="onKey"
            />
            <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>

            <Teleport to="body">
                <ul v-if="open && suggestions.length" ref="listRef" :style="listStyle"
                    class="fixed z-[20000] max-h-56 overflow-y-auto rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xl shadow-gray-900/10 p-1.5">
                    <li v-for="(s, i) in suggestions" :key="s">
                        <button type="button"
                                :class="['w-full text-left px-3 py-2 rounded-xl text-sm transition-colors',
                                         i === active ? 'bg-primary-50 dark:bg-primary-900/25 text-primary-700 dark:text-primary-300' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60']"
                                @mousedown.prevent="pick(s)" @mouseenter="active = i">
                            {{ s }}
                        </button>
                    </li>
                </ul>
            </Teleport>
        </div>
        <p v-if="error" class="mt-1.5 text-xs text-danger-600 dark:text-danger-400">{{ error }}</p>
        <p v-else-if="hint" class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">{{ hint }}</p>
    </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

/** Remplace <input list> + <datalist> : saisie libre avec suggestions. */
const props = withDefaults(defineProps<{
    modelValue?: string; options?: string[]; label?: string; placeholder?: string;
    required?: boolean; disabled?: boolean; error?: string; hint?: string; block?: boolean; id?: string;
}>(), { options: () => [], block: true, modelValue: '' });

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

const root    = ref<HTMLElement>();
const open    = ref(false);
const active  = ref(0);
const inputId = computed(() => props.id ?? `combo-${Math.random().toString(36).slice(2)}`);

const suggestions = computed(() => {
    const q = (props.modelValue ?? '').toLowerCase();
    return props.options.filter(o => o.toLowerCase().includes(q) && o.toLowerCase() !== q).slice(0, 50);
});

const inputRef = ref<HTMLInputElement>();
const listRef  = ref<HTMLElement>();
const listStyle = ref<Record<string, string>>({});

/** Liste en position fixe : jamais coupée par une modale ou un conteneur à défilement. */
function place() {
    const el = inputRef.value;
    if (!el) return;
    const r = el.getBoundingClientRect();
    const below = window.innerHeight - r.bottom;
    const h = Math.min(224, suggestions.value.length * 40 + 12);
    const up = below < h + 12 && r.top > below;
    listStyle.value = {
        left: `${r.left}px`, width: `${r.width}px`,
        ...(up ? { bottom: `${window.innerHeight - r.top + 6}px` } : { top: `${r.bottom + 6}px` }),
    };
}
async function openList() { place(); open.value = true; await nextTick(); place(); }
watch(open, (v) => {
    const fn = v ? 'addEventListener' : 'removeEventListener';
    window[fn]('resize', place); window[fn]('scroll', place, true);
});

function onInput(e: Event) { emit('update:modelValue', (e.target as HTMLInputElement).value); openList(); active.value = 0; }
function pick(s: string) { emit('update:modelValue', s); open.value = false; }
function onKey(e: KeyboardEvent) {
    const n = suggestions.value.length;
    if (e.key === 'ArrowDown') { e.preventDefault(); open.value = true; active.value = (active.value + 1) % Math.max(n, 1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); active.value = (active.value - 1 + n) % Math.max(n, 1); }
    else if (e.key === 'Enter' && open.value && n) { e.preventDefault(); pick(suggestions.value[active.value]); }
    else if (e.key === 'Escape') open.value = false;
}
const outside = (e: MouseEvent) => {
    const t = e.target as Node;
    if (root.value?.contains(t) || listRef.value?.contains(t)) return;
    open.value = false;
};
onMounted(() => document.addEventListener('mousedown', outside));
onBeforeUnmount(() => {
    document.removeEventListener('mousedown', outside);
    window.removeEventListener('resize', place); window.removeEventListener('scroll', place, true);
});
</script>
