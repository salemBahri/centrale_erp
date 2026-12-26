import AddressesSection from '@/Pages/Partners/Partials/AddressesSection';
import { renderWithI18n } from '@/tests/helpers';
import { formState, setFormErrors } from '@/tests/inertiaMock';
import { fireEvent, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const party = { id: 7, code: 'CLI-00007' };

const addresses = [
    { id: 1, kind: 'billing', label: 'Head office', address_line: '12 rue de Carthage', city: 'Tunis', governorate: null, country: 'TN', is_default: true, is_active: true },
    { id: 2, kind: 'delivery', label: null, address_line: 'Zone industrielle', city: 'Sfax', governorate: null, country: null, is_default: false, is_active: false },
];

const page = (list = addresses) => renderWithI18n(<AddressesSection party={party} addresses={list} />);

describe('Addresses of a customer', () => {
    it('lists each address with its kind, default mark and status', () => {
        page();

        expect(screen.getByRole('heading', { name: 'Addresses' })).toBeInTheDocument();
        expect(screen.getByText(/Billing/)).toBeInTheDocument();
        expect(screen.getByText('12 rue de Carthage, Tunis, TN')).toBeInTheDocument();
        expect(screen.getByText('Default')).toBeInTheDocument();
        expect(screen.getByText('Inactive')).toBeInTheDocument();
    });

    it('says so when there is none', () => {
        page([]);

        expect(screen.getByText('No addresses yet.')).toBeInTheDocument();
    });

    it('adds an address through the store route of the customer', () => {
        page([]);

        fireEvent.click(screen.getByRole('button', { name: 'Add address' }));
        fireEvent.change(screen.getByLabelText('Address kind *'), { target: { value: 'billing' } });
        fireEvent.change(screen.getByLabelText('Address *'), { target: { value: '5 avenue Bourguiba' } });
        fireEvent.click(screen.getByLabelText('Default address'));
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('post');
        expect(url).toBe('url:customers.addresses.store');
        expect(data).toMatchObject({ kind: 'billing', address_line: '5 avenue Bourguiba', is_default: true });
    });

    it('changes an address through the update route', () => {
        page();

        fireEvent.click(screen.getByRole('button', { name: 'Edit 12 rue de Carthage' }));

        expect(screen.getByLabelText('Address *')).toHaveValue('12 rue de Carthage');

        fireEvent.change(screen.getByLabelText('Address *'), { target: { value: '14 rue de Carthage' } });
        fireEvent.click(screen.getByLabelText('Active'));
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('put');
        expect(url).toBe('url:customers.addresses.update');
        expect(data).toMatchObject({ address_line: '14 rue de Carthage', is_active: false });
    });

    it('shows the errors the server found', () => {
        setFormErrors({ address_line: 'Enter the address (up to 150 characters).', kind: 'Choose billing or delivery.' });

        page([]);
        fireEvent.click(screen.getByRole('button', { name: 'Add address' }));

        expect(screen.getByText('Enter the address (up to 150 characters).')).toBeInTheDocument();
        expect(screen.getByText('Choose billing or delivery.')).toBeInTheDocument();
    });

    it('closes the form with Cancel', () => {
        page([]);

        fireEvent.click(screen.getByRole('button', { name: 'Add address' }));
        fireEvent.click(screen.getByRole('button', { name: 'Cancel' }));

        expect(screen.queryByLabelText('Address *')).toBeNull();
    });
});
