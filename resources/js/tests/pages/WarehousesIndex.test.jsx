import Index from '@/Pages/Inventory/Warehouses/Index';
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

const warehouses = [
    { id: 1, code: 'MAIN', name: 'Dépôt principal', kind: 'company', is_active: true, is_default: true },
    { id: 2, code: 'QUA1', name: 'Quarantaine', kind: 'quarantine', is_active: true, is_default: false },
    { id: 3, code: 'OLD1', name: 'Ancien dépôt', kind: 'customer_goods', is_active: false, is_default: false },
];

const kinds = ['company', 'customer_goods', 'quarantine'];

const page = (props = {}, options = {}) =>
    renderWithI18n(
        <Index
            warehouses={warehouses}
            filters={{ search: '', kind: '', show_inactive: false }}
            kinds={kinds}
            can={{ manage: true }}
            {...props}
        />,
        options,
    );

describe('Warehouses list', () => {
    it('shows one row per warehouse with its code, name and kind', () => {
        page();

        expect(screen.getByRole('cell', { name: 'MAIN' })).toBeInTheDocument();
        expect(screen.getByText('Dépôt principal')).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Company stock' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Quarantine' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Customer goods' })).toBeInTheDocument();
    });

    it('marks the default receiving warehouse, and only that one', () => {
        page();

        expect(screen.getAllByText('Default receiving warehouse')).toHaveLength(1);
    });

    it('shows whether each warehouse is in use', () => {
        page();

        expect(screen.getAllByText('Active')).toHaveLength(2);
        expect(screen.getByText('Inactive')).toBeInTheDocument();
    });

    it('offers to add and edit only to those who may manage warehouses', () => {
        const { unmount } = page();
        expect(screen.getByRole('link', { name: 'Add warehouse' })).toHaveAttribute('href', 'url:inventory.warehouses.create');
        expect(screen.getAllByRole('link', { name: 'Edit' })).toHaveLength(3);
        unmount();

        page({ can: { manage: false } });
        expect(screen.queryByRole('link', { name: 'Add warehouse' })).toBeNull();
        expect(screen.queryByRole('link', { name: 'Edit' })).toBeNull();
    });

    it('says so when there is no warehouse', () => {
        page({ warehouses: [] });

        expect(screen.getByText('No warehouses found.')).toBeInTheDocument();
    });

    it('translates the interface', () => {
        page({}, { dictionary: { Warehouses: 'Entrepôts', Quarantine: 'Quarantaine', 'Company stock': 'Stock de la société' } });

        expect(screen.getAllByText('Entrepôts').length).toBeGreaterThan(0);
        expect(screen.getByRole('cell', { name: 'Stock de la société' })).toBeInTheDocument();
    });
});

describe('Warehouses list: filters', () => {
    const lastCall = () => router.get.mock.calls.at(-1);

    it('starts with the filters of the address', () => {
        page({ filters: { search: 'dep', kind: 'company', show_inactive: true } });

        expect(screen.getByPlaceholderText('Search by code or name')).toHaveValue('dep');
        expect(screen.getByLabelText('Kind')).toHaveValue('company');
        expect(screen.getByLabelText('Show inactive warehouses')).toBeChecked();
    });

    it('searches when the form is sent', () => {
        page();

        fireEvent.change(screen.getByPlaceholderText('Search by code or name'), { target: { value: ' depo ' } });
        fireEvent.click(screen.getByRole('button', { name: 'Filter' }));

        expect(lastCall()).toEqual([
            'url:inventory.warehouses.index',
            { search: 'depo' },
            { preserveState: true, preserveScroll: true, replace: true },
        ]);
    });

    it('filters by kind and by activity at once', () => {
        page();

        fireEvent.change(screen.getByLabelText('Kind'), { target: { value: 'quarantine' } });
        expect(lastCall()[1]).toEqual({ kind: 'quarantine' });

        fireEvent.click(screen.getByLabelText('Show inactive warehouses'));
        expect(lastCall()[1]).toEqual({ kind: 'quarantine', show_inactive: 1 });
    });

    it('clears everything with Reset', () => {
        page({ filters: { search: 'dep', kind: 'company', show_inactive: true } });

        fireEvent.click(screen.getByRole('button', { name: 'Reset' }));

        expect(lastCall()[1]).toEqual({});
    });
});
