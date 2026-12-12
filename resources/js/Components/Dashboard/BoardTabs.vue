<template>
    <div>

        <!-- ══ Présences ═════════════════════════════════════════════════════ -->
        <AttendanceTab v-if="att" v-show="tab === 'attendance'" :att="att" />

        <!-- ══ Académique ════════════════════════════════════════════════════ -->
        <div v-show="tab === 'academic'" class="space-y-4">
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                <Link v-for="a in academic" :key="a.label" :href="a.href" class="card p-4 transition hover:border-primary-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400">
                    <span :class="['grid h-8 w-8 place-items-center rounded-lg', a.tone]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="a.icon"></svg></span>
                    <p class="mt-3 text-2xl font-bold text-gray-900 dark:text-white">{{ a.value }}</p>
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ a.label }}</p><p class="text-xs text-gray-400">{{ a.sub }}</p>
                </Link>
            </div>

            <template v-if="acad">
                <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.6fr_1fr]">
                    <DashPanel title="Notes à valider" :subtitle="`${acad.pendingTotal} évaluation(s) saisie(s), en attente de validation`" :icon="IC.doc">
                        <template #action><Link href="/admin/evaluations/grades/pending" class="rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-700">Tout valider</Link></template>
                        <div v-if="acad.pending.length" class="overflow-x-auto">
                            <table class="w-full min-w-[560px] text-sm">
                                <thead><tr class="text-left text-[11px] uppercase tracking-wide text-gray-400"><th class="pb-2 font-medium">École</th><th class="pb-2 font-medium">Classe</th><th class="pb-2 font-medium">Évaluation</th><th class="pb-2 font-medium">Enseignant</th><th class="pb-2 text-right font-medium">Moyenne</th><th class="pb-2 pl-3 font-medium">Saisie</th></tr></thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    <tr v-for="p in acad.pending" :key="p.id">
                                        <td class="py-2.5 text-xs text-gray-500">{{ p.school }}</td>
                                        <td class="py-2.5 font-medium text-gray-800 dark:text-gray-100">{{ p.class }}</td>
                                        <td class="py-2.5"><p class="font-medium text-gray-900 dark:text-white">{{ p.subject }}</p><p class="text-xs text-gray-400">{{ p.title }}</p></td>
                                        <td class="py-2.5 text-gray-600 dark:text-gray-300">{{ p.teacher }}</td>
                                        <td class="py-2.5 text-right"><span :class="['rounded-md px-1.5 py-0.5 text-xs font-bold', avgClass(p.avg20)]">{{ p.avg20 === null ? '—' : p.avg20.toLocaleString('fr-FR') }}</span></td>
                                        <td class="py-2.5 pl-3 text-xs text-gray-400">{{ shortDate(p.date) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucune note en attente de validation.</p>
                    </DashPanel>

                    <DashPanel title="Périodes" :subtitle="`${stats.totalExam ?? 0} périodes`" :icon="IC.cal" tone="amber">
                        <div class="space-y-4">
                            <div v-for="g in acad.periods" :key="g.school">
                                <p class="mb-1.5 text-xs font-semibold text-gray-700 dark:text-gray-200">{{ g.school }}</p>
                                <div class="grid grid-cols-3 gap-2">
                                    <div v-for="p in g.items" :key="p.name" :class="['rounded-lg border p-2', p.state === 'current' ? 'border-primary-200 bg-primary-50/60 dark:border-primary-800 dark:bg-primary-900/10' : 'border-gray-100 dark:border-gray-700']">
                                        <div class="flex items-center justify-between text-[11px]"><b class="text-gray-800 dark:text-gray-100">{{ p.name }}</b><span class="text-gray-400">{{ p.state === 'current' ? 'En cours' : p.state === 'done' ? 'Terminé' : 'À venir' }}</span></div>
                                        <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-full rounded-full" :class="p.state === 'done' ? 'bg-emerald-500' : 'bg-primary-500'" :style="{ width: p.pct + '%' }"></div></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </DashPanel>
                </div>

                <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.4fr_1fr]">
                    <DashPanel title="Assignations matières ↔ classes" :subtitle="`${stats.totalClassSubject ?? 0} assignations sur ${acad.assign.length} classes`" :icon="IC.layers">
                        <ul class="space-y-2.5">
                            <li v-for="c in acad.assign" :key="c.school + c.class" class="flex items-center gap-3 text-sm">
                                <span class="w-28 shrink-0 truncate font-medium text-gray-800 dark:text-gray-100">{{ c.class }}</span>
                                <div class="flex h-2 flex-1 gap-0.5"><i v-for="n in Math.max(acad.totalSubjects, c.count)" :key="n" :class="['flex-1 rounded-sm', n <= c.count ? 'bg-primary-500' : 'bg-gray-100 dark:bg-gray-700']"></i></div>
                                <span class="w-12 shrink-0 text-right text-xs tabular-nums text-gray-500">{{ c.count }} / {{ acad.totalSubjects }}</span>
                            </li>
                        </ul>
                    </DashPanel>

                    <DashPanel title="Devoirs publiés" :subtitle="`${stats.totalWork ?? 0} devoirs`" :icon="IC.pencil" tone="rose">
                        <template #action><Link href="/admin/practicalworks/homework/list" class="text-xs font-medium text-primary-600 hover:underline">Voir tout ›</Link></template>
                        <ul v-if="acad.homework.length" class="space-y-3">
                            <li v-for="w in acad.homework" :key="w.id">
                                <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ w.title }}</p><p class="truncate text-xs text-gray-400">{{ w.class }} · pour le {{ shortDate(w.due) }}</p></div><span class="shrink-0 text-xs text-gray-500">{{ w.done }}/{{ w.expected }} rendus</span></div>
                                <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-full rounded-full bg-primary-500" :style="{ width: (w.expected ? Math.min(100, w.done / w.expected * 100) : 0) + '%' }"></div></div>
                            </li>
                        </ul>
                        <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucun devoir publié.</p>
                    </DashPanel>
                </div>
            </template>
        </div>

        <!-- ══ Ressources humaines ═══════════════════════════════════════════ -->
        <HrTab v-if="hr" v-show="tab === 'hr'" :hr="hr" :teachers="{ total: stats.totalTeacher ?? 0, male: stats.totalTeacherMale ?? 0, female: stats.totalTeacherFemale ?? 0 }" />

        <!-- ══ Contributions ═════════════════════════════════════════════════ -->
        <FeesTab v-if="fees" v-show="tab === 'fees'" :fees="fees" settings-href="/admin/settings" />

        <!-- ══ Communication ═════════════════════════════════════════════════ -->
        <CommTab v-if="comm" v-show="tab === 'comm'" :comm="comm" />

        <!-- ══ Configuration ═════════════════════════════════════════════════ -->
        <ConfigTab v-if="cfg" v-show="tab === 'config'" :cfg="cfg" :gateways="fees?.gateways ?? []" :scoped="board.scoped" :tiles="configRows" :permissions-total="stats.totalPermissions ?? 0" />
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import DashPanel from '@/Components/Dashboard/DashPanel.vue';
import StatTile from '@/Components/Dashboard/StatTile.vue';
import ApexDonut from '@/Components/Dashboard/ApexDonut.vue';
import HrTab from '@/Components/Dashboard/HrTab.vue';
import AttendanceTab from '@/Components/Dashboard/AttendanceTab.vue';
import ConfigTab from '@/Components/Dashboard/ConfigTab.vue';
import FeesTab from '@/Components/Dashboard/FeesTab.vue';
import CommTab from '@/Components/Dashboard/CommTab.vue';
import { IC } from '@/Utils/dashIcons';

/** Panneaux par onglet (présences, académique, RH, contributions, communication, configuration). */
const props = defineProps<{
    tab: string; board: any; stats: Record<string, number | undefined>;
    academic: { label: string; value: number; sub: string; icon: string; tone: string; href: string }[];
    configRows: { label: string; sub?: string; value: number; icon: string; tone: string; href: string }[];
}>();

const att = computed(() => props.board?.attendance ?? null);
const acad = computed(() => props.board?.academic ?? null);
const hr = computed(() => props.board?.hr ?? null);
const fees = computed(() => props.board?.fees ?? null);
const comm = computed(() => props.board?.comm ?? null);
const cfg = computed(() => props.board?.config ?? null);

const fmt1 = (n: number) => n.toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const money = (n: number) => n.toLocaleString('fr-FR');
const initials = (s: string) => s.split(/\s+/).filter(Boolean).map(w => w[0]).slice(0, 2).join('').toUpperCase();

// ── Aides d'affichage des onglets ────────────────────────────────────────────
const shortDate = (d?: string | null) => d ? new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
const dayLabel = (d: string) => { const x = new Date(d + 'T00:00:00'); return x.toLocaleDateString('fr-FR', { weekday: 'short' }).slice(0, 1).toUpperCase() + ' ' + x.getDate(); };
const rateBar = (r: number | null) => r === null ? 'bg-gray-300' : r >= 90 ? 'bg-emerald-500' : r >= 70 ? 'bg-amber-500' : 'bg-rose-500';
const heatClass = (c: number | null) => c === null ? 'bg-gray-100 dark:bg-gray-700' : c < 70 ? 'bg-emerald-100 text-emerald-700' : c < 85 ? 'bg-emerald-300 text-emerald-900' : c < 100 ? 'bg-emerald-400 text-white' : 'bg-emerald-500 text-white';
const avgClass = (a: number | null) => a === null ? 'bg-gray-100 text-gray-500' : a >= 14 ? 'bg-emerald-50 text-emerald-700' : a >= 12 ? 'bg-sky-50 text-sky-700' : a >= 10 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700';
const roleName = (r: string) => ({ super_admin: 'Super Admin', admin: 'Admin', teacher: 'Professeur', student: 'Apprenant', parent: 'Parent' } as Record<string, string>)[r] ?? r;
const levelLabel = (l: string) => ({ full: 'Complet', edit: 'Modifier', read: 'Lecture' } as Record<string, string>)[l] ?? '—';
const levelClass = (l: string) => ({ full: 'bg-primary-600 text-white', edit: 'bg-primary-100 text-primary-700', read: 'bg-gray-100 text-gray-600' } as Record<string, string>)[l] ?? 'text-gray-300';

</script>
