<template>
    <div :class="['app-table-shell overflow-x-auto', bordered ? 'rounded-2xl border border-gray-100 dark:border-gray-700' : '']">
        <table v-bind="$attrs" class="app-table w-full text-sm">
            <slot />
        </table>
    </div>
</template>

<script setup lang="ts">
/**
 * Enveloppe de tableau : applique le style commun (en-tête, lignes, survol, séparateurs)
 * à un <thead>/<tbody> fournis en slot. Pour les grilles de saisie, matrices et rapports
 * dont les cellules sont spécifiques ; les listes classiques utilisent DataTable.
 */
withDefaults(defineProps<{ bordered?: boolean }>(), { bordered: false });
defineOptions({ inheritAttrs: false });
</script>

<style scoped>
.app-table :deep(thead th) {
    background: rgb(249 250 251 / 0.7);
    color: rgb(107 114 128);
    font-size: 0.6875rem;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding: 0.75rem 1rem;
    white-space: nowrap;
}
.app-table :deep(thead tr) { border-bottom: 1px solid rgb(243 244 246); }
.app-table :deep(tbody tr) { transition: background-color 0.15s; }
.app-table :deep(tbody tr:hover) { background-color: rgb(249 250 251 / 0.8); }
.app-table :deep(tbody tr + tr) { border-top: 1px solid rgb(243 244 246); }
.app-table :deep(tbody td) { padding-top: 0.75rem; padding-bottom: 0.75rem; }

:global(.dark) .app-table :deep(thead th) { background: rgb(31 41 55 / 0.6); color: rgb(156 163 175); }
:global(.dark) .app-table :deep(thead tr) { border-bottom-color: rgb(55 65 81); }
:global(.dark) .app-table :deep(tbody tr:hover) { background-color: rgb(55 65 81 / 0.3); }
:global(.dark) .app-table :deep(tbody tr + tr) { border-top-color: rgb(55 65 81 / 0.6); }
</style>
