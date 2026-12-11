<template>
    <div class="card p-5 space-y-5">
        <div>
            <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">Images défilantes de la page de connexion</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Ces images défilent sur le panneau gauche de la page de connexion. Activez, réordonnez ou ajoutez les vôtres.</p>
        </div>

        <!-- Liste -->
        <p v-if="loading" class="text-sm text-gray-400 py-4 text-center">Chargement…</p>
        <ul v-else class="space-y-2">
            <li v-for="(s, i) in slides" :key="s.id"
                :class="['flex flex-wrap sm:flex-nowrap items-center gap-3 rounded-2xl border p-2.5 transition-opacity',
                         s.is_active ? 'border-gray-200 dark:border-gray-700' : 'border-dashed border-gray-300 dark:border-gray-700 opacity-60']">
                <div class="w-24 h-16 rounded-xl flex-shrink-0 flex items-center justify-center overflow-hidden bg-gradient-to-br from-[#2A1450] to-[#190B2E]">
                    <img :src="s.url" alt="" class="max-w-full max-h-full object-contain" />
                </div>
                <div class="min-w-0 flex-1 grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <input v-model="s.title" placeholder="Titre" maxlength="80" @change="save(s)"
                           class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-1.5 text-sm text-gray-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-400" />
                    <input v-model="s.subtitle" placeholder="Sous-titre" maxlength="140" @change="save(s)"
                           class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-1.5 text-sm text-gray-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-400" />
                </div>
                <div class="flex items-center gap-1 flex-shrink-0">
                    <AppSwitch :model-value="s.is_active" @update:model-value="(v: boolean) => { s.is_active = v; save(s); }" />
                    <button type="button" class="p-1.5 rounded-full text-gray-400 hover:text-primary-600 hover:bg-primary-50 disabled:opacity-30" :disabled="i === 0" aria-label="Monter" @click="move(i, -1)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                    </button>
                    <button type="button" class="p-1.5 rounded-full text-gray-400 hover:text-primary-600 hover:bg-primary-50 disabled:opacity-30" :disabled="i === slides.length - 1" aria-label="Descendre" @click="move(i, 1)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <button type="button" class="p-1.5 rounded-full text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20" aria-label="Supprimer" @click="toDelete = s; showConfirm = true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </li>
            <li v-if="!slides.length" class="text-sm text-gray-400 text-center py-4">Aucune image : l'illustration par défaut est affichée.</li>
        </ul>

        <!-- Ajout -->
        <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-800/40 p-4 space-y-3">
            <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">Ajouter une image</p>
            <AppFileInput v-model="file" accept="image/*" hint="JPG, PNG, WebP, GIF — 5 Mo max. Un PNG/SVG à fond transparent rend mieux." />
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <AppInput v-model="title" label="Titre" placeholder="Ex : Pilotez votre établissement" />
                <AppInput v-model="subtitle" label="Sous-titre" placeholder="Ex : Une vue d'ensemble claire" />
            </div>
            <div class="flex justify-end">
                <AppButton type="button" :disabled="!file || adding" @click="add">{{ adding ? 'Envoi…' : 'Ajouter' }}</AppButton>
            </div>
        </div>

        <ConfirmDialog v-model="showConfirm" title="Supprimer l'image" confirm-label="Supprimer" variant="danger"
                       :message="`Supprimer « ${toDelete?.title || 'cette image'} » du défilement ?`" @confirm="remove" />
    </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { AppButton, AppFileInput, AppInput, AppSwitch, ConfirmDialog } from '@/Components/UI';
import { useToast } from '@/Composables/useToast';

interface Slide { id: string; title: string | null; subtitle: string | null; url: string; is_active: boolean }

const BASE = '/superadmin/config/login-slides';
const toast = useToast();
const slides = ref<Slide[]>([]);
const loading = ref(true);
const adding = ref(false);
const file = ref<File | null>(null);
const title = ref('');
const subtitle = ref('');
const toDelete = ref<Slide | null>(null);
const showConfirm = ref(false);

const csrf = () => (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '';
const headers = (json = false) => ({ 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', ...(json ? { 'Content-Type': 'application/json' } : {}) });

const load = async () => {
    loading.value = true;
    try { slides.value = await (await fetch(BASE, { headers: headers() })).json(); } catch { slides.value = []; }
    loading.value = false;
};

const add = async () => {
    if (!file.value) return;
    adding.value = true;
    const fd = new FormData();
    fd.append('image', file.value);
    if (title.value) fd.append('title', title.value);
    if (subtitle.value) fd.append('subtitle', subtitle.value);
    const res = await fetch(BASE, { method: 'POST', headers: headers(), body: fd });
    if (res.ok) {
        toast.success('Image ajoutée.');
        file.value = null; title.value = ''; subtitle.value = '';
        await load();
    } else {
        const err = await res.json().catch(() => ({}));
        toast.error(err?.errors?.image?.[0] ?? 'Échec de l\'ajout de l\'image.');
    }
    adding.value = false;
};

const save = async (s: Slide) => {
    const res = await fetch(`${BASE}/${s.id}`, {
        method: 'POST', headers: headers(true),
        body: JSON.stringify({ title: s.title, subtitle: s.subtitle, is_active: s.is_active }),
    });
    if (!res.ok) toast.error('Enregistrement impossible.');
};

const move = async (i: number, dir: number) => {
    const j = i + dir;
    if (j < 0 || j >= slides.value.length) return;
    [slides.value[i], slides.value[j]] = [slides.value[j], slides.value[i]];
    await fetch(`${BASE}/reorder`, { method: 'POST', headers: headers(true), body: JSON.stringify({ ids: slides.value.map(s => s.id) }) });
};

const remove = async () => {
    if (!toDelete.value) return;
    const id = toDelete.value.id;
    const res = await fetch(`${BASE}/${id}/delete`, { method: 'POST', headers: headers() });
    if (res.ok) { slides.value = slides.value.filter(s => s.id !== id); toast.success('Image supprimée.'); }
    else toast.error('Suppression impossible.');
    toDelete.value = null;
};

onMounted(load);
</script>
