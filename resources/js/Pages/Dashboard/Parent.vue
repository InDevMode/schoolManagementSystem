<template>
    <div class="space-y-5">

        <!-- ══ En-tête ═══════════════════════════════════════════════════════ -->
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs text-gray-400">Pilotage <span class="mx-1">›</span> <span class="text-gray-600 dark:text-gray-300">Tableau de bord</span></p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ greeting }}, {{ title }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <span class="capitalize">{{ todayLabel }}</span>
                    <span v-if="currentPeriod?.name" class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-medium text-primary-700 ring-1 ring-primary-100 dark:bg-primary-900/20 dark:text-primary-300 dark:ring-primary-800">{{ currentPeriod.name }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <Link href="/parent/my_noticeboard" class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.mega"></svg>Annonces de l'école
                </Link>
                <Link v-if="child" :href="`/parent/my_student/feescollections/${child.id}`" class="inline-flex items-center gap-2 rounded-full bg-primary-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm shadow-primary-600/30 transition hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.wallet"></svg>Contributions
                </Link>
            </div>
        </header>

        <div v-if="!children.length" class="card p-8 text-center">
            <p class="text-base font-semibold text-gray-900 dark:text-white">Aucun enfant rattaché à votre compte</p>
            <p class="mt-1 text-sm text-gray-400">Contactez l'administration de l'école pour associer vos enfants à votre compte.</p>
        </div>

        <template v-else-if="child">
            <!-- ══ Sélecteur d'enfant ════════════════════════════════════════ -->
            <div class="flex flex-wrap gap-3" role="tablist" aria-label="Choisir un enfant">
                <button v-for="c in children" :key="c.id" type="button" role="tab" :aria-selected="c.id === selected" @click="selected = c.id"
                        :class="['flex items-center gap-3 rounded-2xl border px-3.5 py-2.5 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400', c.id === selected ? 'border-primary-300 bg-white shadow-sm ring-1 ring-primary-200 dark:bg-gray-800' : 'border-gray-200 bg-white/60 hover:bg-white dark:border-gray-700 dark:bg-gray-800/60']">
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-primary-100 text-xs font-bold text-primary-700">{{ initials(c.name) }}</span>
                    <span class="min-w-0"><b class="block text-sm text-gray-900 dark:text-white">{{ c.first }}</b><span class="block max-w-[200px] truncate text-xs text-gray-400">{{ [c.board.className, c.school].filter(Boolean).join(' · ') }}</span></span>
                    <svg v-if="c.id === selected" class="h-5 w-5 text-primary-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" v-html="IC.check"></svg>
                </button>
            </div>

            <!-- ══ Bandeau contributions ═════════════════════════════════════ -->
            <div v-if="child.fees.remaining > 0" class="flex flex-wrap items-center gap-4 rounded-2xl border border-amber-200 bg-amber-50/70 p-4 dark:border-amber-900/40 dark:bg-amber-900/10">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-amber-100 text-amber-600"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.wallet"></svg></span>
                <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-gray-900 dark:text-white">Contributions de {{ child.first }} : {{ money(child.fees.remaining) }} FCFA restent à payer</p><p class="text-xs text-amber-800/80 dark:text-amber-300/80">{{ money(child.fees.paid) }} FCFA déjà réglés sur {{ money(child.fees.total) }} FCFA.</p></div>
                <Link :href="`/parent/my_student/feescollections/${child.id}`" class="rounded-xl bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400">Payer maintenant</Link>
            </div>

            <!-- ══ Fiche enfant + contributions ══════════════════════════════ -->
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.7fr_1fr]">
                <section class="card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="grid h-12 w-12 place-items-center rounded-full bg-primary-100 text-sm font-bold text-primary-700">{{ initials(child.name) }}</span>
                            <div><h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ child.name }}</h2><p class="text-sm text-gray-400">{{ [child.board.className, child.school].filter(Boolean).join(' · ') }}</p></div>
                        </div>
                        <span v-if="mention(child.board.average)" class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 ring-1 ring-amber-200">{{ mention(child.board.average) }}</span>
                    </div>
                    <div class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-4">
                        <div class="rounded-xl border border-gray-100 p-3.5 dark:border-gray-700"><p class="text-xs text-gray-400">Moyenne actuelle</p><p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ child.board.average != null ? fr(child.board.average, 2) : '—' }}<span class="text-sm font-normal text-gray-400"> /20</span></p>
                            <p v-if="delta(child) !== null" :class="['text-[11px] font-semibold', delta(child)! >= 0 ? 'text-emerald-600' : 'text-rose-600']">{{ delta(child)! >= 0 ? '+' : '' }}{{ fr(delta(child)!, 2) }} vs {{ child.board.prevPeriod }}</p></div>
                        <div class="rounded-xl border border-gray-100 p-3.5 dark:border-gray-700"><p class="text-xs text-gray-400">Rang</p><p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ child.board.rank ?? '—' }}<sup v-if="child.board.rank" class="text-sm">{{ child.board.rank === 1 ? 'er' : 'e' }}</sup><span class="text-sm font-normal text-gray-400"> /{{ child.board.ranked || child.board.classSize }}</span></p></div>
                        <div class="rounded-xl border border-gray-100 p-3.5 dark:border-gray-700"><p class="text-xs text-gray-400">Présence</p><p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ child.board.attendance.rate != null ? child.board.attendance.rate : '—' }}<span class="text-sm font-normal text-gray-400"> %</span></p>
                            <p class="text-[11px] text-gray-400">{{ child.board.attendance.late }} retard{{ child.board.attendance.late > 1 ? 's' : '' }} · {{ child.board.attendance.absent }} absence{{ child.board.attendance.absent > 1 ? 's' : '' }}</p></div>
                        <div class="rounded-xl border border-gray-100 p-3.5 dark:border-gray-700"><p class="text-xs text-gray-400">Moyenne de la classe</p><p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ child.board.classAverage != null ? fr(child.board.classAverage, 2) : '—' }}<span class="text-sm font-normal text-gray-400"> /20</span></p></div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2 text-sm">
                        <Link :href="`/parent/my_student/${child.id}/grades`" class="rounded-xl border border-gray-200 px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200">Notes</Link>
                        <Link :href="`/parent/my_student/attendance/${child.id}`" class="rounded-xl border border-gray-200 px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200">Présences</Link>
                        <Link :href="`/parent/my_student/${child.id}/bulletins`" class="rounded-xl border border-gray-200 px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200">Bulletins</Link>
                        <Link :href="`/parent/my_student/${child.id}/subject`" class="rounded-xl border border-gray-200 px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200">Matières</Link>
                    </div>
                </section>

                <DashPanel :title="`Contributions ${schoolYear}`" :icon="IC.wallet" tone="emerald">
                    <template #action><Link :href="`/parent/my_student/feescollections/${child.id}`" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Détail ›</Link></template>
                    <div class="flex items-center gap-5">
                        <div class="relative shrink-0"><ProgressRing :percent="child.fees.rate" color="primary" :size="104" :stroke="11" :show-value="false" />
                            <div class="absolute inset-0 grid place-items-center text-center"><div><p class="text-xl font-bold text-gray-900 dark:text-white">{{ child.fees.rate }} %</p><p class="text-[10px] text-gray-400">payé</p></div></div></div>
                        <div class="space-y-3"><div><p class="text-xs text-gray-400">Déjà payé</p><p class="text-lg font-bold text-gray-900 dark:text-white">{{ money(child.fees.paid) }} <span class="text-xs font-normal text-gray-400">FCFA</span></p></div>
                            <div><p class="text-xs text-gray-400">Reste à payer</p><p class="text-lg font-bold text-gray-900 dark:text-white">{{ money(child.fees.remaining) }} <span class="text-xs font-normal text-gray-400">FCFA</span></p></div></div>
                    </div>
                    <Link v-if="child.fees.remaining > 0" :href="`/parent/my_student/feescollections/${child.id}`" class="mt-5 block rounded-xl bg-primary-600 py-2.5 text-center text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400">Payer {{ money(child.fees.remaining) }} FCFA</Link>
                    <p v-else class="mt-5 rounded-xl bg-emerald-50 py-2.5 text-center text-sm font-medium text-emerald-700">Contributions entièrement réglées</p>
                </DashPanel>
            </div>

            <!-- ══ Évolution · Remarques ═════════════════════════════════════ -->
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.4fr_1fr]">
                <DashPanel title="Évolution académique" :subtitle="`Moyenne de ${child.first} et moyenne de la classe`" :icon="IC.chart">
                    <ApexArea v-if="trend.categories.length > 1" :series="trend.series" :categories="trend.categories" :height="240" :colors="['#7C3AED', '#9CA3AF']" />
                    <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">L'évolution apparaîtra dès que des notes de plusieurs mois seront validées.</p>
                </DashPanel>

                <DashPanel title="Remarques des enseignants" subtitle="Issues des bulletins publiés" :icon="IC.mega" tone="sky">
                    <template #action><Link :href="`/parent/my_student/${child.id}/bulletins`" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Voir tout ›</Link></template>
                    <ul v-if="remarks.length" class="space-y-2.5">
                        <li v-for="b in remarks" :key="b.id" class="rounded-xl border border-gray-100 p-3 dark:border-gray-700">
                            <div class="flex items-center justify-between text-xs text-gray-400"><b class="text-gray-700 dark:text-gray-200">{{ b.period ?? 'Bulletin' }}</b><span>{{ shortDate(b.date) }}</span></div>
                            <p class="mt-1.5 border-l-2 border-primary-300 pl-2.5 text-sm text-gray-700 dark:text-gray-200">{{ b.comment || b.appreciation }}</p>
                        </li>
                    </ul>
                    <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucune remarque pour le moment.</p>
                </DashPanel>
            </div>

            <!-- ══ Timeline · Échéancier · Activités ═════════════════════════ -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <DashPanel title="Timeline scolaire" subtitle="Tout ce qui s'est passé récemment" :icon="IC.cal">
                    <ul v-if="child.timeline.length" class="space-y-3.5">
                        <li v-for="(e, i) in child.timeline" :key="i" class="flex gap-3">
                            <span :class="['grid h-8 w-8 shrink-0 place-items-center rounded-full', KIND[e.kind]?.tone ?? 'bg-gray-100 text-gray-500']"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="KIND[e.kind]?.icon ?? IC.doc"></svg></span>
                            <div class="min-w-0"><p class="text-sm text-gray-900 dark:text-white">{{ e.text }}<span v-if="e.sub" class="text-gray-400"> · {{ e.sub }}</span></p><p class="text-xs text-gray-400">{{ shortDate(e.at) }}</p></div>
                        </li>
                    </ul>
                    <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Rien à signaler récemment.</p>
                </DashPanel>

                <DashPanel title="Échéancier" :subtitle="`Contributions de ${child.first}`" :icon="IC.doc" tone="amber">
                    <ul v-if="child.fees.list.length" class="divide-y divide-gray-100 dark:divide-gray-700">
                        <li v-for="f in child.fees.list" :key="f.id" class="flex items-center justify-between gap-3 py-2.5">
                            <div class="flex items-center gap-2.5"><i :class="['h-2 w-2 rounded-full', f.status === 'paid' ? 'bg-emerald-500' : f.status === 'partial' ? 'bg-amber-500' : 'bg-gray-300']"></i><div><p class="text-sm font-medium text-gray-900 dark:text-white">{{ f.type || 'Contribution' }}</p><p class="text-xs text-gray-400">{{ shortDate(f.created) }}</p></div></div>
                            <div class="flex items-center gap-2"><b class="text-sm tabular-nums text-gray-900 dark:text-white">{{ money(f.total) }} F</b>
                                <span :class="['rounded-full px-2 py-0.5 text-[11px] font-medium ring-1', f.status === 'paid' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : f.status === 'partial' ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-gray-100 text-gray-500 ring-gray-200']">{{ f.status === 'paid' ? 'Payé' : f.status === 'partial' ? 'Partiel' : 'À payer' }}</span></div>
                        </li>
                    </ul>
                    <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucune contribution enregistrée.</p>
                </DashPanel>

                <DashPanel title="Activités scolaires" subtitle="Événements à venir" :icon="IC.mega" tone="rose">
                    <ul v-if="events.length" class="space-y-3">
                        <li v-for="(e, i) in events" :key="i" class="flex items-center gap-3">
                            <div class="w-11 shrink-0 rounded-lg bg-rose-50 py-1 text-center dark:bg-rose-900/20"><b class="block text-base leading-none text-rose-600">{{ new Date(e.date).getDate() }}</b><span class="text-[10px] uppercase text-rose-400">{{ new Date(e.date).toLocaleDateString('fr-FR', { month: 'short' }) }}</span></div>
                            <div class="min-w-0"><p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ e.title }}</p><p class="truncate text-xs text-gray-400">{{ e.sub }}</p></div>
                        </li>
                    </ul>
                    <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucun événement planifié.</p>
                    <div v-if="board?.announcements?.length" class="mt-4 border-t border-gray-100 pt-3 dark:border-gray-700">
                        <p class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-gray-400">Dernières annonces</p>
                        <ul class="space-y-1.5"><li v-for="a in board.announcements" :key="a.id" class="flex justify-between gap-3 text-sm"><span class="truncate text-gray-700 dark:text-gray-200">{{ a.title }}</span><span class="shrink-0 text-xs text-gray-400">{{ shortDate(a.date) }}</span></li></ul>
                    </div>
                </DashPanel>
            </div>
        </template>
    </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';
import DashPanel from '@/Components/Dashboard/DashPanel.vue';
import ApexArea from '@/Components/Dashboard/ApexArea.vue';
import ProgressRing from '@/Components/Dashboard/ProgressRing.vue';
import { IC } from '@/Utils/dashIcons';

const props = defineProps<{ parentBoard?: any; upcomingEvents?: any[]; currentPeriod?: any; [key: string]: unknown }>();
const board = computed(() => props.parentBoard ?? null);
const children = computed<any[]>(() => board.value?.children ?? []);
const selected = ref<string>('');
const child = computed(() => children.value.find(c => c.id === selected.value) ?? children.value[0] ?? null);

const page = usePage<PageProps>();
const title = computed(() => { const u: any = page.props.auth?.user; return u?.name ? `Mme/M. ${u.name}` : ''; });
const hour = new Date().getHours();
const greeting = hour < 12 ? 'Bonjour' : hour < 18 ? 'Bon après-midi' : 'Bonsoir';
const todayLabel = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const schoolYear = computed(() => { const n = new Date(); const y = n.getMonth() >= 8 ? n.getFullYear() : n.getFullYear() - 1; return `${y}-${y + 1}`; });

const fr = (n: number, d = 1) => n.toLocaleString('fr-FR', { minimumFractionDigits: d, maximumFractionDigits: d });
const money = (n: number) => n.toLocaleString('fr-FR');
const initials = (s: string) => s.split(/\s+/).filter(Boolean).map(w => w[0]).slice(0, 2).join('').toUpperCase();
const shortDate = (d?: string | null) => d ? new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
const mention = (a: number | null) => a == null ? null : a >= 16 ? 'Très bien' : a >= 14 ? 'Bien' : a >= 12 ? 'Assez bien' : a >= 10 ? 'Passable' : 'Insuffisant';
const delta = (c: any): number | null => c.board.average != null && c.board.prevAverage != null ? c.board.average - c.board.prevAverage : null;

const KIND: Record<string, { icon: string; tone: string }> = {
    grade: { icon: IC.doc, tone: 'bg-emerald-50 text-emerald-600' }, late: { icon: IC.cal, tone: 'bg-amber-50 text-amber-600' },
    absent: { icon: IC.shield, tone: 'bg-rose-50 text-rose-600' }, payment: { icon: IC.wallet, tone: 'bg-primary-50 text-primary-600' },
    bulletin: { icon: IC.doc, tone: 'bg-sky-50 text-sky-600' },
};

const remarks = computed(() => (child.value?.bulletins ?? []).filter((b: any) => b.comment || b.appreciation));
const trend = computed(() => {
    const t = child.value?.board?.trend; const idx = (t?.mine ?? []).map((v: number | null, i: number) => v !== null ? i : -1).filter((i: number) => i >= 0);
    if (!t || idx.length < 2) return { categories: [] as string[], series: [] };
    const from = idx[0], to = idx[idx.length - 1] + 1;
    const fill = (a: (number | null)[]) => { let last = 0; return a.slice(from, to).map(v => (last = v ?? last)); };
    return { categories: t.labels.slice(from, to), series: [{ name: child.value.first, data: fill(t.mine) }, { name: 'Classe', data: fill(t.class) }] };
});
const events = computed(() => (props.upcomingEvents ?? []).slice(0, 3).map((e: any) => ({
    title: e.title, date: e.event_date ?? e.start ?? e.date, sub: [e.start_time, e.location].filter(Boolean).join(' · '),
})).filter(e => e.date));
</script>
