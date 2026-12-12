<template>
    <div class="space-y-5">

        <!-- ══ En-tête ═══════════════════════════════════════════════════════ -->
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs text-gray-400">Pilotage <span class="mx-1">›</span> <span class="text-gray-600 dark:text-gray-300">Tableau de bord</span></p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ greeting }}, {{ firstName }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <span class="capitalize">{{ todayLabel }}</span>
                    <span v-if="board?.period" class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-medium text-primary-700 ring-1 ring-primary-100 dark:bg-primary-900/20 dark:text-primary-300 dark:ring-primary-800">{{ board.period.name }}</span>
                    <span v-if="board?.className" class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ board.className }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <Link href="/student/my_bulletins" class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.doc"></svg>Mes bulletins
                </Link>
                <Link href="/student/my_timetable" class="inline-flex items-center gap-2 rounded-full bg-primary-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm shadow-primary-600/30 transition hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.cal"></svg>Mon emploi du temps
                </Link>
            </div>
        </header>

        <!-- ══ Cockpit + échéance ════════════════════════════════════════════ -->
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.9fr_1fr]">
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#1b0f3a] via-[#2a1458] to-[#3b1a73] p-6 text-white shadow-lg">
                <div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <span class="text-white/70">Cockpit académique · {{ board?.period?.name ?? 'période en cours' }}</span>
                            <span v-if="mention" class="rounded-full bg-amber-300 px-2.5 py-0.5 text-xs font-semibold text-amber-900">{{ mention }}</span>
                        </div>
                        <div class="mt-3 flex items-end gap-2">
                            <span class="text-6xl font-extrabold leading-none tracking-tight">{{ board?.average != null ? fr(board.average, 2) : '—' }}</span>
                            <span class="pb-1 text-xl text-white/50">/ 20</span>
                        </div>
                        <p v-if="delta !== null" class="mt-1 text-sm font-semibold" :class="delta >= 0 ? 'text-emerald-300' : 'text-rose-300'">{{ delta >= 0 ? '↗ +' : '↘ ' }}{{ fr(delta, 2) }} vs {{ board?.prevPeriod }}</p>
                        <p class="mt-1 text-sm text-white/60">Moyenne générale<template v-if="board?.classAverage != null"> · classe : {{ fr(board.classAverage, 2) }}</template></p>

                        <div class="mt-5 grid grid-cols-2 gap-3">
                            <div class="rounded-xl bg-white/10 p-3 ring-1 ring-white/10">
                                <p class="text-xs text-white/60">Classement</p>
                                <p class="text-white mt-1 text-xl font-bold">{{ board?.rank ?? '—' }}<sup v-if="board?.rank">{{ board.rank === 1 ? 'er' : 'e' }}</sup> <span class="text-sm font-normal text-white/50">/ {{ board?.ranked || board?.classSize || 0 }}</span></p>
                            </div>
                            <div class="rounded-xl bg-white/10 p-3 ring-1 ring-white/10">
                                <p class="text-xs text-white/60">Présence</p>
                                <p class="text-white mt-1 text-xl font-bold">{{ board?.attendance?.rate != null ? board.attendance.rate + ' %' : '—' }}</p>
                                <p class="text-[11px] text-white/50">{{ board?.attendance?.late ?? 0 }} retard{{ (board?.attendance?.late ?? 0) > 1 ? 's' : '' }} · {{ board?.attendance?.absent ?? 0 }} absence{{ (board?.attendance?.absent ?? 0) > 1 ? 's' : '' }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-white/5 p-4 ring-1 ring-white/10">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-white/50">Statut scolaire</p>
                        <p class="text-white mt-2 flex items-center gap-2 text-base font-semibold"><i class="h-2.5 w-2.5 rounded-full" :class="statusDot"></i>{{ status.title }}</p>
                        <p class="mt-2 text-sm leading-relaxed text-white/60">{{ status.text }}</p>
                    </div>
                </div>
            </section>

            <section class="card flex flex-col border-amber-200 bg-amber-50/40 p-5 dark:border-amber-900/40 dark:bg-amber-900/10">
                <template v-if="next">
                    <div class="flex items-center justify-between text-xs"><span class="font-semibold text-amber-600">Prochaine échéance</span><span class="rounded-full bg-primary-50 px-2 py-0.5 font-medium text-primary-700">{{ next.subject }}</span></div>
                    <h2 class="mt-3 text-lg font-bold leading-snug text-gray-900 dark:text-white">{{ next.title }}</h2>
                    <p class="mt-1 text-sm text-gray-500">À rendre le <b class="text-gray-700 dark:text-gray-200">{{ shortDate(next.due) }}</b></p>
                    <div class="mt-4 rounded-xl border border-amber-200 bg-white p-4 text-center dark:border-amber-900/40 dark:bg-gray-800">
                        <p class="text-4xl font-extrabold text-gray-900 dark:text-white">{{ daysLeft(next.due) }}</p>
                        <p class="text-xs text-gray-400">{{ daysLeft(next.due) > 1 ? 'jours restants' : daysLeft(next.due) === 1 ? 'jour restant' : "aujourd'hui" }}</p>
                    </div>
                    <div class="mt-auto flex gap-2 pt-4">
                        <Link :href="next.done ? '/student/my_homework' : `/student/my_homework/submission/${next.id}`" class="inline-flex items-center rounded-xl bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400">{{ next.done ? 'Copie déposée' : 'Déposer ma copie' }}</Link>
                        <Link href="/student/my_homework" class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">Ouvrir</Link>
                    </div>
                </template>
                <div v-else class="grid flex-1 place-items-center text-center">
                    <div><span class="mx-auto grid h-11 w-11 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.check"></svg></span>
                        <p class="mt-3 text-sm font-semibold text-gray-900 dark:text-white">Aucune échéance à venir</p><p class="text-xs text-gray-400">Tous tes devoirs sont à jour.</p></div>
                </div>
            </section>
        </div>

        <!-- ══ Aujourd'hui · Devoirs · Examens ═══════════════════════════════ -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <DashPanel :title="board?.scheduleIsToday === false ? 'Prochains cours' : 'Aujourd\'hui'" :subtitle="scheduleSub" :icon="IC.cal">
                <template #action><Link href="/student/my_timetable" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Semaine ›</Link></template>
                <ul v-if="board?.schedule?.length" class="space-y-1.5">
                    <li v-for="(c, i) in board.schedule" :key="i" :class="['flex items-center gap-3 rounded-xl p-2.5', c.status === 'now' ? 'border border-primary-200 bg-primary-50/60 dark:border-primary-800 dark:bg-primary-900/10' : '']">
                        <div class="w-12 shrink-0 text-right text-xs leading-tight"><b class="block text-sm text-gray-800 dark:text-gray-100">{{ c.start }}</b><span class="text-gray-400">{{ c.end }}</span></div>
                        <i :class="['h-9 w-0.5 rounded-full', c.status === 'now' ? 'bg-emerald-500' : 'bg-gray-200 dark:bg-gray-600']"></i>
                        <div class="min-w-0"><p :class="['truncate text-sm font-semibold', c.status === 'done' ? 'text-gray-400 line-through' : 'text-gray-900 dark:text-white']">{{ c.subject }} <span v-if="c.status === 'now'" class="ml-1 rounded-full bg-primary-600 px-1.5 py-0.5 text-[10px] font-medium text-white no-underline">En cours</span></p>
                            <p class="truncate text-xs text-gray-400">{{ [c.room ? 'Salle ' + c.room : null, c.teacher].filter(Boolean).join(' · ') }}</p></div>
                    </li>
                </ul>
                <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucun cours dans ton emploi du temps.</p>
            </DashPanel>

            <DashPanel title="Devoirs à rendre" :subtitle="`${board?.homework?.length ?? 0} à venir`" :icon="IC.pencil" tone="amber">
                <template #action><Link href="/student/my_homework" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Voir tout ›</Link></template>
                <ul v-if="board?.homework?.length" class="space-y-3">
                    <li v-for="h in board.homework" :key="h.id" class="flex items-center gap-3">
                        <span :class="['grid h-10 w-10 shrink-0 place-items-center rounded-xl', h.done ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-500']"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="h.done ? IC.check : IC.doc"></svg></span>
                        <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ h.title }}</p><p class="truncate text-xs text-gray-400">{{ h.subject }} · {{ shortDate(h.due) }}</p></div>
                        <span :class="['shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ring-1', h.done ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : daysLeft(h.due) <= 2 ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-gray-100 text-gray-500 ring-gray-200']">{{ h.done ? 'Rendu' : daysLeft(h.due) <= 2 ? 'Bientôt' : 'À faire' }}</span>
                    </li>
                </ul>
                <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucun devoir à rendre.</p>
            </DashPanel>

            <DashPanel title="Examens à venir" subtitle="Prépare-toi à l'avance" :icon="IC.doc" tone="rose">
                <template #action><Link href="/student/my_calendar" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Calendrier ›</Link></template>
                <ul v-if="board?.exams?.length" class="space-y-2.5">
                    <li v-for="(e, i) in board.exams" :key="i" class="flex items-center gap-3 rounded-xl border border-gray-100 p-3 dark:border-gray-700">
                        <div class="w-11 shrink-0 rounded-lg bg-gray-50 py-1 text-center dark:bg-gray-700/50"><b class="block text-base leading-none text-gray-900 dark:text-white">{{ new Date(e.date).getDate() }}</b><span class="text-[10px] uppercase text-gray-400">{{ new Date(e.date).toLocaleDateString('fr-FR', { month: 'short' }) }}</span></div>
                        <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ e.title }}</p><p class="truncate text-xs text-gray-400">{{ e.subject }}</p></div>
                        <span class="shrink-0 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 ring-1 ring-amber-200">J-{{ e.days }}</span>
                    </li>
                </ul>
                <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucun examen programmé.</p>
            </DashPanel>
        </div>

        <!-- ══ Évolution · Bulletins ═════════════════════════════════════════ -->
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.7fr_1fr]">
            <DashPanel title="Évolution des résultats" subtitle="Moyenne mensuelle comparée à la classe" :icon="IC.chart">
                <template v-if="trend.categories.length > 1">
                    <div class="mb-2 flex gap-5 text-sm">
                        <div v-if="board?.prevAverage != null"><p class="text-xs text-gray-400">{{ board.prevPeriod }}</p><p class="text-xl font-bold text-gray-900 dark:text-white">{{ fr(board.prevAverage, 2) }}</p></div>
                        <div v-if="board?.average != null"><p class="text-xs text-gray-400">{{ board?.period?.name }} (en cours)</p><p class="text-xl font-bold text-primary-600">{{ fr(board.average, 2) }}</p></div>
                    </div>
                    <ApexArea :series="trend.series" :categories="trend.categories" :height="240" :colors="['#7C3AED', '#9CA3AF']" />
                </template>
                <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">L'évolution apparaîtra dès que des notes de plusieurs mois seront validées.</p>
            </DashPanel>

            <DashPanel title="Mes bulletins" subtitle="Bulletins publiés" :icon="IC.doc" tone="emerald">
                <template #action><Link href="/student/my_bulletins" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Voir tout ›</Link></template>
                <ul v-if="bulletins.length" class="space-y-2.5">
                    <li v-for="b in bulletins" :key="b.id"><Link :href="`/student/my_bulletins/${b.id}`" class="flex items-center gap-3 rounded-xl border border-gray-100 p-3 transition hover:border-primary-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:border-gray-700">
                        <span :class="['grid h-11 w-11 shrink-0 place-items-center rounded-xl text-sm font-bold', Number(b.average) >= 10 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-600']">{{ b.average != null ? fr(Number(b.average), 1) : '—' }}</span>
                        <span class="min-w-0"><b class="block truncate text-sm text-gray-900 dark:text-white">{{ b.period_name ?? b.period?.name ?? 'Bulletin' }}</b><span class="text-xs text-gray-400">Moyenne /20</span></span></Link></li>
                </ul>
                <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucun bulletin disponible pour le moment.</p>
            </DashPanel>
        </div>

        <!-- ══ Dernières notes · Résultats par matière ═══════════════════════ -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <DashPanel title="Dernières notes" subtitle="Comparées à la moyenne de classe" :icon="IC.doc">
                <template #action><Link href="/student/my_grades" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Voir tout ›</Link></template>
                <ul v-if="board?.latest?.length" class="space-y-3">
                    <li v-for="(g, i) in board.latest" :key="i" class="flex items-center gap-3">
                        <span :class="['grid h-11 w-11 shrink-0 place-items-center rounded-xl text-sm font-bold', scoreTone(g.score)]">{{ fr(g.score, g.score % 1 ? 1 : 0) }}</span>
                        <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ g.subject }}</p><p class="truncate text-xs text-gray-400">{{ g.title }} · {{ shortDate(g.date) }}</p></div>
                        <div class="text-right"><p :class="['text-xs font-semibold', g.delta >= 0 ? 'text-emerald-600' : 'text-rose-600']">{{ g.delta >= 0 ? '+' : '' }}{{ fr(g.delta, 1) }}</p><p class="text-[10px] text-gray-400">vs classe</p></div>
                    </li>
                </ul>
                <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucune note validée pour le moment.</p>
            </DashPanel>

            <DashPanel title="Résultats par matière" subtitle="Barre : ta moyenne · trait : moyenne de classe" :icon="IC.chart" tone="sky">
                <template #action><Link href="/student/my_bulletins" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Mes bulletins ›</Link></template>
                <ul v-if="board?.bySubject?.length" class="space-y-3">
                    <li v-for="s in board.bySubject" :key="s.subject" class="flex items-center gap-3 text-sm">
                        <span class="w-28 shrink-0 truncate text-gray-700 dark:text-gray-200">{{ s.subject }}</span>
                        <div class="relative h-2.5 flex-1 rounded-full bg-gray-100 dark:bg-gray-700">
                            <div class="h-full rounded-full" :class="s.mine >= 14 ? 'bg-primary-500' : s.mine >= 10 ? 'bg-sky-500' : 'bg-amber-500'" :style="{ width: Math.min(100, s.mine / 20 * 100) + '%' }"></div>
                            <i v-if="s.class != null" class="absolute -top-0.5 h-3.5 w-0.5 bg-gray-800 dark:bg-gray-200" :style="{ left: Math.min(100, s.class / 20 * 100) + '%' }"></i>
                        </div>
                        <b class="w-10 shrink-0 text-right tabular-nums text-gray-900 dark:text-white">{{ fr(s.mine, 1) }}</b>
                    </li>
                </ul>
                <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Les résultats par matière apparaîtront avec tes premières notes validées.</p>
            </DashPanel>
        </div>

        <!-- ══ Calendrier ════════════════════════════════════════════════════ -->
        <AppCalendar title="Calendrier scolaire" subtitle="Cours, examens, événements et jours fériés" :course-events="[]" :events="calendarEventsFormatted" />
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';
import { AppCalendar } from '@/Components/UI';
import type { CalEvent } from '@/Components/UI';
import DashPanel from '@/Components/Dashboard/DashPanel.vue';
import ApexArea from '@/Components/Dashboard/ApexArea.vue';
import { IC } from '@/Utils/dashIcons';

interface Board {
    className: string | null; period: { name: string; order: number } | null; prevPeriod: string | null;
    average: number | null; prevAverage: number | null; classAverage: number | null;
    rank: number | null; classSize: number; ranked: number;
    attendance: { rate: number | null; late: number; absent: number; total: number };
    schedule: { start: string; end: string; subject: string; room: string | null; teacher: string | null; status: 'done' | 'now' | 'next' }[];
    homework: { id: string; subject: string; title: string; due: string; done: boolean }[];
    scheduleDay: string; scheduleIsToday: boolean;
    exams: { title: string; subject: string; date: string; days: number }[];
    latest: { subject: string; title: string; date: string; score: number; delta: number }[];
    bySubject: { subject: string; mine: number; class: number | null }[];
    trend: { labels: string[]; mine: (number | null)[]; class: (number | null)[] };
}

const props = defineProps<{ studentBoard?: Board | null; myBulletins?: any[]; calendarEvents?: any[]; [key: string]: unknown }>();
const board = computed(() => props.studentBoard ?? null);
const bulletins = computed(() => (props.myBulletins ?? []).slice(0, 3));

const page = usePage<PageProps>();
const firstName = computed(() => { const u: any = page.props.auth?.user; return u?.last_name?.split(' ')[0] || u?.name || ''; });
const hour = new Date().getHours();
const greeting = hour < 12 ? 'Bonjour' : hour < 18 ? 'Bon après-midi' : 'Bonsoir';
const todayLabel = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const scheduleSub = computed(() => {
    const b = board.value, n = b?.schedule?.length ?? 0;
    return b?.scheduleIsToday === false ? `${n} cours · ${new Date(b.scheduleDay + 'T00:00:00').toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' })}` : `${n} cours aujourd'hui`;
});

const fr = (n: number, d = 1) => n.toLocaleString('fr-FR', { minimumFractionDigits: d, maximumFractionDigits: d });
const shortDate = (d?: string | null) => d ? new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
const daysLeft = (d: string) => Math.max(0, Math.round((new Date(d + 'T23:59:59').getTime() - Date.now()) / 86400000));
const scoreTone = (s: number) => s >= 14 ? 'bg-emerald-50 text-emerald-700' : s >= 10 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-600';

const next = computed(() => board.value?.homework?.find(h => !h.done) ?? board.value?.homework?.[0] ?? null);
const delta = computed(() => board.value?.average != null && board.value?.prevAverage != null ? board.value.average - board.value.prevAverage : null);
const mention = computed(() => {
    const a = board.value?.average; if (a == null) return null;
    return a >= 16 ? 'Très bien' : a >= 14 ? 'Bien' : a >= 12 ? 'Assez bien' : a >= 10 ? 'Passable' : 'Insuffisant';
});
const status = computed(() => {
    const b = board.value, a = b?.average;
    if (a == null) return { title: 'En attente de notes', text: "Aucune note n'a encore été validée pour cette période." };
    const gap = b?.classAverage != null ? a - b.classAverage : null;
    const cmp = gap === null ? '' : gap >= 0 ? ` Tu es ${fr(gap, 2)} point${gap >= 2 ? 's' : ''} au-dessus de la moyenne de la classe.` : ` Tu es ${fr(-gap, 2)} point${-gap >= 2 ? 's' : ''} sous la moyenne de la classe.`;
    if (a < 10) return { title: 'À renforcer', text: `Ta moyenne est sous 10/20.${cmp} Parles-en à tes professeurs.` };
    if (delta.value !== null && delta.value < -0.5) return { title: 'En léger recul', text: `Ta moyenne baisse de ${fr(-delta.value, 2)} point par rapport à ${b?.prevPeriod}.${cmp}` };
    return { title: delta.value !== null && delta.value > 0.3 ? 'En progression' : 'Régulier', text: `Ta moyenne est de ${fr(a, 2)}/20.${cmp}` };
});
const statusDot = computed(() => (board.value?.average ?? 20) < 10 ? 'bg-rose-400' : 'bg-emerald-400');

const trend = computed(() => {
    const t = board.value?.trend; const idx = (t?.mine ?? []).map((v, i) => v !== null ? i : -1).filter(i => i >= 0);
    if (!t || idx.length < 2) return { categories: [] as string[], series: [] };
    const from = idx[0], to = idx[idx.length - 1] + 1;
    const fill = (a: (number | null)[]) => { let last = 0; return a.slice(from, to).map(v => (last = v ?? last)); };
    return { categories: t.labels.slice(from, to), series: [{ name: 'Moi', data: fill(t.mine) }, { name: 'Moyenne classe', data: fill(t.class) }] };
});

const typeColors: Record<string, string> = { academic: '#3b82f6', cultural: '#8b5cf6', administrative: '#f59e0b', exam: '#ef4444', ceremony: '#10b981', trip: '#06b6d4' };
const typeLabels: Record<string, string> = { academic: 'Académique', cultural: 'Culturel', administrative: 'Administratif', exam: 'Examen', ceremony: 'Cérémonie', trip: 'Sortie' };
const calendarEventsFormatted = computed<CalEvent[]>(() => (props.calendarEvents ?? []).map((ev: any) => ({
    id: ev.id, title: ev.title, start: ev.start ?? ev.event_date,
    color: ev.color ?? typeColors[ev.extendedProps?.type ?? ev.event_type] ?? '#8B4AE3',
    start_time: ev.start_time ?? '', end_time: ev.end_time ?? '',
    extendedProps: { type_label: typeLabels[ev.extendedProps?.type ?? ev.event_type] ?? 'Événement', description: ev.description ?? '', location: ev.location ?? '', start_time: ev.start_time ?? '', end_time: ev.end_time ?? '' },
})));
</script>
