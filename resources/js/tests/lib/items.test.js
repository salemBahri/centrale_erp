import { navigation } from '@/config/navigation';
import { cleanFilters, typeLabels } from '@/lib/items';
import { visibleGroups } from '@/lib/navigation';
import { describe, expect, it } from 'vitest';

describe('cleanFilters', () => {
    it('keeps only what is set', () => {
        expect(cleanFilters({ search: '', type: '', show_inactive: false })).toEqual({});
        expect(cleanFilters({ search: '  vel  ', type: 'fabric', show_inactive: true })).toEqual({
            search: 'vel',
            type: 'fabric',
            show_inactive: 1,
        });
    });

    it('ignores a search made of spaces', () => {
        expect(cleanFilters({ search: '   ', type: '', show_inactive: false })).toEqual({});
    });
});

describe('typeLabels', () => {
    it('names the eight types', () => {
        expect(Object.keys(typeLabels)).toEqual([
            'raw_material',
            'fabric',
            'foam',
            'accessory',
            'packaging',
            'semi_finished',
            'finished_product',
            'service',
        ]);
    });
});

describe('the inventory entry of the sidebar', () => {
    const find = (groups) => groups.flatMap((g) => g.items).find((i) => i.key === 'items');

    it('leads to the item list and marks every item page as current', () => {
        const items = find(navigation);

        expect(items).toMatchObject({
            route: 'inventory.items.index',
            match: 'inventory.items.*',
            permission: 'items.view',
        });
    });

    it('is shown to those who may look at items only', () => {
        expect(find(visibleGroups(navigation, []))).toBeUndefined();
        expect(find(visibleGroups(navigation, ['items.view']))).toBeDefined();
    });
});
