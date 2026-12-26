import Index from '@/Pages/Inventory/Units/Index';
import { renderWithI18n } from '@/tests/helpers';
import { router, setPageProps } from '@/tests/inertiaMock';
import { fireEvent, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

beforeEach(() =>
    setPageProps({
        app: { name: 'RABT ERP' },
        auth: { user: { id: 1, name: 'Amel', email: 'amel@example.com' }, permissions: [] },
        locale: 'en',
        locales: [{ code: 'en', name: 'English', dir: 'ltr' }],
        flash: {},
    }),
);

const units = [
    { id: 1, code: 'm', symbol: 'm', name: 'Metre', category: 'length', factor_to_base: '1', is_base: true, is_active: true, used_by: 3 },
    { id: 2, code: 'cm', symbol: 'cm', name: 'Centimetre', category: 'length', factor_to_base: '0.01', is_base: false, is_active: true, used_by: 0 },
    { id: 3, code: 'yd', symbol: 'yd', name: 'Yard', category: 'length', factor_to_base: '0.9144', is_base: false, is_active: false, used_by: 0 },
];

const page = (props = {}, options = {}) =>
    renderWithI18n(
        <Index
            units={units}
            filters={{ search: '', category: '', show_inactive: false }}
            categories={[{ value: 'length', base: 'm' }, { value: 'mass', base: 'kg' }]}
            can={{ manage: true }}
            {...props}
        />,
        options,
    );

describe('Units list', () => {
    it('shows one row per unit with its code, symbol, name and category', () => {
        page();

        expect(screen.getByRole('cell', { name: 'Centimetre' })).toBeInTheDocument();
        expect(screen.getAllByRole('cell', { name: 'cm' })).toHaveLength(2); // the code and the symbol
        expect(screen.getAllByRole('cell', { name: 'Length' })).toHaveLength(3);
    });

    it('shows the factor, and "Base unit" instead of the factor for a base unit', () => {
        page();

        expect(screen.getByRole('cell', { name: '0.01' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: '0.9144' })).toBeInTheDocument();
        expect(screen.getByText('Base unit')).toBeInTheDocument();
    });

    it('shows how many items use each unit and whether it is in use', () => {
        page();

        expect(screen.getByRole('cell', { name: '3' })).toBeInTheDocument();
        expect(screen.getAllByText('Active')).toHaveLength(2);
        expect(screen.getByText('Inactive')).toBeInTheDocument();
    });

    it('offers to add and edit only to those who may manage units', () => {
        const { unmount } = page();
        expect(screen.getByRole('link', { name: 'Add unit' })).toHaveAttribute('href', 'url:inventory.units.create');
        expect(screen.getAllByRole('link', { name: 'Edit' })).toHaveLength(3);
        unmount();

        page({ can: { manage: false } });
        expect(screen.queryByRole('link', { name: 'Add unit' })).toBeNull();
        expect(screen.queryByRole('link', { name: 'Edit' })).toBeNull();
    });

    it('says so when there is no unit', () => {
        page({ units: [] });

        expect(screen.getByText('No units found.')).toBeInTheDocument();
    });

    it('translates the interface', () => {
        page({}, { dictionary: { Units: 'Unités', Length: 'Longueur', 'Base unit': 'Unité de base' } });

        expect(screen.getAllByText('Unités').length).toBeGreaterThan(0);
        expect(screen.getAllByRole('cell', { name: 'Longueur' })).toHaveLength(3);
        expect(screen.getByText('Unité de base')).toBeInTheDocument();
    });
});

describe('Units list: filters', () => {
    const lastCall = () => router.get.mock.calls.at(-1);

    it('starts with the filters of the address', () => {
        page({ filters: { search: 'cm', category: 'length', show_inactive: true } });

        expect(screen.getByPlaceholderText('Search by code, symbol or name')).toHaveValue('cm');
        expect(screen.getByLabelText('Category')).toHaveValue('length');
        expect(screen.getByLabelText('Show inactive units')).toBeChecked();
    });

    it('searches when the form is sent', () => {
        page();

        fireEvent.change(screen.getByPlaceholderText('Search by code, symbol or name'), { target: { value: ' metre ' } });
        fireEvent.click(screen.getByRole('button', { name: 'Filter' }));

        expect(lastCall()).toEqual([
            'url:inventory.units.index',
            { search: 'metre' },
            { preserveState: true, preserveScroll: true, replace: true },
        ]);
    });

    it('filters by category and by activity at once', () => {
        page();

        fireEvent.change(screen.getByLabelText('Category'), { target: { value: 'mass' } });
        expect(lastCall()[1]).toEqual({ category: 'mass' });

        fireEvent.click(screen.getByLabelText('Show inactive units'));
        expect(lastCall()[1]).toEqual({ category: 'mass', show_inactive: 1 });
    });

    it('clears everything with Reset', () => {
        page({ filters: { search: 'cm', category: 'length', show_inactive: true } });

        fireEvent.click(screen.getByRole('button', { name: 'Reset' }));

        expect(lastCall()[1]).toEqual({});
    });
});
