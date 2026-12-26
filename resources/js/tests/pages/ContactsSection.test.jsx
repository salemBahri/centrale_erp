import ContactsSection from '@/Pages/Partners/Partials/ContactsSection';
import { renderWithI18n } from '@/tests/helpers';
import { formState, setFormErrors } from '@/tests/inertiaMock';
import { fireEvent, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const party = { id: 12, code: 'CLI-00012' };

const contacts = [
    { id: 1, name: 'Salma', role: 'Achats', phone: '+216 71 000 111', email: 's@ben.tn', is_active: true },
    { id: 2, name: 'Karim', role: null, phone: null, email: null, is_active: false },
];

const section = (props = {}, options = {}) =>
    renderWithI18n(<ContactsSection type="customer" party={party} contacts={contacts} {...props} />, options);

describe('Contacts', () => {
    it('lists the people with what is known about them', () => {
        section();

        expect(screen.getByText('Salma')).toBeInTheDocument();
        expect(screen.getByText('Achats · +216 71 000 111 · s@ben.tn')).toBeInTheDocument();
        expect(screen.getByText('Karim')).toBeInTheDocument();
    });

    it('marks a person who has left', () => {
        section();

        expect(screen.getAllByText('Inactive')).toHaveLength(1);
    });

    it('says so when there is nobody yet', () => {
        section({ contacts: [] });

        expect(screen.getByText('No contacts yet.')).toBeInTheDocument();
    });

    it('is translated', () => {
        section({ contacts: [] }, { dictionary: { Contacts: 'Contacts', 'Add contact': 'Ajouter un contact', 'No contacts yet.': 'Aucun contact.' } });

        expect(screen.getByRole('button', { name: 'Ajouter un contact' })).toBeInTheDocument();
        expect(screen.getByText('Aucun contact.')).toBeInTheDocument();
    });
});

describe('Contacts: adding', () => {
    it('opens a form that asks for a name and offers the rest', () => {
        section();

        expect(screen.queryByLabelText('Name *')).toBeNull();

        fireEvent.click(screen.getByRole('button', { name: 'Add contact' }));

        expect(screen.getByLabelText('Name *')).toBeInTheDocument();
        expect(screen.getByLabelText('Role')).toBeInTheDocument();
        expect(screen.getByLabelText('Phone')).toBeInTheDocument();
        expect(screen.getByLabelText('Email')).toBeInTheDocument();
        expect(screen.queryByLabelText('Active')).toBeNull();
        expect(screen.queryByRole('button', { name: 'Add contact' })).toBeNull();
    });

    it('sends the new contact to the contacts route of the list', () => {
        section();

        fireEvent.click(screen.getByRole('button', { name: 'Add contact' }));
        fireEvent.change(screen.getByLabelText('Name *'), { target: { value: 'Nadia' } });
        fireEvent.change(screen.getByLabelText('Role'), { target: { value: 'Direction' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('post');
        expect(url).toBe('url:customers.contacts.store');
        expect(data).toMatchObject({ name: 'Nadia', role: 'Direction' });
    });

    it('uses the suppliers route for a supplier', () => {
        section({ type: 'supplier' });

        fireEvent.click(screen.getByRole('button', { name: 'Add contact' }));
        fireEvent.change(screen.getByLabelText('Name *'), { target: { value: 'Nadia' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        expect(formState.submitted[0].url).toBe('url:suppliers.contacts.store');
    });

    it('closes the form without sending anything when cancelled', () => {
        section();

        fireEvent.click(screen.getByRole('button', { name: 'Add contact' }));
        fireEvent.click(screen.getByRole('button', { name: 'Cancel' }));

        expect(screen.queryByLabelText('Name *')).toBeNull();
        expect(screen.getByRole('button', { name: 'Add contact' })).toBeInTheDocument();
        expect(formState.submitted).toHaveLength(0);
    });

    it('shows the errors the server found', () => {
        setFormErrors({ name: 'Enter a name of up to 150 characters.', email: 'Enter a valid email address.', form: 'Refused.' });

        section();
        fireEvent.click(screen.getByRole('button', { name: 'Add contact' }));

        expect(screen.getByText('Enter a name of up to 150 characters.')).toBeInTheDocument();
        expect(screen.getByText('Enter a valid email address.')).toBeInTheDocument();
        expect(screen.getByRole('alert')).toHaveTextContent('Refused.');
    });
});

describe('Contacts: changing', () => {
    it('opens a form with what the person has, and a switch for those who have left', () => {
        section();

        fireEvent.click(screen.getByRole('button', { name: 'Edit Salma' }));

        expect(screen.getByLabelText('Name *')).toHaveValue('Salma');
        expect(screen.getByLabelText('Role')).toHaveValue('Achats');
        expect(screen.getByLabelText('Active')).toBeChecked();
    });

    it('sends the changes to the update route of the list', () => {
        section({ type: 'supplier' });

        fireEvent.click(screen.getByRole('button', { name: 'Edit Karim' }));
        fireEvent.click(screen.getByLabelText('Active'));
        fireEvent.change(screen.getByLabelText('Name *'), { target: { value: 'Karim B.' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('put');
        expect(url).toBe('url:suppliers.contacts.update');
        expect(data).toMatchObject({ name: 'Karim B.', is_active: true });
    });

    it('goes back to the list when cancelled', () => {
        section();

        fireEvent.click(screen.getByRole('button', { name: 'Edit Salma' }));
        fireEvent.click(screen.getByRole('button', { name: 'Cancel' }));

        expect(screen.queryByLabelText('Name *')).toBeNull();
        expect(screen.getByText('Salma')).toBeInTheDocument();
    });
});
