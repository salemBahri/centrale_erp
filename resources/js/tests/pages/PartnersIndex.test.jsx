import Index from '@/Pages/Partners/Index';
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

const rows = [
    { id: 1, code: 'CLI-00001', name: 'Ben Salah SARL', kind: 'company', phone: '+216 71 000 111', email: 'a@b.tn', city: 'Tunis', is_active: true },
    { id: 2, code: 'CLI-00002', name: 'Salma Trabelsi', kind: 'individual', phone: null, email: null, city: null, is_active: false },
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
            type="customer"
            parties={paginator()}
            filters={{ search: '', kind: '', show_inactive: false }}
            kinds={['company', 'individual']}
            can={{ manage: true }}
            {...props}
        />,
        options,
    );

describe('Customers list', () => {
    it('shows one row per customer with its code, name, kind, phone and city', () => {
        page();

        expect(screen.getByRole('cell', { name: 'CLI-00001' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Ben Salah SARL' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Company' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Individual' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: '+216 71 000 111' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Tunis' })).toBeInTheDocument();
    });

    it('shows a dash for what is not known', () => {
        page();

        expect(screen.getAllByRole('cell', { name: '—' })).toHaveLength(2);
    });

    it('shows whether each one is in use', () => {
        page();

        expect(screen.getByText('Active')).toBeInTheDocument();
        expect(screen.getByText('Inactive')).toBeInTheDocument();
    });

    it('names the list and what can be added', () => {
        page();

        expect(screen.getAllByText('Customers').length).toBeGreaterThan(0);
        expect(screen.getByRole('link', { name: 'Add customer' })).toHaveAttribute('href', 'url:customers.create');
        expect(screen.getByLabelText('Show inactive customers')).toBeInTheDocument();
        expect(screen.getAllByRole('link', { name: 'Edit' })[0]).toHaveAttribute('href', 'url:customers.edit');
    });

    it('does not offer to add or edit to those who may not manage', () => {
        page({ can: { manage: false } });

        expect(screen.queryByRole('link', { name: 'Add customer' })).toBeNull();
        expect(screen.queryByRole('link', { name: 'Edit' })).toBeNull();
    });

    it('says so when there is none', () => {
        page({ parties: paginator([]) });

        expect(screen.getByText('No customers found.')).toBeInTheDocument();
    });

    it('shows the range and the way to the next page', () => {
        page({ parties: paginator(rows, { from: 1, to: 25, total: 60, next_page_url: '/customers?page=2' }) });

        expect(screen.getByText('Showing 1 to 25 of 60')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Next' })).toHaveAttribute('href', '/customers?page=2');
    });
});

describe('Suppliers list', () => {
    it('uses its own names and routes', () => {
        page({ type: 'supplier' });

        expect(screen.getAllByText('Suppliers').length).toBeGreaterThan(0);
        expect(screen.getByRole('link', { name: 'Add supplier' })).toHaveAttribute('href', 'url:suppliers.create');
        expect(screen.getByLabelText('Show inactive suppliers')).toBeInTheDocument();
        expect(screen.getAllByRole('link', { name: 'Edit' })[0]).toHaveAttribute('href', 'url:suppliers.edit');
    });

    it('says so when there is none', () => {
        page({ type: 'supplier', parties: paginator([]) });

        expect(screen.getByText('No suppliers found.')).toBeInTheDocument();
    });

    it('is translated', () => {
        page({ type: 'supplier' }, { dictionary: { Suppliers: 'Fournisseurs', 'Add supplier': 'Ajouter un fournisseur', Company: 'Société' } });

        expect(screen.getAllByText('Fournisseurs').length).toBeGreaterThan(0);
        expect(screen.getByRole('link', { name: 'Ajouter un fournisseur' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Société' })).toBeInTheDocument();
    });
});

describe('Parties list: filters', () => {
    const lastCall = () => router.get.mock.calls.at(-1);

    it('starts with the filters of the address', () => {
        page({ filters: { search: 'ben', kind: 'company', show_inactive: true } });

        expect(screen.getByPlaceholderText('Search by code, name, phone, email or tax ID')).toHaveValue('ben');
        expect(screen.getByLabelText('Kind')).toHaveValue('company');
        expect(screen.getByLabelText('Show inactive customers')).toBeChecked();
    });

    it('searches when the form is sent, on the route of its list', () => {
        page({ type: 'supplier' });

        fireEvent.change(screen.getByPlaceholderText('Search by code, name, phone, email or tax ID'), { target: { value: ' ben ' } });
        fireEvent.click(screen.getByRole('button', { name: 'Filter' }));

        expect(lastCall()).toEqual([
            'url:suppliers.index',
            { search: 'ben' },
            { preserveState: true, preserveScroll: true, replace: true },
        ]);
    });

    it('filters by kind and by activity at once', () => {
        page();

        fireEvent.change(screen.getByLabelText('Kind'), { target: { value: 'individual' } });
        expect(lastCall()[1]).toEqual({ kind: 'individual' });

        fireEvent.click(screen.getByLabelText('Show inactive customers'));
        expect(lastCall()[1]).toEqual({ kind: 'individual', show_inactive: 1 });
    });

    it('clears everything with Reset', () => {
        page({ filters: { search: 'ben', kind: 'company', show_inactive: true } });

        fireEvent.click(screen.getByRole('button', { name: 'Reset' }));

        expect(lastCall()[1]).toEqual({});
    });
});
