<template>
    <div class="space-y-4">
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <StatTile label="Annonces publiées" :value="comm.published" sub="actives" :icon="IC.mega" />
            <StatTile label="Messages échangés" :value="comm.messages30" sub="30 derniers jours" :icon="IC.mail" tone="sky" />
            <StatTile label="Taux de lecture" :value="comm.readRate === null ? '—' : `${comm.readRate} %`" sub="notifications d'annonces lues" :icon="IC.check" tone="emerald" />
            <StatTile label="Non lues > 3 jours" :value="comm.unreadOld" sub="destinataires concernés" :icon="IC.shield" tone="amber" />
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.5fr_1fr]">
            <DashPanel title="Nouvelle annonce" subtitle="Rédigez une fois, diffusez aux groupes choisis" :icon="IC.mega">
                <form class="space-y-4" @submit.prevent="publish">
                    <input v-model.trim="title" type="text" maxlength="150" required placeholder="Titre de l'annonce" aria-label="Titre de l'annonce" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-400 dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                    <textarea v-model.trim="body" rows="4" required placeholder="Votre message" aria-label="Message" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-400 dark:border-gray-600 dark:bg-gray-800 dark:text-white"></textarea>

                    <div v-if="comm.schools.length > 1">
                        <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-gray-400">Écoles</p>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" :class="chip(school === null)" :aria-pressed="school === null" @click="school = null">Toutes les écoles</button>
                            <button v-for="s in comm.schools" :key="s.id" type="button" :class="chip(school === s.id)" :aria-pressed="school === s.id" @click="school = s.id">{{ s.name }}</button>
                        </div>
                    </div>
                    <div>
                        <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-gray-400">Destinataires</p>
                        <div class="flex flex-wrap gap-2">
                            <button v-for="g in GROUPS" :key="g.type" type="button" :class="chip(groups.includes(g.type))" :aria-pressed="groups.includes(g.type)" @click="toggle(g.type)">{{ g.label }} · {{ count(g.type) }}</button>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-gray-50 px-3 py-2.5 text-sm dark:bg-gray-700/40">
                        <div class="flex items-center gap-4 text-gray-600 dark:text-gray-300">
                            <b class="text-gray-900 dark:text-white">Canaux</b><span>Application (toujours)</span>
                            <label class="flex items-center gap-1.5"><input v-model="email" type="checkbox" class="rounded border-gray-300 text-primary-600 focus:ring-primary-400" />E-mail</label>
                        </div>
                        <span class="text-gray-500"><b class="text-gray-900 dark:text-white">{{ recipients }}</b> destinataire(s)</span>
                    </div>
                    <div v-if="preview" class="rounded-xl border border-dashed border-primary-200 p-4 dark:border-primary-800">
                        <p class="font-semibold text-gray-900 dark:text-white">{{ title || 'Sans titre' }}</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-600 dark:text-gray-300">{{ body || 'Message vide' }}</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" :disabled="busy || !recipients" class="rounded-full bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 disabled:opacity-50">{{ busy ? 'Envoi…' : 'Publier maintenant' }}</button>
                        <button type="button" @click="preview = !preview" class="rounded-full border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200">{{ preview ? "Masquer l'aperçu" : 'Aperçu' }}</button>
                    </div>
                </form>
            </DashPanel>

            <DashPanel title="Annonces récentes" subtitle="Taux de lecture par annonce" :icon="IC.cal">
                <template #action><Link href="/admin/communicate/noticeboard/list" class="text-xs font-medium text-primary-600 hover:underline">Voir tout ›</Link></template>
                <ul v-if="comm.recent.length" class="space-y-2.5">
                    <li v-for="c in comm.recent" :key="c.id" class="rounded-xl border border-gray-100 p-3 dark:border-gray-700">
                        <div class="flex items-start justify-between gap-3"><p class="text-sm font-semibold text-gray-900 dark:text-white">{{ c.title }}</p><span v-if="c.sent" class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-[11px] text-gray-500 dark:bg-gray-700">{{ c.sent }} dest.</span></div>
                        <p class="text-xs text-gray-400">{{ c.school }} · {{ c.audience.join(', ') || 'aucun destinataire' }} · {{ shortDate(c.date) }}</p>
                        <div v-if="c.readRate !== null" class="mt-2 flex items-center gap-2"><div class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-full rounded-full" :class="c.readRate >= 70 ? 'bg-emerald-500' : 'bg-amber-500'" :style="{ width: c.readRate + '%' }"></div></div><span class="text-xs text-gray-500">{{ c.readRate }} % lu</span></div>
                        <p v-else class="mt-1 text-xs text-gray-400">Lecture non suivie</p>
                    </li>
                </ul>
                <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucune annonce publiée.</p>
            </DashPanel>
        </div>

        <DashPanel title="Modèles de messages" :icon="IC.doc">
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-4">
                <button v-for="m in MODELS" :key="m.label" type="button" @click="use(m)" class="flex items-center gap-3 rounded-xl border border-gray-100 p-3 text-left transition hover:border-primary-200 hover:bg-primary-50/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:border-gray-700">
                    <span :class="['grid h-9 w-9 shrink-0 place-items-center rounded-lg', m.tone]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="m.icon"></svg></span>
                    <span><b class="block text-sm text-gray-900 dark:text-white">{{ m.label }}</b><span class="text-xs text-gray-400">{{ m.sub }}</span></span>
                </button>
            </div>
        </DashPanel>
    </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import DashPanel from '@/Components/Dashboard/DashPanel.vue';
import StatTile from '@/Components/Dashboard/StatTile.vue';
import { IC } from '@/Utils/dashIcons';

/** Onglet « Communication » des tableaux de bord super admin et école. */
const props = defineProps<{ comm: any }>();

const GROUPS = [{ type: 4, label: 'Parents' }, { type: 2, label: 'Professeurs' }, { type: 3, label: 'Apprenants' }, { type: 1, label: 'Admins' }];
const title = ref('');
const body = ref('');
const school = ref<string | null>(null);
const groups = ref<number[]>([4]);
const email = ref(false);
const preview = ref(false);
const busy = ref(false);

const count = (type: number) => props.comm.audience.filter((a: any) => a.type === type && (school.value === null || a.school === school.value)).reduce((n: number, a: any) => n + a.n, 0);
const recipients = computed(() => groups.value.reduce((n, t) => n + count(t), 0));
const toggle = (t: number) => { groups.value = groups.value.includes(t) ? groups.value.filter(x => x !== t) : [...groups.value, t]; };
const chip = (on: boolean) => ['rounded-full border px-3 py-1 text-xs font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400', on ? 'border-primary-300 bg-primary-50 text-primary-700 dark:bg-primary-900/30 dark:text-primary-300' : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300'];
const shortDate = (d?: string | null) => d ? new Date(d.replace(' ', 'T')).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';

// Le message est affiché en HTML côté destinataire : on échappe tout ce qui est saisi
const toHtml = (s: string) => `<p>${s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/\n/g, '<br>')}</p>`;

const publish = () => {
    if (!window.confirm(`Publier « ${title.value} » à ${recipients.value} destinataire(s)${email.value ? ', avec envoi par e-mail' : ''} ?`)) return;
    busy.value = true;
    const today = new Date().toISOString().slice(0, 10);
    const subject = title.value;
    const message = toHtml(body.value);
    const message_to = [...groups.value];
    const school_id = school.value;
    const options = { preserveScroll: true, preserveState: true };
    let mailing = false;
    router.post('/admin/communicate/noticeboard/add', { title: subject, message, notice_date: today, publish_date: today, message_to, school_id, stay: true }, {
        ...options,
        onSuccess: (page: any) => {
            if (page.props.flash?.error) return;
            title.value = ''; body.value = ''; preview.value = false;
            if (email.value) {
                mailing = true;
                router.post('/admin/communicate/send_mail', { subject, message, message_to, school_id }, { ...options, onFinish: () => { busy.value = false; } });
            }
        },
        onFinish: () => { if (!mailing) busy.value = false; },
    });
};

const MODELS = [
    { label: "Absence d'un élève", sub: 'Prévenir les parents', icon: IC.shield, tone: 'bg-rose-50 text-rose-500', title: 'Absence signalée', body: "Chers parents, une absence de votre enfant a été signalée aujourd'hui. Merci de contacter l'établissement." },
    { label: 'Relance de paiement', sub: 'Contributions restantes', icon: IC.wallet, tone: 'bg-amber-50 text-amber-500', title: 'Rappel : contributions scolaires', body: 'Chers parents, nous vous rappelons que le solde des contributions scolaires reste à régler. Merci.' },
    { label: 'Convocation', sub: 'Réunion, conseil de classe', icon: IC.cal, tone: 'bg-sky-50 text-sky-600', title: 'Convocation à une réunion', body: 'Chers parents, vous êtes conviés à une réunion le [date] à [heure] à [lieu].' },
    { label: 'Félicitations', sub: "Tableau d'honneur, progrès", icon: IC.check, tone: 'bg-emerald-50 text-emerald-600', title: 'Félicitations', body: "Toutes nos félicitations aux apprenants pour leurs excellents résultats. L'établissement est fier d'eux." },
];
const use = (m: { title: string; body: string }) => { title.value = m.title; body.value = m.body; };
</script>
