export type Gender = 'male' | 'female' | 'other' | '';

/** Les données contiennent « Male » / « male » / « M »… : on ramène tout à male | female | other. */
export function normalizeGender(g?: string | null): Gender {
    const v = String(g ?? '').trim().toLowerCase();
    if (['male', 'm', 'masculin', 'homme', 'h'].includes(v)) return 'male';
    if (['female', 'f', 'féminin', 'feminin', 'femme'].includes(v)) return 'female';
    return v ? 'other' : '';
}

export const genderLabel = (g?: string | null): string =>
    ({ male: 'Masculin', female: 'Féminin', other: 'Autre', '': '—' } as Record<string, string>)[normalizeGender(g)];
