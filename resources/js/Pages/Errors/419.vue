<script setup lang="ts">
import ErrorPage from '@/Components/Shared/ErrorPage.vue';

defineProps<{ message?: string }>();
defineOptions({ layout: null }); // Pas de sidebar sur les pages d'erreur
</script>

<template>
    <ErrorPage
        code="419"
        title="Session expirée"
        description="Votre session a expiré. Rechargez la page puis réessayez."
        icon="clock"
        :retry="true"
        :message="message"
    />
</template>
