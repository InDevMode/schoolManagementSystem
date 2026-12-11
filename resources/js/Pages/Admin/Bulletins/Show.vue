<template>
    <div class="space-y-6">

        <!-- En-tête actions -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Bulletin scolaire</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    {{ detail.bulletin?.student_last_name }} {{ detail.bulletin?.student_name }} — {{ detail.bulletin?.period_name }}
                </p>
            </div>
            <div class="flex gap-2">
                <AppButton variant="secondary" @click="printBulletin">
                    <template #icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                        </svg>
                    </template>
                    Imprimer
                </AppButton>
                <AppButton v-if="detail.bulletin?.status === 'draft'" variant="success" :loading="publishing" @click="publish">
                    Publier
                </AppButton>
            </div>
        </div>

        <!-- Appréciation générale (modifiable) -->
        <div class="card p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase mb-2">Appréciation générale</p>
            <div v-if="!editingComment" class="flex items-start gap-3">
                <p class="text-sm text-gray-700 dark:text-gray-300 italic flex-1 min-h-[2rem]">
                    {{ detail.bulletin?.teacher_comment || 'Aucun commentaire saisi.' }}
                </p>
                <button class="text-xs text-primary-500 hover:underline flex-shrink-0" @click="editingComment = true">Modifier</button>
            </div>
            <div v-else class="flex gap-2">
                <AppTextarea v-model="comment" :rows="2" class="flex-1"/>
                <div class="flex flex-col gap-1">
                    <AppButton size="sm" :loading="savingComment" @click="saveComment">OK</AppButton>
                    <AppButton size="sm" variant="ghost" @click="editingComment = false">Annuler</AppButton>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto pb-4"><BulletinSheet :sheet="sheet" /></div>

        <!-- Statut -->
        <div class="flex justify-center">
            <AppBadge :variant="detail.bulletin?.status === 'published' ? 'success' : 'secondary'" class="text-sm" dot>
                {{ detail.bulletin?.status === 'published' ? 'Bulletin publié — visible par l\'apprenant et ses parents' : 'Brouillon — non visible par l\'apprenant' }}
            </AppBadge>
        </div>

    </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { AppButton, AppBadge, AppTextarea } from '@/Components/UI';
import BulletinSheet from '@/Components/Shared/BulletinSheet.vue';
import { useToast } from '@/Composables/useToast';
import axios from 'axios';

const toast = useToast();

const props = defineProps<{
    detail:   { bulletin: any; subjects: any[] };
    settings: any;
    sheet:    any;
}>();

const publishing    = ref(false);
const editingComment = ref(false);
const savingComment  = ref(false);
const comment = ref(props.detail.bulletin?.teacher_comment ?? '');

const publish = () => {
    publishing.value = true;
    router.post(`/admin/bulletins/publish/${props.detail.bulletin.id}`, {}, {
        onFinish: () => { publishing.value = false; },
        onSuccess: () => toast.success('Bulletin publié avec succès.'),
    });
};

const printBulletin = () => {
    window.open(`/admin/bulletins/print/${props.detail.bulletin.id}`, '_blank');
};

const saveComment = async () => {
    savingComment.value = true;
    try {
        await axios.post(`/admin/bulletins/comment/${props.detail.bulletin.id}`, { teacher_comment: comment.value });
        toast.success('Commentaire enregistré.');
        editingComment.value = false;
    } catch {
        toast.error('Erreur lors de l\'enregistrement.');
    } finally {
        savingComment.value = false;
    }
};
</script>
