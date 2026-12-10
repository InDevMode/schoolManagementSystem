import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import UserAvatar from '@/Components/Shared/UserAvatar.vue';

describe('UserAvatar', () => {
    it('affiche l\'image quand src est fourni', () => {
        const w = mount(UserAvatar, { props: { src: '/a.jpg', name: 'Jean' } });
        expect(w.find('img').attributes('src')).toBe('/a.jpg');
    });

    it('affiche les initiales sans image', () => {
        const w = mount(UserAvatar, { props: { name: 'Jean', lastName: 'Dupont' } });
        expect(w.find('img').exists()).toBe(false);
        expect(w.text().toUpperCase()).toContain('J');
    });

    it('applique la taille', () => {
        const w = mount(UserAvatar, { props: { name: 'A', size: 'xl' } });
        expect(w.classes()).toContain('w-16');
    });
});
