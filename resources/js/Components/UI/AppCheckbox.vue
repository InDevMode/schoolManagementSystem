<template>
    <component :is="bare ? 'span' : 'label'" :class="['inline-flex items-center gap-2.5 group select-none', disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer']">
        <span class="relative inline-flex flex-shrink-0">
            <input
                ref="inputRef"
                type="checkbox"
                class="peer sr-only"
                :checked="checked"
                :disabled="disabled"
                @click="lastShift = ($event as MouseEvent).shiftKey"
                @change="onChange"
            />
            <span
                :class="[
                    size === 'sm' ? 'w-3.5 h-3.5 rounded' : 'w-[18px] h-[18px] rounded-md',
                    'border flex items-center justify-center transition-all duration-150',
                    tone === 'light' ? 'border-white/70 bg-white/10' : 'border-gray-300 dark:border-gray-500 bg-white dark:bg-gray-800',
                    tone === 'light' ? '' : 'group-hover:border-primary-400',
                    'peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500 peer-focus-visible:ring-offset-1 dark:peer-focus-visible:ring-offset-gray-900',
                    (checked || indeterminate)
                        ? (tone === 'success' ? '!bg-emerald-500 !border-emerald-500'
                            : tone === 'light' ? '!bg-white !border-white'
                            : '!bg-primary-600 !border-primary-600 shadow-sm shadow-primary-600/30')
                        : '',
                ]"
            >
                <svg v-if="indeterminate" :class="tone === 'light' ? 'text-primary-600' : 'text-white'" :style="{ width: size === 'sm' ? '10px' : '12px', height: size === 'sm' ? '10px' : '12px' }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round">
                    <path d="M6 12h12" />
                </svg>
                <svg v-else-if="checked" :class="tone === 'light' ? 'text-primary-600' : 'text-white'" :style="{ width: size === 'sm' ? '10px' : '12px', height: size === 'sm' ? '10px' : '12px' }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 13l4 4L19 7" />
                </svg>
            </span>
        </span>
        <span v-if="label || $slots.default" class="text-sm text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">
            <template v-if="label">{{ label }}</template>
            <slot />
        </span>
    </component>
</template>

<script setup lang="ts">
import { computed, ref, watchEffect } from 'vue';

interface Props {
    /** boolean, ou tableau de valeurs quand `value` est fourni */
    modelValue?: boolean | (string | number)[];
    value?: string | number;
    label?: string;
    disabled?: boolean;
    indeterminate?: boolean;
    size?: 'sm' | 'md';
    tone?: 'primary' | 'success' | 'light';
    /** Rendu sans <label> (quand un <label> parent gère déjà le clic) */
    bare?: boolean;
}
const props = withDefaults(defineProps<Props>(), { disabled: false, indeterminate: false, size: 'md', tone: 'primary', bare: false });
const emit  = defineEmits<{ 'update:modelValue': [value: any]; change: [checked: boolean]; toggle: [checked: boolean, shiftKey: boolean] }>();
const lastShift = ref(false);

const inputRef = ref<HTMLInputElement>();

const checked = computed(() =>
    Array.isArray(props.modelValue) && props.value !== undefined
        ? props.modelValue.includes(props.value)
        : !!props.modelValue,
);

watchEffect(() => { if (inputRef.value) inputRef.value.indeterminate = props.indeterminate; }, { flush: 'post' });

function onChange(e: Event) {
    const isOn = (e.target as HTMLInputElement).checked;
    if (Array.isArray(props.modelValue) && props.value !== undefined) {
        const next = props.modelValue.filter(v => v !== props.value);
        if (isOn) next.push(props.value);
        emit('update:modelValue', next);
    } else {
        emit('update:modelValue', isOn);
    }
    emit('change', isOn);
    emit('toggle', isOn, lastShift.value);
}
</script>
