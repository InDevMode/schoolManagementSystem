<script setup lang="ts">
import ErrorPage from '@/Components/Shared/ErrorPage.vue';

defineProps<{ message?: string }>();
defineOptions({ layout: null }); // Pas de sidebar sur les pages d'erreur
</script>

<template>
    <ErrorPage
        code="404"
        title="Page introuvable"
        description="La page que vous cherchez n'existe pas ou a été déplacée."
        icon="search"
        :retry="false"
        :message="message"
    />
</template>
