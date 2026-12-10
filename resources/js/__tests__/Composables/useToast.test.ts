import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { useToast } from '@/Composables/useToast';

describe('useToast', () => {
    beforeEach(() => vi.useFakeTimers());
    afterEach(() => { vi.runAllTimers(); vi.useRealTimers(); });

    it('ajoute un toast typé', () => {
        const { toasts, success, error } = useToast();
        success('ok');
        error('ko');
        expect(toasts.value.map(t => [t.type, t.message])).toEqual(
            expect.arrayContaining([['success', 'ok'], ['error', 'ko']]),
        );
    });

    it('supprime le toast après sa durée', () => {
        const { toasts, info } = useToast();
        const id = info('bientôt parti', 1000);
        expect(toasts.value.some(t => t.id === id)).toBe(true);
        vi.advanceTimersByTime(1000);
        expect(toasts.value.some(t => t.id === id)).toBe(false);
    });

    it('remove supprime manuellement et ignore un id inconnu', () => {
        const { toasts, add, remove } = useToast();
        const id = add('x', 'warning');
        remove(id);
        remove(999999);
        expect(toasts.value.some(t => t.id === id)).toBe(false);
    });
});
