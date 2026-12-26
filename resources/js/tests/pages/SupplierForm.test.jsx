import PartyForm from '@/Pages/Partners/Partials/PartyForm';
import { renderWithI18n } from '@/tests/helpers';
import { formState } from '@/tests/inertiaMock';
import { fireEvent, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

describe('Supplier form: payment terms', () => {
    it('asks for the payment terms of a supplier, not of a customer', () => {
        const { unmount } = renderWithI18n(<PartyForm type="supplier" mode="create" kinds={['company', 'individual']} />);

        expect(screen.getByLabelText('Payment terms')).toBeInTheDocument();
        unmount();

        renderWithI18n(<PartyForm type="customer" mode="create" kinds={['company', 'individual', 'architect', 'shop']} />);
        expect(screen.queryByLabelText('Payment terms')).toBeNull();
    });

    it('sends the payment terms to the store route', () => {
        renderWithI18n(<PartyForm type="supplier" mode="create" kinds={['company', 'individual']} />);

        fireEvent.change(screen.getByLabelText('Name *'), { target: { value: 'Metal Tunisie' } });
        fireEvent.change(screen.getByLabelText('Payment terms'), { target: { value: '30 days end of month' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        expect(formState.submitted[0].url).toBe('url:suppliers.store');
        expect(formState.submitted[0].data).toMatchObject({ payment_terms: '30 days end of month' });
    });

    it('starts with the terms the supplier has', () => {
        const party = { id: 5, code: 'SUP-00005', name: 'Metal Tunisie', kind: 'company', is_active: true, payment_terms: 'Cash' };

        renderWithI18n(<PartyForm type="supplier" mode="edit" party={party} kinds={['company', 'individual']} />);

        expect(screen.getByLabelText('Payment terms')).toHaveValue('Cash');
    });
});
