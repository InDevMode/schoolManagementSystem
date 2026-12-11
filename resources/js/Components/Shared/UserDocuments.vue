<template>
    <div class="space-y-4">
        <!-- Ajout -->
        <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-800/40 p-4 space-y-3">
            <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">Ajouter un document</p>
            <AppInput v-model="title" label="Titre (optionnel)" placeholder="Ex : Pièce d'identité, Diplôme…" />
            <AppFileInput
                v-model="file"
                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.jpg,.jpeg,.png,.webp"
                hint="PDF, Word, Excel, images — 10 Mo max"
            />
            <div class="flex justify-end">
                <AppButton :disabled="!file || uploading" @click="upload">
                    {{ uploading ? 'Envoi…' : 'Ajouter' }}
                </AppButton>
            </div>
        </div>

        <!-- Liste -->
        <p v-if="loading" class="text-sm text-gray-400 text-center py-6">Chargement…</p>
        <p v-else-if="!docs.length" class="text-sm text-gray-400 text-center py-6">Aucun document pour cet utilisateur.</p>
        <ul v-else class="space-y-2">
            <li v-for="d in docs" :key="d.id"
                class="flex items-center gap-3 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2.5">
                <FileTypeIcon :filename="d.file_name" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100">{{ d.title }}</p>
                    <p class="truncate text-xs text-gray-400">{{ d.file_name }} · {{ size(d.file_size) }} · {{ fmtDate(d.created_at) }}</p>
                </div>
                <a :href="d.url" target="_blank" rel="noopener"
                   class="px-3 py-1.5 rounded-full text-xs font-semibold bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-900/30 dark:text-primary-300 transition-colors">
                    Ouvrir
                </a>
                <button class="w-8 h-8 rounded-full flex items-center justify-center text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors"
                        aria-label="Supprimer" @click="toDelete = d; showConfirm = true">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </li>
        </ul>

        <ConfirmDialog
            v-model="showConfirm"
            title="Supprimer le document"
            :message="`Supprimer « ${toDelete?.title ?? ''} » définitivement ?`"
            confirm-label="Supprimer"
            variant="danger"
            @confirm="remove"
        />
    </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import { AppInput, AppButton, AppFileInput, ConfirmDialog } from '@/Components/UI';
import FileTypeIcon from '@/Components/UI/FileTypeIcon.vue';
import { useToast } from '@/Composables/useToast';
import { fmtDate } from '@/Utils/dateFormat';

interface Doc { id: string; title: string; file_name: string; file_size: number; url: string; created_at: string }

const props = defineProps<{ userId: string | number; active?: boolean }>();

const toast = useToast();
const docs = ref<Doc[]>([]);
const loading = ref(false);
const uploading = ref(false);
const title = ref('');
const file = ref<File | null>(null);
const showConfirm = ref(false);
const toDelete = ref<Doc | null>(null);

const csrf = () => (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '';
const headers = () => ({ 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' });

const size = (b: number) => b < 1024 ? `${b} o` : b < 1048576 ? `${(b / 1024).toFixed(1)} Ko` : `${(b / 1048576).toFixed(1)} Mo`;

const load = async () => {
    loading.value = true;
    try {
        const res = await fetch(`/admin/users/${props.userId}/documents`, { headers: headers() });
        docs.value = res.ok ? await res.json() : [];
    } catch { docs.value = []; }
    loading.value = false;
};

const upload = async () => {
    if (!file.value) return;
    uploading.value = true;
    try {
        {
            const fd = new FormData();
            fd.append('file', file.value);
            if (title.value) fd.append('title', title.value);
            const res = await fetch(`/admin/users/${props.userId}/documents`, { method: 'POST', headers: headers(), body: fd });
            if (!res.ok) {
                const err = await res.json().catch(() => ({}));
                toast.error(err?.errors?.file?.[0] ?? err?.message ?? 'Échec de l\'envoi du document.');
                uploading.value = false;
                return;
            }
        }
        toast.success('Document ajouté.');
        title.value = '';
        file.value = null;
        await load();
    } catch { toast.error('Échec de l\'envoi du document.'); }
    uploading.value = false;
};

const remove = async () => {
    if (!toDelete.value) return;
    const id = toDelete.value.id;
    const res = await fetch(`/admin/documents/${id}/delete`, { method: 'POST', headers: headers() });
    toDelete.value = null;
    if (res.ok) { toast.success('Document supprimé.'); docs.value = docs.value.filter(d => d.id !== id); }
    else toast.error('Suppression impossible.');
};

watch(() => [props.userId, props.active], () => { if (props.active) load(); }, { immediate: true });
</script>
