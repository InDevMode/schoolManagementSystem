<template>
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Mon bulletin</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ detail.bulletin?.period_name }}</p>
            </div>
            <a :href="`/student/my_bulletins/${detail.bulletin?.id}/print`" target="_blank">
                <AppButton variant="secondary">
                    <template #icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                        </svg>
                    </template>
                    Télécharger / Imprimer
                </AppButton>
            </a>
        </div>

        <div class="overflow-x-auto pb-4"><BulletinSheet :sheet="sheet" /></div>
    </div>
</template>

<script setup lang="ts">
import { AppButton } from '@/Components/UI';
import BulletinSheet from '@/Components/Shared/BulletinSheet.vue';

defineProps<{
    detail:   { bulletin: any; subjects: any[] };
    settings?: any;
    sheet:     any;
}>();

</script>
