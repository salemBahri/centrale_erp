import { navigation } from '@/config/navigation';
import { visibleGroups } from '@/lib/navigation';
import { describe, expect, it } from 'vitest';

const groups = [
    {
        key: 'a',
        label: null,
        items: [
            { key: 'open', label: 'Open', route: 'open', permission: null },
            { key: 'sales', label: 'Sales', route: 'sales', permission: 'sales.view' },
        ],
    },
    {
        key: 'b',
        label: 'Stock',
        items: [
            { key: 'stock', label: 'Stock', route: 'stock', permission: 'stock.view' },
        ],
    },
];

describe('visibleGroups', () => {
    it('keeps only the entries without a permission when the user has none', () => {
        const result = visibleGroups(groups, []);

        expect(result).toHaveLength(1);
        expect(result[0].items.map((i) => i.key)).toEqual(['open']);
    });

    it('shows an entry once its permission is held', () => {
        const result = visibleGroups(groups, ['sales.view']);

        expect(result[0].items.map((i) => i.key)).toEqual(['open', 'sales']);
    });

    it('drops a group that has no visible entry and keeps one that has', () => {
        expect(visibleGroups(groups, ['stock.view']).map((g) => g.key)).toEqual(['a', 'b']);
        expect(visibleGroups(groups, []).map((g) => g.key)).toEqual(['a']);
    });

    it('treats a missing permission list as empty', () => {
        expect(visibleGroups(groups)).toHaveLength(1);
    });

    it('does not change its input', () => {
        const copy = structuredClone(groups);

        visibleGroups(groups, ['sales.view']);

        expect(groups).toEqual(copy);
    });
});

describe('navigation config', () => {
    const items = navigation.flatMap((group) => group.items);

    it('has a dashboard entry open to every signed-in user', () => {
        const dashboard = items.find((i) => i.key === 'dashboard');

        expect(dashboard).toMatchObject({ route: 'dashboard', permission: null });
    });

    it('describes every entry completely', () => {
        for (const item of items) {
            expect(typeof item.key).toBe('string');
            expect(typeof item.label).toBe('string');
            expect(typeof item.route).toBe('string');
            expect(item.permission === null || typeof item.permission === 'string').toBe(true);
        }
    });

    it('has unique entry keys', () => {
        const keys = items.map((i) => i.key);

        expect(new Set(keys).size).toBe(keys.length);
    });
});
