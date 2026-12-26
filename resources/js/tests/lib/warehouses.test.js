import { navigation } from '@/config/navigation';
import { visibleGroups } from '@/lib/navigation';
import { cleanWarehouseFilters, kindHints, kindLabels } from '@/lib/warehouses';
import { describe, expect, it } from 'vitest';

describe('cleanWarehouseFilters', () => {
    it('keeps only what is set', () => {
        expect(cleanWarehouseFilters({ search: '', kind: '', show_inactive: false })).toEqual({});
        expect(cleanWarehouseFilters({ search: ' dep ', kind: 'company', show_inactive: true })).toEqual({
            search: 'dep',
            kind: 'company',
            show_inactive: 1,
        });
        expect(cleanWarehouseFilters({ search: '   ', kind: '', show_inactive: false })).toEqual({});
    });
});

describe('kinds', () => {
    it('are named and explained, the same three', () => {
        expect(Object.keys(kindLabels)).toEqual(['company', 'customer_goods', 'quarantine']);
        expect(Object.keys(kindHints)).toEqual(Object.keys(kindLabels));
    });
});

describe('the warehouses entry of the sidebar', () => {
    const find = (groups) => groups.flatMap((g) => g.items).find((i) => i.key === 'warehouses');

    it('leads to the warehouse list and marks every warehouse page as current', () => {
        expect(find(navigation)).toMatchObject({
            route: 'inventory.warehouses.index',
            match: 'inventory.warehouses.*',
            permission: 'warehouses.view',
        });
    });

    it('is shown to those who may look at warehouses only', () => {
        expect(find(visibleGroups(navigation, []))).toBeUndefined();
        expect(find(visibleGroups(navigation, ['warehouses.view']))).toBeDefined();
    });
});
