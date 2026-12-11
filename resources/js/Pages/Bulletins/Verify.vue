<template>
    <div class="min-h-screen grid place-items-center bg-slate-100 p-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl ring-1 ring-slate-200">
            <div v-if="valid && data">
                <div class="flex items-center gap-2 text-emerald-600 font-semibold">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/></svg>
                    Bulletin authentique
                </div>
                <dl class="mt-4 space-y-2 text-sm">
                    <div v-for="r in rows" :key="r[0]" class="flex justify-between gap-4 border-b border-slate-100 pb-1.5"><dt class="text-slate-500">{{ r[0] }}</dt><dd class="text-right font-medium text-slate-900">{{ r[1] }}</dd></div>
                </dl>
            </div>
            <div v-else class="text-center">
                <p class="text-lg font-semibold text-rose-600">Document introuvable</p>
                <p class="mt-1 text-sm text-slate-500">Ce bulletin n'existe pas ou n'a pas été publié.</p>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
const props = defineProps<{ valid: boolean; data: any }>();
defineOptions({ layout: null });
const rows = computed(() => props.data ? [['N°', props.data.numero], ['Établissement', props.data.ecole], ['Élève', props.data.eleve], ['Classe', props.data.classe], ['Période', props.data.periode], ['Moyenne', `${props.data.moyenne} / 20`]] : []);
</script>
