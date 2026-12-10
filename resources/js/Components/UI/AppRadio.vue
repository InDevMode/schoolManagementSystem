<template>
    <label :class="['inline-flex items-center gap-2.5 group select-none', disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer']">
        <span class="relative inline-flex flex-shrink-0">
            <input type="radio" class="peer sr-only" :value="value" :checked="modelValue === value"
                   :disabled="disabled" @change="$emit('update:modelValue', value)" />
            <span :class="[
                'w-[18px] h-[18px] rounded-full border flex items-center justify-center transition-all duration-150 bg-white dark:bg-gray-800',
                'peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500 peer-focus-visible:ring-offset-1 dark:peer-focus-visible:ring-offset-gray-900',
                modelValue === value ? 'border-primary-600 border-[5px]' : 'border-gray-300 dark:border-gray-500 group-hover:border-primary-400',
            ]" />
        </span>
        <span v-if="label || $slots.default" class="text-sm text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">
            <template v-if="label">{{ label }}</template>
            <slot />
        </span>
    </label>
</template>

<script setup lang="ts">
interface Props {
    modelValue?: string | number;
    value: string | number;
    label?: string;
    disabled?: boolean;
}
withDefaults(defineProps<Props>(), { disabled: false });
defineEmits<{ 'update:modelValue': [value: string | number] }>();
</script>
