<script setup lang="ts">
import ErrorPage from '@/Components/Shared/ErrorPage.vue';

defineProps<{ message?: string }>();
defineOptions({ layout: null }); // Pas de sidebar sur les pages d'erreur
</script>

<template>
    <ErrorPage
        code="429"
        title="Trop de requêtes"
        description="Vous avez effectué trop de requêtes en peu de temps. Patientez un instant avant de réessayer."
        icon="clock"
        :retry="true"
        :message="message"
    />
</template>
