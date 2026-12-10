<template>
    <label :for="for" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
        <slot />
        <span v-if="required" class="text-danger-500 ml-0.5">*</span>
    </label>
</template>

<script setup lang="ts">
defineProps<{ for?: string; required?: boolean }>();
</script>
