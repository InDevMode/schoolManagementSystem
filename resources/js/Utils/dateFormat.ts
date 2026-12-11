/**
 * Utilitaire centralisé pour le formatage des dates.
 * Format cible : « 1 juin 2026 » / « 11 déc. 2026 »
 */

/**
 * Formate une date (ex: "1 juin 2026")
 */
function toDate(value: string | Date): Date {
    if (value instanceof Date) return value;
    const m = String(value).trim().match(/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/);
    return m ? new Date(Number(m[3]), Number(m[2]) - 1, Number(m[1])) : new Date(value);
}

export function fmtDate(value: string | Date | null | undefined): string {
    return fmtDateShort(value);
}

/**
 * Formate une date+heure (ex: "1 juin 2026 14:30")
 */
export function fmtDateTime(value: string | Date | null | undefined): string {
    if (!value) return '—';
    const d = toDate(value);
    if (isNaN(d.getTime())) return String(value);
    const hm = d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    return `${fmtDateShort(d)} ${hm}`;
}

/**
 * Formate une date en affichage long localisé (ex: "lundi 1 juin 2026")
 * Utilisé dans les headers de dashboard.
 */
export function fmtDateLong(value: string | Date | null | undefined): string {
    if (!value) return '—';
    try {
        const d = value instanceof Date ? value : new Date(value);
        if (isNaN(d.getTime())) return String(value);
        return d.toLocaleDateString('fr-FR', {
            weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
        });
    } catch {
        return String(value);
    }
}

/**
 * Formate une date en affichage court localisé (ex: "1 juin 2026")
 */
export function fmtDateShort(value: string | Date | null | undefined): string {
    if (!value) return '—';
    try {
        const d = toDate(value);
        if (isNaN(d.getTime())) return String(value);
        return d.toLocaleDateString('fr-FR', {
            day: 'numeric', month: 'short', year: 'numeric',
        });
    } catch {
        return String(value);
    }
}

/**
 * Retourne un timestamp numérique depuis une valeur de date quelconque.
 * Utile pour le tri des colonnes de date dans DataTable.
 * Retourne -Infinity si la valeur n'est pas parsable.
 */
export function dateToTimestamp(value: unknown): number {
    if (!value) return -Infinity;
    // Déjà un nombre (timestamp ms)
    if (typeof value === 'number') return value;
    const str = String(value).trim();
    if (!str || str === '—') return -Infinity;
    // Format d-m-Y ou d/m/Y → convertir en ISO pour parsing fiable
    const dmY = str.match(/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})/);
    if (dmY) {
        const [, d, m, y] = dmY;
        const ts = new Date(`${y}-${m.padStart(2,'0')}-${d.padStart(2,'0')}`).getTime();
        if (!isNaN(ts)) return ts;
    }
    // Format ISO ou autre
    const ts = new Date(str).getTime();
    return isNaN(ts) ? -Infinity : ts;
}
