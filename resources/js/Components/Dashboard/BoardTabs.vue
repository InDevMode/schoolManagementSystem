<template>
    <div>

        <!-- ══ Présences ═════════════════════════════════════════════════════ -->
        <div v-show="tab === 'attendance'" class="space-y-4">
            <template v-if="att">
                <p v-if="!att.isToday" class="rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-800 ring-1 ring-amber-200">Aucun appel enregistré aujourd'hui : les chiffres ci-dessous sont ceux du <b>{{ shortDate(att.day) }}</b>, dernier jour avec des présences.</p>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                    <StatTile label="Taux de présence" :value="att.rate === null ? '—' : fmt1(att.rate) + ' %'" :sub="`${att.present + att.late} / ${att.total} appelés`" :icon="IC.check" tone="emerald" />
                    <StatTile label="Présents" :value="att.present" sub="à l'heure" :icon="IC.people" tone="emerald" />
                    <StatTile label="En retard" :value="att.late" :sub="att.isToday ? 'aujourd\'hui' : shortDate(att.day)" :icon="IC.cal" tone="amber" />
                    <StatTile label="Absents" :value="att.absent" :sub="att.isToday ? 'aujourd\'hui' : shortDate(att.day)" :icon="IC.shield" tone="rose" />
                </div>

                <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.4fr_1fr]">
                    <DashPanel title="Présences par école" :subtitle="att.isToday ? 'Aujourd\'hui · appel du jour' : 'Dernier appel enregistré · ' + shortDate(att.day)" :icon="IC.school">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[480px] text-sm">
                                <thead><tr class="text-left text-[11px] uppercase tracking-wide text-gray-400"><th class="pb-2 font-medium">École</th><th class="pb-2 text-right font-medium">Présents</th><th class="pb-2 pl-4 font-medium">Taux</th><th class="pb-2 text-right font-medium">Retards</th><th class="pb-2 text-right font-medium">Absents</th><th class="pb-2 pl-4 font-medium">Appel</th></tr></thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    <tr v-for="s in att.schools" :key="s.id">
                                        <td class="py-3 font-medium text-gray-800 dark:text-gray-100">{{ s.name }}</td>
                                        <td class="py-3 text-right tabular-nums"><b>{{ s.present + s.late }}</b> <span class="text-gray-400">/ {{ s.registered }}</span></td>
                                        <td class="py-3 pl-4"><div class="flex items-center gap-2"><div class="h-1.5 w-20 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-full rounded-full" :class="rateBar(s.rate)" :style="{ width: (s.rate ?? 0) + '%' }"></div></div><span class="text-xs font-semibold">{{ s.rate === null ? '—' : s.rate + ' %' }}</span></div></td>
                                        <td class="py-3 text-right font-semibold text-amber-600">{{ s.late }}</td>
                                        <td class="py-3 text-right font-semibold" :class="s.absent ? 'text-rose-600' : 'text-gray-400'">{{ s.absent }}</td>
                                        <td class="py-3 pl-4"><span :class="['rounded-full px-2 py-0.5 text-[11px] font-medium ring-1', s.done ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-amber-200']">{{ s.done ? 'Fait' : att.isToday ? 'En attente' : 'Aucun appel' }}</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </DashPanel>

                    <DashPanel title="Absences répétées" subtitle="3 absences ou plus sur 30 jours" :icon="IC.shield" tone="rose">
                        <ul v-if="att.repeated.length" class="space-y-2">
                            <li v-for="r in att.repeated" :key="r.name + r.school" class="flex items-center justify-between rounded-xl border border-gray-100 p-3 dark:border-gray-700">
                                <div class="min-w-0"><p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ r.name }}</p><p class="truncate text-xs text-gray-400">{{ r.school }} · {{ r.class }}</p></div>
                                <span class="rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-600 ring-1 ring-rose-200">{{ r.count }} absences</span>
                            </li>
                        </ul>
                        <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucun apprenant n'a cumulé 3 absences ces 30 derniers jours.</p>
                    </DashPanel>
                </div>

                <DashPanel title="Taux de présence · 10 derniers jours ouvrés" subtitle="Par école et par jour" :icon="IC.layers" tone="emerald">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[560px] border-separate border-spacing-1 text-xs">
                            <thead><tr><th></th><th v-for="d in att.days" :key="d" class="pb-1 text-center font-medium text-gray-400">{{ dayLabel(d) }}</th></tr></thead>
                            <tbody>
                                <tr v-for="h in att.heat" :key="h.name">
                                    <td class="whitespace-nowrap pr-3 text-gray-600 dark:text-gray-300">{{ h.name }}</td>
                                    <td v-for="(c, i) in h.cells" :key="i" :title="c === null ? 'Pas d\'appel' : c + ' %'" :class="['h-7 rounded-md text-center font-semibold', heatClass(c)]">{{ c === null ? '' : (c < 70 ? '!' : '') }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p class="mt-3 flex items-center gap-3 text-[11px] text-gray-400"><span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded bg-emerald-200"></i> &lt; 70 %</span><span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded bg-emerald-500"></i> 100 %</span><span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded bg-gray-100 ring-1 ring-gray-200"></i> pas d'appel</span></p>
                    </div>
                </DashPanel>
            </template>
            <p v-else class="card p-6 text-sm text-gray-500">Données de présence indisponibles.</p>
        </div>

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
        <div v-show="tab === 'hr'" class="space-y-4">
            <template v-if="hr">
                <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
                    <StatTile label="Personnel actif" :value="hr.total" :male="hr.male" :female="hr.female" male-label="hommes" female-label="femmes" :icon="IC.people" tone="primary" />
                    <StatTile label="Professeurs" :value="stats.totalTeacher ?? 0" :male="stats.totalTeacherMale ?? 0" :female="stats.totalTeacherFemale ?? 0" male-label="hommes" female-label="femmes" :icon="IC.cap" tone="sky" />
                    <StatTile label="Présents aujourd'hui" :value="`${hr.present} / ${hr.total}`" :sub="hr.total - hr.present ? `${hr.total - hr.present} en congé` : 'aucune absence'" :icon="IC.check" tone="emerald" />
                    <StatTile label="Congés en attente" :value="hr.pending" sub="décision requise" :icon="IC.cal" tone="amber" />
                </div>

                <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1fr_1fr]">
                    <DashPanel title="Demandes de congé en attente" :subtitle="`${hr.pending} demande(s)`" :icon="IC.cal" tone="amber">
                        <template #action><Link href="/admin/staff/leaves/list" class="text-xs font-medium text-primary-600 hover:underline">Gérer ›</Link></template>
                        <ul v-if="hr.leaves.length" class="space-y-3">
                            <li v-for="l in hr.leaves" :key="l.id" class="rounded-xl border border-gray-100 p-3.5 dark:border-gray-700">
                                <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="text-sm font-semibold text-gray-900 dark:text-white">{{ l.name }}</p><p class="text-xs text-gray-400">{{ roleLabel(l.role) }} · {{ l.school }}</p></div><span class="shrink-0 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 ring-1 ring-amber-200">en attente</span></div>
                                <dl class="mt-3 grid grid-cols-3 gap-2 text-xs"><div class="rounded-lg bg-gray-50 p-2 dark:bg-gray-700/40"><dt class="text-gray-400">Type</dt><dd class="font-semibold text-gray-800 dark:text-gray-100">{{ l.type }}</dd></div><div class="rounded-lg bg-gray-50 p-2 dark:bg-gray-700/40"><dt class="text-gray-400">Période</dt><dd class="font-semibold text-gray-800 dark:text-gray-100">{{ shortDate(l.start) }}<template v-if="l.end"> → {{ shortDate(l.end) }}</template></dd></div><div class="rounded-lg bg-gray-50 p-2 dark:bg-gray-700/40"><dt class="text-gray-400">Durée</dt><dd class="font-semibold text-gray-800 dark:text-gray-100">{{ l.days }} jour{{ l.days > 1 ? 's' : '' }}</dd></div></dl>
                                <p v-if="l.reason" class="mt-2 line-clamp-2 text-xs text-gray-500">{{ l.reason }}</p>
                            </li>
                        </ul>
                        <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucune demande de congé en attente.</p>
                    </DashPanel>

                    <DashPanel title="Répartition par fonction" :subtitle="`${hr.total} personnes`" :icon="IC.chart">
                        <ApexDonut :series="hr.roles.map((r: any) => r.count)" :labels="hr.roles.map((r: any) => roleLabel(r.role))" :colors="roleColors.slice(0, hr.roles.length)" center-label="personnes" :center-value="String(hr.total)" :height="200" />
                        <ul class="mt-3 space-y-1.5 text-sm"><li v-for="(r, i) in hr.roles" :key="r.role" class="flex items-center justify-between"><span class="flex items-center gap-2 text-gray-600 dark:text-gray-300"><i class="h-2 w-2 rounded-full" :style="{ background: roleColors[Number(i)] }"></i>{{ roleLabel(r.role) }}</span><b class="text-gray-900 dark:text-white">{{ r.count }}</b></li></ul>
                    </DashPanel>
                </div>

                <DashPanel title="Personnel" :subtitle="`${hr.total} membres actifs`" :icon="IC.people">
                    <template #action><Link href="/admin/staff/list" class="rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-700">Voir le personnel</Link></template>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[560px] text-sm">
                            <thead><tr class="text-left text-[11px] uppercase tracking-wide text-gray-400"><th class="pb-2 font-medium">Nom</th><th class="pb-2 font-medium">Fonction</th><th class="pb-2 font-medium">École</th><th class="pb-2 font-medium">Ancienneté</th><th class="pb-2 font-medium">Statut</th></tr></thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                <tr v-for="s in hr.staff" :key="s.name + s.school">
                                    <td class="py-2.5"><span class="flex items-center gap-2.5"><span class="grid h-7 w-7 place-items-center rounded-full bg-primary-100 text-[10px] font-bold text-primary-700">{{ initials(s.name) }}</span><b class="font-semibold text-gray-900 dark:text-white">{{ s.name }}</b></span></td>
                                    <td class="py-2.5 text-gray-600 dark:text-gray-300">{{ roleLabel(s.role) }}</td>
                                    <td class="py-2.5 text-gray-600 dark:text-gray-300">{{ s.school }}</td>
                                    <td class="py-2.5 text-gray-500">{{ s.years === null ? '—' : s.years === 0 ? "< 1 an" : s.years + (s.years > 1 ? ' ans' : ' an') }}</td>
                                    <td class="py-2.5"><span :class="['rounded-full px-2 py-0.5 text-[11px] font-medium ring-1', statusClass(s.status)]">{{ statusLabel(s.status) }}</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </DashPanel>
            </template>
        </div>

        <!-- ══ Contributions ═════════════════════════════════════════════════ -->
        <div v-show="tab === 'fees'" class="space-y-4">
            <template v-if="fees">
                <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                    <StatTile label="Montant attendu" :value="money(fees.expected) + ' F'" :sub="`${fees.files} dossiers`" :icon="IC.doc" tone="primary" />
                    <StatTile label="Collecté" :value="money(fees.collected) + ' F'" :sub="fmt1(fees.rate) + ' %'" :icon="IC.wallet" tone="emerald" />
                    <StatTile label="Reste à collecter" :value="money(fees.remaining) + ' F'" :sub="`${fees.partial} dossier(s) partiel(s)`" :icon="IC.shield" tone="amber" />
                    <StatTile label="Dossiers soldés" :value="`${fees.settled} / ${fees.files}`" :sub="(fees.files ? Math.round(fees.settled / fees.files * 100) : 0) + ' %'" :icon="IC.check" tone="primary" />
                    <StatTile label="Paiements aujourd'hui" :value="fees.today" :sub="fees.last ? 'dernier : ' + shortDate(fees.last) : 'aucun paiement'" :icon="IC.cal" tone="sky" />
                </div>
                <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.7fr_1fr]">
                    <DashPanel title="Collecte cumulée" subtitle="Depuis la rentrée · en milliers de FCFA" :icon="IC.chart">
                        <ApexArea :series="[{ name: 'Collecté', data: fees.cumulative.map((v: number) => Math.round(v / 1000)) }]" :categories="fees.labels" :height="230" />
                    </DashPanel>
                    <DashPanel title="Moyens de paiement" subtitle="Passerelles disponibles" :icon="IC.key" tone="amber">
                        <ul class="space-y-2.5">
                            <li v-for="g in fees.gateways" :key="g.name" class="flex items-center justify-between rounded-xl border border-gray-100 p-3 dark:border-gray-700">
                                <span class="flex items-center gap-2.5"><i :class="['h-2 w-2 rounded-full', g.state === 'ok' ? 'bg-emerald-500' : g.state === 'partial' ? 'bg-amber-500' : 'bg-gray-300']"></i><span><b class="text-sm text-gray-900 dark:text-white">{{ g.name }}</b><br><span class="text-xs text-gray-400">{{ g.sub }}</span></span></span>
                                <Link href="/admin/settings" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200">{{ g.state === 'ok' ? 'Gérer' : 'Configurer' }}</Link>
                            </li>
                        </ul>
                    </DashPanel>
                </div>
                <DashPanel title="Dossiers de contribution" :subtitle="`${fees.files} dossiers · les plus gros restes à payer`" :icon="IC.doc">
                    <template #action><Link href="/admin/feescollections/feescollects/feesList" class="text-xs font-medium text-primary-600 hover:underline">Tous les dossiers ›</Link></template>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[640px] text-sm">
                            <thead><tr class="text-left text-[11px] uppercase tracking-wide text-gray-400"><th class="pb-2 font-medium">Apprenant</th><th class="pb-2 font-medium">École</th><th class="pb-2 font-medium">Classe</th><th class="pb-2 text-right font-medium">Attendu</th><th class="pb-2 text-right font-medium">Payé</th><th class="pb-2 pl-4 font-medium">Progression</th><th class="pb-2 font-medium">Dernier paiement</th></tr></thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                <tr v-for="f in fees.list" :key="f.id">
                                    <td class="py-2.5 font-medium text-gray-900 dark:text-white">{{ f.name }}</td><td class="py-2.5 text-xs text-gray-500">{{ f.school }}</td><td class="py-2.5 text-gray-600 dark:text-gray-300">{{ f.class }}</td>
                                    <td class="py-2.5 text-right tabular-nums text-gray-500">{{ money(f.total) }}</td><td class="py-2.5 text-right font-semibold tabular-nums">{{ money(f.paid) }}</td>
                                    <td class="py-2.5 pl-4"><div class="flex items-center gap-2"><div class="h-1.5 w-20 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"><div class="h-full rounded-full" :class="f.pct >= 100 ? 'bg-emerald-500' : f.pct >= 50 ? 'bg-amber-500' : 'bg-rose-500'" :style="{ width: Math.min(100, f.pct) + '%' }"></div></div><span class="text-xs text-gray-500">{{ f.pct }} %</span></div></td>
                                    <td class="py-2.5 text-xs text-gray-400">{{ f.last ? shortDate(f.last) : '—' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </DashPanel>
            </template>
        </div>

        <!-- ══ Communication ═════════════════════════════════════════════════ -->
        <div v-show="tab === 'comm'" class="space-y-4">
            <template v-if="comm">
                <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
                    <StatTile label="Annonces publiées" :value="comm.published" sub="actives" :icon="IC.mega" tone="primary" />
                    <StatTile label="Annonces · 30 jours" :value="comm.last30" sub="nouvelles" :icon="IC.doc" tone="sky" />
                    <StatTile label="Envoyées par e-mail" :value="comm.emailed" sub="annonces diffusées par mail" :icon="IC.mail" tone="emerald" />
                    <StatTile label="Messages échangés" :value="comm.messages30" sub="30 derniers jours" :icon="IC.people" tone="amber" />
                </div>
                <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1fr_1fr]">
                    <DashPanel title="Annonces récentes" subtitle="Les 5 dernières publications" :icon="IC.mega">
                        <template #action><Link href="/admin/communicate/communicate/list" class="text-xs font-medium text-primary-600 hover:underline">Voir tout ›</Link></template>
                        <ul v-if="comm.recent.length" class="space-y-2.5">
                            <li v-for="c in comm.recent" :key="c.id" class="rounded-xl border border-gray-100 p-3 dark:border-gray-700">
                                <div class="flex items-start justify-between gap-3"><p class="text-sm font-semibold text-gray-900 dark:text-white">{{ c.title }}</p><span v-if="c.emailed" class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700 ring-1 ring-emerald-200">e-mail envoyé</span></div>
                                <p class="mt-0.5 text-xs text-gray-400">{{ c.school }} · {{ c.audience.join(', ') || 'aucun destinataire' }} · {{ shortDate(c.date) }}</p>
                            </li>
                        </ul>
                        <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucune annonce publiée.</p>
                    </DashPanel>
                    <DashPanel title="Rédiger et diffuser" subtitle="Annonces, e-mails et messages" :icon="IC.mail" tone="sky">
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <Link v-for="m in commLinks" :key="m.label" :href="m.href" class="flex items-center gap-3 rounded-xl border border-gray-100 p-3 transition hover:border-primary-200 hover:bg-primary-50/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 dark:border-gray-700">
                                <span :class="['grid h-9 w-9 place-items-center rounded-lg', m.tone]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="m.icon"></svg></span>
                                <span><b class="block text-sm text-gray-900 dark:text-white">{{ m.label }}</b><span class="text-xs text-gray-400">{{ m.sub }}</span></span>
                            </Link>
                        </div>
                    </DashPanel>
                </div>
            </template>
        </div>

        <!-- ══ Configuration ═════════════════════════════════════════════════ -->
        <div v-show="tab === 'config'" class="space-y-4">
            <div v-if="configRows.length" class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                <Link v-for="c in configRows" :key="c.label" :href="c.href" class="card p-4 transition hover:border-primary-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400">
                    <span :class="['grid h-8 w-8 place-items-center rounded-lg', c.tone]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="c.icon"></svg></span>
                    <p class="mt-3 text-2xl font-bold text-gray-900 dark:text-white">{{ c.value }}</p><p class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ c.label }}</p>
                </Link>
            </div>
            <template v-if="cfg">
                <DashPanel v-if="!board.scoped" title="Rôles & permissions" :subtitle="`${cfg.roles.length} rôles · ${stats.totalPermissions ?? 0} permissions · ${stats.totalPermissionAssignments ?? 0} attributions`" :icon="IC.shield">
                    <template #action><Link href="/superadmin/config/roles" class="rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-700">Gérer les rôles</Link></template>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-sm">
                            <thead><tr class="text-left text-[11px] uppercase tracking-wide text-gray-400"><th class="pb-2 font-medium">Rôle</th><th class="pb-2 text-right font-medium">Permissions</th><th v-for="m in cfg.modules" :key="m" class="pb-2 pl-3 font-medium">{{ m }}</th></tr></thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                <tr v-for="r in cfg.roles" :key="r.role">
                                    <td class="py-2.5 font-medium text-gray-900 dark:text-white">{{ roleName(r.role) }}</td>
                                    <td class="py-2.5 text-right font-bold tabular-nums">{{ r.permissions }}</td>
                                    <td v-for="m in cfg.modules" :key="m" class="py-2.5 pl-3"><span :class="['inline-block rounded-md px-2 py-0.5 text-[11px] font-semibold', levelClass(r.levels[m])]">{{ levelLabel(r.levels[m]) }}</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-3 flex gap-4 text-[11px] text-gray-400"><span><b class="text-primary-600">Complet</b> : toutes les permissions du module</span><span><b>Modifier</b> : au moins une action d'écriture</span><span><b>Lecture</b> : consultation seule</span></p>
                </DashPanel>

                <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1fr_1fr]">
                    <DashPanel title="Paramètres de la plateforme" :icon="IC.cog" tone="slate">
                        <dl class="divide-y divide-gray-100 text-sm dark:divide-gray-700">
                            <div class="flex justify-between py-2.5"><dt class="text-gray-500">Année scolaire active</dt><dd class="font-semibold text-gray-900 dark:text-white">{{ cfg.year || 'non définie' }}</dd></div>
                            <div class="flex justify-between py-2.5"><dt class="text-gray-500">Découpage</dt><dd class="font-semibold text-gray-900 dark:text-white">{{ cfg.periodsPerSchool }} périodes par école</dd></div>
                            <div class="flex justify-between py-2.5"><dt class="text-gray-500">Langue et fuseau</dt><dd class="font-semibold text-gray-900 dark:text-white">{{ cfg.locale }} · {{ cfg.timezone }}</dd></div>
                            <div class="flex justify-between py-2.5"><dt class="text-gray-500">Types d'événements</dt><dd :class="['font-semibold', cfg.eventTypes ? 'text-gray-900 dark:text-white' : 'text-amber-600']">{{ cfg.eventTypes ? cfg.eventTypes + ' configurés' : 'Aucun type configuré' }}</dd></div>
                        </dl>
                    </DashPanel>
                    <DashPanel title="Intégrations" :icon="IC.key" tone="amber">
                        <ul class="space-y-2">
                            <li v-for="g in fees?.gateways ?? []" :key="g.name" class="flex items-center justify-between rounded-xl border border-gray-100 p-3 text-sm dark:border-gray-700"><span class="font-medium text-gray-900 dark:text-white">{{ g.name }} <span class="text-xs font-normal text-gray-400">· paiements</span></span><span :class="['rounded-full px-2 py-0.5 text-[11px] font-medium ring-1', g.state === 'ok' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : g.state === 'partial' ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-gray-100 text-gray-500 ring-gray-200']">{{ g.state === 'ok' ? 'Configuré' : g.state === 'partial' ? 'Incomplet' : 'Non connecté' }}</span></li>
                            <li class="flex items-center justify-between rounded-xl border border-gray-100 p-3 text-sm dark:border-gray-700"><span class="font-medium text-gray-900 dark:text-white">E-mail (SMTP) <span class="text-xs font-normal text-gray-400">· annonces, mots de passe</span></span><span :class="['rounded-full px-2 py-0.5 text-[11px] font-medium ring-1', cfg.smtp ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-gray-100 text-gray-500 ring-gray-200']">{{ cfg.smtp ? 'Configuré' : 'Non connecté' }}</span></li>
                        </ul>
                    </DashPanel>
                </div>

                <DashPanel v-if="!board.scoped" title="Journal des suppressions" :subtitle="`${stats.totalDeletionLogs ?? 0} entrée(s)`" :icon="IC.trash" tone="slate">
                    <template #action><Link href="/superadmin/deletion-logs" class="text-xs font-medium text-primary-600 hover:underline">Tout le journal ›</Link></template>
                    <ul v-if="cfg.audit.length" class="space-y-2.5 text-sm">
                        <li v-for="(a, i) in cfg.audit" :key="i" class="flex items-start justify-between gap-3"><span><b class="text-gray-900 dark:text-white">{{ a.by || 'Système' }}</b> a supprimé un enregistrement de <b>{{ a.table }}</b><span v-if="a.reason" class="text-gray-400"> ({{ a.reason }})</span></span><span class="shrink-0 text-xs text-gray-400">{{ shortDate(a.at) }}</span></li>
                    </ul>
                    <p v-else class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-700/40">Aucune suppression enregistrée : historique intact.</p>
                </DashPanel>
            </template>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import DashPanel from '@/Components/Dashboard/DashPanel.vue';
import StatTile from '@/Components/Dashboard/StatTile.vue';
import ApexDonut from '@/Components/Dashboard/ApexDonut.vue';
import ApexArea from '@/Components/Dashboard/ApexArea.vue';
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
const ROLE_LABELS: Record<string, string> = { director: 'Directeur', teacher: 'Professeur', secretary: 'Secrétaire', accountant: 'Comptable', supervisor: 'Surveillant', guard: 'Gardien', cook: 'Cantinière', admin: 'Administrateur', librarian: 'Bibliothécaire', nurse: 'Infirmier(ère)', cleaner: 'Entretien', driver: 'Chauffeur' };
const roleLabel = (r: string) => ROLE_LABELS[r] ?? (r ? r.charAt(0).toUpperCase() + r.slice(1) : '—');
const roleColors = ['#8B4AE3', '#0EA5E9', '#F59E0B', '#10B981', '#F43F5E', '#6366F1', '#14B8A6', '#9CA3AF'];
const statusLabel = (s: string) => ({ active: 'Actif', pending: 'Congé demandé', leave: 'En congé', inactive: 'Inactif' } as Record<string, string>)[s] ?? s;
const statusClass = (s: string) => ({ active: 'bg-emerald-50 text-emerald-700 ring-emerald-200', pending: 'bg-amber-50 text-amber-700 ring-amber-200', leave: 'bg-sky-50 text-sky-700 ring-sky-200' } as Record<string, string>)[s] ?? 'bg-gray-100 text-gray-500 ring-gray-200';
const roleName = (r: string) => ({ super_admin: 'Super Admin', admin: 'Admin', teacher: 'Professeur', student: 'Apprenant', parent: 'Parent' } as Record<string, string>)[r] ?? r;
const levelLabel = (l: string) => ({ full: 'Complet', edit: 'Modifier', read: 'Lecture' } as Record<string, string>)[l] ?? '—';
const levelClass = (l: string) => ({ full: 'bg-primary-600 text-white', edit: 'bg-primary-100 text-primary-700', read: 'bg-gray-100 text-gray-600' } as Record<string, string>)[l] ?? 'text-gray-300';
const commLinks = [
    { label: 'Nouvelle annonce', sub: 'Tableau d\'affichage', href: '/admin/communicate/noticeboard/list', icon: IC.mega, tone: 'bg-primary-50 text-primary-600' },
    { label: 'Envoyer un e-mail', sub: 'Aux utilisateurs', href: '/admin/communicate/send_mail', icon: IC.mail, tone: 'bg-sky-50 text-sky-600' },
];

</script>
