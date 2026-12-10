import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import AppBadge from '@/Components/UI/AppBadge.vue';

describe('AppBadge', () => {
    it('variante grise par défaut', () => {
        const w = mount(AppBadge, { slots: { default: 'Actif' } });
        expect(w.text()).toBe('Actif');
        expect(w.classes()).toContain('bg-gray-50');
    });

    it('applique la variante et la taille', () => {
        const w = mount(AppBadge, { props: { variant: 'success', size: 'sm' } });
        expect(w.classes()).toEqual(expect.arrayContaining(['bg-emerald-50', 'px-2.5']));
    });

    it('affiche le point coloré seulement avec dot', () => {
        expect(mount(AppBadge).find('.rounded-full.w-1\\.5').exists()).toBe(false);
        const w = mount(AppBadge, { props: { dot: true, variant: 'danger' } });
        expect(w.find('.bg-rose-500').exists()).toBe(true);
    });
});
