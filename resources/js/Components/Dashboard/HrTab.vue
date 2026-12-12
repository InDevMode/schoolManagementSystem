<template>
    <div class="space-y-4">
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <StatTile label="Personnel actif" :value="hr.total" :male="hr.male" :female="hr.female" male-label="hommes" female-label="femmes" :icon="IC.people" tone="primary" />
            <StatTile label="Professeurs" :value="teachers.total" :male="teachers.male" :female="teachers.female" male-label="hommes" female-label="femmes" :icon="IC.cap" tone="sky" />
            <StatTile label="Présents aujourd'hui" :value="`${hr.present} / ${hr.total}`" :sub="hr.total - hr.present ? `${hr.total - hr.present} en congé` : 'aucune absence'" :icon="IC.check" tone="emerald" />
            <StatTile label="Congés en attente" :value="hr.pending" :sub="hr.pending ? 'décision requise' : 'rien à traiter'" :icon="IC.cal" tone="amber" />
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1fr_1.4fr]">
            <!-- Demande de congé à traiter -->
            <section class="card p-5">
                <template v-if="leave">
                    <div class="flex items-center justify-between gap-3">
                        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 ring-1 ring-amber-200">Demande de congé · en attente</span>
                        <span class="text-xs text-gray-400">reçue le {{ dateTime(leave.received) }}</span>
                    </div>
                    <div class="mt-4 flex items-center gap-3">
                        <span :class="['grid h-11 w-11 place-items-center rounded-full text-xs font-bold text-white', avatarTone(leave.name)]">{{ initials(leave.name) }}</span>
                        <div class="min-w-0"><p class="truncate text-lg font-bold text-gray-900 dark:text-white">{{ leave.name }}</p><p class="truncate text-sm text-gray-400">{{ roleLabel(leave.role) }} · {{ leave.school }}</p></div>
                    </div>
                    <dl class="mt-4 grid grid-cols-3 gap-2 text-sm">
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-700/40"><dt class="text-xs text-gray-400">Type</dt><dd class="font-semibold text-gray-900 dark:text-white">{{ leave.type ?? '—' }}</dd></div>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-700/40"><dt class="text-xs text-gray-400">Période</dt><dd class="font-semibold text-gray-900 dark:text-white">{{ shortDate(leave.start) }}<template v-if="leave.end && leave.end !== leave.start"> → {{ shortDate(leave.end) }}</template></dd></div>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-700/40"><dt class="text-xs text-gray-400">Durée</dt><dd class="font-semibold text-gray-900 dark:text-white">{{ leave.days }} jour{{ leave.days > 1 ? 's' : '' }}</dd></div>
                    </dl>
                    <p v-if="leave.reason" class="mt-3 text-sm text-gray-500 dark:text-gray-400">{{ leave.reason }}</p>
                    <p :class="['mt-3 flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm ring-1', leave.overlap ? 'bg-amber-50 text-amber-800 ring-amber-200' : 'bg-emerald-50 text-emerald-800 ring-emerald-200']">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.shield"></svg>
                        {{ leave.overlap ? `${leave.overlap} collègue(s) de la même fonction déjà en congé sur cette période.` : 'Aucun autre collègue de la même fonction en congé sur cette période.' }}
                    </p>
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <button type="button" :disabled="busy" @click="decide('approved')" class="rounded-full bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 disabled:opacity-50">Approuver</button>
                        <button type="button" :disabled="busy" @click="decide('rejected')" class="rounded-full border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 disabled:opacity-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Refuser</button>
                        <div v-if="hr.leaves.length > 1" class="ml-auto flex items-center gap-2 text-xs text-gray-400">
                            <button type="button" aria-label="Demande précédente" class="rounded-full px-2 py-1 hover:bg-gray-100 dark:hover:bg-gray-700" @click="step(-1)">‹</button>
                            {{ index + 1 }} / {{ hr.leaves.length }}
                            <button type="button" aria-label="Demande suivante" class="rounded-full px-2 py-1 hover:bg-gray-100 dark:hover:bg-gray-700" @click="step(1)">›</button>
                        </div>
                    </div>
                </template>
                <div v-else class="grid h-full min-h-[220px] place-items-center text-center">
                    <div><p class="text-sm font-semibold text-gray-900 dark:text-white">Aucune demande en attente</p><Link href="/admin/staff/leaves/list" class="text-xs font-medium text-primary-600 hover:underline">Voir tous les congés ›</Link></div>
                </div>
            </section>

            <!-- Planning des absences -->
            <DashPanel title="Planning des absences" :subtitle="planningRange" :icon="IC.cal" tone="sky">
                <div v-if="hr.planning" class="overflow-x-auto">
                    <div class="min-w-[520px]">
                        <div class="relative ml-36 h-5 text-[11px] text-gray-400"><span v-for="t in ticks" :key="t.left" class="absolute border-l border-gray-200 pl-1 dark:border-gray-700" :style="{ left: t.left + '%' }">{{ t.label }}</span></div>
                        <div v-for="(r, i) in hr.planning.rows" :key="i" class="mt-2 flex items-center">
                            <span class="w-36 shrink-0 truncate pr-2 text-sm text-gray-700 dark:text-gray-200">{{ r.name }}</span>
                            <div class="relative h-7 flex-1 rounded-md bg-gray-50 dark:bg-gray-700/40">
                                <!-- Barre : le libellé n'est écrit dedans que si elle est assez large -->
                                <div :class="['absolute inset-y-1 rounded-full', r.status === 'pending' ? 'border border-dashed border-amber-500 bg-amber-100 dark:bg-amber-900/40' : 'bg-emerald-500']"
                                     :style="{ left: r.left + '%', width: Math.max(r.width, 2) + '%' }" :title="`${shortDate(r.start)} → ${shortDate(r.end ?? r.start)}`"></div>
                                <span :class="['pointer-events-none absolute top-1/2 -translate-y-1/2 whitespace-nowrap text-[11px] font-semibold', labelInside(r) ? (r.status === 'pending' ? 'text-amber-800 dark:text-amber-200' : 'text-white') : (r.status === 'pending' ? 'text-amber-700 dark:text-amber-300' : 'text-emerald-700 dark:text-emerald-300')]"
                                      :style="labelStyle(r)">{{ r.status === 'pending' ? 'En attente' : 'Approuvé' }}</span>
                            </div>
                        </div>
                        <p class="mt-3 text-xs text-gray-400">Barre en pointillés : demande non encore validée.</p>
                    </div>
                </div>
                <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucune absence en cours, à venir ou en attente.</p>
            </DashPanel>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2.1fr_1fr]">
            <DashPanel title="Personnel" :subtitle="`${hr.total} membres actifs`" :icon="IC.people">
                <template #action>
                    <div class="flex gap-2">
                        <button type="button" @click="exportCsv" class="rounded-full border border-gray-200 px-3.5 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Exporter</button>
                        <Link href="/admin/staff/list" class="rounded-full bg-primary-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-primary-700">+ Ajouter</Link>
                    </div>
                </template>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] text-sm">
                        <thead><tr class="text-left text-[11px] uppercase tracking-wide text-gray-400"><th class="pb-2 font-medium">Nom</th><th class="pb-2 font-medium">Fonction</th><th class="pb-2 font-medium">École</th><th class="pb-2 font-medium">Ancienneté</th><th class="pb-2 font-medium">Statut</th></tr></thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <tr v-for="s in hr.staff" :key="s.id">
                                <td class="py-2.5"><span class="flex items-center gap-2.5"><span :class="['grid h-7 w-7 place-items-center rounded-full text-[10px] font-bold text-white', avatarTone(s.name)]">{{ initials(s.name) }}</span><b class="font-semibold text-gray-900 dark:text-white">{{ s.name }}</b></span></td>
                                <td class="py-2.5 text-gray-600 dark:text-gray-300">{{ roleLabel(s.role) }}</td>
                                <td class="py-2.5 text-gray-600 dark:text-gray-300"><span class="flex items-center gap-2"><span class="rounded-md bg-primary-50 px-1.5 py-0.5 text-[10px] font-bold text-primary-700 dark:bg-primary-900/30 dark:text-primary-300">{{ initials(s.school ?? '') }}</span>{{ s.school }}</span></td>
                                <td class="py-2.5 text-gray-500">{{ s.years === null ? '—' : s.years === 0 ? '< 1 an' : `${s.years} an${s.years > 1 ? 's' : ''}` }}</td>
                                <td class="py-2.5"><span :class="['rounded-full px-2 py-0.5 text-[11px] font-medium ring-1', STATUS[s.status]?.tone]">{{ STATUS[s.status]?.label ?? s.status }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </DashPanel>

            <DashPanel title="Répartition par fonction" :icon="IC.chart">
                <ApexDonut :series="hr.roles.map((r: any) => r.count)" :labels="hr.roles.map((r: any) => roleLabel(r.role))" :colors="hr.roles.map((_: any, i: number) => COLORS[i % COLORS.length])" center-label="personnes" :center-value="String(hr.total)" :height="200" />
                <ul class="mt-3 space-y-1.5 text-sm"><li v-for="(r, i) in hr.roles" :key="r.role" class="flex items-center justify-between"><span class="flex items-center gap-2 text-gray-600 dark:text-gray-300"><i class="h-2 w-2 rounded-full" :style="{ background: COLORS[Number(i) % COLORS.length] }"></i>{{ roleLabel(r.role) }}</span><b class="text-gray-900 dark:text-white">{{ r.count }}</b></li></ul>
            </DashPanel>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import DashPanel from '@/Components/Dashboard/DashPanel.vue';
import StatTile from '@/Components/Dashboard/StatTile.vue';
import ApexDonut from '@/Components/Dashboard/ApexDonut.vue';
import { IC } from '@/Utils/dashIcons';

/** Onglet « Ressources humaines » des tableaux de bord super admin et école. */
const props = defineProps<{ hr: any; teachers: { total: number; male: number; female: number } }>();

const ROLES: Record<string, string> = { director: 'Directeur', teacher: 'Professeur', secretary: 'Secrétaire', accountant: 'Comptable', supervisor: 'Surveillant', guard: 'Gardien', cook: 'Cantinière', admin: 'Administrateur', librarian: 'Bibliothécaire', nurse: 'Infirmier(ère)', cleaner: 'Entretien', driver: 'Chauffeur' };
const roleLabel = (r: string) => ROLES[r] ?? (r ? r.charAt(0).toUpperCase() + r.slice(1) : '—');
const STATUS: Record<string, { label: string; tone: string }> = {
    active: { label: 'Actif', tone: 'bg-emerald-50 text-emerald-700 ring-emerald-200' },
    pending: { label: 'Congé demandé', tone: 'bg-amber-50 text-amber-700 ring-amber-200' },
    leave: { label: 'En congé', tone: 'bg-sky-50 text-sky-700 ring-sky-200' },
    inactive: { label: 'Inactif', tone: 'bg-gray-100 text-gray-500 ring-gray-200' },
};
const COLORS = ['#8B4AE3', '#0EA5E9', '#F59E0B', '#10B981', '#F43F5E', '#6366F1', '#14B8A6', '#9CA3AF'];
const AVATARS = ['bg-violet-500', 'bg-sky-500', 'bg-emerald-500', 'bg-amber-500', 'bg-pink-500', 'bg-indigo-500'];
const avatarTone = (name: string) => AVATARS[[...name].reduce((a, c) => a + c.charCodeAt(0), 0) % AVATARS.length];
const initials = (s: string) => s.split(/\s+/).filter(w => w.length > 2 || /^[A-ZÉ]/.test(w)).map(w => w[0]).slice(0, 2).join('').toUpperCase();
const shortDate = (d?: string | null) => d ? new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
const dateTime = (d?: string | null) => d ? new Date(d.replace(' ', 'T')).toLocaleString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';

// ── Demandes de congé ────────────────────────────────────────────────────────
const index = ref(0);
const leave = computed(() => props.hr.leaves[Math.min(index.value, props.hr.leaves.length - 1)] ?? null);
const step = (n: number) => { index.value = (index.value + n + props.hr.leaves.length) % props.hr.leaves.length; };
const busy = ref(false);
const decide = (status: 'approved' | 'rejected') => {
    const l = leave.value;
    if (!l || !window.confirm(`${status === 'approved' ? 'Approuver' : 'Refuser'} le congé de ${l.name} ?`)) return;
    busy.value = true;
    router.post(`/admin/staff/leaves/approve/${l.id}`, { status }, {
        preserveScroll: true, preserveState: true, onSuccess: () => { index.value = 0; }, onFinish: () => { busy.value = false; },
    });
};

// ── Planning ─────────────────────────────────────────────────────────────────
const addDays = (d: string, n: number) => { const x = new Date(d + 'T00:00:00'); x.setDate(x.getDate() + n); return x; };
const day = (d: Date) => d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
const planningRange = computed(() => { const p = props.hr.planning; return p ? `${day(addDays(p.from, 0))} → ${day(addDays(p.from, p.days - 1))} ${addDays(p.from, p.days - 1).getFullYear()}` : 'Congés du personnel'; });
// Position du libellé : dans la barre si elle est large, sinon à droite (à gauche en fin de planning)
const labelInside = (r: any) => r.width >= 16;
const labelStyle = (r: any) => {
    const end = r.left + Math.max(r.width, 2);
    if (labelInside(r)) return { left: `calc(${r.left}% + 8px)` };
    return end > 82 ? { right: `calc(${100 - r.left}% + 6px)` } : { left: `calc(${end}% + 6px)` };
};
const ticks = computed(() => {
    const p = props.hr.planning; if (!p) return [];
    const every = Math.ceil(p.days / 8);
    return Array.from({ length: Math.ceil(p.days / every) }, (_, i) => ({ left: i * every / p.days * 100, label: day(addDays(p.from, i * every)) }));
});

// ── Export CSV ───────────────────────────────────────────────────────────────
const exportCsv = () => {
    // Les valeurs commençant par = + - @ sont neutralisées (injection de formules dans un tableur)
    const cell = (v: unknown) => { const s = String(v ?? ''); return `"${(/^[=+\-@]/.test(s) ? "'" + s : s).replace(/"/g, '""')}"`; };
    const rows = [['Nom', 'Fonction', 'École', 'Ancienneté (ans)', 'Statut'], ...props.hr.staff.map((s: any) => [s.name, roleLabel(s.role), s.school, s.years ?? '', STATUS[s.status]?.label ?? s.status])];
    const url = URL.createObjectURL(new Blob(['﻿' + rows.map(r => r.map(cell).join(';')).join('\r\n')], { type: 'text/csv;charset=utf-8' }));
    const a = document.createElement('a'); a.href = url; a.download = 'personnel.csv'; a.click(); URL.revokeObjectURL(url);
};
</script>
