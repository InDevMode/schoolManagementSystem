<template>
    <div class="space-y-4">
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
            <StatTile label="Montant attendu" :value="`${money(fees.expected)} F`" :sub="`${fees.files} dossiers`" :icon="IC.doc" />
            <StatTile label="Collecté" :value="`${money(fees.collected)} F`" :sub="`${fees.rate.toLocaleString('fr-FR')} %`" :icon="IC.wallet" tone="emerald" />
            <StatTile label="Reste à collecter" :value="`${money(fees.remaining)} F`" :sub="`${fees.partial} dossier(s) partiel(s)`" :icon="IC.shield" tone="amber" />
            <StatTile label="Dossiers soldés" :value="`${fees.settled} / ${fees.files}`" :sub="`${fees.files ? Math.round(fees.settled / fees.files * 100) : 0} %`" :icon="IC.check" />
            <StatTile label="Paiements aujourd'hui" :value="fees.today" :sub="fees.last ? `dernier : ${shortDate(fees.last)}` : 'aucun paiement'" :icon="IC.cal" tone="sky" />
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2.2fr_1fr]">
            <DashPanel title="Collecte cumulée" subtitle="Depuis la rentrée · en milliers de FCFA" :icon="IC.chart">
                <ApexArea :series="chart" :categories="fees.labels" :colors="['#7C3AED', '#10B981']" :height="260" />
            </DashPanel>
            <DashPanel title="Moyens de paiement" subtitle="Passerelles disponibles" :icon="IC.key">
                <ul class="space-y-2.5">
                    <li v-for="g in fees.gateways" :key="g.name" class="flex items-center justify-between gap-3 rounded-xl border border-gray-100 p-3 dark:border-gray-700">
                        <span class="flex items-center gap-2.5"><i :class="['h-2 w-2 rounded-full', g.state === 'ok' ? 'bg-emerald-500' : g.state === 'partial' ? 'bg-amber-500' : 'bg-gray-300']"></i><span><b class="block text-sm text-gray-900 dark:text-white">{{ g.name }}</b><span class="text-xs text-gray-400">{{ g.sub }}</span></span></span>
                        <Link :href="settingsHref" class="rounded-full border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200">{{ g.state === 'ok' ? 'Gérer' : g.state === 'partial' ? 'Compléter' : 'Activer' }}</Link>
                    </li>
                </ul>
            </DashPanel>
        </div>

        <DashPanel title="Dossiers de contribution" :subtitle="`${fees.files} dossiers · ${fees.partial} partiels`" :icon="IC.doc">
            <template #action>
                <div class="flex gap-2">
                    <button type="button" @click="exportCsv" class="rounded-full border border-gray-200 px-3.5 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200">Exporter</button>
                    <button v-if="due.length" type="button" :disabled="busy" @click="remind(due)" class="rounded-full bg-primary-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-primary-700 disabled:opacity-50">Relancer les {{ due.length }} dossiers dus</button>
                </div>
            </template>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-sm">
                    <thead><tr class="text-left text-[11px] uppercase tracking-wide text-gray-400"><th class="pb-2 font-medium">Apprenant</th><th class="pb-2 font-medium">École</th><th class="pb-2 font-medium">Classe</th><th class="pb-2 text-right font-medium">Attendu</th><th class="pb-2 text-right font-medium">Payé</th><th class="pb-2 pl-4 font-medium">Progression</th><th class="pb-2 font-medium">Dernier paiement</th><th class="pb-2 font-medium">Statut</th><th></th></tr></thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <tr v-for="f in rows" :key="f.id">
                            <td class="py-2.5 font-medium text-gray-900 dark:text-white">{{ f.name }}</td>
                            <td class="py-2.5"><span :title="f.school" class="rounded-md bg-primary-50 px-1.5 py-0.5 text-[10px] font-bold text-primary-700 dark:bg-primary-900/30 dark:text-primary-300">{{ initials(f.school) }}</span></td>
                            <td class="py-2.5 text-gray-600 dark:text-gray-300">{{ f.class }}</td>
                            <td class="py-2.5 text-right tabular-nums text-gray-500">{{ money(f.total) }}</td>
                            <td class="py-2.5 text-right font-semibold tabular-nums">{{ money(f.paid) }}</td>
                            <td class="py-2.5 pl-4"><div class="flex items-center gap-2"><div class="h-1.5 w-24 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-full rounded-full" :class="f.pct >= 100 ? 'bg-emerald-500' : f.pct >= 50 ? 'bg-amber-500' : 'bg-rose-500'" :style="{ width: Math.min(100, f.pct) + '%' }"></div></div><span class="text-xs text-gray-500">{{ f.pct }} %</span></div></td>
                            <td class="py-2.5 text-xs text-gray-400">{{ f.last ? shortDate(f.last) : '—' }}</td>
                            <td class="py-2.5"><span :class="['rounded-full px-2 py-0.5 text-[11px] font-medium ring-1', f.pct >= 100 ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : f.paid > 0 ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-rose-50 text-rose-600 ring-rose-200']">{{ f.pct >= 100 ? 'Soldé' : f.paid > 0 ? 'Partiel' : 'Non payé' }}</span></td>
                            <td class="py-2.5 text-right"><button v-if="f.pct < 100" type="button" :disabled="busy" @click="remind([f])" class="rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 hover:bg-primary-100 disabled:opacity-50 dark:bg-primary-900/30 dark:text-primary-300">Relancer</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <button v-if="fees.list.length > 12" type="button" class="mt-3 text-xs font-medium text-primary-600 hover:underline" @click="all = !all">{{ all ? 'Réduire' : `Voir les ${fees.list.length} dossiers` }}</button>
        </DashPanel>
    </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import DashPanel from '@/Components/Dashboard/DashPanel.vue';
import StatTile from '@/Components/Dashboard/StatTile.vue';
import ApexArea from '@/Components/Dashboard/ApexArea.vue';
import { IC } from '@/Utils/dashIcons';

/** Onglet « Contributions » des tableaux de bord super admin et école. */
const props = defineProps<{ fees: any; settingsHref: string }>();

const money = (n: number) => n.toLocaleString('fr-FR');
const shortDate = (d?: string | null) => d ? new Date(d.replace(' ', 'T')).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
const initials = (s?: string | null) => (s ?? '').split(/\s+/).filter(w => w.length > 2 || /^[A-ZÉ]/.test(w)).map(w => w[0]).slice(0, 2).join('').toUpperCase();

const chart = computed(() => [
    { name: 'Collecté', data: props.fees.cumulative.map((v: number) => Math.round(v / 1000)) },
    { name: 'Objectif', data: props.fees.cumulative.map(() => Math.round(props.fees.expected / 1000)) },
]);
const all = ref(false);
const rows = computed(() => all.value ? props.fees.list : props.fees.list.slice(0, 12));
const due = computed(() => props.fees.list.filter((f: any) => f.pct < 100));

// ── Relance par e-mail (au parent, sinon à l'apprenant) ──────────────────────
const busy = ref(false);
const escapeHtml = (s: string) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const remind = (files: any[]) => {
    const who = files.length === 1 ? `la famille de ${files[0].name}` : `les familles de ${files.length} dossiers`;
    if (!window.confirm(`Envoyer un e-mail de relance à ${who} ?`)) return;
    busy.value = true;
    const detail = files.length === 1 ? ` pour ${escapeHtml(files[0].name)} : il reste ${money(files[0].total - files[0].paid)} FCFA à régler.` : ' : un solde reste à régler sur votre dossier.';
    router.post('/admin/communicate/send_mail', {
        subject: 'Rappel : contributions scolaires',
        message: `<p>Bonjour,</p><p>Sauf erreur de notre part, la contribution scolaire n'est pas entièrement réglée${detail}</p><p>Merci.</p>`,
        user_ids: [...new Set(files.map(f => f.recipient))],
    }, { preserveScroll: true, preserveState: true, onFinish: () => { busy.value = false; } });
};

// ── Export CSV ───────────────────────────────────────────────────────────────
const exportCsv = () => {
    // Les valeurs commençant par = + - @ sont neutralisées (formules dans un tableur)
    const cell = (v: unknown) => { const s = String(v ?? ''); return `"${(/^[=+\-@]/.test(s) ? "'" + s : s).replace(/"/g, '""')}"`; };
    const lines = [['Apprenant', 'École', 'Classe', 'Attendu', 'Payé', 'Reste', 'Dernier paiement'],
        ...props.fees.list.map((f: any) => [f.name, f.school, f.class, f.total, f.paid, f.total - f.paid, f.last ? shortDate(f.last) : ''])];
    const url = URL.createObjectURL(new Blob([String.fromCharCode(0xFEFF) + lines.map(l => l.map(cell).join(';')).join('\r\n')], { type: 'text/csv;charset=utf-8' }));
    const a = document.createElement('a'); a.href = url; a.download = 'contributions.csv'; a.click(); URL.revokeObjectURL(url);
};
</script>
