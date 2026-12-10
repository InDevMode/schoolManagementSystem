import { describe, it, expect, vi } from 'vitest';

const page = { props: {} as any };
vi.mock('@inertiajs/vue3', () => ({ usePage: () => page }));

import { useCan } from '@/Composables/useCan';

const setUser = (user: any) => { page.props = { auth: { user } }; };

describe('useCan', () => {
    it('super admin passe toutes les vérifications', () => {
        setUser({ user_type: 0, permissions: [] });
        const c = useCan();
        expect(c.isSuperAdmin.value).toBe(true);
        expect(c.can('x.y')).toBe(true);
        expect(c.canAll(['a', 'b'])).toBe(true);
    });

    it('vérifie les permissions pour un utilisateur normal', () => {
        setUser({ user_type: 1, permissions: ['view.users', 'edit.users'], roles: ['admin'] });
        const c = useCan();
        expect(c.isAdmin.value).toBe(true);
        expect(c.can('view.users')).toBe(true);
        expect(c.can('delete.users')).toBe(false);
        expect(c.canAny(['delete.users', 'edit.users'])).toBe(true);
        expect(c.canAll(['view.users', 'delete.users'])).toBe(false);
        expect(c.hasRole('admin')).toBe(true);
        expect(c.hasRole('teacher')).toBe(false);
    });

    it('une permission vide ou absente est autorisée', () => {
        setUser({ user_type: 3, permissions: [] });
        const c = useCan();
        expect(c.can()).toBe(true);
        expect(c.can('')).toBe(true);
        expect(c.isAdmin.value).toBe(false);
    });

    it('sans utilisateur connecté, tout est refusé', () => {
        setUser(null);
        const c = useCan();
        expect(c.userType.value).toBe(-1);
        expect(c.can('view.users')).toBe(false);
    });
});
