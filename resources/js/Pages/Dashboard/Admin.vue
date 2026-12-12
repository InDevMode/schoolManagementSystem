<template>
    <div class="space-y-6">

        <!-- ══ En-tête ═══════════════════════════════════════════════════════ -->
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs text-gray-400">Pilotage <span class="mx-1">›</span> <span class="text-gray-600 dark:text-gray-300">Tableau de bord</span></p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ greeting }}, {{ firstName }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <span v-if="tab !== 'overview'">{{ SUBTITLES[tab] }} ·</span> <span class="capitalize">{{ todayLabel }}</span>
                    <span v-if="currentPeriod?.name" class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-medium text-primary-700 ring-1 ring-primary-100 dark:bg-primary-900/20 dark:text-primary-300 dark:ring-primary-800">{{ currentPeriod.name }}</span>
                    <span v-if="board?.schoolName" class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ board.schoolName }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="exportOverview" class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.doc"></svg>Exporter
                </button>
                <Link href="/admin/communicate/noticeboard/list" class="inline-flex items-center gap-2 rounded-full bg-primary-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm shadow-primary-600/30 transition hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" v-html="IC.plus"></svg>Nouvelle annonce
                </Link>
            </div>
        </header>

        <!-- ══ Onglets ═══════════════════════════════════════════════════════ -->
        <nav class="card sticky top-2 z-10 mx-auto flex w-fit max-w-full gap-1 overflow-x-auto p-1.5" role="tablist" aria-label="Sections du tableau de bord">
            <button v-for="t in sections" :key="t.id" type="button" role="tab" :aria-selected="tab === t.id" @click="setTab(t.id)"
                    :class="['inline-flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400', tab === t.id ? 'bg-primary-600 text-white shadow shadow-primary-600/30' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700']">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="t.icon"></svg>
                {{ t.label }}
                <span v-if="t.count" :class="['rounded-full px-1.5 text-[11px] font-semibold', tab === t.id ? 'bg-white/20' : 'bg-primary-50 text-primary-700 dark:bg-primary-900/30 dark:text-primary-300']">{{ t.count }}</span>
            </button>
        </nav>

        <!-- ══ Vue générale ══════════════════════════════════════════════════ -->
        <div v-show="tab === 'overview'" class="space-y-6">
        <section id="ad-overview" class="scroll-mt-20 space-y-4">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-[1.35fr_1fr]">
                <TaskPanel :tasks="tasks" :banner="banner" />

                <DashPanel :title="isToday ? 'Présences du jour' : 'Dernier appel'" :subtitle="`${att.total} pointage${att.total > 1 ? 's' : ''} · ${dayShort}`" :icon="IC.check" tone="emerald">
                    <template #action><Link href="/admin/attendance/report" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Détail ›</Link></template>
                    <div v-if="att.total" class="flex flex-wrap items-center gap-6">
                        <div class="relative shrink-0">
                            <ApexDonut :series="[att.present, att.late, att.absent, att.half_day]" :labels="['Présents','En retard','Absents','Demi-journée']" :colors="['#10B981','#F59E0B','#F43F5E','#0EA5E9']" center-label="présence" :center-value="presentPct + ' %'" :height="170" />
                        </div>
                        <ul class="min-w-[180px] flex-1 space-y-2.5">
                            <li v-for="r in attRows" :key="r.label">
                                <div class="flex items-center justify-between text-sm"><span class="flex items-center gap-2 text-gray-600 dark:text-gray-300"><span class="h-2 w-2 rounded-full" :style="{ background: r.color }"></span>{{ r.label }}</span><span><b class="text-gray-900 dark:text-white">{{ r.value }}</b> <span class="text-xs text-gray-400">{{ pctAtt(r.value) }} %</span></span></div>
                                <div class="mt-1 h-1 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-full rounded-full" :style="{ width: pctAtt(r.value) + '%', background: r.color }"></div></div>
                            </li>
                        </ul>
                    </div>
                    <p v-else class="py-10 text-center text-sm text-gray-400">Aucun appel enregistré.</p>
                    <div class="mt-4 flex flex-wrap gap-2 border-t border-gray-100 pt-3 dark:border-gray-700">
                        <Link href="/admin/attendance/report" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Voir les absents</Link>
                        <Link :href="today.absent ? '/admin/communicate/send_mail' : '/admin/attendance/students/list'" class="inline-flex items-center gap-1.5 rounded-xl bg-primary-50 px-3 py-1.5 text-xs font-semibold text-primary-700 hover:bg-primary-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:bg-primary-900/20 dark:text-primary-300">{{ today.absent ? 'Notifier les parents' : 'Saisir les présences' }}</Link>
                    </div>
                </DashPanel>
            </div>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                <StatTile label="Apprenants" :value="totalStudent" :male="totalStudentMale" :female="totalStudentFemale" :icon="IC.cap" tone="primary" />
                <StatTile label="Professeurs" :value="totalTeacher" :male="totalTeacherMale" :female="totalTeacherFemale" male-label="hommes" female-label="femmes" :icon="IC.screen" tone="emerald" />
                <StatTile label="Parents" :value="totalParent" :male="totalParentMale" :female="totalParentFemale" male-label="pères" female-label="mères" :icon="IC.people" tone="amber" />
                <StatTile label="Administrateurs" :value="totalAdmin" :male="totalAdminMale" :female="totalAdminFemale" male-label="hommes" female-label="femmes" :icon="IC.shield" tone="rose" />
                <StatTile label="Contributions" :value="filesTotal" sub="dossiers enregistrés" :icon="IC.wallet" tone="emerald" />
            </div>
        </section>

        <!-- ══ Académique ════════════════════════════════════════════════════ -->
        <section id="ad-academic" class="scroll-mt-20 space-y-3">
            <div><h2 class="text-lg font-bold text-gray-900 dark:text-white">Académique</h2><p class="text-sm text-gray-400">Classes, matières, examens et travaux</p></div>
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.9fr_1fr]">
                <DashPanel title="Modules académiques" subtitle="Accès direct aux données de l'établissement" :icon="IC.book">
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                        <Link v-for="a in academic" :key="a.label" :href="a.href" class="rounded-xl border border-gray-100 p-3 transition hover:border-primary-200 hover:bg-primary-50/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:border-gray-700 dark:hover:bg-primary-900/10">
                            <span :class="['grid h-7 w-7 place-items-center rounded-lg', a.tone]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="a.icon"></svg></span>
                            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ a.value }}</p>
                            <p class="text-xs font-medium text-gray-700 dark:text-gray-200">{{ a.label }}</p><p class="text-[11px] text-gray-400">{{ a.sub }}</p>
                        </Link>
                    </div>
                </DashPanel>
                <DashPanel title="Évaluations & bulletins" :icon="IC.doc">
                    <ul class="space-y-3">
                        <li v-for="e in evalRows" :key="e.label" class="flex items-center gap-3">
                            <span :class="['grid h-8 w-8 shrink-0 place-items-center rounded-lg', e.tone]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="e.icon"></svg></span>
                            <div class="min-w-0 flex-1"><p class="text-sm font-medium text-gray-900 dark:text-white">{{ e.label }}</p><p class="truncate text-xs text-gray-400">{{ e.sub }}</p></div>
                            <Link v-if="e.cta" :href="e.href" class="rounded-lg bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-700 hover:bg-primary-100 dark:bg-primary-900/20 dark:text-primary-300">{{ e.cta }}</Link>
                            <b v-else class="text-base text-gray-900 dark:text-white">{{ e.value }}</b>
                        </li>
                    </ul>
                </DashPanel>
            </div>
        </section>

        <!-- ══ Gestion de l'établissement ════════════════════════════════════ -->
        <section id="ad-manage" class="scroll-mt-20 space-y-3">
            <div><h2 class="text-lg font-bold text-gray-900 dark:text-white">Gestion de l'établissement</h2><p class="text-sm text-gray-400">Personnel, finances et communication</p></div>
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <DashPanel title="Ressources humaines" :icon="IC.people" tone="primary">
                    <template #action><Link href="/admin/staff/list" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Personnel ›</Link></template>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ totalStaff ?? 0 }}</p><p class="text-xs text-gray-400">membres du personnel actifs</p>
                    <ul class="mt-4 space-y-2.5">
                        <li class="flex items-center gap-3 rounded-xl border border-gray-100 p-3 dark:border-gray-700"><span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.cal"></svg></span><div class="flex-1"><p class="text-sm font-medium text-gray-900 dark:text-white">Congés en attente</p><p class="text-xs text-gray-400">{{ (board?.pendingLeaves ?? 0) ? 'Demandes à traiter' : 'Aucune demande à traiter' }}</p></div>
                            <Link v-if="board?.pendingLeaves" href="/admin/staff/leaves/list" class="rounded-lg bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-700">{{ board.pendingLeaves }}</Link><span v-else class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-emerald-200">À jour</span></li>
                        <li class="flex items-center gap-3 rounded-xl border border-gray-100 p-3 dark:border-gray-700"><span class="grid h-8 w-8 place-items-center rounded-lg bg-rose-50 text-rose-500 dark:bg-rose-900/20"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.shield"></svg></span><div class="flex-1"><p class="text-sm font-medium text-gray-900 dark:text-white">Administrateurs</p><p class="text-xs text-gray-400">Accès complet à l'établissement</p></div><b class="text-gray-900 dark:text-white">{{ totalAdmin }}</b></li>
                    </ul>
                </DashPanel>

                <DashPanel title="Contributions" :icon="IC.wallet" tone="primary">
                    <template #action><Link href="/admin/feescollections/feescollects/feesList" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Voir tout ›</Link></template>
                    <div class="flex items-center gap-4">
                        <ProgressRing :percent="rate" :size="72" :stroke="8" color="primary" />
                        <div><p class="text-3xl font-bold text-gray-900 dark:text-white">{{ filesTotal }}</p><p class="text-xs text-gray-400">dossiers enregistrés · {{ fmt1(rate) }} % collecté</p></div>
                    </div>
                    <p class="mt-4 text-[11px] font-semibold uppercase tracking-wide text-gray-400">Passerelles de paiement</p>
                    <ul class="mt-2 space-y-2">
                        <li v-for="g in board?.gateways ?? []" :key="g.name" class="flex items-center justify-between rounded-xl bg-gray-50 px-3 py-2 text-sm dark:bg-gray-700/40"><span class="font-medium text-gray-800 dark:text-gray-100">{{ g.name }}</span>
                            <span :class="['rounded-full px-2 py-0.5 text-[11px] font-medium ring-1', g.state === 'ok' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : g.state === 'warn' ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-gray-100 text-gray-500 ring-gray-200']">{{ g.label }}</span></li>
                    </ul>
                    <Link href="/admin/feescollections/collections/list" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary-600 px-3 py-2 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" v-html="IC.plus"></svg>Enregistrer un paiement</Link>
                </DashPanel>

                <DashPanel title="Communication" subtitle="Envoyez un message en deux clics" :icon="IC.mega" tone="sky">
                    <template #action><Link href="/admin/communicate/noticeboard/list" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Historique ›</Link></template>
                    <ul class="space-y-2">
                        <li v-for="c in comms" :key="c.label"><Link :href="c.href" class="flex items-center gap-3 rounded-xl border border-gray-100 p-3 transition hover:border-primary-200 hover:bg-primary-50/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:border-gray-700 dark:hover:bg-primary-900/10">
                            <span :class="['grid h-8 w-8 place-items-center rounded-lg', c.tone]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="c.icon"></svg></span>
                            <div class="min-w-0 flex-1"><p class="text-sm font-medium text-gray-900 dark:text-white">{{ c.label }}</p><p class="truncate text-xs text-gray-400">{{ c.sub }}</p></div>
                            <span class="text-gray-300">›</span></Link></li>
                    </ul>
                </DashPanel>
            </div>
        </section>

        </div>

        <BoardTabs v-if="tabsBoard" :tab="tab" :board="tabsBoard" :stats="tabStats" :academic="academic" :config-rows="[]" />

        <!-- ══ Configuration ═════════════════════════════════════════════════ -->
        <section v-show="tab === 'config'" id="ad-config" class="scroll-mt-20">
            <div class="card flex flex-wrap items-center gap-5 p-4">
                <div class="flex items-center gap-4">
                    <ProgressRing :percent="stepsPct" :size="58" :stroke="7" color="primary" :show-value="false" />
                    <div><p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Configuration</p><p class="text-lg font-bold text-gray-900 dark:text-white">{{ stepsDone }} étape{{ stepsDone > 1 ? 's' : '' }} sur {{ steps.length }}</p>
                        <p class="text-xs text-gray-400">{{ stepsDone === steps.length ? 'Établissement entièrement configuré' : `Encore ${steps.length - stepsDone} réglage${steps.length - stepsDone > 1 ? 's' : ''} pour être prêt.` }}</p></div>
                </div>
                <div class="flex flex-1 flex-wrap gap-2">
                    <Link v-for="s in steps" :key="s.label" :href="s.href" :class="['inline-flex items-center gap-2 rounded-xl border px-3 py-2 text-xs font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400', s.done ? 'border-emerald-200 bg-emerald-50/60 text-emerald-800 dark:border-emerald-900/40 dark:bg-emerald-900/10 dark:text-emerald-300' : 'border-amber-200 bg-amber-50/60 text-amber-800 hover:bg-amber-50 dark:border-amber-900/40 dark:bg-amber-900/10 dark:text-amber-300']">
                        <svg v-if="s.done" class="h-4 w-4 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg>
                        <span v-else class="h-4 w-4 rounded-full border-2 border-amber-400"></span>{{ s.label }}</Link>
                </div>
                <Link href="/admin/settings" class="inline-flex items-center gap-2 rounded-xl bg-primary-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm shadow-primary-600/30 hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.cog"></svg>{{ stepsDone === steps.length ? 'Paramètres' : 'Terminer la configuration' }}</Link>
            </div>
        </section>

        <!-- ══ Calendrier ════════════════════════════════════════════════════ -->
        <section v-show="tab === 'calendar'" id="ad-calendar" class="scroll-mt-20">
            <AppCalendar title="Calendrier scolaire" subtitle="Cours, examens, événements et jours fériés" :course-events="[]" :events="calendarEventsFormatted" />
        </section>
    </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';
import { AppCalendar } from '@/Components/UI';
import type { CalEvent } from '@/Components/UI';
import DashPanel from '@/Components/Dashboard/DashPanel.vue';
import TaskPanel from '@/Components/Dashboard/TaskPanel.vue';
import type { DashTask } from '@/Components/Dashboard/TaskPanel.vue';
import StatTile from '@/Components/Dashboard/StatTile.vue';
import ProgressRing from '@/Components/Dashboard/ProgressRing.vue';
import ApexDonut from '@/Components/Dashboard/ApexDonut.vue';
import BoardTabs from '@/Components/Dashboard/BoardTabs.vue';
import { IC } from '@/Utils/dashIcons';

interface Board {
    schoolName: string | null; academicYear: string | null;
    attendanceToday: { present: number; late: number; absent: number; half_day: number; total: number };
    pendingEvals: number; draftBulletins: number; publishedBulletins: number; periods: number; pendingLeaves: number;
    attendanceDay: string; attendanceIsToday: boolean;
    subjects: number; subjectsPerClass: number; works: number; worksDue: number; lateFrom: string | null; lateTo: string | null;
    classes: number; students: number; teachers: number; parents: number; feesFiles: number;
    gateways: { name: string; state: 'ok' | 'warn' | 'off'; label: string }[];
    steps: { label: string; done: boolean; href: string }[];
}

const props = defineProps<{
    schoolBoard?: Board | null; tabsBoard?: any;
    totalAdmin: number; totalTeacher: number; totalStudent: number; totalParent: number;
    totalClass?: number; totalSubject?: number; totalWork?: number; totalStaff?: number;
    totalStudentMale: number; totalStudentFemale: number; totalTeacherMale: number; totalTeacherFemale: number;
    totalParentMale: number; totalParentFemale: number; totalAdminMale: number; totalAdminFemale: number;
    feesStats?: any; calendarEvents?: any[]; currentPeriod?: any;
    [key: string]: unknown;
}>();

const board = computed(() => props.schoolBoard ?? null);
const page = usePage<PageProps>();
const firstName = computed(() => { const u: any = page.props.auth?.user; return (u?.last_name ? `M. ${u.name}` : u?.name) || ''; });
const hour = new Date().getHours();
const greeting = hour < 12 ? 'Bonjour' : hour < 18 ? 'Bon après-midi' : 'Bonsoir';
const todayLabel = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const todayShort = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
const fmt1 = (n: number) => n.toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });

// ── Onglets ──────────────────────────────────────────────────────────────────
type TabId = 'overview' | 'attendance' | 'academic' | 'hr' | 'fees' | 'comm' | 'config' | 'calendar';
const tabsBoard = computed<any>(() => props.tabsBoard ?? null);
const SUBTITLES: Record<TabId, string> = {
    overview: '', attendance: 'Présences', academic: 'Académique & examens', hr: 'Ressources humaines',
    fees: 'Contributions', comm: 'Communication', config: 'Configuration', calendar: 'Calendrier',
};
const sections = computed(() => [
    { id: 'overview' as TabId,   label: 'Vue générale',        icon: IC.chart,  count: 0 },
    { id: 'attendance' as TabId, label: 'Présences',           icon: IC.check,  count: tabsBoard.value?.attendance?.justifTotal ?? 0 },
    { id: 'academic' as TabId,   label: 'Académique',          icon: IC.book,   count: tabsBoard.value?.academic?.pendingTotal ?? 0 },
    { id: 'hr' as TabId,         label: 'Ressources humaines', icon: IC.people, count: tabsBoard.value?.hr?.pending ?? 0 },
    { id: 'fees' as TabId,       label: 'Contributions',       icon: IC.wallet, count: 0 },
    { id: 'comm' as TabId,       label: 'Communication',       icon: IC.mega,   count: 0 },
    { id: 'config' as TabId,     label: 'Configuration',       icon: IC.cog,    count: 0 },
    { id: 'calendar' as TabId,   label: 'Calendrier',          icon: IC.cal,    count: 0 },
]);
const tab = ref<TabId>('overview');
const setTab = (id: TabId) => { tab.value = id; history.replaceState(null, '', id === 'overview' ? location.pathname + location.search : '#' + id); };
onMounted(() => { const h = location.hash.slice(1); if (h in SUBTITLES) tab.value = h as TabId; });
const tabStats = computed(() => ({
    totalTeacher: props.totalTeacher, totalTeacherMale: props.totalTeacherMale, totalTeacherFemale: props.totalTeacherFemale,
    totalExam: board.value?.periods ?? 0, totalClassSubject: (props as any).totalClassSubject ?? 0, totalWork: board.value?.works ?? 0,
}));

// ── Présences du jour ────────────────────────────────────────────────────────
const att = computed(() => board.value?.attendanceToday ?? { present: 0, late: 0, absent: 0, half_day: 0, total: 0 });
const isToday = computed(() => board.value?.attendanceIsToday ?? true);
const dayShort = computed(() => board.value?.attendanceDay ? new Date(board.value.attendanceDay + 'T00:00:00').toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }) : todayShort);
// Les tâches « à traiter » ne portent que sur l'appel d'aujourd'hui
const today = computed(() => isToday.value ? att.value : { present: 0, late: 0, absent: 0, half_day: 0, total: 0 });
const pctAtt = (n: number) => att.value.total ? Math.round(n / att.value.total * 100) : 0;
const presentPct = computed(() => pctAtt(att.value.present + att.value.late));
const attRows = computed(() => [
    { label: 'Présents', value: att.value.present, color: '#10B981' }, { label: 'En retard', value: att.value.late, color: '#F59E0B' },
    { label: 'Absents', value: att.value.absent, color: '#F43F5E' },  { label: 'Demi-journée', value: att.value.half_day, color: '#0EA5E9' },
]);

// ── À traiter ────────────────────────────────────────────────────────────────
const tasks = computed<DashTask[]>(() => {
    const b = board.value, a = today.value;
    const ev = b?.pendingEvals ?? 0, lv = b?.pendingLeaves ?? 0, dr = b?.draftBulletins ?? 0;
    return [
        { key: 'evals', done: ev === 0, title: ev ? `Valider ${ev} évaluation${ev > 1 ? 's' : ''}` : 'Évaluations à valider', sub: 'Saisie terminée par les enseignants', cta: 'Valider', href: '/admin/evaluations/grades/pending', icon: IC.doc, primary: true, badge: ev ? 'À valider' : null },
        { key: 'abs', done: a.absent === 0, title: a.absent ? `Prévenir les parents des ${a.absent} absent${a.absent > 1 ? 's' : ''}` : 'Absences du jour', sub: a.absent ? 'Absences signalées ce jour' : "Aucune absence aujourd'hui", cta: 'Prévenir', href: '/admin/communicate/send_mail', icon: IC.people, tone: 'rose', badge: a.absent ? "Aujourd'hui" : null },
        { key: 'late', done: a.late === 0, title: a.late ? `Consulter les ${a.late} retard${a.late > 1 ? 's' : ''}` : 'Retards du jour', sub: a.late ? (b?.lateFrom ? `Signalés entre ${b.lateFrom} et ${b.lateTo}` : 'Signalés ce jour') : "Aucun retard aujourd'hui", cta: 'Voir', href: '/admin/attendance/report', icon: IC.cal, tone: 'amber' },
        { key: 'leaves', done: lv === 0, title: 'Demandes de congé', sub: lv ? `${lv} demande(s) en attente` : 'Aucune demande en attente', cta: 'Ouvrir', href: '/admin/staff/leaves/list', icon: IC.cal, tone: 'emerald' },
        { key: 'bull', done: dr === 0, title: 'Bulletins en brouillon', sub: dr ? `${dr} bulletin(s) à finaliser` : 'Aucun bulletin à finaliser', cta: 'Ouvrir', href: '/admin/bulletins/list', icon: IC.doc, tone: 'sky' },
    ];
});
const banner = computed(() => {
    const b = board.value, a = today.value;
    const p: string[] = [];
    if (b?.pendingEvals) p.push(`<b>${b.pendingEvals} évaluation${b.pendingEvals > 1 ? 's' : ''}</b> attendent votre validation`);
    if (a.absent) p.push(`<b>${a.absent} élève${a.absent > 1 ? 's' : ''}</b> ${a.absent > 1 ? 'sont absents' : 'est absent'}`);
    if (a.late) p.push(`<b>${a.late} retard${a.late > 1 ? 's' : ''}</b> ${a.late > 1 ? 'ont été signalés' : 'a été signalé'}`);
    return p.length ? p.join(', ') + ' ce matin.' : "Rien d'urgent pour le moment.";
});

// ── Contributions / configuration ────────────────────────────────────────────
const rate = computed(() => Number(props.feesStats?.collectionRate ?? 0));
const filesTotal = computed(() => board.value?.feesFiles ?? 0);
const steps = computed(() => board.value?.steps ?? []);
const stepsDone = computed(() => steps.value.filter(s => s.done).length);
const stepsPct = computed(() => steps.value.length ? stepsDone.value / steps.value.length * 100 : 0);

// ── Académique ───────────────────────────────────────────────────────────────
const academic = computed(() => [
    { label: 'Classes',  value: board.value?.classes ?? 0, sub: `${board.value?.classes ? fmt1((board.value.students) / board.value.classes) : 0} élèves / classe`, icon: IC.school, tone: 'bg-sky-50 text-sky-600 dark:bg-sky-900/20', href: '/admin/class/list' },
    { label: 'Matières', value: board.value?.subjects ?? 0, sub: `${board.value?.subjectsPerClass ?? 0} par classe`, icon: IC.book, tone: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20', href: '/admin/subject/list' },
    { label: "Sessions d'examen", value: board.value?.periods ?? 0, sub: 'sur l\'année', icon: IC.layers, tone: 'bg-amber-50 text-amber-500 dark:bg-amber-900/20', href: '/admin/examinations/period/list' },
    { label: 'Devoirs',  value: board.value?.works ?? 0, sub: `${board.value?.classes ? Math.round(board.value.works / board.value.classes) : 0} par classe`, icon: IC.pencil, tone: 'bg-rose-50 text-rose-500 dark:bg-rose-900/20', href: '/admin/practicalworks/homework/list' },
    { label: 'Travaux', value: board.value?.worksDue ?? 0, sub: 'à rendre', icon: IC.doc, tone: 'bg-primary-50 text-primary-600 dark:bg-primary-900/20', href: '/admin/practicalworks/homework/list' },
]);

// Export CSV des chiffres affichés : limité à l'école de l'administrateur
const exportOverview = () => {
    const rows: (string | number)[][] = [
        ['Indicateur', 'Valeur'], ['Date des présences', dayShort.value], ['Apprenants', props.totalStudent], ['Professeurs', props.totalTeacher], ['Parents', props.totalParent],
        ['Administrateurs', props.totalAdmin], ['Personnel actif', props.totalStaff ?? 0], ['Dossiers de contribution', filesTotal.value],
        ...attRows.value.map(r => [r.label, r.value]), ...academic.value.map(a => [a.label, a.value]),
    ];
    const csv = '\ufeff' + rows.map(r => r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(';')).join('\r\n');
    const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    Object.assign(document.createElement('a'), { href: url, download: `tableau-de-bord-${new Date().toISOString().slice(0, 10)}.csv` }).click();
    URL.revokeObjectURL(url);
};
const evalRows = computed(() => {
    const b = board.value;
    return [
        { label: 'Évaluations à valider', sub: 'Validées, elles seront visibles des parents', value: b?.pendingEvals ?? 0, cta: b?.pendingEvals ? 'Valider' : '', href: '/admin/evaluations/grades/pending', icon: IC.doc, tone: 'bg-primary-50 text-primary-600 dark:bg-primary-900/20' },
        { label: 'Bulletins en brouillon', sub: b?.draftBulletins ? 'À finaliser avant publication' : 'Tous les bulletins sont finalisés', value: b?.draftBulletins ?? 0, cta: b?.draftBulletins ? 'Ouvrir' : '', href: '/admin/bulletins/list', icon: IC.check, tone: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20' },
        { label: "Sessions d'examen", sub: 'Programmées sur l\'année', value: b?.periods ?? 0, cta: '', href: '', icon: IC.layers, tone: 'bg-amber-50 text-amber-500 dark:bg-amber-900/20' },
    ];
});

const comms = computed(() => [
    { label: 'Nouvelle annonce', sub: "Toute l'école", href: '/admin/communicate/noticeboard/list', icon: IC.mega, tone: 'bg-primary-50 text-primary-600 dark:bg-primary-900/20' },
    { label: 'Message aux parents', sub: `${props.totalParent} parents`, href: '/admin/communicate/send_mail', icon: IC.people, tone: 'bg-amber-50 text-amber-500 dark:bg-amber-900/20' },
    { label: 'Note aux professeurs', sub: `${props.totalTeacher} professeurs`, href: '/admin/communicate/send_mail', icon: IC.screen, tone: 'bg-sky-50 text-sky-600 dark:bg-sky-900/20' },
    { label: 'Envoyer un mail', sub: 'Message ciblé', href: '/admin/communicate/send_mail', icon: IC.mail, tone: 'bg-rose-50 text-rose-500 dark:bg-rose-900/20' },
]);

// ── Calendrier ───────────────────────────────────────────────────────────────
const typeColors: Record<string, string> = { academic: '#3b82f6', cultural: '#8b5cf6', administrative: '#f59e0b', exam: '#ef4444', ceremony: '#10b981', trip: '#06b6d4' };
const typeLabels: Record<string, string> = { academic: 'Académique', cultural: 'Culturel', administrative: 'Administratif', exam: 'Examen', ceremony: 'Cérémonie', trip: 'Sortie' };
const calendarEventsFormatted = computed<CalEvent[]>(() => (props.calendarEvents ?? []).map((ev: any) => ({
    id: ev.id, title: ev.title, start: ev.start ?? ev.event_date,
    color: ev.color ?? typeColors[ev.extendedProps?.type ?? ev.event_type] ?? '#8B4AE3',
    start_time: ev.start_time ?? '', end_time: ev.end_time ?? '',
    extendedProps: { type_label: typeLabels[ev.extendedProps?.type ?? ev.event_type] ?? 'Événement', description: ev.description ?? '', location: ev.location ?? '', start_time: ev.start_time ?? '', end_time: ev.end_time ?? '' },
})));
</script>
