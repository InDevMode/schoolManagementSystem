import { describe, it, expect } from 'vitest';
import { stripHtml } from '@/Utils/html';

describe('stripHtml', () => {
    it('supprime les balises et normalise les espaces', () =>
        expect(stripHtml('<p>Bonjour&nbsp;<b>le</b>   monde</p>')).toBe('Bonjour le monde'));
    it('tronque avec une ellipse', () => expect(stripHtml('<p>abcdefghij</p>', 5)).toBe('abcde…'));
    it('ne tronque pas si assez court', () => expect(stripHtml('<i>abc</i>', 5)).toBe('abc'));
    it('gère null/undefined', () => expect(stripHtml(undefined as unknown as string)).toBe(''));
});
