import { describe, it, expect } from 'vitest';
import { fmtDate, fmtDateTime, dateToTimestamp } from '@/Utils/dateFormat';

describe('fmtDate', () => {
    it('formate en « 1 juin 2026 »', () => expect(fmtDate(new Date(2026, 5, 1))).toBe('1 juin 2026'));
    it('accepte une chaîne d-m-Y', () => expect(fmtDate('11-12-2026')).toBe('11 déc. 2026'));
    it('accepte une chaîne ISO locale', () => expect(fmtDate('2026-12-25T10:00:00')).toBe('25 déc. 2026'));
    it('renvoie un tiret pour les valeurs vides', () => {
        expect(fmtDate(null)).toBe('—');
        expect(fmtDate(undefined)).toBe('—');
        expect(fmtDate('')).toBe('—');
    });
    it('renvoie la valeur brute si invalide', () => expect(fmtDate('nimporte quoi')).toBe('nimporte quoi'));
});

describe('fmtDateTime', () => {
    it('ajoute heures et minutes', () => expect(fmtDateTime(new Date(2026, 0, 5, 9, 7)).replace(/\s/g, ' ')).toBe('5 janv. 2026 09:07'));
    it('gère les valeurs vides', () => expect(fmtDateTime(null)).toBe('—'));
});

describe('dateToTimestamp', () => {
    it('parse le format d-m-Y et d/m/Y', () => {
        expect(dateToTimestamp('01-06-2026')).toBe(new Date('2026-06-01').getTime());
        expect(dateToTimestamp('01/06/2026')).toBe(new Date('2026-06-01').getTime());
    });
    it('laisse passer les nombres', () => expect(dateToTimestamp(123)).toBe(123));
    it('renvoie -Infinity si non parsable', () => {
        expect(dateToTimestamp('')).toBe(-Infinity);
        expect(dateToTimestamp('—')).toBe(-Infinity);
        expect(dateToTimestamp('abc')).toBe(-Infinity);
        expect(dateToTimestamp(null)).toBe(-Infinity);
    });
    it('trie correctement des dates d-m-Y', () => {
        const sorted = ['15-03-2026', '01-01-2026', '20-12-2025'].sort((a, b) => dateToTimestamp(a) - dateToTimestamp(b));
        expect(sorted).toEqual(['20-12-2025', '01-01-2026', '15-03-2026']);
    });
});
