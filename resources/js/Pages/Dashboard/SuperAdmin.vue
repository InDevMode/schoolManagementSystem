<template>
    <div class="space-y-6">

        <!-- ══ En-tête ═══════════════════════════════════════════════════════ -->
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs text-gray-400">Pilotage <span class="mx-1">›</span> <span class="text-gray-600 dark:text-gray-300">Tableau de bord</span></p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ greeting }}, {{ firstName }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <span>{{ subtitle }} · <span>{{ todayLabel }}</span></span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-medium text-primary-700 ring-1 ring-primary-100 dark:bg-primary-900/20 dark:text-primary-300 dark:ring-primary-800">{{ totalSchools ?? 0 }} école{{ (totalSchools ?? 0) > 1 ? 's' : '' }}</span>
                    <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ totalUser }} utilisateurs</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <Link href="/admin/attendance/report" class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="IC.doc"></svg>Rapport
                </Link>
                <Link href="/superadmin/schools" class="inline-flex items-center gap-2 rounded-full bg-primary-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm shadow-primary-600/30 transition hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" v-html="IC.plus"></svg>Ajouter une école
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

        <div v-show="tab === 'overview'" class="space-y-6">

        <!-- ══ Vue générale ══════════════════════════════════════════════════ -->
        <section id="sa-overview" class="scroll-mt-20 space-y-4">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-[1.35fr_1fr]">
                <TaskPanel :tasks="tasks" :banner="banner" />

                <DashPanel title="Contributions" tone="emerald" :icon="IC.wallet">
                    <template #action><Link href="/admin/feescollections/feescollects/feesList" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Voir les contributions ›</Link></template>
                    <div class="flex flex-wrap items-center gap-6">
                        <div class="relative">
                            <ProgressRing :percent="rate" color="primary" :size="132" :stroke="14" :show-value="false" />
                            <div class="absolute inset-0 grid place-items-center text-center">
                                <div><p class="text-2xl font-bold text-gray-900 dark:text-white">{{ fmt1(rate) }} %</p><p class="text-[11px] text-gray-400">taux de collecte</p></div>
                            </div>
                        </div>
                        <div class="grid flex-1 grid-cols-2 gap-3">
                            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-700/40"><p class="text-xs text-gray-400">Dossiers</p><p class="text-xl font-bold text-gray-900 dark:text-white">{{ filesTotal }}</p><p class="text-[11px] text-gray-400">au total</p></div>
                            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-700/40"><p class="text-xs text-gray-400">Aujourd'hui</p><p class="text-xl font-bold text-gray-900 dark:text-white">{{ totalFeesCollectionsToday ?? 0 }}</p><p class="text-[11px] text-gray-400">paiement(s) reçu(s)</p></div>
                            <p class="col-span-2 rounded-xl bg-primary-50/70 p-3 text-xs text-gray-600 dark:bg-primary-900/15 dark:text-gray-300">
                                {{ fmt1(100 - rate) }} % restent à collecter ({{ money(feesStats?.remainingAmount ?? 0) }} FCFA).
                            </p>
                            <button type="button" class="col-span-2 justify-self-start rounded-full bg-primary-600 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400" @click="setTab('fees')">Relancer les familles ou exporter</button>
                        </div>
                    </div>
                </DashPanel>
            </div>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                <StatTile label="Écoles" :value="totalSchools ?? 0" sub="toutes actives" :icon="IC.school" />
                <StatTile label="Utilisateurs" :value="totalUser" :sub="`${roleRows.length - 1} rôles + ${totalStaff ?? 0} membres du personnel`" :icon="IC.people" tone="sky" />
                <StatTile label="Apprenants" :value="totalStudent" :male="totalStudentMale" :female="totalStudentFemale" :icon="IC.cap" tone="primary" />
                <StatTile label="Professeurs" :value="totalTeacher" :male="totalTeacherMale" :female="totalTeacherFemale" male-label="hommes" female-label="femmes" :icon="IC.screen" tone="emerald" />
                <StatTile label="Personnel" :value="totalStaff ?? 0" :sub="`staff RH actif · ${pctOf(totalStaff ?? 0)} % du total`" :icon="IC.shield" tone="amber" />
            </div>
        </section>

        <!-- ══ Utilisateurs ══════════════════════════════════════════════════ -->
        <section id="sa-users" class="scroll-mt-20 space-y-3">
            <div><h2 class="text-lg font-bold text-gray-900 dark:text-white">Utilisateurs du système</h2><p class="text-sm text-gray-400">{{ totalUser }} comptes répartis sur {{ roleRows.length }} rôles</p></div>
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.9fr_1fr]">
                <DashPanel title="Utilisateurs par rôle" subtitle="Part du total et répartition hommes / femmes" :icon="IC.people">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[520px] text-sm">
                            <thead><tr class="text-left text-[11px] uppercase tracking-wide text-gray-400"><th class="pb-2 font-medium">Rôle</th><th class="pb-2 text-right font-medium">Comptes</th><th class="pb-2 pl-4 font-medium">Part du total</th><th class="pb-2 pl-4 font-medium">Hommes / Femmes</th></tr></thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                <tr v-for="r in roleRows" :key="r.label">
                                    <td class="py-3"><span class="mr-2 inline-block h-2 w-2 rounded-full" :style="{ background: r.color }"></span><span class="font-medium text-gray-800 dark:text-gray-100">{{ r.label }}</span></td>
                                    <td class="py-3 text-right text-base font-bold text-gray-900 dark:text-white">{{ r.count }}</td>
                                    <td class="py-3 pl-4"><div class="flex items-center gap-2"><div class="h-1.5 w-28 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-full rounded-full" :style="{ width: pctOf(r.count) + '%', background: r.color }"></div></div><span class="text-xs text-gray-400">{{ pctOf(r.count) }} %</span></div></td>
                                    <td class="py-3 pl-4">
                                        <template v-if="r.male !== null">
                                            <div class="flex items-center gap-2"><div class="flex h-1.5 w-24 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="bg-sky-500" :style="{ width: split(r.male ?? 0, r.female ?? 0) + '%' }"></div><div class="flex-1 bg-pink-500"></div></div><span class="text-xs tabular-nums"><b class="text-sky-600">{{ r.male }}</b> / <b class="text-pink-600">{{ r.female }}</b></span></div>
                                        </template>
                                        <span v-else class="text-xs text-gray-400">non renseigné</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </DashPanel>

                <DashPanel title="Répartition" :subtitle="`${totalUser} comptes utilisateurs`" :icon="IC.chart" tone="amber">
                    <ApexDonut :series="roleRows.map(r => r.count)" :labels="roleRows.map(r => r.label)" :colors="roleRows.map(r => r.color)" center-label="utilisateurs" :center-value="String(totalUser)" :height="190" />
                    <div class="mt-3 rounded-xl bg-gray-50 p-3 dark:bg-gray-700/40">
                        <div class="flex items-center justify-between text-xs"><span class="font-semibold text-gray-700 dark:text-gray-200">Apprenants par sexe</span><span class="text-gray-400">{{ totalStudent }}</span></div>
                        <div class="mt-2 flex h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-600"><div class="bg-sky-500" :style="{ width: split(totalStudentMale, totalStudentFemale) + '%' }"></div><div class="flex-1 bg-pink-500"></div></div>
                        <p class="mt-1.5 flex justify-between text-[11px] text-gray-500"><span><b class="text-sky-600">{{ totalStudentMale }}</b> garçons · {{ split(totalStudentMale, totalStudentFemale) }} %</span><span><b class="text-pink-600">{{ totalStudentFemale }}</b> filles · {{ 100 - split(totalStudentMale, totalStudentFemale) }} %</span></p>
                    </div>
                </DashPanel>
            </div>
        </section>

        <!-- ══ Écoles ════════════════════════════════════════════════════════ -->
        <section id="sa-schools" class="scroll-mt-20 space-y-3">
            <div class="flex items-end justify-between"><div><h2 class="text-lg font-bold text-gray-900 dark:text-white">Écoles</h2><p class="text-sm text-gray-400">Composition des utilisateurs par établissement</p></div>
                <Link href="/superadmin/schools" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Toutes les écoles ›</Link></div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                <article v-for="s in schoolsStats ?? []" :key="s.school_id" class="card p-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-primary-50 text-sm font-bold text-primary-700 dark:bg-primary-900/20 dark:text-primary-300">{{ initials(s.school_name) }}</span>
                        <div class="min-w-0"><p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ s.school_name }}</p>
                            <p class="text-xs text-gray-400">{{ s.total_users }} utilisateurs + {{ s.total_staff }} personnel <span class="ml-1 rounded-full bg-emerald-50 px-1.5 py-0.5 text-[10px] font-medium text-emerald-700 ring-1 ring-emerald-200">Active</span></p></div>
                    </div>
                    <div class="mt-3 flex h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                        <div v-for="seg in schoolSegs(s)" :key="seg.label" :style="{ width: seg.pct + '%', background: seg.color }"></div>
                    </div>
                    <ul class="mt-3 grid grid-cols-2 gap-x-3 gap-y-1 text-xs text-gray-500 dark:text-gray-300">
                        <li v-for="seg in schoolSegs(s)" :key="seg.label" class="flex items-center justify-between"><span class="flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full" :style="{ background: seg.color }"></span>{{ seg.label }}</span><b class="text-gray-900 dark:text-white">{{ seg.value }}</b></li>
                    </ul>
                    <div class="mt-3 flex items-center justify-between border-t border-gray-100 pt-3 text-xs dark:border-gray-700"><span class="text-gray-400">{{ ratio(s) }} élèves / professeur</span><Link href="/superadmin/schools" class="font-semibold text-primary-600 hover:underline dark:text-primary-400">Ouvrir →</Link></div>
                </article>
                <Link href="/superadmin/schools" class="card grid min-h-[210px] place-items-center border-dashed p-4 text-center transition hover:border-primary-300">
                    <div><span class="mx-auto grid h-11 w-11 place-items-center rounded-xl bg-gray-100 text-gray-500 dark:bg-gray-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" v-html="IC.plus"></svg></span>
                        <p class="mt-3 text-sm font-semibold text-gray-700 dark:text-gray-200">Ajouter une école</p><p class="text-xs text-gray-400">Créer un nouvel établissement</p></div>
                </Link>
            </div>
        </section>

        <!-- ══ Académique & configuration ════════════════════════════════════ -->
        <section id="sa-config" class="scroll-mt-20 space-y-3">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Académique &amp; configuration</h2>
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.5fr_1fr]">
                <DashPanel title="Académique & examens" :subtitle="`Données consolidées des ${totalSchools ?? 0} écoles`" :icon="IC.book">
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                        <Link v-for="a in academic" :key="a.label" :href="a.href" class="rounded-xl border border-gray-100 p-3 transition hover:border-primary-200 hover:bg-primary-50/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:border-gray-700 dark:hover:bg-primary-900/10">
                            <span :class="['grid h-7 w-7 place-items-center rounded-lg', a.tone]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="a.icon"></svg></span>
                            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ a.value }}</p>
                            <p class="text-xs font-medium text-gray-700 dark:text-gray-200">{{ a.label }}</p><p class="text-[11px] text-gray-400">{{ a.sub }}</p>
                        </Link>
                    </div>
                </DashPanel>
                <DashPanel title="Configuration système" subtitle="Sécurité et contrôle d'accès" :icon="IC.cog" tone="slate">
                    <template #action><Link href="/superadmin/config/settings" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Paramètres ›</Link></template>
                    <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                        <li v-for="c in configRows" :key="c.label"><Link :href="c.href" class="flex items-center gap-3 py-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400">
                            <span :class="['grid h-8 w-8 place-items-center rounded-lg', c.tone]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="c.icon"></svg></span>
                            <div class="min-w-0 flex-1"><p class="text-sm font-medium text-gray-900 dark:text-white">{{ c.label }}</p><p class="truncate text-xs text-gray-400">{{ c.sub }}</p></div>
                            <b class="text-base text-gray-900 dark:text-white">{{ c.value }}</b></Link></li>
                    </ul>
                </DashPanel>
            </div>
        </section>

        <!-- ══ Calendrier ════════════════════════════════════════════════════ -->
        <section id="sa-calendar" class="scroll-mt-20">
            <AppCalendar title="Calendrier scolaire" subtitle="Cours, examens, événements et jours fériés" :course-events="[]" :events="calendarEventsFormatted" />
        </section>
        </div>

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

                    <DashPanel title="Périodes" :subtitle="`${totalExam ?? 0} périodes`" :icon="IC.cal" tone="amber">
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
                    <DashPanel title="Assignations matières ↔ classes" :subtitle="`${totalClassSubject ?? 0} assignations sur ${acad.assign.length} classes`" :icon="IC.layers">
                        <ul class="space-y-2.5">
                            <li v-for="c in acad.assign" :key="c.school + c.class" class="flex items-center gap-3 text-sm">
                                <span class="w-28 shrink-0 truncate font-medium text-gray-800 dark:text-gray-100">{{ c.class }}</span>
                                <div class="flex h-2 flex-1 gap-0.5"><i v-for="n in Math.max(acad.totalSubjects, c.count)" :key="n" :class="['flex-1 rounded-sm', n <= c.count ? 'bg-primary-500' : 'bg-gray-100 dark:bg-gray-700']"></i></div>
                                <span class="w-12 shrink-0 text-right text-xs tabular-nums text-gray-500">{{ c.count }} / {{ acad.totalSubjects }}</span>
                            </li>
                        </ul>
                    </DashPanel>

                    <DashPanel title="Devoirs publiés" :subtitle="`${totalWork ?? 0} devoirs`" :icon="IC.pencil" tone="rose">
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
        <HrTab v-if="hr" v-show="tab === 'hr'" :hr="hr" :teachers="{ total: totalTeacher, male: totalTeacherMale, female: totalTeacherFemale }" />

        <!-- ══ Contributions ═════════════════════════════════════════════════ -->
        <FeesTab v-if="fees" v-show="tab === 'fees'" :fees="fees" settings-href="/superadmin/schools" />

        <!-- ══ Communication ═════════════════════════════════════════════════ -->
        <CommTab v-if="comm" v-show="tab === 'comm'" :comm="comm" />

        <!-- ══ Configuration ═════════════════════════════════════════════════ -->
        <ConfigTab v-if="cfg" v-show="tab === 'config'" :cfg="cfg" :gateways="fees?.gateways ?? []" :scoped="false" :tiles="configRows" :permissions-total="totalPermissions ?? 0" />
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
import HrTab from '@/Components/Dashboard/HrTab.vue';
import AttendanceTab from '@/Components/Dashboard/AttendanceTab.vue';
import ConfigTab from '@/Components/Dashboard/ConfigTab.vue';
import FeesTab from '@/Components/Dashboard/FeesTab.vue';
import CommTab from '@/Components/Dashboard/CommTab.vue';
import { IC } from '@/Utils/dashIcons';

const props = defineProps<{
    totalUser: number; totalAdmin: number; totalTeacher: number; totalStudent: number; totalParent: number;
    totalClass?: number; totalSubject?: number; totalExam?: number; totalSchools?: number; totalStaff?: number;
    totalStudentMale: number; totalStudentFemale: number; totalTeacherMale: number; totalTeacherFemale: number;
    totalParentMale: number; totalParentFemale: number; totalAdminMale: number; totalAdminFemale: number;
    totalSuperAdmin: number; totalSuperAdminMale: number; totalSuperAdminFemale: number;
    saBoard?: any; totalFeesCollectionsToday?: number; feesStats?: any; schoolsStats?: any[];
    totalPendingGrades?: number; totalPendingLeaves?: number; totalDraftBulletins?: number; totalUpcomingEvents?: number;
    totalClassSubject?: number; totalWork?: number; totalRoles?: number; totalPermissions?: number;
    totalPermissionAssignments?: number; totalDeletionLogs?: number; calendarEvents?: any[];
    [key: string]: unknown;
}>();

const page = usePage<PageProps>();
const firstName = computed(() => { const u: any = page.props.auth?.user; return u?.last_name?.split(' ')[0] || u?.name || ''; });
const hour = new Date().getHours();
const greeting = hour < 12 ? 'Bonjour' : hour < 18 ? 'Bon après-midi' : 'Bonsoir';
const todayLabel = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

const fmt1 = (n: number) => n.toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const money = (n: number) => n.toLocaleString('fr-FR');
const initials = (s: string) => s.split(/\s+/).filter(w => w.length > 2 || /^[A-Z]/.test(w)).map(w => w[0]).slice(0, 2).join('').toUpperCase();
const split = (m: number, f: number) => (m + f) ? Math.round(m / (m + f) * 100) : 50;

// ── Onglets ──────────────────────────────────────────────────────────────────
type TabId = 'overview' | 'attendance' | 'academic' | 'hr' | 'fees' | 'comm' | 'config';
const board = computed<any>(() => props.saBoard ?? null);
const att = computed(() => board.value?.attendance ?? null);
const acad = computed(() => board.value?.academic ?? null);
const hr = computed(() => board.value?.hr ?? null);
const fees = computed(() => board.value?.fees ?? null);
const comm = computed(() => board.value?.comm ?? null);
const cfg = computed(() => board.value?.config ?? null);

const sections = computed(() => [
    { id: 'overview' as TabId,   label: 'Vue générale',         icon: IC.chart,  count: 0 },
    { id: 'attendance' as TabId, label: 'Présences',            icon: IC.check,  count: att.value?.justifTotal ?? 0 },
    { id: 'academic' as TabId,   label: 'Académique',           icon: IC.book,   count: props.totalPendingGrades ?? 0 },
    { id: 'hr' as TabId,         label: 'Ressources humaines',  icon: IC.people, count: hr.value?.pending ?? 0 },
    { id: 'fees' as TabId,       label: 'Contributions',        icon: IC.wallet, count: 0 },
    { id: 'comm' as TabId,       label: 'Communication',        icon: IC.mega,   count: 0 },
    { id: 'config' as TabId,     label: 'Configuration',        icon: IC.cog,    count: 0 },
]);
const SUBTITLES: Record<TabId, string> = {
    overview: "Vue d'ensemble de la plateforme", attendance: 'Présences des écoles', academic: 'Académique & examens',
    hr: 'Ressources humaines', fees: 'Contributions', comm: 'Communication · annonces et messages', config: 'Configuration système · sécurité et paramètres',
};
const valid = (h: string): h is TabId => h in SUBTITLES;
const tab = ref<TabId>('overview');
const subtitle = computed(() => SUBTITLES[tab.value]);
const setTab = (id: TabId) => { tab.value = id; history.replaceState(null, '', id === 'overview' ? location.pathname + location.search : '#' + id); };
onMounted(() => { const h = location.hash.slice(1); if (valid(h)) tab.value = h; });

// ── Aides d'affichage des onglets ────────────────────────────────────────────
const shortDate = (d?: string | null) => d ? new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
const dayLabel = (d: string) => { const x = new Date(d + 'T00:00:00'); return x.toLocaleDateString('fr-FR', { weekday: 'short' }).slice(0, 1).toUpperCase() + ' ' + x.getDate(); };
const rateBar = (r: number | null) => r === null ? 'bg-gray-300' : r >= 90 ? 'bg-emerald-500' : r >= 70 ? 'bg-amber-500' : 'bg-rose-500';
const heatClass = (c: number | null) => c === null ? 'bg-gray-100 dark:bg-gray-700' : c < 70 ? 'bg-emerald-100 text-emerald-700' : c < 85 ? 'bg-emerald-300 text-emerald-900' : c < 100 ? 'bg-emerald-400 text-white' : 'bg-emerald-500 text-white';
const avgClass = (a: number | null) => a === null ? 'bg-gray-100 text-gray-500' : a >= 14 ? 'bg-emerald-50 text-emerald-700' : a >= 12 ? 'bg-sky-50 text-sky-700' : a >= 10 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700';
const roleName = (r: string) => ({ super_admin: 'Super Admin', admin: 'Admin', teacher: 'Professeur', student: 'Apprenant', parent: 'Parent' } as Record<string, string>)[r] ?? r;
const levelLabel = (l: string) => ({ full: 'Complet', edit: 'Modifier', read: 'Lecture' } as Record<string, string>)[l] ?? '—';
const levelClass = (l: string) => ({ full: 'bg-primary-600 text-white', edit: 'bg-primary-100 text-primary-700', read: 'bg-gray-100 text-gray-600' } as Record<string, string>)[l] ?? 'text-gray-300';

// ── À traiter ────────────────────────────────────────────────────────────────
const noEvents = computed(() => !(props.calendarEvents?.length));
const tasks = computed<DashTask[]>(() => {
    const g = props.totalPendingGrades ?? 0, l = props.totalPendingLeaves ?? 0, d = props.totalDraftBulletins ?? 0;
    return [
        { key: 'grades', done: g === 0, title: g ? `Valider ${g} note${g > 1 ? 's' : ''}` : 'Notes à valider', sub: 'Saisies des enseignants, en attente de validation', cta: 'Valider', href: '/admin/evaluations/grades/pending', icon: IC.doc, primary: true, badge: g ? 'toutes écoles' : null },
        { key: 'leaves', done: l === 0, title: l ? `Traiter ${l} demande${l > 1 ? 's' : ''} de congé` : 'Demandes de congé', sub: 'Ressources humaines', cta: 'Examiner', href: '/admin/staff/leaves/list', icon: IC.cal, tone: 'amber', badge: l ? 'RH' : null },
        { key: 'types', done: !noEvents.value, title: "Configurer les types d'événements", sub: noEvents.value ? 'La légende du calendrier est vide' : 'Types configurés', cta: 'Configurer', href: '/admin/staff/events/list', icon: IC.cog, tone: 'sky' },
        { key: 'plan', done: (props.totalUpcomingEvents ?? 0) > 0, title: 'Planifier les événements du trimestre', sub: (props.totalUpcomingEvents ?? 0) ? `${props.totalUpcomingEvents} événement(s) à venir` : 'Aucun événement à venir', cta: 'Planifier', href: '/admin/staff/events/list', icon: IC.mega, tone: 'rose' },
        { key: 'bull', done: d === 0, title: 'Bulletins en brouillon', sub: d ? `${d} bulletin(s) à finaliser` : 'Aucun bulletin à finaliser', cta: 'Ouvrir', href: '/admin/bulletins/list', icon: IC.doc, tone: 'emerald' },
    ];
});
const banner = computed(() => {
    const g = props.totalPendingGrades ?? 0, l = props.totalPendingLeaves ?? 0;
    const parts: string[] = [];
    if (g) parts.push(`<b>${g} note${g > 1 ? 's' : ''}</b>`);
    if (l) parts.push(`<b>${l} demande${l > 1 ? 's' : ''} de congé</b>`);
    let t = parts.length ? `${parts.join(' et ')} attendent une décision.` : 'Aucune décision en attente.';
    if (noEvents.value) t += " Le calendrier ne contient encore aucun événement : configurez les types d'événements pour que les écoles puissent planifier.";
    return t;
});

// ── Contributions ────────────────────────────────────────────────────────────
const rate = computed(() => Number(props.feesStats?.collectionRate ?? 0));
const filesTotal = computed(() => (props.feesStats?.countPaid ?? 0) + (props.feesStats?.countPending ?? 0) + (props.feesStats?.countUnpaid ?? 0));

// ── Rôles ────────────────────────────────────────────────────────────────────
const roleRows = computed(() => [
    { label: 'Super Admins', count: props.totalSuperAdmin, male: props.totalSuperAdminMale, female: props.totalSuperAdminFemale, color: '#9CA3AF' },
    { label: 'Admins',       count: props.totalAdmin,      male: props.totalAdminMale,      female: props.totalAdminFemale,      color: '#F43F5E' },
    { label: 'Professeurs',  count: props.totalTeacher,    male: props.totalTeacherMale,    female: props.totalTeacherFemale,    color: '#0EA5E9' },
    { label: 'Apprenants',   count: props.totalStudent,    male: props.totalStudentMale,    female: props.totalStudentFemale,    color: '#8B4AE3' },
    { label: 'Parents',      count: props.totalParent,     male: props.totalParentMale,     female: props.totalParentFemale,     color: '#F59E0B' },
    { label: 'Personnel',    count: props.totalStaff ?? 0, male: null as number | null,     female: null as number | null,       color: '#10B981' },
]);
const pctOf = (n: number) => props.totalUser ? Math.round(n / props.totalUser * 100) : 0;

// ── Écoles ───────────────────────────────────────────────────────────────────
const schoolSegs = (s: any) => {
    const items = [
        { label: 'Apprenants', value: s.total_students, color: '#8B4AE3' }, { label: 'Professeurs', value: s.total_teachers, color: '#0EA5E9' },
        { label: 'Parents', value: s.total_parents, color: '#F59E0B' },     { label: 'Admins', value: s.total_admins, color: '#F43F5E' },
        { label: 'Personnel', value: s.total_staff, color: '#10B981' },
    ];
    const tot = items.reduce((a, i) => a + i.value, 0) || 1;
    return items.map(i => ({ ...i, pct: i.value / tot * 100 }));
};
const ratio = (s: any) => s.total_teachers ? (s.total_students / s.total_teachers).toLocaleString('fr-FR', { maximumFractionDigits: 1 }) : '—';

// ── Académique / configuration ───────────────────────────────────────────────
const perSchool = (n?: number) => props.totalSchools ? `${Math.round((n ?? 0) / props.totalSchools)} par école` : '';
const academic = computed(() => [
    { label: 'Classes',     value: props.totalClass ?? 0,       sub: perSchool(props.totalClass), icon: IC.school, tone: 'bg-sky-50 text-sky-600 dark:bg-sky-900/20', href: '/admin/class/list' },
    { label: 'Matières',    value: props.totalSubject ?? 0,     sub: 'enseignées', icon: IC.book, tone: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20', href: '/admin/subject/list' },
    { label: 'Assignations', value: props.totalClassSubject ?? 0, sub: 'matières ↔ classes', icon: IC.layers, tone: 'bg-primary-50 text-primary-600 dark:bg-primary-900/20', href: '/admin/assign_subject/list' },
    { label: 'Périodes',    value: props.totalExam ?? 0,        sub: perSchool(props.totalExam), icon: IC.cal, tone: 'bg-amber-50 text-amber-500 dark:bg-amber-900/20', href: '/admin/examinations/period/list' },
    { label: 'Devoirs',     value: props.totalWork ?? 0,        sub: 'publiés', icon: IC.pencil, tone: 'bg-rose-50 text-rose-500 dark:bg-rose-900/20', href: '/admin/practicalworks/homework/list' },
]);
const configRows = computed(() => [
    { label: 'Rôles système', sub: 'Super Admin, Admin, Professeur, Parent, Apprenant', value: props.totalRoles ?? 0, icon: IC.shield, tone: 'bg-primary-50 text-primary-600 dark:bg-primary-900/20', href: '/superadmin/config/roles' },
    { label: 'Permissions', sub: 'Définies dans la plateforme', value: props.totalPermissions ?? 0, icon: IC.key, tone: 'bg-sky-50 text-sky-600 dark:bg-sky-900/20', href: '/superadmin/config/permissions' },
    { label: 'Attributions de permissions', sub: `≈ ${props.totalRoles ? Math.round((props.totalPermissionAssignments ?? 0) / props.totalRoles) : 0} par rôle en moyenne`, value: props.totalPermissionAssignments ?? 0, icon: IC.users, tone: 'bg-amber-50 text-amber-500 dark:bg-amber-900/20', href: '/superadmin/config/assign' },
    { label: 'Écoles', sub: 'Toutes configurées', value: props.totalSchools ?? 0, icon: IC.bank, tone: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20', href: '/superadmin/schools' },
    { label: 'Journaux supprimés', sub: props.totalDeletionLogs ? "Historique d'audit" : 'Historique intact', value: props.totalDeletionLogs ?? 0, icon: IC.trash, tone: 'bg-gray-100 text-gray-500 dark:bg-gray-700', href: '/superadmin/deletion-logs' },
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
