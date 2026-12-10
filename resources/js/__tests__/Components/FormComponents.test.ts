import { describe, it, expect, afterEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import AppSelect from '@/Components/UI/AppSelect.vue';
import AppCheckbox from '@/Components/UI/AppCheckbox.vue';
import AppRadio from '@/Components/UI/AppRadio.vue';
import AppSwitch from '@/Components/UI/AppSwitch.vue';
import AppTextarea from '@/Components/UI/AppTextarea.vue';
import AppCombobox from '@/Components/UI/AppCombobox.vue';
import AppFileInput from '@/Components/UI/AppFileInput.vue';

const options = [
    { value: '1', label: 'Actif' },
    { value: '0', label: 'Inactif' },
    { value: '2', label: 'Suspendu', disabled: true },
];

afterEach(() => { document.body.innerHTML = ''; });

describe('AppSelect', () => {
    it('affiche le placeholder puis le libellé sélectionné', async () => {
        const w = mount(AppSelect, { props: { options, placeholder: 'Tous les statuts' }, attachTo: document.body });
        expect(w.text()).toContain('Tous les statuts');
        await w.setProps({ modelValue: '0' });
        expect(w.text()).toContain('Inactif');
    });

    it('ouvre la liste, émet update:modelValue et change au choix', async () => {
        const w = mount(AppSelect, { props: { options }, attachTo: document.body });
        await w.find('button').trigger('click');
        const items = document.body.querySelectorAll('[role="option"] button');
        expect(items).toHaveLength(3);
        (items[0] as HTMLButtonElement).click();
        await flushPromises();
        expect(w.emitted('update:modelValue')![0]).toEqual(['1']);
        expect(w.emitted('change')![0]).toEqual(['1']);
        expect(document.body.querySelector('[role="listbox"]')).toBeNull();
    });

    it('ne permet pas de choisir une option désactivée', async () => {
        const w = mount(AppSelect, { props: { options }, attachTo: document.body });
        await w.find('button').trigger('click');
        (document.body.querySelectorAll('[role="option"] button')[2] as HTMLButtonElement).click();
        await flushPromises();
        expect(w.emitted('update:modelValue')).toBeUndefined();
    });

    it('active la recherche au-delà de 8 options et filtre', async () => {
        const many = Array.from({ length: 12 }, (_, i) => ({ value: String(i), label: `Classe ${i}` }));
        const w = mount(AppSelect, { props: { options: many }, attachTo: document.body });
        await w.find('button').trigger('click');
        await flushPromises();
        const search = document.body.querySelector('input[type="text"]') as HTMLInputElement;
        expect(search).not.toBeNull();
        search.value = 'Classe 11';
        search.dispatchEvent(new Event('input'));
        await flushPromises();
        expect(document.body.querySelectorAll('[role="option"]')).toHaveLength(1);
    });

    it('émet toujours une chaîne (comme un <select> natif)', async () => {
        const w = mount(AppSelect, { props: { options: [{ value: 5, label: 'Cinq' }] }, attachTo: document.body });
        await w.find('button').trigger('click');
        (document.body.querySelector('[role="option"] button') as HTMLButtonElement).click();
        await flushPromises();
        expect(w.emitted('update:modelValue')![0]).toEqual(['5']);
    });
});

describe('AppCheckbox', () => {
    it('bascule en mode booléen', async () => {
        const w = mount(AppCheckbox, { props: { modelValue: false, label: 'Accepter' } });
        await w.find('input').setValue(true);
        expect(w.emitted('update:modelValue')![0]).toEqual([true]);
        expect(w.emitted('change')![0]).toEqual([true]);
    });

    it('gère un tableau de valeurs', async () => {
        const w = mount(AppCheckbox, { props: { modelValue: [1, 2], value: 3 } });
        await w.find('input').setValue(true);
        expect(w.emitted('update:modelValue')![0]).toEqual([[1, 2, 3]]);
        const w2 = mount(AppCheckbox, { props: { modelValue: [1, 2], value: 2 } });
        expect((w2.find('input').element as HTMLInputElement).checked).toBe(true);
        await w2.find('input').setValue(false);
        expect(w2.emitted('update:modelValue')![0]).toEqual([[1]]);
    });

    it('reflète l\'état indéterminé et le mode bare', async () => {
        const w = mount(AppCheckbox, { props: { indeterminate: true, bare: true } });
        await flushPromises();
        expect((w.find('input').element as HTMLInputElement).indeterminate).toBe(true);
        expect(w.element.tagName).toBe('SPAN');
    });
});

describe('AppRadio / AppSwitch / AppTextarea', () => {
    it('radio émet sa valeur', async () => {
        const w = mount(AppRadio, { props: { value: 'a', modelValue: 'b' } });
        await w.find('input').trigger('change');
        expect(w.emitted('update:modelValue')![0]).toEqual(['a']);
    });

    it('switch inverse la valeur', async () => {
        const w = mount(AppSwitch, { props: { modelValue: false } });
        await w.find('button').trigger('click');
        expect(w.emitted('update:modelValue')![0]).toEqual([true]);
        expect(w.find('button').attributes('aria-checked')).toBe('false');
    });

    it('textarea synchronise v-model, label et erreur', async () => {
        const w = mount(AppTextarea, { props: { modelValue: '', label: 'Description', required: true, error: 'Requis' } });
        expect(w.text()).toContain('Description');
        expect(w.text()).toContain('Requis');
        await w.find('textarea').setValue('Bonjour');
        expect(w.emitted('update:modelValue')![0]).toEqual(['Bonjour']);
    });
});

describe('AppCombobox', () => {
    // La liste est téléportée dans <body> : on l'interroge via document.
    const lis = () => Array.from(document.body.querySelectorAll('li'));

    it('propose des suggestions filtrées et accepte la saisie libre', async () => {
        const w = mount(AppCombobox, { props: { modelValue: '', options: ['Cotonou', 'Calavi', 'Parakou'] }, attachTo: document.body });
        await w.find('input').trigger('focus');
        expect(lis()).toHaveLength(3);
        await w.find('input').setValue('Ville libre');
        expect(w.emitted('update:modelValue')![0]).toEqual(['Ville libre']);
        await w.setProps({ modelValue: 'ca' });
        expect(lis().map(l => l.textContent!.trim())).toEqual(['Calavi']);
        document.body.querySelector('li button')!.dispatchEvent(new MouseEvent('mousedown', { bubbles: true, cancelable: true }));
        expect(w.emitted('update:modelValue')!.at(-1)).toEqual(['Calavi']);
        w.unmount();
    });
});

describe('AppFileInput', () => {
    it('émet le fichier choisi (mode simple) et permet de le retirer', async () => {
        const w = mount(AppFileInput, { props: { label: 'Logo' } });
        const file = new File(['x'], 'logo.pdf', { type: 'application/pdf' });
        const input = w.find('input[type="file"]');
        Object.defineProperty(input.element, 'files', { value: [file], configurable: true });
        await input.trigger('change');
        expect(w.emitted('update:modelValue')![0]).toEqual([file]);
        expect(w.emitted('change')![0]).toEqual([[file]]);
        expect(w.text()).toContain('logo.pdf');
        await w.find('li button').trigger('click');
        expect(w.emitted('update:modelValue')!.at(-1)).toEqual([null]);
    });

    it('accumule les fichiers en mode multiple', async () => {
        const w = mount(AppFileInput, { props: { multiple: true } });
        const a = new File(['a'], 'a.txt'), b = new File(['b'], 'b.txt');
        for (const f of [a, b]) {
            const input = w.find('input[type="file"]');
            Object.defineProperty(input.element, 'files', { value: [f], configurable: true });
            await input.trigger('change');
        }
        expect(w.emitted('update:modelValue')!.at(-1)).toEqual([[a, b]]);
    });
});
