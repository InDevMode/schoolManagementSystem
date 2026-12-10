/**
 * Tuiles d'icône « douces » (fond teinté + icône colorée) utilisées par les cartes.
 * Les classes sont écrites en toutes lettres pour être détectées par Tailwind.
 */
const TILES: Record<string, string> = {
    primary: 'bg-primary-50 text-primary-600 dark:bg-primary-900/30 dark:text-primary-300',
    emerald: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-300',
    red:     'bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-300',
    amber:   'bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-300',
    orange:  'bg-orange-50 text-orange-600 dark:bg-orange-900/30 dark:text-orange-300',
    violet:  'bg-violet-50 text-violet-600 dark:bg-violet-900/30 dark:text-violet-300',
    blue:    'bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-300',
    slate:   'bg-slate-100 text-slate-600 dark:bg-slate-700/50 dark:text-slate-300',
    sky:     'bg-sky-50 text-sky-600 dark:bg-sky-900/30 dark:text-sky-300',
    teal:    'bg-teal-50 text-teal-600 dark:bg-teal-900/30 dark:text-teal-300',
    cyan:    'bg-cyan-50 text-cyan-600 dark:bg-cyan-900/30 dark:text-cyan-300',
    indigo:  'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-300',
    rose:    'bg-rose-50 text-rose-600 dark:bg-rose-900/30 dark:text-rose-300',
};

/** Déduit la teinte depuis une classe dégradé (ex. « from-emerald-400 to-… »). */
export function tileFromGradient(gradient: string): string {
    const name = /from-([a-z]+)-\d{3}/.exec(gradient)?.[1] ?? 'primary';
    return TILES[name] ?? TILES.primary;
}

/** Tuile par nom de couleur (primary, emerald, violet…). */
export function tileByName(name: string): string {
    return TILES[name] ?? TILES.primary;
}
