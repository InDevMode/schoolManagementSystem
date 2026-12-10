<template>
    <label :class="['inline-flex items-center gap-3 select-none', disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer']">
        <button type="button" role="switch" :aria-checked="modelValue" :disabled="disabled"
                :class="['relative w-10 h-6 rounded-full transition-colors duration-200 flex-shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900',
                         modelValue ? 'bg-primary-600' : 'bg-gray-300 dark:bg-gray-600']"
                @click="$emit('update:modelValue', !modelValue)">
            <span :class="['absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform duration-200', modelValue ? 'translate-x-4' : '']" />
        </button>
        <span v-if="label || $slots.default" class="text-sm text-gray-700 dark:text-gray-300">
            <template v-if="label">{{ label }}</template><slot />
        </span>
    </label>
</template>

<script setup lang="ts">
withDefaults(defineProps<{ modelValue?: boolean; label?: string; disabled?: boolean }>(), { modelValue: false });
defineEmits<{ 'update:modelValue': [value: boolean] }>();
</script>
