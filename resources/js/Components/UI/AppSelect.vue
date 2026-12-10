<template>
    <div :class="[block ? 'w-full' : 'inline-block', $attrs.class]" :style="($attrs.style as any)">
        <label v-if="label" :for="selectId" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
            {{ label }}
            <span v-if="required" class="text-danger-500 ml-0.5">*</span>
        </label>

        <button
            :id="selectId"
            ref="triggerRef"
            type="button"
            role="combobox"
            :aria-expanded="open"
            aria-haspopup="listbox"
            :disabled="disabled"
            :class="triggerClasses"
            @click="toggle"
            @keydown="onTriggerKeydown"
        >
            <span :class="['flex-1 truncate text-left', hasValue ? '' : 'text-gray-400 dark:text-gray-500']">
                {{ hasValue ? selectedLabel : effectivePlaceholder }}
            </span>
            <svg :class="['w-4 h-4 flex-shrink-0 text-gray-400 transition-transform duration-200', open ? 'rotate-180' : '']"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <p v-if="error" class="mt-1.5 text-xs text-danger-600 dark:text-danger-400">{{ error }}</p>

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0 -translate-y-1 scale-[0.98]"
                enter-to-class="opacity-100 translate-y-0 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="open"
                    ref="panelRef"
                    :style="panelStyle"
                    class="fixed z-[20000] rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xl shadow-gray-900/10 overflow-hidden"
                >
                    <div v-if="searchable" class="p-2 border-b border-gray-100 dark:border-gray-700">
                        <div class="relative">
                            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                            </svg>
                            <input
                                ref="searchRef"
                                v-model="query"
                                type="text"
                                placeholder="Rechercher…"
                                class="w-full pl-9 pr-3 py-2 text-sm rounded-xl bg-gray-50 dark:bg-gray-700/60 border-0 text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary-500"
                                @keydown="onListKeydown"
                            />
                        </div>
                    </div>

                    <ul role="listbox" class="max-h-64 overflow-y-auto p-1.5" @keydown="onListKeydown" tabindex="-1" ref="listRef">
                        <li v-if="clearable && hasValue">
                            <button type="button" class="w-full text-left px-3 py-2 rounded-xl text-sm text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-700/60"
                                    @click="choose('')">
                                {{ effectivePlaceholder }}
                            </button>
                        </li>
                        <li v-for="(opt, i) in filtered" :key="String(opt.value)" role="option" :aria-selected="isSelected(opt)">
                            <button
                                type="button"
                                :disabled="opt.disabled"
                                :data-idx="i"
                                :class="[
                                    'w-full flex items-center gap-2 px-3 py-2 rounded-xl text-sm text-left transition-colors',
                                    opt.disabled ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer',
                                    isSelected(opt)
                                        ? 'bg-primary-50 dark:bg-primary-900/25 text-primary-700 dark:text-primary-300 font-medium'
                                        : active === i
                                            ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white'
                                            : 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60',
                                ]"
                                @mouseenter="active = i"
                                @click="!opt.disabled && choose(opt.value)"
                            >
                                <span class="flex-1 truncate">{{ opt.label }}</span>
                                <svg v-if="isSelected(opt)" class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </button>
                        </li>
                        <li v-if="!filtered.length" class="px-3 py-6 text-center text-sm text-gray-400">Aucun résultat</li>
                    </ul>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import type { SelectOption } from '@/types';

interface Props {
    modelValue?: string | number | null;
    label?: string;
    options?: SelectOption[];
    placeholder?: string;
    disabled?: boolean;
    required?: boolean;
    error?: string;
    block?: boolean;
    id?: string;
    /** Barre de recherche : auto au-delà de 8 options, forçable avec true/false */
    searchable?: boolean;
    /** Permet de revenir à « aucune sélection » */
    clearable?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    options: () => [],
    block: true,
    searchable: undefined,
    clearable: false,
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
    change: [value: string];
}>();
defineOptions({ inheritAttrs: false });

const selectId   = computed(() => props.id ?? `select-${Math.random().toString(36).slice(2)}`);
const open       = ref(false);
const query      = ref('');
const active     = ref(0);
const triggerRef = ref<HTMLButtonElement>();
const panelRef   = ref<HTMLElement>();
const searchRef  = ref<HTMLInputElement>();
const listRef    = ref<HTMLElement>();
const panelStyle = ref<Record<string, string>>({});

const searchable = computed(() => props.searchable ?? props.options.length > 8);
const norm = (v: unknown) => String(v ?? '');
const isSelected = (o: SelectOption) => norm(o.value) === norm(props.modelValue) && norm(props.modelValue) !== '';

const selectedOption = computed(() => props.options.find(o => norm(o.value) === norm(props.modelValue)));
const hasValue       = computed(() => norm(props.modelValue) !== '' && !!selectedOption.value);
const selectedLabel  = computed(() => selectedOption.value?.label ?? '');

const filtered = computed(() => {
    const q = query.value.trim().toLowerCase();
    return q ? props.options.filter(o => o.label.toLowerCase().includes(q)) : props.options;
});

/** Placeholder : prop explicite → déduit du label → défaut. */
const effectivePlaceholder = computed((): string => {
    if (props.placeholder) return props.placeholder;
    if (props.label) {
        const lbl = props.label.toLowerCase().trim();
        const map: [string[], string][] = [
            [['classe'], 'Sélectionner une classe'], [['période'], 'Sélectionner une période'],
            [['matière'], 'Sélectionner une matière'], [['sujet'], 'Sélectionner un sujet'],
            [['professeur', 'enseignant'], 'Sélectionner un enseignant'],
            [['apprenant', 'étudiant'], 'Sélectionner un apprenant'], [['parent'], 'Sélectionner un parent'],
            [['rôle', 'role'], 'Sélectionner un rôle'], [['statut', 'status'], 'Sélectionner un statut'],
            [['type'], 'Sélectionner un type'], [['année', 'annee'], 'Sélectionner une année'],
            [['mois'], 'Sélectionner un mois'], [['sexe', 'genre'], 'Sélectionner le genre'],
            [['pays'], 'Sélectionner un pays'], [['ville'], 'Sélectionner une ville'],
            [['département', 'service'], 'Sélectionner un département'],
            [['évaluation', 'evaluation'], 'Sélectionner une évaluation'], [['examen'], 'Sélectionner un examen'],
            [['bulletin'], 'Sélectionner un bulletin'], [['congé', 'conge'], 'Sélectionner un type de congé'],
            [['groupe'], 'Sélectionner un groupe'], [['semaine'], 'Sélectionner une semaine'],
            [['catégorie', 'categorie'], 'Sélectionner une catégorie'], [['langue'], 'Sélectionner une langue'],
        ];
        for (const [keys, text] of map) if (keys.some(k => lbl.includes(k))) return text;
        return `Sélectionner ${lbl}`;
    }
    return 'Sélectionner…';
});

const triggerClasses = computed(() => [
    'w-full flex items-center gap-2 rounded-xl border bg-white dark:bg-gray-800 pl-3.5 pr-3 py-2.5 text-sm',
    'text-gray-900 dark:text-gray-100 transition-all duration-200',
    'focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent',
    'disabled:opacity-50 disabled:cursor-not-allowed',
    open.value ? 'ring-2 ring-primary-500 border-transparent' : '',
    props.error ? 'border-danger-500 focus:ring-danger-500' : 'border-gray-300 dark:border-gray-600',
]);

function place() {
    const el = triggerRef.value;
    if (!el) return;
    const r = el.getBoundingClientRect();
    const below = window.innerHeight - r.bottom;
    const panelH = Math.min(320, (props.options.length + 1) * 40 + (searchable.value ? 56 : 0) + 12);
    const up = below < panelH + 12 && r.top > below;
    panelStyle.value = {
        left: `${r.left}px`,
        width: `${r.width}px`,
        ...(up ? { bottom: `${window.innerHeight - r.top + 6}px` } : { top: `${r.bottom + 6}px` }),
    };
}

function toggle() { open.value ? close() : openPanel(); }

async function openPanel() {
    if (props.disabled) return;
    query.value = '';
    active.value = Math.max(0, filtered.value.findIndex(isSelected));
    place();
    open.value = true;
    await nextTick();
    place();
    if (searchable.value) searchRef.value?.focus();
}

function close() { open.value = false; }

function choose(value: string | number) {
    const v = norm(value);
    emit('update:modelValue', v);
    // `change` après la mise à jour du v-model (les handlers lisent la valeur à jour)
    nextTick(() => emit('change', v));
    close();
    triggerRef.value?.focus();
}

function onTriggerKeydown(e: KeyboardEvent) {
    if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) { e.preventDefault(); openPanel(); }
}

function onListKeydown(e: KeyboardEvent) {
    const n = filtered.value.length;
    if (e.key === 'Escape') { e.preventDefault(); close(); triggerRef.value?.focus(); }
    else if (e.key === 'ArrowDown') { e.preventDefault(); active.value = (active.value + 1) % Math.max(n, 1); scrollActive(); }
    else if (e.key === 'ArrowUp')   { e.preventDefault(); active.value = (active.value - 1 + n) % Math.max(n, 1); scrollActive(); }
    else if (e.key === 'Enter') {
        e.preventDefault();
        const o = filtered.value[active.value];
        if (o && !o.disabled) choose(o.value);
    }
}

function scrollActive() {
    nextTick(() => listRef.value?.querySelector<HTMLElement>(`[data-idx="${active.value}"]`)?.scrollIntoView({ block: 'nearest' }));
}

watch(query, () => { active.value = 0; });

const onOutside = (e: MouseEvent) => {
    const t = e.target as Node;
    if (panelRef.value?.contains(t) || triggerRef.value?.contains(t)) return;
    close();
};
watch(open, (v) => {
    if (v) {
        document.addEventListener('mousedown', onOutside);
        window.addEventListener('resize', place);
        window.addEventListener('scroll', place, true);
    } else {
        document.removeEventListener('mousedown', onOutside);
        window.removeEventListener('resize', place);
        window.removeEventListener('scroll', place, true);
    }
});
onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onOutside);
    window.removeEventListener('resize', place);
    window.removeEventListener('scroll', place, true);
});
</script>
