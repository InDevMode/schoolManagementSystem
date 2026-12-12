<template>
    <div class="space-y-4">
        <p v-if="!att.isToday" class="rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-800 ring-1 ring-amber-200">Aucun appel enregistré aujourd'hui : les chiffres ci-dessous sont ceux du <b>{{ shortDate(att.day) }}</b>, dernier jour avec des présences.</p>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
            <StatTile label="Taux de présence" :value="att.rate === null ? '—' : `${att.rate.toLocaleString('fr-FR')} %`" :sub="`${att.present + att.late} / ${att.total} appelés`" :icon="IC.check" tone="emerald" />
            <StatTile label="Présents" :value="att.present" sub="à l'heure" :icon="IC.people" tone="emerald" />
            <StatTile label="En retard" :value="att.late" :sub="shortDate(att.day)" :icon="IC.cal" tone="amber" />
            <StatTile label="Absents" :value="att.absent" :sub="`${att.justified} justifié(s)`" :icon="IC.shield" tone="rose" />
            <StatTile label="Justificatifs à traiter" :value="att.justifTotal" :sub="att.justifLate ? `dont ${att.justifLate} depuis plus de 48 h` : 'aucun en retard'" :icon="IC.doc" />
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.4fr_1fr]">
            <DashPanel title="Présences par école" :subtitle="att.isToday ? 'Aujourd\'hui · appel du jour' : `Appel du ${shortDate(att.day)}`" :icon="IC.school">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[520px] text-sm">
                        <thead><tr class="text-left text-[11px] uppercase tracking-wide text-gray-400"><th class="pb-2 font-medium">École</th><th class="pb-2 text-right font-medium">Présents</th><th class="pb-2 pl-4 font-medium">Taux</th><th class="pb-2 text-right font-medium">Retards</th><th class="pb-2 text-right font-medium">Absents</th><th class="pb-2 pl-4 font-medium">Appel</th></tr></thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <tr v-for="s in att.schools" :key="s.id">
                                <td class="py-3 font-medium text-gray-800 dark:text-gray-100"><span class="mr-2 rounded-md bg-primary-50 px-1.5 py-0.5 text-[10px] font-bold text-primary-700 dark:bg-primary-900/30 dark:text-primary-300">{{ initials(s.name) }}</span>{{ s.name }}</td>
                                <td class="py-3 text-right tabular-nums"><b>{{ s.present + s.late }}</b> <span class="text-gray-400">/ {{ s.registered }}</span></td>
                                <td class="py-3 pl-4"><div class="flex items-center gap-2"><div class="h-1.5 w-20 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-full rounded-full" :class="rateBar(s.rate)" :style="{ width: (s.rate ?? 0) + '%' }"></div></div><span class="text-xs font-semibold">{{ s.rate === null ? '—' : s.rate + ' %' }}</span></div></td>
                                <td class="py-3 text-right font-semibold text-amber-600">{{ s.late }}</td>
                                <td class="py-3 text-right font-semibold" :class="s.absent ? 'text-rose-600' : 'text-gray-400'">{{ s.absent }}</td>
                                <td class="py-3 pl-4"><span :class="['whitespace-nowrap rounded-full px-2 py-0.5 text-[11px] font-medium ring-1', s.done && !s.missing.length ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-amber-200']">{{ s.missing.length ? `En attente · ${s.missing.join(', ')}` : s.done ? `Fait à ${s.calledAt}` : 'Aucun appel' }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </DashPanel>

            <DashPanel title="Justificatifs à traiter" :subtitle="`${att.justifTotal} en attente · triés par ancienneté`" :icon="IC.doc">
                <ul v-if="att.justifications.length" class="space-y-3">
                    <li v-for="j in (all ? att.justifications : att.justifications.slice(0, 5))" :key="j.id" class="flex items-center gap-3">
                        <span :class="['grid h-9 w-9 shrink-0 place-items-center rounded-full text-[11px] font-bold text-white', avatarTone(j.name)]">{{ initials(j.name) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm text-gray-900 dark:text-white"><b>{{ j.name }}</b> <span class="text-gray-400">· {{ initials(j.school) }} · {{ j.class }}</span></p>
                            <p class="truncate text-xs text-gray-400">{{ j.type === 'late' ? 'Retard' : 'Absence' }} · {{ j.reason }} · {{ shortDate(j.date) }}<span v-if="j.old" class="ml-1.5 rounded-full bg-amber-50 px-1.5 text-[10px] font-medium text-amber-700 ring-1 ring-amber-200">&gt; 48 h</span></p>
                        </div>
                        <button type="button" :disabled="busy" :aria-label="`Accepter le justificatif de ${j.name}`" class="rounded-full p-1.5 text-emerald-600 hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 disabled:opacity-40" @click="review(j, 'approved')"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></button>
                        <button type="button" :disabled="busy" :aria-label="`Refuser le justificatif de ${j.name}`" class="rounded-full p-1.5 text-rose-500 hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-400 disabled:opacity-40" @click="review(j, 'rejected')"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
                    </li>
                </ul>
                <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucun justificatif en attente.</p>
                <button v-if="att.justifications.length > 5" type="button" class="mt-3 w-full text-center text-xs font-medium text-primary-600 hover:underline" @click="all = !all">{{ all ? 'Réduire' : `Voir les ${att.justifications.length - 5} autres` }}</button>
            </DashPanel>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.4fr_1fr]">
            <DashPanel title="Taux de présence · 10 derniers jours ouvrés" subtitle="Par école et par jour" :icon="IC.layers" tone="emerald">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[520px] border-separate border-spacing-1 text-xs">
                        <thead><tr><th></th><th v-for="d in att.days" :key="d" class="pb-1 text-center font-medium text-gray-400">{{ dayLabel(d) }}</th></tr></thead>
                        <tbody>
                            <tr v-for="h in att.heat" :key="h.name">
                                <td class="whitespace-nowrap pr-3 text-gray-600 dark:text-gray-300">{{ h.name }}</td>
                                <td v-for="(c, i) in h.cells" :key="i" :title="c === null ? 'Pas d\'appel' : `${c} %`" :class="['h-7 rounded-md text-center font-semibold', heatClass(c)]">{{ c !== null && c < 70 ? '!' : '' }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="mt-3 flex gap-4 text-[11px] text-gray-400"><span>Plus foncé = meilleur taux</span><span><b class="text-rose-500">!</b> jour sous 70 % : à surveiller</span></p>
                </div>
            </DashPanel>

            <DashPanel title="Absences répétées" subtitle="3 absences ou plus sur 30 jours" :icon="IC.shield" tone="rose">
                <ul v-if="att.repeated.length" class="space-y-2">
                    <li v-for="r in att.repeated" :key="r.id" class="flex items-center gap-3 rounded-xl border border-gray-100 p-3 dark:border-gray-700">
                        <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ r.name }}</p><p class="truncate text-xs text-gray-400">{{ initials(r.school) }} · {{ r.class }} · {{ r.justified }}/{{ r.count }} justifiée(s)</p></div>
                        <div class="flex gap-0.5" aria-hidden="true"><i v-for="n in r.count" :key="n" :class="['h-5 w-1.5 rounded-full', n <= r.justified ? 'bg-amber-400' : 'bg-rose-500']"></i></div>
                        <button type="button" :disabled="busy" class="rounded-full border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-200" @click="warn(r)">Prévenir</button>
                    </li>
                </ul>
                <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucun apprenant n'a cumulé 3 absences ces 30 derniers jours.</p>
                <p v-if="att.repeated.length" class="mt-3 flex gap-4 text-[11px] text-gray-400"><span class="flex items-center gap-1"><i class="h-2 w-2 rounded-full bg-rose-500"></i>non justifiée</span><span class="flex items-center gap-1"><i class="h-2 w-2 rounded-full bg-amber-400"></i>justifiée</span></p>
            </DashPanel>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import DashPanel from '@/Components/Dashboard/DashPanel.vue';
import StatTile from '@/Components/Dashboard/StatTile.vue';
import { IC } from '@/Utils/dashIcons';

/** Onglet « Présences » des tableaux de bord super admin et école. */
defineProps<{ att: any }>();

const AVATARS = ['bg-violet-500', 'bg-sky-500', 'bg-emerald-500', 'bg-amber-500', 'bg-pink-500', 'bg-indigo-500'];
const avatarTone = (name: string) => AVATARS[[...name].reduce((a, c) => a + c.charCodeAt(0), 0) % AVATARS.length];
const initials = (s?: string | null) => (s ?? '').split(/\s+/).filter(w => w.length > 2 || /^[A-ZÉ]/.test(w)).map(w => w[0]).slice(0, 2).join('').toUpperCase();
const shortDate = (d?: string | null) => d ? new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
const dayLabel = (d: string) => { const x = new Date(d + 'T00:00:00'); return x.toLocaleDateString('fr-FR', { weekday: 'short' }).slice(0, 1).toUpperCase() + ' ' + x.getDate(); };
const rateBar = (r: number | null) => r === null ? 'bg-gray-300' : r >= 90 ? 'bg-emerald-500' : r >= 70 ? 'bg-amber-500' : 'bg-rose-500';
const heatClass = (c: number | null) => c === null ? 'bg-gray-100 dark:bg-gray-700' : c < 70 ? 'bg-emerald-100 text-rose-600' : c < 85 ? 'bg-emerald-300' : c < 100 ? 'bg-emerald-400' : 'bg-emerald-500';

const all = ref(false);
const busy = ref(false);
const options = { preserveScroll: true, preserveState: true, onFinish: () => { busy.value = false; } };

const review = (j: any, status: 'approved' | 'rejected') => {
    if (!window.confirm(`${status === 'approved' ? 'Accepter' : 'Refuser'} le justificatif de ${j.name} ?`)) return;
    busy.value = true;
    router.post(`/admin/attendance/justification/${j.id}`, { status }, options);
};

const escapeHtml = (s: string) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const warn = (r: any) => {
    if (!window.confirm(`Envoyer un e-mail à la famille de ${r.name} ?`)) return;
    busy.value = true;
    router.post('/admin/communicate/send_mail', {
        subject: 'Absences répétées',
        message: `<p>Bonjour,</p><p>${escapeHtml(r.name)} cumule ${r.count} absences sur les 30 derniers jours. Merci de contacter l'établissement.</p>`,
        user_ids: [r.recipient],
    }, options);
};
</script>
