import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { getNavForUserType } from '@/Data/navigation';
import { useCan } from '@/Composables/useCan';
import type { NavItem, PageProps } from '@/types';

const collator = new Intl.Collator('fr', { sensitivity: 'base', ignorePunctuation: true });

/** Tri alphabétique (accents ignorés) ; le tableau de bord reste en tête, les séparateurs ne bougent pas. */
function sortNav(items: NavItem[]): NavItem[] {
    const byLabel = (a: NavItem, b: NavItem) => collator.compare(a.label, b.label);
    const isFirst = (i: NavItem) => /dashboard/.test(i.href ?? '') || i.id === 'dashboard';
    const first  = items.filter(isFirst);
    const rest   = items.filter(i => !isFirst(i) && i.type !== 'separator').sort(byLabel)
        .map(i => (i.children ? { ...i, children: [...i.children].sort(byLabel) } : i));
    const seps   = items.filter(i => i.type === 'separator');
    return [...first, ...rest, ...seps];
}

export function useNavigation() {
    const page    = usePage<PageProps>();
    const { can, isSuperAdmin } = useCan();

    const user     = computed(() => page.props.auth?.user ?? null);
    const userType = computed(() => user.value?.user_type ?? -1);

    /** Navigation brute selon le user_type (rôles custom >= 5 → adminNav) */
    const baseNav = computed<NavItem[]>(() => getNavForUserType(userType.value));

    /**
     * Navigation filtrée par permissions.
     * - super_admin (user_type=0) : voit tout sans filtrage
     * - Autres : on filtre chaque item et ses enfants selon can(permission)
     * - Un groupe parent est affiché si AU MOINS UN enfant est visible
     */
    const navItems = computed<NavItem[]>(() => sortNav(filterNav()));

    function filterNav(): NavItem[] {
        if (isSuperAdmin.value) return baseNav.value; // super_admin : tout visible

        return baseNav.value
            .map(item => {
                // Item sans enfants
                if (!item.children) {
                    return can(item.permission) ? item : null;
                }
                // Item avec enfants : filtrer les enfants visibles
                const visibleChildren = item.children.filter(child => can(child.permission));
                if (visibleChildren.length === 0) return null;
                return { ...item, children: visibleChildren };
            })
            .filter((item): item is NavItem => item !== null);
    }

    /** Chemin courant */
    const currentPath = computed<string>(() => {
        try {
            const loc = (page.props as any).ziggy?.location ?? window.location.href;
            return new URL(loc).pathname;
        } catch {
            return window.location.pathname;
        }
    });

    /**
     * Correspondance la plus précise : l'href le plus long qui correspond au chemin
     * (égalité ou préfixe sur une frontière de segment), parmi les items et leurs enfants.
     */
    const matches = (href: string | undefined, path: string) =>
        !!href && (path === href || path.startsWith(href.endsWith('/') ? href : href + '/'));

    const best = computed<{ menu: NavItem; sub: NavItem | null } | null>(() => {
        const path = currentPath.value;
        let found: { menu: NavItem; sub: NavItem | null } | null = null;
        let len = -1;
        for (const item of navItems.value) {
            if (matches(item.href, path) && item.href!.length > len) { found = { menu: item, sub: null }; len = item.href!.length; }
            for (const c of item.children ?? []) {
                if (matches(c.href, path) && c.href!.length > len) { found = { menu: item, sub: c }; len = c.href!.length; }
            }
        }
        return found;
    });

    /** Menu de niveau 1 actif */
    const currentMenu = computed<NavItem | null>(() => best.value?.menu ?? null);

    /** Sous-menu actif */
    const currentSubItem = computed<NavItem | null>(() => best.value?.sub ?? null);

    return { navItems, currentMenu, currentSubItem, user, userType };
}
