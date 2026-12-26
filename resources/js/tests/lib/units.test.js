import { navigation } from '@/config/navigation';
import { visibleGroups } from '@/lib/navigation';
import { categoryLabels, cleanUnitFilters } from '@/lib/units';
import { describe, expect, it } from 'vitest';

describe('cleanUnitFilters', () => {
    it('keeps only what is set', () => {
        expect(cleanUnitFilters({ search: '', category: '', show_inactive: false })).toEqual({});
        expect(cleanUnitFilters({ search: '  cm ', category: 'length', show_inactive: true })).toEqual({
            search: 'cm',
            category: 'length',
            show_inactive: 1,
        });
        expect(cleanUnitFilters({ search: '   ', category: '', show_inactive: false })).toEqual({});
    });
});

describe('categoryLabels', () => {
    it('names the five categories', () => {
        expect(Object.keys(categoryLabels)).toEqual(['count', 'length', 'area', 'volume', 'mass']);
    });
});

describe('the units entry of the sidebar', () => {
    const find = (groups) => groups.flatMap((g) => g.items).find((i) => i.key === 'units');

    it('leads to the unit list and marks every unit page as current', () => {
        expect(find(navigation)).toMatchObject({
            route: 'inventory.units.index',
            match: 'inventory.units.*',
            permission: 'units.view',
        });
    });

    it('is shown to those who may look at units only', () => {
        expect(find(visibleGroups(navigation, []))).toBeUndefined();
        expect(find(visibleGroups(navigation, ['units.view']))).toBeDefined();
    });
});
