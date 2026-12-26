import PartyForm from '@/Pages/Partners/Partials/PartyForm';
import { renderWithI18n } from '@/tests/helpers';
import { formState, setFormErrors } from '@/tests/inertiaMock';
import { fireEvent, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const kinds = ['company', 'individual'];

const party = {
    id: 12,
    code: 'CLI-00012',
    name: 'Ben Salah SARL',
    kind: 'company',
    phone: '+216 71 000 111',
    email: 'contact@bensalah.tn',
    address_line: '12 rue de Carthage',
    city: 'Tunis',
    governorate: 'Tunis',
    country: 'TN',
    tax_id: '1234567/A',
    notes: 'Pays comptant.',
    is_active: true,
};

const create = (type = 'customer', options = {}) =>
    renderWithI18n(<PartyForm type={type} mode="create" kinds={kinds} />, options);

const edit = (type = 'customer', override = {}, options = {}) =>
    renderWithI18n(<PartyForm type={type} mode="edit" party={{ ...party, ...override }} kinds={kinds} />, options);

describe('PartyForm: creating', () => {
    it('asks for the name and the kind and offers every other detail', () => {
        create();

        expect(screen.getByLabelText('Name *')).toBeInTheDocument();
        expect(screen.getByLabelText('Kind *')).toHaveValue('company');
        for (const label of ['Phone', 'Email', 'Address', 'City', 'Governorate', 'Country', 'Tax ID', 'Notes']) {
            expect(screen.getByLabelText(label)).toBeInTheDocument();
        }
    });

    it('shows no code and no "Active" switch: the code is given on saving and a new record is active', () => {
        create();

        expect(screen.queryByText('Code')).toBeNull();
        expect(screen.queryByLabelText('Active')).toBeNull();
    });

    it('names the kinds', () => {
        create();

        expect(screen.getByRole('option', { name: 'Company' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'Individual' })).toBeInTheDocument();
    });

    it('writes the phone and the e-mail from left to right and the country as a short code', () => {
        create();

        expect(screen.getByLabelText('Phone')).toHaveAttribute('dir', 'ltr');
        expect(screen.getByLabelText('Email')).toHaveAttribute('dir', 'ltr');
        expect(screen.getByLabelText('Country')).toHaveAttribute('maxlength', '2');
        expect(screen.getByText('Two-letter country code, such as TN.')).toBeInTheDocument();
    });

    it('sends a customer to the customers store route', () => {
        create('customer');

        fireEvent.change(screen.getByLabelText('Name *'), { target: { value: 'Ben Salah' } });
        fireEvent.change(screen.getByLabelText('Kind *'), { target: { value: 'individual' } });
        fireEvent.change(screen.getByLabelText('Phone'), { target: { value: '+216 71 000 111' } });
        fireEvent.change(screen.getByLabelText('Notes'), { target: { value: 'Pays comptant.' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('post');
        expect(url).toBe('url:customers.store');
        expect(data).toMatchObject({ name: 'Ben Salah', kind: 'individual', phone: '+216 71 000 111', notes: 'Pays comptant.' });
    });

    it('sends a supplier to the suppliers store route', () => {
        create('supplier');

        fireEvent.change(screen.getByLabelText('Name *'), { target: { value: 'Tissus du Nord' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        expect(formState.submitted[0].url).toBe('url:suppliers.store');
        expect(screen.getByRole('link', { name: 'Cancel' })).toHaveAttribute('href', 'url:suppliers.index');
    });

    it('shows the errors the server found and a refusal by a rule', () => {
        setFormErrors({
            name: 'Enter a name of up to 150 characters.',
            phone: 'Enter a valid phone number.',
            email: 'Enter a valid email address.',
            country: 'Use a two-letter country code, such as TN.',
            tax_id: 'Use 3 to 30 letters, digits, slash, dot or dash.',
            form: 'The code settings are not valid.',
        });

        create();

        expect(screen.getByText('Enter a name of up to 150 characters.')).toBeInTheDocument();
        expect(screen.getByText('Enter a valid phone number.')).toBeInTheDocument();
        expect(screen.getByText('Enter a valid email address.')).toBeInTheDocument();
        expect(screen.getByText('Use a two-letter country code, such as TN.')).toBeInTheDocument();
        expect(screen.getByText('Use 3 to 30 letters, digits, slash, dot or dash.')).toBeInTheDocument();
        expect(screen.getByRole('alert')).toHaveTextContent('The code settings are not valid.');
    });
});

describe('PartyForm: editing', () => {
    it('shows the code, which cannot change, and starts with what the record has', () => {
        edit();

        expect(screen.getByText('CLI-00012')).toBeInTheDocument();
        expect(screen.getByText('The code is given when the record is saved and never changes.')).toBeInTheDocument();
        expect(screen.getByLabelText('Name *')).toHaveValue('Ben Salah SARL');
        expect(screen.getByLabelText('Phone')).toHaveValue('+216 71 000 111');
        expect(screen.getByLabelText('Country')).toHaveValue('TN');
        expect(screen.getByLabelText('Tax ID')).toHaveValue('1234567/A');
        expect(screen.getByLabelText('Notes')).toHaveValue('Pays comptant.');
        expect(screen.getByLabelText('Active')).toBeChecked();
    });

    it('shows empty details as empty fields', () => {
        edit('customer', { phone: null, email: null, city: null, notes: null });

        expect(screen.getByLabelText('Phone')).toHaveValue('');
        expect(screen.getByLabelText('City')).toHaveValue('');
        expect(screen.getByLabelText('Notes')).toHaveValue('');
    });

    it('sends the changes to the update route of its list', () => {
        edit('supplier');

        fireEvent.change(screen.getByLabelText('Name *'), { target: { value: 'Nouveau nom' } });
        fireEvent.click(screen.getByLabelText('Active'));
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('put');
        expect(url).toBe('url:suppliers.update');
        expect(data).toMatchObject({ name: 'Nouveau nom', is_active: false, tax_id: '1234567/A' });
    });

    it('is translated', () => {
        edit('customer', {}, { dictionary: { Company: 'Société', Phone: 'Téléphone', Save: 'Enregistrer' } });

        expect(screen.getByRole('option', { name: 'Société' })).toBeInTheDocument();
        expect(screen.getByLabelText('Téléphone')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Enregistrer' })).toBeInTheDocument();
    });
});
