<template>
    <section class="card p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-900/20"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/></svg></span>
                <div>
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">À traiter aujourd'hui</h2>
                    <p class="text-xs text-gray-400">{{ done }} sur {{ tasks.length }} terminée{{ done > 1 ? 's' : '' }}</p>
                </div>
            </div>
            <div class="mt-2 h-1.5 w-28 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-full rounded-full bg-primary-600 transition-all" :style="{ width: pct + '%' }"></div></div>
        </div>

        <p v-if="banner" class="mt-4 rounded-xl bg-primary-50/70 px-3 py-2.5 text-sm text-gray-700 dark:bg-primary-900/15 dark:text-gray-200" v-html="banner"></p>

        <ul class="mt-4 space-y-2.5">
            <li v-for="t in tasks" :key="t.key" class="flex items-center gap-3">
                <span :class="['grid h-5 w-5 shrink-0 place-items-center rounded-md border', t.done ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-300 dark:border-gray-600']">
                    <svg v-if="t.done" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
                <span :class="['grid h-9 w-9 shrink-0 place-items-center rounded-xl', TONES[t.tone ?? 'primary']]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="t.icon"></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <p :class="['truncate text-sm font-medium', t.done ? 'text-gray-400 line-through' : 'text-gray-900 dark:text-white']">{{ t.title }}</p>
                    <p class="truncate text-xs text-gray-400">{{ t.sub }}</p>
                </div>
                <span v-if="t.badge && !t.done" class="shrink-0 rounded-full bg-primary-50 px-2 py-0.5 text-[11px] font-medium text-primary-700 ring-1 ring-primary-100 dark:bg-primary-900/20 dark:text-primary-300">{{ t.badge }}</span>
                <Link v-if="!t.done" :href="t.href" :class="['shrink-0 rounded-xl px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400', t.primary ? 'bg-primary-600 text-white hover:bg-primary-700' : 'border border-gray-200 text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700']">{{ t.cta }}</Link>
                <span v-else class="shrink-0 rounded-xl px-3 py-1.5 text-xs font-semibold text-gray-300">Ouvrir</span>
            </li>
        </ul>
    </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

export interface DashTask {
    key: string; done: boolean; title: string; sub: string; cta: string; href: string; icon: string;
    badge?: string | null; primary?: boolean; tone?: 'primary' | 'sky' | 'emerald' | 'amber' | 'rose';
}

const props = defineProps<{ tasks: DashTask[]; banner?: string }>();
const done = computed(() => props.tasks.filter(t => t.done).length);
const pct  = computed(() => props.tasks.length ? (done.value / props.tasks.length) * 100 : 0);

const TONES: Record<string, string> = {
    primary: 'bg-primary-50 text-primary-600 dark:bg-primary-900/20',
    sky:     'bg-sky-50 text-sky-600 dark:bg-sky-900/20',
    emerald: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20',
    amber:   'bg-amber-50 text-amber-500 dark:bg-amber-900/20',
    rose:    'bg-rose-50 text-rose-500 dark:bg-rose-900/20',
};
</script>
