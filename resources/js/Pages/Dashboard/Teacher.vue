<template>
    <div class="space-y-5">

        <!-- ══ En-tête ═══════════════════════════════════════════════════════ -->
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs text-gray-400">Pilotage <span class="mx-1">›</span> <span class="text-gray-600 dark:text-gray-300">Tableau de bord</span></p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ greeting }}, {{ firstName }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <span class="capitalize">{{ todayLabel }}</span>
                    <span v-if="board?.period" class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-medium text-primary-700 ring-1 ring-primary-100 dark:bg-primary-900/20 dark:text-primary-300 dark:ring-primary-800">
                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        {{ board.period.name }}
                    </span>
                    <span v-for="s in (board?.subjects ?? []).slice(0, 3)" :key="s" class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ s }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <Link href="/teacher/evaluations/grade-entry" class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                    Saisir des notes
                </Link>
                <Link href="/teacher/evaluations" class="inline-flex items-center gap-2 rounded-full bg-primary-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm shadow-primary-600/30 transition hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                    Nouvelle évaluation
                </Link>
            </div>
        </header>

        <!-- ══ Journée + planning ════════════════════════════════════════════ -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

            <!-- Votre journée -->
            <section class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-900/20"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/></svg></span>
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Votre journée</h2>
                            <p class="text-xs text-gray-400">{{ board?.tasksDone ?? 0 }} sur {{ board?.tasks.length ?? 0 }} terminées</p>
                        </div>
                    </div>
                    <div class="mt-2 h-1.5 w-28 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                        <div class="h-full rounded-full bg-primary-600 transition-all" :style="{ width: tasksPct + '%' }"></div>
                    </div>
                </div>

                <p v-if="summary" class="mt-4 rounded-xl bg-primary-50/70 px-3 py-2.5 text-sm text-gray-700 dark:bg-primary-900/15 dark:text-gray-200" v-html="summary"></p>

                <ul v-if="board?.tasks.length" class="mt-4 space-y-2.5">
                    <li v-for="t in board.tasks" :key="t.key" class="flex items-center gap-3">
                        <span :class="['grid h-5 w-5 shrink-0 place-items-center rounded-md border', t.done ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-300 dark:border-gray-600']">
                            <svg v-if="t.done" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                        </span>
                        <span :class="['grid h-9 w-9 shrink-0 place-items-center rounded-xl', t.type === 'call' ? 'bg-rose-50 text-rose-500 dark:bg-rose-900/20' : 'bg-amber-50 text-amber-500 dark:bg-amber-900/20']">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><template v-if="t.type === 'call'"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></template><template v-else><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></template></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p :class="['truncate text-sm font-medium', t.done ? 'text-gray-400 line-through' : 'text-gray-900 dark:text-white']">{{ t.title }}</p>
                            <p class="truncate text-xs text-gray-400">{{ t.sub }}</p>
                        </div>
                        <span v-if="t.tag && !t.done" class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-medium text-rose-600 ring-1 ring-rose-200 dark:bg-rose-900/20">{{ t.tag }}</span>
                        <Link v-if="!t.done" :href="t.href" :class="['rounded-xl px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400', t.tag ? 'bg-primary-600 text-white hover:bg-primary-700' : 'border border-gray-200 text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700']">{{ t.cta }}</Link>
                    </li>
                </ul>
                <p v-else class="py-10 text-center text-sm text-gray-400">Aucune tâche prévue aujourd'hui.</p>
            </section>

            <!-- Planning du jour -->
            <section class="card p-5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-900/20"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span>
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ board?.scheduleIsToday === false ? 'Prochains cours' : 'Planning du jour' }}</h2>
                            <p class="text-xs capitalize text-gray-400">{{ board?.scheduleIsToday === false ? longDay(board.scheduleDay) : todayLabel }}</p>
                        </div>
                    </div>
                    <Link href="/teacher/my_calendar" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Calendrier ›</Link>
                </div>

                <ul v-if="board?.schedule.length" class="mt-4 space-y-2">
                    <li v-for="s in board.schedule" :key="s.id"
                        :class="['flex items-center gap-4 rounded-xl px-3 py-2.5', s.status === 'now' ? 'bg-primary-50 ring-1 ring-primary-200 dark:bg-primary-900/20 dark:ring-primary-800' : '']">
                        <div class="w-12 shrink-0 text-right text-sm tabular-nums">
                            <p class="font-semibold text-gray-900 dark:text-white">{{ s.start }}</p>
                            <p class="text-xs text-gray-400">{{ s.end }}</p>
                        </div>
                        <span :class="['h-9 w-0.5 rounded-full', s.status === 'done' ? 'bg-gray-300' : s.status === 'now' ? 'bg-primary-600' : 'bg-rose-500']"></span>
                        <div class="min-w-0 flex-1">
                            <p :class="['truncate text-sm font-medium', s.status === 'done' ? 'text-gray-400 line-through' : 'text-gray-900 dark:text-white']">
                                {{ s.class }} · {{ s.subject }}
                                <span v-if="s.status === 'now'" class="ml-1.5 rounded-full bg-primary-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">En cours</span>
                            </p>
                            <p class="truncate text-xs text-gray-400">
                                <template v-if="s.room">Salle {{ s.room }}</template>
                                <template v-if="s.callDone"> · appel fait ✓ · {{ s.present }}/{{ s.total }} présents</template>
                            </p>
                        </div>
                        <Link v-if="board.scheduleIsToday && s.status !== 'done' && !s.callDone" href="/teacher/attendance/student/list"
                              :class="['rounded-xl px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400', s.status === 'now' ? 'bg-primary-600 text-white hover:bg-primary-700' : 'bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-900/20 dark:text-primary-300']">Appel</Link>
                    </li>
                </ul>
                <p v-else class="py-10 text-center text-sm text-gray-400">Aucun cours dans votre emploi du temps.</p>
            </section>
        </div>

        <!-- ══ Indicateurs ═══════════════════════════════════════════════════ -->
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
            <article v-for="k in kpis" :key="k.label" class="card p-4">
                <div class="flex items-start justify-between">
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ k.label }}</p>
                    <span :class="['grid h-7 w-7 place-items-center rounded-lg', k.tone]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="k.icon"></svg></span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ k.value }}<span v-if="k.unit" class="ml-1 text-sm font-medium text-gray-400">{{ k.unit }}</span></p>
                <p class="mt-1 text-xs text-gray-400">{{ k.sub }}</p>
            </article>
        </div>

        <!-- ══ Performance + élèves à surveiller ═════════════════════════════ -->
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.9fr_1fr]">
            <section class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-900/20"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/></svg></span>
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Performance des classes</h2>
                            <p class="text-xs text-gray-400">Moyenne par classe · période précédente et période en cours</p>
                        </div>
                    </div>
                </div>
                <template v-if="classesWithData.length">
                    <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
                        <div v-for="c in classesWithData.slice(0, 4)" :key="c.id" class="rounded-xl bg-gray-50 p-3 dark:bg-gray-700/40">
                            <div class="flex items-center justify-between text-xs text-gray-500"><span>{{ c.name }}</span>
                                <span v-if="c.average !== null && c.prevAverage !== null" :class="c.average >= c.prevAverage ? 'font-semibold text-emerald-600' : 'font-semibold text-rose-600'">{{ delta(c.average - c.prevAverage) }}</span></div>
                            <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ c.average !== null ? fmt1(c.average) : '—' }}</p>
                            <p class="text-[11px] text-gray-400">réussite {{ c.successRate !== null ? c.successRate + ' %' : '—' }}</p>
                        </div>
                    </div>
                    <ApexBar class="mt-4" :series="perfSeries" :categories="classesWithData.map(c => c.name)" :height="260" :colors="['#C4B5FD', '#7C3AED']" />
                </template>
                <p v-else class="py-16 text-center text-sm text-gray-400">Aucune note saisie pour le moment.</p>
            </section>

            <section class="card p-5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-rose-50 text-rose-500 dark:bg-rose-900/20"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg></span>
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Élèves à surveiller</h2>
                            <p class="text-xs text-gray-400">Moyenne sous 10 ou 3 absences et plus ce mois</p>
                        </div>
                    </div>
                    <Link href="/teacher/my_student" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Voir tout ›</Link>
                </div>
                <ul v-if="board?.atRisk.length" class="mt-4 space-y-4">
                    <li v-for="s in board.atRisk" :key="s.id" class="flex items-center gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-primary-400 to-primary-600 text-xs font-bold text-white">{{ initials(s.name) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ s.name }} <span class="font-normal text-gray-400">· {{ s.class }}</span></p>
                            <p class="truncate text-xs text-gray-400">{{ s.reason }}</p>
                        </div>
                        <span v-if="s.average !== null" :class="['text-base font-bold', s.average < 10 ? 'text-rose-600' : 'text-gray-500 dark:text-gray-400']">{{ fmt1(s.average) }}</span>
                    </li>
                </ul>
                <p v-else class="py-14 text-center text-sm text-gray-400">Aucun élève en difficulté détecté.</p>
            </section>
        </div>

        <!-- ══ Copies, présences ═════════════════════════════════════════════ -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <section class="card p-5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-50 text-amber-500 dark:bg-amber-900/20"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg></span>
                        <div><h2 class="text-sm font-semibold text-gray-900 dark:text-white">Notes à saisir</h2><p class="text-xs text-gray-400">Évaluations incomplètes</p></div>
                    </div>
                    <Link href="/teacher/evaluations/grade-entry" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Voir tout ›</Link>
                </div>
                <ul v-if="board?.toGrade.length" class="mt-4 space-y-3">
                    <li v-for="g in board.toGrade" :key="g.id" class="rounded-xl border border-gray-100 p-3 dark:border-gray-700">
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ g.title }} <span class="font-normal text-gray-400">— {{ g.class }}</span></p>
                            <span class="shrink-0 text-xs text-gray-400">{{ fmtDate(g.date) }}</span>
                        </div>
                        <div class="mt-2 flex items-center gap-3">
                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-full rounded-full bg-primary-600" :style="{ width: (g.total ? g.graded / g.total * 100 : 0) + '%' }"></div></div>
                            <span class="text-xs tabular-nums text-gray-500">{{ g.graded }} / {{ g.total }} saisies</span>
                        </div>
                    </li>
                </ul>
                <p v-else class="py-12 text-center text-sm text-gray-400">Toutes vos notes sont saisies.</p>
            </section>

            <section class="card p-5">
                <div class="flex items-center gap-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-500 dark:bg-emerald-900/20"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg></span>
                    <div><h2 class="text-sm font-semibold text-gray-900 dark:text-white">Présences de la semaine</h2><p class="text-xs text-gray-400">Taux par classe et par jour</p></div>
                </div>
                <div v-if="board?.week.rows.length" class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[320px] border-separate border-spacing-1 text-xs">
                        <thead><tr><th></th><th v-for="d in board.week.days" :key="d" class="pb-1 font-medium text-gray-400">{{ d }}</th></tr></thead>
                        <tbody>
                            <tr v-for="r in board.week.rows" :key="r.class">
                                <td class="pr-2 text-gray-600 dark:text-gray-300">{{ r.class }}</td>
                                <td v-for="(v, i) in r.cells" :key="i">
                                    <div class="grid h-9 place-items-center rounded-lg text-[11px] font-semibold"
                                         :class="v === null ? 'bg-gray-50 text-gray-300 dark:bg-gray-700/40' : 'text-white'"
                                         :style="v === null ? {} : { background: heat(v) }" :title="v === null ? 'Appel non fait' : v + ' %'">{{ v === null ? '—' : v + '%' }}</div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="mt-3 text-[11px] text-gray-400">« — » : aucun appel enregistré ce jour-là.</p>
                </div>
                <p v-else class="py-12 text-center text-sm text-gray-400">Aucune classe.</p>
            </section>
        </div>

        <!-- ══ Alertes + activités ═══════════════════════════════════════════ -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <section class="card p-5">
                <div class="flex items-center gap-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-50 text-amber-500 dark:bg-amber-900/20"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg></span>
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Alertes académiques</h2>
                </div>
                <ul v-if="board?.alerts.length" class="mt-4 space-y-3">
                    <li v-for="a in board.alerts" :key="a.title" :class="['rounded-xl border p-3.5', alertTone[a.level]]">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ a.title }}</p>
                        <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">{{ a.text }}</p>
                    </li>
                </ul>
                <p v-else class="py-10 text-center text-sm text-gray-400">Aucune alerte.</p>
            </section>

            <section class="card p-5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-900/20"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg></span>
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Dernières activités</h2>
                    </div>
                    <Link href="/teacher/evaluations" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Voir tout ›</Link>
                </div>
                <ul v-if="board?.activity.length" class="mt-4 space-y-4">
                    <li v-for="(a, i) in board.activity" :key="i" class="flex items-start gap-3">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-primary-500"></span>
                        <div>
                            <p class="text-sm text-gray-700 dark:text-gray-200">{{ a.text }} : <strong class="font-semibold text-gray-900 dark:text-white">{{ a.strong }}</strong></p>
                            <p class="text-xs text-gray-400">{{ fmtDateTime(a.at) }}</p>
                        </div>
                    </li>
                </ul>
                <p v-else class="py-10 text-center text-sm text-gray-400">Aucune activité récente.</p>
            </section>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';
import ApexBar from '@/Components/Dashboard/ApexBar.vue';
import { fmtDate, fmtDateTime } from '@/Utils/dateFormat';

interface Board {
    period: { name: string; id: string } | null;
    subjects: string[];
    kpis: { classes: number; students: number; average: number | null; copiesToGrade: number; evaluationsToGrade: number; presenceToday: number | null; pendingValidation: number; hoursPerWeek: number };
    tasks: { key: string; type: string; done: boolean; title: string; sub: string; cta: string; href: string; tag: string | null }[];
    tasksDone: number;
    schedule: { id: string; start: string; end: string; class: string; subject: string; room: string | null; status: 'done' | 'now' | 'next'; callDone: boolean; present: number | null; total: number | null }[];
    classes: { id: string; name: string; students: number; average: number | null; prevAverage: number | null; successRate: number | null }[];
    atRisk: { id: string; name: string; class: string; average: number | null; absences: number; reason: string }[];
    toGrade: { id: string; title: string; class: string; date: string; graded: number; total: number }[];
    scheduleDay: string; scheduleIsToday: boolean; presenceDay: string;
    week: { days: string[]; rows: { class: string; cells: (number | null)[] }[] };
    alerts: { level: 'danger' | 'warning' | 'info'; title: string; text: string }[];
    activity: { text: string; strong: string; at: string }[];
}

const props = defineProps<{ teacherBoard?: Board | null; [key: string]: unknown }>();
const board = computed(() => props.teacherBoard ?? null);

const page = usePage<PageProps>();
const firstName = computed(() => {
    const u: any = page.props.auth?.user;
    return u?.last_name?.split(' ')[0] || u?.name || '';
});
const hour = new Date().getHours();
const greeting = hour < 12 ? 'Bonjour' : hour < 18 ? 'Bon après-midi' : 'Bonsoir';
const todayLabel = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

const longDay = (d: string) => new Date(d + 'T00:00:00').toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
const tasksPct = computed(() => board.value?.tasks.length ? (board.value.tasksDone / board.value.tasks.length) * 100 : 0);

const summary = computed(() => {
    const b = board.value; if (!b) return '';
    const parts: string[] = [];
    if (b.scheduleIsToday && b.schedule.length) parts.push(`<b>${b.schedule.length} cours</b> aujourd'hui`);
    if (b.kpis.copiesToGrade) parts.push(`<b>${b.kpis.copiesToGrade} note(s)</b> à saisir`);
    if (b.atRisk.length) parts.push(`<b>${b.atRisk.length} élève(s)</b> à surveiller`);
    const pending = b.schedule.filter(s => s.status !== 'next' && !s.callDone);
    let txt = parts.join(', ');
    if (pending.length) txt += (txt ? '. ' : '') + `L'appel de ${pending.map(p => p.class).join(', ')} n'est pas encore fait.`;
    return txt ? txt + (txt.endsWith('.') ? '' : '.') : '';
});

const fmt1 = (n: number) => n.toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const delta = (n: number) => (n >= 0 ? '+' : '') + fmt1(n);
const initials = (s: string) => s.split(/\s+/).filter(Boolean).map(w => w[0]).slice(0, 2).join('').toUpperCase();
const heat = (v: number) => `rgba(124,58,237,${0.35 + Math.min(1, Math.max(0, (v - 60) / 40)) * 0.65})`;

const classesWithData = computed(() => (board.value?.classes ?? []).filter(c => c.average !== null || c.prevAverage !== null));
const perfSeries = computed(() => [
    { name: 'Période précédente', data: classesWithData.value.map(c => c.prevAverage ?? 0) },
    { name: board.value?.period?.name ?? 'Période en cours', data: classesWithData.value.map(c => c.average ?? 0) },
]);

const alertTone = {
    danger:  'border-rose-200 bg-rose-50/60 dark:border-rose-900/40 dark:bg-rose-900/10',
    warning: 'border-amber-200 bg-amber-50/60 dark:border-amber-900/40 dark:bg-amber-900/10',
    info:    'border-sky-200 bg-sky-50/60 dark:border-sky-900/40 dark:bg-sky-900/10',
};

const ICON = {
    school: '<path d="m4 6 8-4 8 4"/><path d="M18 10v11M6 10v11M2 21h20M10 21v-5h4v5"/>',
    people: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
    pencil: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
    check:  '<circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/>',
    doc:    '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
};
const kpis = computed(() => {
    const k = board.value?.kpis;
    return [
        { label: 'Classes actives',  value: k?.classes ?? 0,  unit: '', sub: `${k?.hoursPerWeek ?? 0} h / semaine`, icon: ICON.school, tone: 'bg-primary-50 text-primary-600 dark:bg-primary-900/20' },
        { label: 'Élèves suivis',    value: k?.students ?? 0, unit: '', sub: k?.average != null ? `moy. ${fmt1(k.average)}` : 'aucune moyenne', icon: ICON.people, tone: 'bg-sky-50 text-sky-600 dark:bg-sky-900/20' },
        { label: 'Notes à saisir',   value: k?.copiesToGrade ?? 0, unit: '', sub: `${k?.evaluationsToGrade ?? 0} évaluation(s)`, icon: ICON.pencil, tone: 'bg-amber-50 text-amber-500 dark:bg-amber-900/20' },
        { label: board.value && board.value.presenceDay !== new Date().toLocaleDateString('sv-SE') ? 'Présence · dernier appel' : 'Présence du jour', value: k?.presenceToday != null ? fmt1(k.presenceToday) : '—', unit: k?.presenceToday != null ? '%' : '', sub: k?.presenceToday != null && board.value ? longDay(board.value.presenceDay) : 'aucun appel', icon: ICON.check, tone: 'bg-emerald-50 text-emerald-500 dark:bg-emerald-900/20' },
        { label: 'Notes à valider',  value: k?.pendingValidation ?? 0, unit: '', sub: 'en attente administration', icon: ICON.doc, tone: 'bg-rose-50 text-rose-500 dark:bg-rose-900/20' },
    ];
});
</script>
