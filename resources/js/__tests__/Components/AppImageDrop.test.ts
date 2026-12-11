import { describe, it, expect, beforeAll } from 'vitest';
import { mount } from '@vue/test-utils';
import AppImageDrop from '@/Components/UI/AppImageDrop.vue';

beforeAll(() => {
    (URL as any).createObjectURL = () => 'blob:preview';
    (URL as any).revokeObjectURL = () => {};
});

describe('AppImageDrop', () => {
    it('accepte un fichier déposé et affiche un aperçu', async () => {
        const w = mount(AppImageDrop);
        const file = new File(['x'], 'photo.png', { type: 'image/png' });
        await w.trigger('drop', { dataTransfer: { files: [file] } });
        expect(w.emitted('change')![0][0]).toBe(file);
        expect(w.find('img').attributes('src')).toBe('blob:preview');
    });

    it('ignore un fichier qui ne correspond pas à accept', async () => {
        const w = mount(AppImageDrop);
        await w.trigger('drop', { dataTransfer: { files: [new File(['x'], 'a.pdf', { type: 'application/pdf' })] } });
        expect(w.emitted('change')).toBeUndefined();
    });
});
