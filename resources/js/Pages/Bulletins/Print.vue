<template>
    <div class="min-h-screen bg-slate-100 print:bg-white">
        <!-- Barre d'outils (écran uniquement) -->
        <div class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/80 backdrop-blur print:hidden">
            <div class="mx-auto flex max-w-[210mm] items-center justify-between gap-3 px-4 py-2.5">
                <div class="flex items-center gap-2 text-sm">
                    <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span></span>
                    <span class="font-medium text-slate-900">Aperçu du bulletin</span>
                    <span class="hidden text-slate-400 sm:inline">· A4 portrait · prêt pour le PDF</span>
                </div>
                <button type="button" class="inline-flex items-center gap-2 rounded-full bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm shadow-primary-600/30 transition hover:bg-primary-700" @click="print">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/></svg>
                    Imprimer / PDF
                </button>
            </div>
        </div>
        <div class="py-6 md:py-10 print:py-0"><BulletinSheet :sheet="sheet" /></div>
    </div>
</template>

<script setup lang="ts">
import BulletinSheet from '@/Components/Shared/BulletinSheet.vue';

defineProps<{ sheet: any }>();
defineOptions({ layout: null });
const print = () => window.print();
</script>

<style>
@page { size: A4 portrait; margin: 0; }
@media print { html, body { background: #fff !important; } }
</style>
