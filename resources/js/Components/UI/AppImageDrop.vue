<template>
    <div
        :class="[
            'relative flex items-center gap-3 rounded-2xl border-2 border-dashed px-3 py-2.5 cursor-pointer transition-colors',
            dragging ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20'
                     : 'border-gray-300 dark:border-gray-600 hover:border-primary-400 hover:bg-gray-50 dark:hover:bg-gray-700/30',
        ]"
        @click="input?.click()"
        @dragover.prevent="dragging = true"
        @dragleave.prevent="dragging = false"
        @drop.prevent="onDrop"
    >
        <input ref="input" type="file" class="hidden" :accept="accept" @change="onPick" />

        <div v-if="preview && shown"
             class="w-14 h-14 rounded-xl overflow-hidden bg-gray-100 dark:bg-gray-700 flex-shrink-0 flex items-center justify-center">
            <img :src="shown" alt="Aperçu" class="max-w-full max-h-full object-cover w-full h-full" />
        </div>
        <div v-else-if="preview"
             class="w-14 h-14 rounded-xl bg-primary-50 dark:bg-primary-900/30 text-primary-600 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>

        <div class="min-w-0 flex-1 text-sm">
            <p v-if="file" class="font-medium text-gray-800 dark:text-gray-100 truncate">{{ file.name }}</p>
            <p v-else class="text-gray-600 dark:text-gray-300">
                <span class="font-semibold text-primary-600">{{ label }}</span> ou glissez-déposez
            </p>
            <p class="text-xs text-gray-400">{{ file ? 'Cliquez pour remplacer' : hint }}</p>
        </div>

        <button v-if="file" type="button" aria-label="Retirer"
                class="p-1.5 rounded-full text-gray-400 hover:text-danger-600 hover:bg-danger-50 dark:hover:bg-danger-900/20"
                @click.stop="set(null)">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
    </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = withDefaults(defineProps<{
    modelValue?: File | null;
    /** Image actuelle (avant tout nouveau choix) */
    src?: string | null;
    accept?: string;
    label?: string;
    hint?: string;
    /** Afficher la vignette d'aperçu intégrée */
    preview?: boolean;
}>(), { accept: 'image/*', label: 'Choisir une image', hint: 'PNG, JPG, WebP', preview: true });

const emit = defineEmits<{ 'update:modelValue': [f: File | null]; change: [f: File | null] }>();

const input    = ref<HTMLInputElement>();
const dragging = ref(false);
const file     = ref<File | null>(props.modelValue ?? null);
const objectUrl = ref<string | null>(null);

const shown = computed(() => objectUrl.value ?? props.src ?? null);

function revoke() { if (objectUrl.value) URL.revokeObjectURL(objectUrl.value); objectUrl.value = null; }

function set(f: File | null) {
    revoke();
    file.value = f;
    if (f && f.type.startsWith('image/')) objectUrl.value = URL.createObjectURL(f);
    emit('update:modelValue', f);
    emit('change', f);
}

watch(() => props.modelValue, (v) => { if ((v ?? null) !== file.value) set(v ?? null); });

function accepts(f: File) {
    if (!props.accept || props.accept === '*') return true;
    return props.accept.split(',').map(a => a.trim().toLowerCase()).some(a =>
        a.endsWith('/*') ? f.type.startsWith(a.slice(0, -1))
        : a.startsWith('.') ? f.name.toLowerCase().endsWith(a)
        : f.type === a);
}

function onPick(e: Event) {
    const el = e.target as HTMLInputElement;
    const f = el.files?.[0];
    if (f) set(f);
    el.value = '';
}

function onDrop(e: DragEvent) {
    dragging.value = false;
    const f = Array.from(e.dataTransfer?.files ?? []).find(accepts);
    if (f) set(f);
}

onBeforeUnmount(revoke);
</script>
