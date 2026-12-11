<template>
    <div :class="block ? 'w-full' : ''">
        <label v-if="label" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
            {{ label }}<span v-if="required" class="text-danger-500 ml-0.5">*</span>
        </label>

        <div
            :class="[
                'relative rounded-2xl border-2 border-dashed px-4 py-5 text-center transition-colors cursor-pointer',
                dragging ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20'
                         : 'border-gray-300 dark:border-gray-600 hover:border-primary-400 hover:bg-gray-50 dark:hover:bg-gray-700/30',
                error ? '!border-danger-500' : '',
                disabled ? 'opacity-50 pointer-events-none' : '',
            ]"
            @click="input?.click()"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <input ref="input" type="file" class="hidden" :accept="accept" :multiple="multiple" @change="onPick" />

            <template v-if="!files.length">
                <div class="mx-auto w-10 h-10 rounded-xl bg-primary-50 dark:bg-primary-900/30 text-primary-600 flex items-center justify-center mb-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                </div>
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    <span class="font-semibold text-primary-600">Cliquez pour choisir</span> ou glissez-déposez
                </p>
                <p v-if="hint" class="text-xs text-gray-400 mt-0.5">{{ hint }}</p>
            </template>

            <ul v-else class="space-y-2 text-left" @click.stop>
                <li v-for="(f, i) in files" :key="i"
                    class="flex items-center gap-3 rounded-xl bg-gray-50 dark:bg-gray-700/40 px-3 py-2">
                    <video v-if="previews[i] && f.type.startsWith('video/')" :src="previews[i]!" muted preload="metadata" class="w-14 h-14 rounded-lg object-cover flex-shrink-0 bg-black" />
                    <img v-else-if="previews[i]" :src="previews[i]!" alt="" class="w-14 h-14 rounded-lg object-cover flex-shrink-0" />
                    <div v-else class="w-9 h-9 rounded-lg bg-primary-50 dark:bg-primary-900/30 text-primary-600 flex items-center justify-center flex-shrink-0 text-[10px] font-bold uppercase">
                        {{ ext(f.name) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-100 truncate">{{ f.name }}</p>
                        <p class="text-xs text-gray-400">{{ size(f.size) }}</p>
                    </div>
                    <button type="button" class="p-1 rounded-lg text-gray-400 hover:text-danger-600 hover:bg-danger-50 dark:hover:bg-danger-900/20" @click="remove(i)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </li>
            </ul>
        </div>

        <p v-if="error" class="mt-1.5 text-xs text-danger-600 dark:text-danger-400">{{ error }}</p>
    </div>
</template>

<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';

const props = withDefaults(defineProps<{
    modelValue?: File | File[] | null;
    label?: string; accept?: string; multiple?: boolean; hint?: string;
    required?: boolean; disabled?: boolean; error?: string; block?: boolean;
}>(), { block: true });

const emit = defineEmits<{ 'update:modelValue': [value: any]; change: [files: File[]] }>();

const input    = ref<HTMLInputElement>();
const dragging = ref(false);
const files    = ref<File[]>([]);
const previews = ref<(string | null)[]>([]);

watch(() => props.modelValue, (v) => {
    files.value = !v ? [] : Array.isArray(v) ? v : [v];
    rebuildPreviews();
}, { immediate: true });

function rebuildPreviews() {
    previews.value.forEach(u => u && URL.revokeObjectURL(u));
    previews.value = files.value.map(f => (f.type.startsWith('image/') || f.type.startsWith('video/')) ? URL.createObjectURL(f) : null);
}

function commit(list: File[]) {
    files.value = list;
    rebuildPreviews();
    emit('update:modelValue', props.multiple ? list : (list[0] ?? null));
    emit('change', list);
}

function onPick(e: Event) {
    const el = e.target as HTMLInputElement;
    const picked = Array.from(el.files ?? []);
    commit(props.multiple ? [...files.value, ...picked] : picked.slice(0, 1));
    el.value = '';
}

function onDrop(e: DragEvent) {
    dragging.value = false;
    const dropped = Array.from(e.dataTransfer?.files ?? []);
    commit(props.multiple ? [...files.value, ...dropped] : dropped.slice(0, 1));
}

function remove(i: number) { commit(files.value.filter((_, idx) => idx !== i)); }

const ext  = (n: string) => (n.split('.').pop() ?? '').slice(0, 4);
const size = (b: number) => b > 1048576 ? `${(b / 1048576).toFixed(1)} Mo` : `${Math.max(1, Math.round(b / 1024))} Ko`;

onBeforeUnmount(() => previews.value.forEach(u => u && URL.revokeObjectURL(u)));
</script>
