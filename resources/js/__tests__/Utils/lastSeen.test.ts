import { describe, it, expect } from 'vitest';
import { lastSeen } from '@/Utils/lastSeen';

const now = new Date(2026, 10, 2, 10, 0, 0);
const at = (h: number, m: number, dayOffset = 0) => new Date(2026, 10, 2 + dayOffset, h, m).toISOString();

describe('lastSeen', () => {
    it('en ligne', () => expect(lastSeen(null, true, now)).toMatchObject({ label: 'En ligne', online: true }));
    it('jamais connecté', () => expect(lastSeen(null, false, now).label).toBe('Jamais connecté'));
    it('il y a N min', () => expect(lastSeen(at(9, 48), false, now).label).toBe('Il y a 12 min'));
    it('aujourd’hui', () => expect(lastSeen(at(6, 15), false, now).label).toBe('Aujourd’hui, 06:15'));
    it('hier', () => expect(lastSeen(at(18, 5, -1), false, now).label).toBe('Hier, 18:05'));
    it('date complète', () => expect(lastSeen(at(8, 0, -30), false, now).label).toBe('3 oct. 2026'));
});
