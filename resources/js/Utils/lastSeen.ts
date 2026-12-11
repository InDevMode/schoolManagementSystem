export type LastSeen = { label: string; online: boolean; never: boolean };

const pad = (n: number) => String(n).padStart(2, '0');
const hhmm = (d: Date) => `${pad(d.getHours())}:${pad(d.getMinutes())}`;

/**
 * Libellé de dernière connexion :
 *  en ligne → « En ligne » · < 1 h → « Il y a 12 min » · aujourd'hui → « Aujourd'hui, 09:42 »
 *  hier → « Hier, 18:05 » · sinon → « 02/11/2026 » · jamais → « Jamais connecté »
 */
export function lastSeen(lastLogin?: string | null, isOnline = false, now = new Date()): LastSeen {
    if (isOnline) return { label: 'En ligne', online: true, never: false };
    if (!lastLogin) return { label: 'Jamais connecté', online: false, never: true };

    const d = new Date(lastLogin);
    if (isNaN(d.getTime())) return { label: '—', online: false, never: true };

    const diffMin = Math.floor((now.getTime() - d.getTime()) / 60000);
    if (diffMin < 1)  return { label: 'À l’instant', online: false, never: false };
    if (diffMin < 60) return { label: `Il y a ${diffMin} min`, online: false, never: false };

    const startOfDay = (x: Date) => new Date(x.getFullYear(), x.getMonth(), x.getDate()).getTime();
    const days = Math.round((startOfDay(now) - startOfDay(d)) / 86400000);
    if (days === 0) return { label: `Aujourd’hui, ${hhmm(d)}`, online: false, never: false };
    if (days === 1) return { label: `Hier, ${hhmm(d)}`, online: false, never: false };

    return { label: d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }), online: false, never: false };
}
