import PartyForm from '@/Pages/Partners/Partials/PartyForm';
import { renderWithI18n } from '@/tests/helpers';
import { formState, setFormErrors } from '@/tests/inertiaMock';
import { fireEvent, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const customerKinds = ['company', 'individual', 'architect', 'shop'];

const customer = {
    id: 7,
    code: 'CLI-00007',
    name: 'Ben Salah',
    kind: 'architect',
    phone: '+216 71 000 111',
    email: null,
    address_line: null,
    city: null,
    governorate: null,
    country: null,
    tax_id: null,
    notes: null,
    is_active: true,
    sales_channel: 'facebook',
    advance_type: 'fixed',
    advance_value: '12.5',
};

const create = (type = 'customer', kinds = customerKinds) => renderWithI18n(<PartyForm type={type} mode="create" kinds={kinds} />);
const edit = () => renderWithI18n(<PartyForm type="customer" mode="edit" party={customer} kinds={customerKinds} />);

describe('Customer form: kinds and terms', () => {
    it('offers the kinds of a customer', () => {
        create();

        for (const name of ['Company', 'Individual', 'Architect', 'Shop']) {
            expect(screen.getByRole('option', { name })).toBeInTheDocument();
        }
    });

    it('asks how the customer came and what advance is asked by default, but not of a supplier', () => {
        const { unmount } = create();

        expect(screen.getByLabelText('Sales channel')).toBeInTheDocument();
        expect(screen.getByLabelText('Advance terms')).toHaveValue('none');
        expect(screen.getByRole('option', { name: 'WhatsApp' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'Fixed amount' })).toBeInTheDocument();
        unmount();

        create('supplier', ['company', 'individual']);
        expect(screen.queryByLabelText('Sales channel')).toBeNull();
        expect(screen.queryByLabelText('Advance terms')).toBeNull();
    });

    it('asks for the advance value only when there is an advance', () => {
        create();

        expect(screen.queryByLabelText('Advance value')).toBeNull();

        fireEvent.change(screen.getByLabelText('Advance terms'), { target: { value: 'percentage' } });
        expect(screen.getByLabelText('Advance value')).toBeInTheDocument();

        fireEvent.change(screen.getByLabelText('Advance terms'), { target: { value: 'none' } });
        expect(screen.queryByLabelText('Advance value')).toBeNull();
    });

    it('sends the terms to the store route', () => {
        create();

        fireEvent.change(screen.getByLabelText('Name *'), { target: { value: 'Ben Salah' } });
        fireEvent.change(screen.getByLabelText('Kind *'), { target: { value: 'shop' } });
        fireEvent.change(screen.getByLabelText('Sales channel'), { target: { value: 'whatsapp' } });
        fireEvent.change(screen.getByLabelText('Advance terms'), { target: { value: 'percentage' } });
        fireEvent.change(screen.getByLabelText('Advance value'), { target: { value: '30' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('post');
        expect(url).toBe('url:customers.store');
        expect(data).toMatchObject({ kind: 'shop', sales_channel: 'whatsapp', advance_type: 'percentage', advance_value: '30', confirm_duplicate: false });
    });

    it('starts with the terms the customer has', () => {
        edit();

        expect(screen.getByLabelText('Kind *')).toHaveValue('architect');
        expect(screen.getByLabelText('Sales channel')).toHaveValue('facebook');
        expect(screen.getByLabelText('Advance terms')).toHaveValue('fixed');
        expect(screen.getByLabelText('Advance value')).toHaveValue('12.5');
    });

    it('shows the errors of the terms', () => {
        setFormErrors({ advance_value: 'Enter a percentage between 0 and 100.', sales_channel: 'Choose a sales channel.' });

        create();

        fireEvent.change(screen.getByLabelText('Advance terms'), { target: { value: 'percentage' } });

        expect(screen.getByText('Enter a percentage between 0 and 100.')).toBeInTheDocument();
        expect(screen.getByText('Choose a sales channel.')).toBeInTheDocument();
    });
});

describe('Customer form: duplicate warning', () => {
    it('shows no warning to start with', () => {
        create();

        expect(screen.queryByRole('button', { name: 'Save anyway' })).toBeNull();
    });

    it('shows the warning and sends the answer "save anyway"', () => {
        setFormErrors({ duplicate: 'Another customer already has the same phone or tax ID: CLI-00003 Ben Ali.' });

        create();

        expect(screen.getByRole('alert')).toHaveTextContent('CLI-00003 Ben Ali');

        fireEvent.change(screen.getByLabelText('Name *'), { target: { value: 'Ben Salah' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save anyway' }));

        expect(formState.submitted).toHaveLength(1);
        expect(formState.submitted[0].url).toBe('url:customers.store');
        expect(formState.submitted[0].data.confirm_duplicate).toBe(true);
    });

    it('does not send anything until the answer is given', () => {
        setFormErrors({ duplicate: 'Another customer already has the same phone or tax ID: CLI-00003 Ben Ali.' });

        create();

        expect(formState.submitted).toHaveLength(0);

        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        expect(formState.submitted).toHaveLength(1);
        expect(formState.submitted[0].data.confirm_duplicate).toBe(false);
    });
});
