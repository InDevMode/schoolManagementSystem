import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import AppButton from '@/Components/UI/AppButton.vue';

describe('AppButton', () => {
    it('affiche le slot et le type par défaut', () => {
        const w = mount(AppButton, { slots: { default: 'Valider' } });
        expect(w.text()).toBe('Valider');
        expect(w.attributes('type')).toBe('button');
        expect(w.classes()).toContain('from-primary-600');
    });

    it('applique variante, taille et block', () => {
        const w = mount(AppButton, { props: { variant: 'danger', size: 'lg', block: true } });
        expect(w.classes()).toEqual(expect.arrayContaining(['from-rose-600', 'px-9', 'w-full']));
    });

    it('est désactivé et affiche un spinner pendant le chargement', () => {
        const w = mount(AppButton, { props: { loading: true } });
        expect(w.attributes('disabled')).toBeDefined();
        expect(w.find('svg.animate-spin').exists()).toBe(true);
    });

    it('émet click quand actif', async () => {
        const w = mount(AppButton);
        await w.trigger('click');
        expect(w.emitted('click')).toHaveLength(1);
    });
});
