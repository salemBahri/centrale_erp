import { navigation } from '@/config/navigation';
import { visibleGroups } from '@/lib/navigation';
import { cleanPartyFilters, kindLabels, partyTexts, routePrefix } from '@/lib/partners';
import { describe, expect, it } from 'vitest';

describe('cleanPartyFilters', () => {
    it('keeps only what is set', () => {
        expect(cleanPartyFilters({ search: '', kind: '', show_inactive: false })).toEqual({});
        expect(cleanPartyFilters({ search: ' ben ', kind: 'company', show_inactive: true })).toEqual({
            search: 'ben',
            kind: 'company',
            show_inactive: 1,
        });
        expect(cleanPartyFilters({ search: '   ', kind: '', show_inactive: false })).toEqual({});
    });
});

describe('the two lists', () => {
    it('have their own route prefix and the same set of texts', () => {
        expect(routePrefix).toEqual({ customer: 'customers', supplier: 'suppliers' });
        expect(Object.keys(partyTexts.customer)).toEqual(Object.keys(partyTexts.supplier));
        expect(Object.keys(kindLabels)).toEqual(['company', 'individual', 'architect', 'shop']);
    });
});

describe('the customers and suppliers entries of the sidebar', () => {
    const find = (groups, key) => groups.flatMap((g) => g.items).find((i) => i.key === key);

    it('lead to the lists and mark every page of a list as current', () => {
        expect(find(navigation, 'customers')).toMatchObject({ route: 'customers.index', match: 'customers.*', permission: 'customers.view' });
        expect(find(navigation, 'suppliers')).toMatchObject({ route: 'suppliers.index', match: 'suppliers.*', permission: 'suppliers.view' });
    });

    it('are shown to those who may look at them only', () => {
        expect(find(visibleGroups(navigation, []), 'customers')).toBeUndefined();
        expect(find(visibleGroups(navigation, ['customers.view']), 'customers')).toBeDefined();
        expect(find(visibleGroups(navigation, ['customers.view']), 'suppliers')).toBeUndefined();
        expect(find(visibleGroups(navigation, ['suppliers.view']), 'suppliers')).toBeDefined();
    });
});
