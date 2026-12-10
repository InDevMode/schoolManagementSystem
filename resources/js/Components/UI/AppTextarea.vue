<template>
    <div :class="block ? 'w-full' : ''">
        <label v-if="label" :for="inputId" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
            {{ label }}<span v-if="required" class="text-danger-500 ml-0.5">*</span>
        </label>
        <textarea
            :id="inputId"
            v-bind="$attrs"
            :value="modelValue"
            :rows="rows"
            :placeholder="placeholder"
            :disabled="disabled"
            :required="required"
            :class="[
                'w-full rounded-xl border bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm resize-y',
                'placeholder-gray-400 dark:placeholder-gray-500 transition-all duration-200',
                'focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent',
                'disabled:opacity-50 disabled:cursor-not-allowed',
                error ? 'border-danger-500 focus:ring-danger-500' : 'border-gray-300 dark:border-gray-600',
            ]"
            @input="$emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
        />
        <p v-if="error" class="mt-1.5 text-xs text-danger-600 dark:text-danger-400">{{ error }}</p>
        <p v-else-if="hint" class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">{{ hint }}</p>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(defineProps<{
    modelValue?: string; label?: string; placeholder?: string; rows?: number;
    disabled?: boolean; required?: boolean; error?: string; hint?: string; block?: boolean; id?: string;
}>(), { rows: 3, block: true });

defineEmits<{ 'update:modelValue': [value: string] }>();
defineOptions({ inheritAttrs: false });

const inputId = computed(() => props.id ?? `textarea-${Math.random().toString(36).slice(2)}`);
</script>
