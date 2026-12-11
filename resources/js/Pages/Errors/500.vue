<script setup lang="ts">
import ErrorPage from '@/Components/Shared/ErrorPage.vue';

defineProps<{ message?: string }>();
defineOptions({ layout: null }); // Pas de sidebar sur les pages d'erreur
</script>

<template>
    <ErrorPage
        code="500"
        title="Erreur du serveur"
        description="Une erreur inattendue est survenue de notre côté. Nos équipes ont été informées, veuillez réessayer dans un instant."
        icon="alert"
        :retry="true"
        :message="message"
    />
</template>
