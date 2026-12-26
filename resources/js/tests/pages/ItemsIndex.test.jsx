import Index from '@/Pages/Inventory/Items/Index';
import { renderWithI18n } from '@/tests/helpers';
import { router, setPageProps } from '@/tests/inertiaMock';
import { fireEvent, screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const baseProps = {
    app: { name: 'RABT ERP' },
    auth: { user: { id: 1, name: 'Amel', email: 'amel@example.com' }, permissions: [] },
    locale: 'en',
    locales: [{ code: 'en', name: 'English', dir: 'ltr' }],
    flash: {},
};

beforeEach(() => setPageProps(baseProps));

const rows = [
    {
        id: 1,
        code: 'FAB-00001',
        name: 'Velours',
        type: 'fabric',
        unit: 'm',
        can_be_purchased: true,
        can_be_sold: false,
        tracks_stock: true,
        sale_price: '40.000',
        standard_cost: '25.500',
        is_active: true,
    },
    {
        id: 2,
        code: 'SRV-00001',
        name: 'Livraison',
        type: 'service',
        unit: 'pce',
        can_be_purchased: false,
        can_be_sold: true,
        tracks_stock: true,
        sale_price: null,
        standard_cost: '5.000',
        is_active: false,
    },
];

const paginator = (data = rows, extra = {}) => ({
    data,
    from: data.length ? 1 : null,
    to: data.length || null,
    total: data.length,
    prev_page_url: null,
    next_page_url: null,
    ...extra,
});

const page = (props = {}, options = {}) =>
    renderWithI18n(
        <Index
            items={paginator()}
            filters={{ search: '', type: '', show_inactive: false }}
            types={['fabric', 'service']}
            can={{ manage: true, view_costs: true }}
            {...props}
        />,
        options,
    );

describe('Items list', () => {
    it('shows one row per item with its code, name, type and unit', () => {
        page();

        expect(screen.getByText('FAB-00001')).toBeInTheDocument();
        expect(screen.getByText('Velours')).toBeInTheDocument();
        expect(screen.getByText('SRV-00001')).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Fabric' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Service' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'pce' })).toBeInTheDocument();
    });

    it('marks what can be purchased or sold and whether the item is in use', () => {
        page();

        expect(screen.getAllByText('Purchase')).toHaveLength(1);
        expect(screen.getAllByText('Sale').length).toBeGreaterThanOrEqual(1);
        expect(screen.getByText('Active')).toBeInTheDocument();
        expect(screen.getByText('Inactive')).toBeInTheDocument();
    });

    it('shows prices, and a dash when a price is unknown', () => {
        page();

        expect(screen.getByRole('cell', { name: '40.000' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: '—' })).toBeInTheDocument();
    });

    it('shows the standard cost only to those who may see it', () => {
        const { unmount } = page();
        expect(screen.getByRole('columnheader', { name: 'Standard cost' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: '25.500' })).toBeInTheDocument();
        unmount();

        page({
            can: { manage: true, view_costs: false },
            items: paginator(rows.map(({ standard_cost, ...row }) => row)),
        });
        expect(screen.queryByRole('columnheader', { name: 'Standard cost' })).toBeNull();
        expect(screen.queryByText('25.500')).toBeNull();
    });

    it('offers to add and edit only to those who may manage items', () => {
        const { unmount } = page();
        expect(screen.getByRole('link', { name: 'Add item' })).toHaveAttribute('href', 'url:inventory.items.create');
        expect(screen.getAllByRole('link', { name: 'Edit' })).toHaveLength(2);
        unmount();

        page({ can: { manage: false, view_costs: false } });
        expect(screen.queryByRole('link', { name: 'Add item' })).toBeNull();
        expect(screen.queryByRole('link', { name: 'Edit' })).toBeNull();
    });

    it('says so when there is no item', () => {
        page({ items: paginator([]) });

        expect(screen.getByText('No items found.')).toBeInTheDocument();
    });

    it('translates the interface', () => {
        page({}, { dictionary: { Items: 'Articles', 'Add item': 'Ajouter un article', Fabric: 'Tissu' } });

        expect(screen.getAllByText('Articles').length).toBeGreaterThan(0);
        expect(screen.getByRole('link', { name: 'Ajouter un article' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Tissu' })).toBeInTheDocument();
    });
});

describe('Items list: filters', () => {
    const lastCall = () => router.get.mock.calls.at(-1);

    it('starts with the filters of the address', () => {
        page({ filters: { search: 'vel', type: 'fabric', show_inactive: true } });

        expect(screen.getByPlaceholderText('Search by code or name')).toHaveValue('vel');
        expect(screen.getByLabelText('Type')).toHaveValue('fabric');
        expect(screen.getByLabelText('Show inactive items')).toBeChecked();
    });

    it('searches when the form is sent', () => {
        page();

        fireEvent.change(screen.getByPlaceholderText('Search by code or name'), { target: { value: '  velours ' } });
        fireEvent.click(screen.getByRole('button', { name: 'Filter' }));

        expect(lastCall()).toEqual([
            'url:inventory.items.index',
            { search: 'velours' },
            { preserveState: true, preserveScroll: true, replace: true },
        ]);
    });

    it('filters by type at once', () => {
        page();

        fireEvent.change(screen.getByLabelText('Type'), { target: { value: 'service' } });

        expect(lastCall()[1]).toEqual({ type: 'service' });
    });

    it('shows or hides the inactive items at once', () => {
        page();

        fireEvent.click(screen.getByLabelText('Show inactive items'));

        expect(lastCall()[1]).toEqual({ show_inactive: 1 });
    });

    it('combines the filters and leaves out the empty ones', () => {
        page({ filters: { search: 'vel', type: '', show_inactive: false } });

        fireEvent.change(screen.getByLabelText('Type'), { target: { value: 'fabric' } });

        expect(lastCall()[1]).toEqual({ search: 'vel', type: 'fabric' });
    });

    it('clears everything with Reset', () => {
        page({ filters: { search: 'vel', type: 'fabric', show_inactive: true } });

        fireEvent.click(screen.getByRole('button', { name: 'Reset' }));

        expect(lastCall()[1]).toEqual({});
        expect(screen.getByPlaceholderText('Search by code or name')).toHaveValue('');
    });
});

describe('Items list: paging', () => {
    it('shows the range and the way to the next page', () => {
        page({ items: paginator(rows, { from: 1, to: 25, total: 60, next_page_url: '/inventory/items?page=2' }) });

        expect(screen.getByText('Showing 1 to 25 of 60')).toBeInTheDocument();

        const nav = screen.getByRole('navigation', { name: 'pagination' });

        expect(within(nav).getByRole('link', { name: 'Next' })).toHaveAttribute('href', '/inventory/items?page=2');
        expect(within(nav).queryByRole('link', { name: 'Previous' })).toBeNull();
    });
});
