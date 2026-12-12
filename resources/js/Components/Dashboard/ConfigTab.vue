<template>
    <div class="space-y-4">
        <div v-if="tiles.length" class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
            <Link v-for="c in tiles" :key="c.label" :href="c.href" class="card p-4 transition hover:border-primary-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400">
                <span :class="['grid h-8 w-8 place-items-center rounded-lg', c.tone]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="c.icon"></svg></span>
                <p class="mt-3 text-2xl font-bold text-gray-900 dark:text-white">{{ c.value }}</p>
                <p class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ c.label }}</p>
                <p v-if="c.sub" class="truncate text-xs text-gray-400">{{ c.sub }}</p>
            </Link>
        </div>

        <DashPanel v-if="!scoped" title="Rôles & permissions" :subtitle="`${cfg.roles.length} rôles · ${permissionsTotal} permissions · ${assigned} attributions`" :icon="IC.shield">
            <template #action>
                <div class="flex gap-2">
                    <Link href="/superadmin/deletion-logs" class="rounded-full border border-gray-200 px-3.5 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200">Journal des suppressions</Link>
                    <Link href="/superadmin/config/roles" class="rounded-full bg-primary-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-primary-700">+ Nouveau rôle</Link>
                </div>
            </template>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-sm">
                    <thead><tr class="text-left text-[11px] uppercase tracking-wide text-gray-400"><th class="pb-2 font-medium">Rôle</th><th class="pb-2 text-right font-medium">Permissions</th><th v-for="m in cfg.modules" :key="m" class="pb-2 pl-3 font-medium">{{ m }}</th></tr></thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <tr v-for="r in cfg.roles" :key="r.role">
                            <td class="py-2.5 font-medium text-gray-900 dark:text-white">{{ roleName(r.role) }} <span v-if="r.role === 'super_admin'" class="ml-1.5 rounded-full bg-primary-50 px-2 py-0.5 text-[10px] font-medium text-primary-700 ring-1 ring-primary-100">Système</span></td>
                            <td class="py-2.5 text-right"><b class="tabular-nums">{{ r.permissions }}</b><div class="ml-auto mt-1 h-1 w-20 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-full rounded-full bg-primary-500" :style="{ width: (permissionsTotal ? Math.min(100, r.permissions / permissionsTotal * 100) : 0) + '%' }"></div></div></td>
                            <td v-for="m in cfg.modules" :key="m" class="py-2.5 pl-3"><span :class="['inline-block rounded-md px-2 py-0.5 text-[11px] font-semibold', LEVELS[r.levels[m]]?.tone ?? 'text-gray-300']">{{ LEVELS[r.levels[m]]?.label ?? '—' }}</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-3 flex flex-wrap justify-between gap-2 text-[11px] text-gray-400">
                <span class="flex gap-4"><span><b class="text-primary-600">Complet</b> : tout le module</span><span><b>Modifier</b> : au moins une action</span><span><b>Lecture</b> : consultation</span></span>
                <span>Total des attributions : <b class="text-gray-700 dark:text-gray-200">{{ cfg.roles.map((r: any) => r.permissions).join(' + ') }} = {{ assigned }}</b></span>
            </div>
        </DashPanel>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            <DashPanel title="Paramètres de la plateforme" :icon="IC.cog" tone="slate">
                <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                    <li v-for="p in settings" :key="p.label" class="flex items-center gap-3 py-2.5">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-gray-100 text-gray-500 dark:bg-gray-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="p.icon"></svg></span>
                        <div class="min-w-0 flex-1"><p class="text-xs text-gray-400">{{ p.label }}</p><p :class="['truncate text-sm font-semibold', p.warn ? 'text-amber-600' : 'text-gray-900 dark:text-white']">{{ p.value }}</p></div>
                        <Link :href="p.href" :aria-label="`Modifier : ${p.label}`" class="rounded-full p-1.5 text-gray-400 hover:bg-gray-100 hover:text-primary-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:hover:bg-gray-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.pencil"></svg></Link>
                    </li>
                </ul>
            </DashPanel>

            <DashPanel title="Intégrations" :icon="IC.key" tone="amber">
                <ul class="space-y-2">
                    <li v-for="g in integrations" :key="g.name" class="flex items-center justify-between gap-3 rounded-xl border border-gray-100 p-3 dark:border-gray-700">
                        <span class="flex items-center gap-2.5"><i :class="['h-2 w-2 rounded-full', STATES[g.state].dot]"></i><span><b class="block text-sm text-gray-900 dark:text-white">{{ g.name }}</b><span class="text-xs text-gray-400">{{ g.sub }}</span></span></span>
                        <span :class="['rounded-full px-2 py-0.5 text-[11px] font-medium ring-1', STATES[g.state].badge]">{{ STATES[g.state].label }}</span>
                    </li>
                </ul>
            </DashPanel>
        </div>

        <DashPanel v-if="!scoped" title="Activité récente" :subtitle="`${cfg.deletions} suppression(s) enregistrée(s)`" :icon="IC.trash" tone="emerald">
            <template #action><Link href="/superadmin/deletion-logs" class="text-xs font-medium text-primary-600 hover:underline">Journal des suppressions ›</Link></template>
            <ul v-if="cfg.timeline.length" class="space-y-3">
                <li v-for="(e, i) in cfg.timeline" :key="i" class="flex gap-3">
                    <span :class="['grid h-8 w-8 shrink-0 place-items-center rounded-full', KINDS[e.kind].tone]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="KINDS[e.kind].icon"></svg></span>
                    <div><p class="text-sm text-gray-700 dark:text-gray-200">{{ e.text }}</p><p class="text-xs text-gray-400">{{ dateTime(e.at) }}</p></div>
                </li>
            </ul>
            <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucune activité récente.</p>
        </DashPanel>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import DashPanel from '@/Components/Dashboard/DashPanel.vue';
import { IC } from '@/Utils/dashIcons';

/** Onglet « Configuration » des tableaux de bord super admin et école. */
const props = defineProps<{
    cfg: any; gateways: { name: string; state: 'ok' | 'partial' | 'off'; sub: string }[]; scoped: boolean;
    tiles: { label: string; sub?: string; value: number; icon: string; tone: string; href: string }[];
    permissionsTotal: number;
}>();

const assigned = computed(() => props.cfg.roles.reduce((a: number, r: any) => a + r.permissions, 0));
const roleName = (r: string) => ({ super_admin: 'Super Admin', admin: 'Admin', teacher: 'Professeur', student: 'Apprenant', parent: 'Parent' } as Record<string, string>)[r] ?? r;
const LEVELS: Record<string, { label: string; tone: string }> = {
    full: { label: 'Complet', tone: 'bg-primary-600 text-white' }, edit: { label: 'Modifier', tone: 'bg-primary-100 text-primary-700' }, read: { label: 'Lecture', tone: 'bg-gray-100 text-gray-600' },
};
const STATES = {
    ok: { label: 'Configuré', dot: 'bg-emerald-500', badge: 'bg-emerald-50 text-emerald-700 ring-emerald-200' },
    partial: { label: 'Incomplet', dot: 'bg-amber-500', badge: 'bg-amber-50 text-amber-700 ring-amber-200' },
    off: { label: 'Non connecté', dot: 'bg-gray-300', badge: 'bg-gray-100 text-gray-500 ring-gray-200' },
};
const KINDS: Record<string, { icon: string; tone: string }> = {
    user: { icon: IC.users, tone: 'bg-emerald-50 text-emerald-600' }, school: { icon: IC.school, tone: 'bg-sky-50 text-sky-600' }, delete: { icon: IC.trash, tone: 'bg-rose-50 text-rose-500' },
};
const shortDay = (d: string) => new Date(d + 'T00:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' });
const dateTime = (d: string) => new Date(d.replace(' ', 'T')).toLocaleString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

const settings = computed(() => {
    const c = props.cfg, href = props.scoped ? '/admin/settings' : '/superadmin/config/settings';
    return [
        { label: 'Année scolaire active', value: c.year ? `${c.year}${c.yearStart && c.yearEnd ? ` · du ${shortDay(c.yearStart)} au ${shortDay(c.yearEnd)}` : ''}` : 'Non définie', icon: IC.cal, href: '/admin/examinations/period/list', warn: !c.year },
        { label: 'Découpage', value: `${c.periodsPerSchool} périodes par école`, icon: IC.layers, href: '/admin/examinations/period/list', warn: false },
        { label: 'Langue et fuseau', value: `${c.locale === 'fr' ? 'Français' : c.locale} · ${c.timezone}`, icon: IC.cog, href, warn: false },
        { label: 'Devise', value: 'Franc CFA (FCFA)', icon: IC.wallet, href, warn: false },
        { label: "Types d'événements du calendrier", value: c.eventTypes ? `${c.eventTypes} configuré(s)` : 'Aucun type configuré', icon: IC.mega, href: '/admin/staff/events/list', warn: !c.eventTypes },
    ];
});
const integrations = computed(() => [
    ...props.gateways.map(g => ({ name: g.name, state: g.state, sub: `Paiements · ${g.sub}` })),
    { name: 'E-mail (SMTP)', state: (props.cfg.smtp ? 'ok' : 'off') as 'ok' | 'off', sub: 'Annonces, mots de passe' },
    { name: 'Passerelle SMS', state: 'off' as const, sub: 'Notifications aux parents' },
]);
</script>
