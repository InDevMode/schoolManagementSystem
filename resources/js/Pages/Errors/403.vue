<script setup lang="ts">
import ErrorPage from '@/Components/Shared/ErrorPage.vue';

defineProps<{ message?: string }>();
defineOptions({ layout: null }); // Pas de sidebar sur les pages d'erreur
</script>

<template>
    <ErrorPage
        code="403"
        title="Accès refusé"
        description="Vous n'avez pas la permission d'accéder à cette page. Contactez votre administrateur si vous pensez qu'il s'agit d'une erreur."
        icon="lock"
        :retry="false"
        :message="message"
    />
</template>
