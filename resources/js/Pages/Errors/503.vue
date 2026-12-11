<script setup lang="ts">
import ErrorPage from '@/Components/Shared/ErrorPage.vue';

defineProps<{ message?: string }>();
defineOptions({ layout: null }); // Pas de sidebar sur les pages d'erreur
</script>

<template>
    <ErrorPage
        code="503"
        title="Service indisponible"
        description="L'application est en maintenance ou temporairement surchargée. Revenez dans quelques minutes."
        icon="wrench"
        :retry="true"
        :message="message"
    />
</template>
