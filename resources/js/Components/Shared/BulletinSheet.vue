<template>
    <main class="bulletin-sheet relative mx-auto flex w-full max-w-[210mm] flex-col overflow-hidden bg-white text-slate-800 shadow-2xl shadow-slate-900/10 ring-1 ring-slate-200 min-[600px]:min-h-[297mm] min-[600px]:w-[210mm] print:shadow-none print:ring-0"
          style="font-feature-settings: 'cv11','ss01';">

        <!-- Filigrane -->
        <svg aria-hidden="true" class="pointer-events-none absolute left-1/2 top-[52%] h-[120mm] w-[120mm] -translate-x-1/2 -translate-y-1/2 text-primary-600 opacity-[0.025]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/><path d="M22 10v6"/></svg>

        <!-- Bande Bénin -->
        <div class="flex h-[5px] shrink-0"><div class="w-2/5 bg-[#008751]"></div><div class="flex-1 bg-[#FCD116]"></div><div class="flex-1 bg-[#E8112D]"></div></div>

        <div class="relative flex flex-1 flex-col gap-[2.5mm] px-5 py-5 min-[600px]:px-[11mm] min-[600px]:pb-[4.5mm] min-[600px]:pt-[5mm]">

            <!-- 1. En-tête -->
            <header class="grid grid-cols-[auto_1fr_auto] items-center gap-3 min-[600px]:gap-6">
                <div class="flex flex-col items-center gap-1.5">
                    <div class="grid h-14 w-14 place-items-center overflow-hidden rounded-2xl bg-gradient-to-br from-primary-500 to-primary-800 text-white shadow-lg shadow-primary-600/25 ring-4 ring-primary-50 min-[600px]:h-[17mm] min-[600px]:w-[17mm]">
                        <img v-if="sheet.etablissement.logoUrl" :src="sheet.etablissement.logoUrl" alt="Logo" class="h-full w-full object-cover" />
                        <svg v-else class="h-8 w-8 min-[600px]:h-9 min-[600px]:w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/><path d="M22 10v6"/></svg>
                    </div>
                    <span class="text-[8px] font-bold tracking-[0.25em] text-primary-700">{{ sheet.etablissement.sigle }}</span>
                </div>

                <div class="min-w-0 text-center">
                    <div class="flex items-center justify-center gap-2 text-[8.5px] font-semibold uppercase tracking-[0.28em] text-slate-500">
                        <span class="inline-flex h-[9px] w-[14px] overflow-hidden rounded-[2px] ring-1 ring-slate-200">
                            <span class="w-[40%] bg-[#008751]"></span><span class="flex flex-1 flex-col"><span class="flex-1 bg-[#FCD116]"></span><span class="flex-1 bg-[#E8112D]"></span></span>
                        </span>
                        République du Bénin
                    </div>
                    <p class="mt-0.5 text-[8.5px] text-slate-400">{{ sheet.etablissement.ministere }}</p>
                    <h1 class="mt-1.5 text-[17px] font-bold leading-tight tracking-tight text-slate-900 min-[600px]:text-[19px]">{{ sheet.etablissement.nom }}</h1>
                    <p v-if="sheet.etablissement.adresse" class="mt-0.5 text-[8.5px] text-slate-500">{{ sheet.etablissement.adresse }}</p>
                    <div class="mt-2 flex flex-wrap items-center justify-center gap-1.5">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-primary-600 px-3 py-1 text-[9.5px] font-semibold text-white shadow-sm shadow-primary-600/30">
                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5M2 12l10 5 10-5"/></svg>
                            <span>Bulletin du <span v-html="periodLabel"></span></span>
                        </span>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-[9.5px] font-medium text-slate-600 ring-1 ring-slate-200">Année scolaire {{ annee }}</span>
                    </div>
                </div>

                <div class="relative h-[22mm] w-[18mm] overflow-hidden rounded-xl bg-slate-50 ring-1 ring-slate-200 min-[600px]:h-[26mm] min-[600px]:w-[21mm]">
                    <img v-if="sheet.eleve.photoUrl" :src="sheet.eleve.photoUrl" alt="Photo de l'élève" class="h-full w-full object-cover" />
                    <div v-else class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-b from-primary-50 to-primary-100">
                        <span class="grid h-10 w-10 place-items-center rounded-full bg-white text-[13px] font-bold text-primary-700 shadow-sm ring-1 ring-primary-200">{{ initiales(`${sheet.eleve.prenoms} ${sheet.eleve.nom}`) }}</span>
                        <span class="mt-1.5 text-[7px] font-medium uppercase tracking-[0.15em] text-primary-400">Photo</span>
                    </div>
                </div>
            </header>

            <!-- 2. Identité -->
            <section class="grid grid-cols-2 gap-2 sm:grid-cols-3 min-[600px]:grid-cols-6">
                <div v-for="c in idCards" :key="c.label" class="rounded-xl border border-slate-200/80 bg-gradient-to-b from-white to-slate-50/80 px-3 py-1.5 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center gap-1.5 text-[7.5px] font-semibold uppercase tracking-[0.12em] text-slate-400">
                        <svg class="h-2.5 w-2.5 text-primary-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" v-html="ICONS[c.icon]"></svg>{{ c.label }}
                    </div>
                    <div :class="['mt-1 truncate text-[11px] font-semibold text-slate-900', c.mono ? 'font-mono tracking-tight' : '']" v-html="c.value"></div>
                    <div v-if="c.sub" class="truncate text-[8px] text-slate-400">{{ c.sub }}</div>
                </div>
            </section>

            <!-- 3. Résultats par matière -->
            <section>
                <div class="mb-2 flex items-end justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-900"><span class="h-3 w-1 rounded-full bg-primary-600"></span>Résultats par matière</h2>
                    <div class="flex items-center gap-3 text-[8.5px] text-slate-500">
                        <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>≥ {{ S.excellent }}</span>
                        <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>{{ S.validation }} – {{ S.excellent }}</span>
                        <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>&lt; {{ S.validation }}</span>
                        <span class="inline-flex items-center gap-1 border-l border-slate-200 pl-3"><span class="h-2 w-[1.5px] rounded-full bg-slate-700"></span>Moy. de classe</span>
                    </div>
                </div>
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <table class="w-full min-w-[600px] border-collapse text-[10px]">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-left text-[8px] font-semibold uppercase tracking-[0.1em] text-slate-500">
                                <th class="px-3 py-2">Matière</th>
                                <th class="whitespace-nowrap px-2 py-2 text-center">Note / 20</th>
                                <th class="px-2 py-2 text-center">Coef.</th>
                                <th class="whitespace-nowrap px-2 py-2 text-right">Moy. pond.</th>
                                <th class="px-2 py-2 text-center">Rang</th>
                                <th class="px-3 py-2">Appréciation</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="m in sheet.matieres" :key="m.code + m.libelle" class="odd:bg-white even:bg-slate-50/70">
                                <td class="px-3 py-[2.5px]">
                                    <div class="flex items-center gap-2">
                                        <span class="grid h-5 w-8 shrink-0 place-items-center rounded-md bg-primary-50 text-[7px] font-bold tracking-wide text-primary-700 ring-1 ring-inset ring-primary-100">{{ m.code }}</span>
                                        <div class="truncate font-medium text-slate-800">{{ m.libelle }}</div>
                                    </div>
                                </td>
                                <td class="px-2">
                                    <div class="flex items-center justify-center gap-2">
                                        <span :class="['inline-flex min-w-[40px] justify-center rounded-md px-1.5 py-0.5 font-semibold tabular-nums ring-1 ring-inset', TONES[toneOf(m.note)].pill]">{{ fmt(m.note) }}</span>
                                        <span class="relative h-1 w-10 rounded-full bg-slate-100" :title="`Moyenne de classe : ${fmt(m.moyClasse)}`">
                                            <span :class="['block h-full rounded-full', TONES[toneOf(m.note)].bar]" :style="{ width: (m.note / 20) * 100 + '%' }"></span>
                                            <span class="absolute -top-[2.5px] h-[9px] w-[1.5px] rounded-full bg-slate-700" :style="{ left: (m.moyClasse / 20) * 100 + '%' }"></span>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-2 text-center tabular-nums text-slate-600">{{ m.coef }}</td>
                                <td class="px-2 text-right font-semibold tabular-nums text-slate-800">{{ fmt(m.note * m.coef) }}</td>
                                <td class="whitespace-nowrap px-2 text-center tabular-nums">
                                    <template v-if="m.rang"><span class="font-semibold text-slate-800" v-html="ordinal(m.rang)"></span><span class="text-slate-400"> / {{ sheet.classe.effectif }}</span></template>
                                    <span v-else class="text-slate-300">—</span>
                                </td>
                                <td class="whitespace-nowrap px-3 text-slate-600"><span class="inline-flex items-center gap-1.5"><span :class="['h-1.5 w-1.5 shrink-0 rounded-full', TONES[toneOf(m.note)].dot]"></span>{{ m.appreciation || mentionOf(m.note) }}</span></td>
                            </tr>
                            <tr v-if="!sheet.matieres.length"><td colspan="6" class="px-3 py-6 text-center text-slate-400">Aucune matière évaluée sur cette période.</td></tr>
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-slate-200 bg-primary-50/70 text-[9.5px] font-semibold text-slate-900">
                                <td class="px-3 py-2 text-[8.5px] uppercase tracking-[0.08em] text-primary-800">Totaux</td>
                                <td class="px-2 text-center text-[8.5px] font-medium text-slate-500">{{ sheet.matieres.length }} matières</td>
                                <td class="px-2 text-center tabular-nums text-primary-700">{{ totalCoef }}</td>
                                <td class="px-2 text-right tabular-nums text-primary-700">{{ fmt(totalPoints) }}</td>
                                <td class="px-2"></td>
                                <td class="px-3 tabular-nums text-primary-800">Moyenne : {{ fmt(moyenne) }} / 20</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <!-- 4. KPI -->
            <section class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 min-[600px]:grid-cols-5">
                <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-primary-600 to-primary-800 px-3 py-2 text-white shadow-lg shadow-primary-600/25">
                    <div class="absolute -right-5 -top-6 h-16 w-16 rounded-full bg-white/10"></div>
                    <div class="relative text-[7.5px] font-semibold uppercase tracking-[0.14em] text-primary-100">Moyenne générale</div>
                    <div class="relative mt-1 flex items-baseline gap-1"><span class="text-[22px] font-bold leading-none tracking-tight tabular-nums">{{ fmt(moyenne) }}</span><span class="text-[10px] font-medium text-primary-200">/ 20</span></div>
                    <div class="relative mt-1.5 text-[8px] text-primary-100">Classe {{ fmt(sheet.resultats.moyenneClasse) }} · {{ moyenne >= sheet.resultats.moyenneClasse ? '+' : '' }}{{ fmt(moyenne - sheet.resultats.moyenneClasse) }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-2 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="truncate text-[7.5px] font-semibold uppercase tracking-[0.14em] text-slate-400">Rang de l'élève</div>
                    <div class="mt-1 flex items-baseline gap-1">
                        <template v-if="sheet.resultats.rang"><span class="text-[20px] font-bold leading-none tracking-tight tabular-nums text-slate-900" v-html="ordinal(sheet.resultats.rang)"></span><span class="text-[10px] font-medium text-slate-400">/ {{ sheet.classe.effectif }}</span></template>
                        <span v-else class="text-[20px] font-bold leading-none text-slate-300">—</span>
                    </div>
                    <div class="mt-1.5 text-[8px] text-slate-500">{{ sheet.resultats.rang && sheet.classe.effectif ? `Top ${Math.ceil((sheet.resultats.rang / sheet.classe.effectif) * 100)} % de la classe` : 'Rang non calculé' }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-2 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="truncate text-[7.5px] font-semibold uppercase tracking-[0.14em] text-slate-400">Taux de réussite</div>
                    <div class="mt-1 flex items-baseline gap-1"><span class="text-[20px] font-bold leading-none tracking-tight tabular-nums text-slate-900">{{ pct(tauxReussite) }}</span><span class="text-[10px] font-medium text-slate-400">%</span></div>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-r from-primary-500 to-emerald-500" :style="{ width: tauxReussite + '%' }"></div></div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-2 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="truncate text-[7.5px] font-semibold uppercase tracking-[0.14em] text-slate-400">Matières validées</div>
                    <div class="mt-1 flex items-baseline gap-1"><span class="text-[20px] font-bold leading-none tracking-tight tabular-nums text-slate-900">{{ validees }}</span><span class="text-[10px] font-medium text-slate-400">/ {{ sheet.matieres.length }}</span></div>
                    <div class="mt-1.5 text-[8px] text-slate-500">Note ≥ {{ S.validation }} / 20</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-2 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="truncate text-[7.5px] font-semibold uppercase tracking-[0.14em] text-slate-400">Total coefficients</div>
                    <div class="mt-1 flex items-baseline gap-1"><span class="text-[20px] font-bold leading-none tracking-tight tabular-nums text-slate-900">{{ totalCoef }}</span></div>
                    <div class="mt-1.5 text-[8px] text-slate-500">{{ fmt(totalPoints) }} points cumulés</div>
                </div>
            </section>

            <!-- 5. Graphiques -->
            <section class="grid grid-cols-1 gap-2.5 min-[600px]:grid-cols-[1fr_1.35fr]">
                <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center justify-between"><h3 class="text-[9.5px] font-semibold text-slate-900">Répartition des résultats</h3><span class="text-[8px] text-slate-400">par matière</span></div>
                    <div class="mt-2 flex items-center gap-4">
                        <div class="relative shrink-0" style="width:90px;height:90px">
                            <svg viewBox="0 0 90 90" class="h-full w-full -rotate-90">
                                <circle cx="45" cy="45" r="35" fill="none" stroke="#F1F5F9" stroke-width="11"/>
                                <circle v-for="a in donutArcs" :key="a.key" cx="45" cy="45" r="35" fill="none" :stroke="TONES[a.key].hex" stroke-width="11" :stroke-dasharray="`${a.len} ${DONUT_C - a.len}`" :stroke-dashoffset="-a.offset"/>
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span class="text-[17px] font-bold leading-none tracking-tight tabular-nums text-slate-900">{{ pct(tauxReussite) }}<span class="text-[10px] text-slate-400">%</span></span>
                                <span class="mt-0.5 text-[7px] font-semibold uppercase tracking-[0.12em] text-slate-400">Réussite</span>
                            </div>
                        </div>
                        <ul class="flex-1 space-y-1.5">
                            <li v-for="g in groups" :key="g.key" class="flex items-center justify-between gap-2 text-[9px]">
                                <span class="flex items-center gap-1.5 text-slate-600"><span :class="['h-2 w-2 rounded-[3px]', TONES[g.key].dot]"></span>{{ g.label }} <span class="text-slate-400">{{ g.desc }}</span></span>
                                <span class="font-semibold tabular-nums text-slate-900">{{ repartition[g.key] }}</span>
                            </li>
                            <li class="flex items-center justify-between border-t border-slate-100 pt-1.5 text-[9px]"><span class="text-slate-500">Matières validées</span><span class="font-semibold tabular-nums text-primary-700">{{ validees }} / {{ sheet.matieres.length }}</span></li>
                        </ul>
                    </div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center justify-between">
                        <h3 class="text-[9.5px] font-semibold text-slate-900">Profil de performance</h3>
                        <div class="flex items-center gap-3 text-[8px] text-slate-500">
                            <span class="inline-flex items-center gap-1"><span class="h-[3px] w-3 rounded-full bg-primary-600"></span>Élève</span>
                            <span class="inline-flex items-center gap-1"><span class="w-3 border-t-[1.5px] border-dashed border-slate-400"></span>Moyenne de la classe</span>
                        </div>
                    </div>
                    <svg v-if="sheet.matieres.length >= 3" viewBox="0 0 400 124" class="mt-0.5 h-auto w-full">
                        <polygon v-for="lv in [5, 10, 15, 20]" :key="lv" :points="poly(Array(n).fill(lv))" :fill="lv === 20 ? '#F8FAFC' : 'none'" stroke="#E2E8F0" :stroke-width="lv === 10 ? 1 : 0.6" :stroke-dasharray="lv === 10 ? '2 2' : undefined"/>
                        <line v-for="(m, i) in sheet.matieres" :key="'ax' + i" x1="200" y1="63" :x2="pt(i, 20)[0]" :y2="pt(i, 20)[1]" stroke="#E2E8F0" stroke-width="0.6"/>
                        <polygon :points="poly(sheet.matieres.map((m: any) => m.moyClasse))" fill="none" stroke="#94A3B8" stroke-width="1.1" stroke-dasharray="3 2"/>
                        <polygon :points="poly(sheet.matieres.map((m: any) => m.note))" fill="#8B4AE3" fill-opacity="0.16" stroke="#8B4AE3" stroke-width="1.6" stroke-linejoin="round"/>
                        <circle v-for="(m, i) in sheet.matieres" :key="'d' + i" :cx="pt(i, m.note)[0]" :cy="pt(i, m.note)[1]" r="2" fill="#fff" stroke="#8B4AE3" stroke-width="1.3"/>
                        <text v-for="l in radarLabels" :key="l.code" :x="l.x" :y="l.y" :text-anchor="l.anchor" font-size="7.5" font-weight="600" fill="#475569">{{ l.code }}<tspan :fill="l.hex" font-weight="700"> {{ l.note }}</tspan></text>
                    </svg>
                    <p v-else class="py-8 text-center text-[9px] text-slate-400">Au moins 3 matières sont nécessaires pour le profil.</p>
                </div>
            </section>

            <!-- 6. Appréciations -->
            <section class="grid grid-cols-1 gap-2.5 min-[600px]:grid-cols-[1.65fr_1fr]">
                <div class="relative overflow-hidden rounded-xl border border-primary-100 bg-gradient-to-br from-primary-50 via-white to-white px-3.5 py-3 pl-4">
                    <span class="absolute inset-y-3 left-0 w-1 rounded-r-full bg-primary-600"></span>
                    <svg class="absolute -right-1 -top-2 h-16 w-16 text-primary-100" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M10 7H6a3 3 0 0 0-3 3v4h4v4h2a3 3 0 0 0 3-3V7zm11 0h-4a3 3 0 0 0-3 3v4h4v4h2a3 3 0 0 0 3-3V7z"/></svg>
                    <div class="relative">
                        <h2 class="text-[8px] font-semibold uppercase tracking-[0.14em] text-primary-700">Appréciation générale du professeur principal</h2>
                        <blockquote class="mt-1.5 text-[10.5px] font-medium leading-[1.5] text-slate-800">{{ sheet.appreciationGenerale ? `« ${sheet.appreciationGenerale} »` : 'Aucune appréciation saisie.' }}</blockquote>
                        <div class="mt-2 flex items-center gap-2">
                            <span class="grid h-6 w-6 place-items-center rounded-full bg-primary-600 text-[8px] font-bold text-white">{{ pp ? initiales(pp.nom) : 'CC' }}</span>
                            <div class="leading-tight">
                                <div class="text-[9.5px] font-semibold text-slate-900">{{ pp ? pp.nom : 'Conseil de classe' }}</div>
                                <div class="text-[8px] text-slate-500">{{ pp ? pp.titre : `Titulaire du ${sheet.classe.libelle}` }}</div>
                            </div>
                            <span :class="['ml-auto rounded-full px-2.5 py-1 text-[8.5px] font-semibold ring-1 ring-inset', TONES[toneOf(moyenne)].pill]">Mention {{ mentionOf(moyenne) }}</span>
                        </div>
                    </div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <h3 class="text-[8px] font-semibold uppercase tracking-[0.14em] text-slate-500">Vie scolaire &amp; décision du conseil</h3>
                    <dl class="mt-2 grid grid-cols-3 gap-1.5">
                        <div v-for="x in vie" :key="x.k" class="rounded-lg bg-slate-50 px-2 py-1.5 ring-1 ring-inset ring-slate-100">
                            <dt class="text-[7px] font-semibold uppercase tracking-[0.1em] text-slate-400">{{ x.k }}</dt>
                            <dd class="mt-0.5 truncate text-[10.5px] font-semibold leading-tight text-slate-900">{{ x.v }}</dd>
                            <dd class="truncate text-[7.5px] text-slate-400">{{ x.s }}</dd>
                        </div>
                    </dl>
                    <div class="mt-2 flex flex-wrap gap-1">
                        <span v-for="d in TOUTES_DISTINCTIONS" :key="d"
                              :class="['inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[8px] font-medium ring-1 ring-inset', sheet.distinctions.includes(d) ? 'bg-primary-600 text-white ring-primary-600' : 'bg-white text-slate-400 ring-slate-200']">
                            <svg v-if="sheet.distinctions.includes(d)" class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                            <span v-else class="h-1.5 w-1.5 rounded-full border border-slate-300"></span>{{ d }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- 7. Signatures -->
            <section class="grid grid-cols-2 gap-2.5">
                <div v-for="s in signatures" :key="s.role" class="relative rounded-xl border border-dashed border-slate-300 bg-white px-3.5 pb-2 pt-2.5">
                    <div class="flex items-center justify-between"><span class="text-[7.5px] font-semibold uppercase tracking-[0.14em] text-slate-400">{{ s.role }}</span><span class="text-[8px] text-slate-400">Date : ____ / ____ / ________</span></div>
                    <div class="mt-0.5 text-[10px] font-semibold text-slate-800">{{ s.nom }}</div>
                    <div v-if="s.stamp" class="absolute right-[38%] top-1/2 grid h-[13mm] w-[13mm] -translate-y-1/2 place-items-center rounded-full border border-dashed border-primary-200 text-center text-[6.5px] font-semibold uppercase leading-tight tracking-wider text-primary-300">Cachet de<br />l'école</div>
                    <div class="h-[5mm]"></div>
                    <div class="flex items-center justify-between border-t border-slate-300 pt-1 text-[7.5px] text-slate-400"><span>Signature</span><span>{{ s.titre }}</span></div>
                </div>
            </section>

            <!-- 8. Pied de page -->
            <footer class="mt-auto flex items-center gap-4 border-t border-slate-200 pt-2.5">
                <div class="relative shrink-0 rounded-lg bg-white p-1 ring-1 ring-slate-200"><div class="h-[15mm] w-[15mm]" v-html="qrSvg"></div></div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5 text-[10px] font-semibold text-slate-900">
                        <svg class="h-3.5 w-3.5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/></svg>
                        Document certifié par School Management System
                    </div>
                    <p class="mt-0.5 text-[8.5px] leading-relaxed text-slate-500">Scannez le QR code ou rendez-vous sur <span class="font-medium text-primary-700">{{ verifHost }}</span> pour vérifier l'authenticité de ce bulletin. Toute rature ou surcharge le rend nul.</p>
                    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-0.5 text-[8.5px] text-slate-500">
                        <span>N° <b class="font-mono font-semibold text-slate-800">{{ sheet.document.numero }}</b></span>
                        <span v-if="sheet.document.genereLe">Généré le <b class="font-semibold text-slate-800">{{ genereLe }}</b></span>
                        <span>Page 1 / 1</span>
                    </div>
                </div>
                <div class="hidden shrink-0 text-right sm:block">
                    <div class="inline-flex items-center gap-1.5"><span class="grid h-5 w-5 place-items-center rounded-md bg-primary-600 text-[7px] font-bold text-white">SMS</span><span class="text-[9px] font-semibold text-slate-900">School Management System</span></div>
                    <div class="mt-0.5 text-[8px] text-slate-400">Travail — Discipline — Réussite</div>
                </div>
            </footer>
        </div>

        <div class="flex h-[5px] shrink-0"><div class="w-2/5 bg-[#008751]"></div><div class="flex-1 bg-[#FCD116]"></div><div class="flex-1 bg-[#E8112D]"></div></div>
    </main>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import qrcode from 'qrcode-generator';

const props = defineProps<{ sheet: any }>();

const S = computed(() => props.sheet.seuils);
const nf = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const fmt = (n: number) => nf.format(Number(n) || 0);
const pct = (n: number) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(n);
const ordinal = (n: number) => `${n}<sup class="text-[0.7em]">${n === 1 ? 'er' : 'e'}</sup>`;
const initiales = (s: string) => s.replace(/^(M\.|Mme|Mlle)\s+/i, '').split(/\s+/).filter(Boolean).map(w => w[0]).slice(0, 2).join('').toUpperCase();
const fmtDate = (iso: string) => new Date(iso).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
function esc(s: string) { return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c] as string)); }

const ICONS: Record<string, string> = {
    user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    hash: '<path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/>',
    cal: '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    school: '<path d="m4 6 8-4 8 4"/><path d="M18 10v11M6 10v11M2 21h20M10 21v-5h4v5"/>',
    layers: '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5M2 12l10 5 10-5"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
};
const TONES: Record<string, { pill: string; bar: string; dot: string; hex: string }> = {
    good: { pill: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', bar: 'bg-emerald-500', dot: 'bg-emerald-500', hex: '#10B981' },
    mid:  { pill: 'bg-amber-50 text-amber-700 ring-amber-600/20',       bar: 'bg-amber-500',   dot: 'bg-amber-500',   hex: '#F59E0B' },
    low:  { pill: 'bg-rose-50 text-rose-700 ring-rose-600/20',          bar: 'bg-rose-500',    dot: 'bg-rose-500',    hex: '#F43F5E' },
};
const toneOf = (note: number) => (note >= S.value.excellent ? 'good' : note >= S.value.validation ? 'mid' : 'low');
const mentionOf = (m: number) => m >= 16 ? 'Excellent' : m >= 14 ? 'Très bien' : m >= 12 ? 'Bien' : m >= 10 ? 'Assez bien' : 'Insuffisant';

// ── Calculs
const totalCoef    = computed(() => props.sheet.matieres.reduce((s: number, m: any) => s + m.coef, 0));
const totalPoints  = computed(() => props.sheet.matieres.reduce((s: number, m: any) => s + m.note * m.coef, 0));
const moyenne      = computed(() => props.sheet.resultats.moyenne || (totalCoef.value ? totalPoints.value / totalCoef.value : 0));
const validees     = computed(() => props.sheet.matieres.filter((m: any) => m.note >= S.value.validation).length);
const tauxReussite = computed(() => props.sheet.matieres.length ? (validees.value / props.sheet.matieres.length) * 100 : 0);
const repartition  = computed(() => ({
    good: props.sheet.matieres.filter((m: any) => toneOf(m.note) === 'good').length,
    mid:  props.sheet.matieres.filter((m: any) => toneOf(m.note) === 'mid').length,
    low:  props.sheet.matieres.filter((m: any) => toneOf(m.note) === 'low').length,
} as Record<string, number>));
const groups = computed(() => [
    { key: 'good', label: 'Excellent',   desc: `≥ ${S.value.excellent}` },
    { key: 'mid',  label: 'Moyen',       desc: `${S.value.validation} – ${S.value.excellent}` },
    { key: 'low',  label: 'Insuffisant', desc: `< ${S.value.validation}` },
]);

const p = computed(() => props.sheet.periode);
const periodLabel = computed(() => `${p.value.numero === 1 ? '1<sup>er</sup>' : p.value.numero + '<sup>e</sup>'} ${p.value.type}`);
const annee = computed(() => String(p.value.anneeScolaire).replace('-', ' – '));
const pp = computed(() => props.sheet.classe.professeurPrincipal);

const idCards = computed(() => {
    const e = props.sheet.eleve;
    return [
        { label: 'Nom complet', value: `${esc(e.prenoms)} ${esc(String(e.nom).toUpperCase())}`, icon: 'user', mono: false, sub: '' },
        { label: 'Matricule', value: esc(e.matricule), icon: 'hash', mono: true, sub: '' },
        { label: 'Né(e) le', value: e.dateNaissance ? fmtDate(e.dateNaissance) : '—', sub: e.lieuNaissance ? `à ${e.lieuNaissance}` : '', icon: 'cal', mono: false },
        { label: 'Classe', value: esc(props.sheet.classe.libelle), sub: `Effectif : ${props.sheet.classe.effectif} élèves`, icon: 'school', mono: false },
        { label: p.value.type === 'semestre' ? 'Semestre' : 'Trimestre', value: periodLabel.value, sub: `Période ${p.value.numero} sur ${p.value.total}`, icon: 'layers', mono: false },
        { label: 'Année', value: annee.value, icon: 'clock', mono: false, sub: '' },
    ];
});

// ── Donut
const DONUT_C = 2 * Math.PI * 35;
const donutArcs = computed(() => {
    const total = props.sheet.matieres.length || 1;
    let offset = 0;
    return (['good', 'mid', 'low'] as const).flatMap(key => {
        const k = repartition.value[key];
        if (!k) return [];
        const len = (k / total) * DONUT_C - 3;
        const arc = { key, len, offset };
        offset += (k / total) * DONUT_C;
        return [arc];
    });
});

// ── Radar
const n = computed(() => props.sheet.matieres.length);
const R = 49, CX = 200, CY = 63;
const angle = (i: number) => -Math.PI / 2 + (i * 2 * Math.PI) / n.value;
const pt = (i: number, v: number): [string, string] => [(CX + Math.cos(angle(i)) * R * (v / 20)).toFixed(1), (CY + Math.sin(angle(i)) * R * (v / 20)).toFixed(1)];
const poly = (vals: number[]) => vals.map((v, i) => pt(i, v).join(',')).join(' ');
const radarLabels = computed(() => props.sheet.matieres.map((m: any, i: number) => {
    const a = angle(i);
    const lx = CX + Math.cos(a) * (R + 13), ly = CY + Math.sin(a) * (R + 10);
    return {
        code: m.code, x: lx.toFixed(1), y: (ly + 3).toFixed(1),
        anchor: Math.abs(Math.cos(a)) < 0.2 ? 'middle' : Math.cos(a) > 0 ? 'start' : 'end',
        hex: TONES[toneOf(m.note)].hex, note: fmt(m.note).replace(',00', ''),
    };
}));

// ── Vie scolaire / signatures / pied de page
const TOUTES_DISTINCTIONS = ['Félicitations', "Tableau d'honneur", 'Encouragements', 'Avertissement'];
const vie = computed(() => {
    const v = props.sheet.vieScolaire;
    return [
        { k: 'Absences', v: String(v.absences), s: `ce ${p.value.type}` },
        { k: 'Retards', v: String(v.retards), s: `ce ${p.value.type}` },
        { k: 'Conduite', v: v.conduite ?? '—', s: 'appréciation' },
    ];
});
const signatures = computed(() => [
    { role: 'Le professeur principal', nom: pp.value ? pp.value.nom : '—', titre: 'Professeur principal', stamp: false },
    { role: "Le directeur de l'établissement", nom: props.sheet.etablissement.directeur.nom, titre: props.sheet.etablissement.directeur.titre, stamp: true },
]);
const verifHost = computed(() => { try { return new URL(props.sheet.document.urlVerification).host; } catch { return ''; } });
const genereLe = computed(() => {
    const d = new Date(props.sheet.document.genereLe);
    return `${fmtDate(props.sheet.document.genereLe)} à ${d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })}`;
});
const qrSvg = computed(() => {
    try {
        const qr = qrcode(0, 'M');
        qr.addData(props.sheet.document.urlVerification);
        qr.make();
        return qr.createSvgTag({ cellSize: 2, margin: 0, scalable: true }).replace(/fill="black"/g, 'fill="#1E1B4B"');
    } catch { return ''; }
});
</script>

<style>
@media print {
    .bulletin-sheet { box-shadow: none !important; width: 210mm !important; max-width: none !important; margin: 0 !important; }
    .bulletin-sheet * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
