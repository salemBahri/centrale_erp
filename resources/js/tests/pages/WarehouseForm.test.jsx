import WarehouseForm from '@/Pages/Inventory/Warehouses/Partials/WarehouseForm';
import { renderWithI18n } from '@/tests/helpers';
import { formState, router, setFormErrors } from '@/tests/inertiaMock';
import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const kinds = ['company', 'customer_goods', 'quarantine'];

const warehouse = {
    id: 4,
    code: 'DEPO2',
    name: 'Dépôt deux',
    kind: 'company',
    is_active: true,
    is_default: false,
    can_be_default: true,
};

const create = (options = {}) => renderWithI18n(<WarehouseForm mode="create" kinds={kinds} />, options);
const edit = (override = {}, options = {}) =>
    renderWithI18n(<WarehouseForm mode="edit" warehouse={{ ...warehouse, ...override }} />, options);

describe('WarehouseForm: creating', () => {
    it('asks for the code, the kind and the name', () => {
        create();

        expect(screen.getByLabelText('Code *')).toBeInTheDocument();
        expect(screen.getByLabelText('Kind *')).toBeInTheDocument();
        expect(screen.getByLabelText('Name *')).toBeInTheDocument();
        expect(screen.queryByLabelText('Active')).toBeNull();
        expect(screen.queryByText('Default receiving warehouse')).toBeNull();
    });

    it('lists the kinds by their names and explains the one chosen', () => {
        create();

        expect(screen.getByRole('option', { name: 'Company stock' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'Customer goods' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'Quarantine' })).toBeInTheDocument();

        fireEvent.change(screen.getByLabelText('Kind *'), { target: { value: 'quarantine' } });

        expect(
            screen.getByText('Company goods held back after a failed incoming check, until a decision is made.'),
        ).toBeInTheDocument();
    });

    it('sends what was typed to the store route', () => {
        create();

        fireEvent.change(screen.getByLabelText('Code *'), { target: { value: 'depo3' } });
        fireEvent.change(screen.getByLabelText('Kind *'), { target: { value: 'company' } });
        fireEvent.change(screen.getByLabelText('Name *'), { target: { value: 'Dépôt trois' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('post');
        expect(url).toBe('url:inventory.warehouses.store');
        expect(data).toMatchObject({ code: 'depo3', kind: 'company', name: 'Dépôt trois' });
    });

    it('shows the errors the server found and a refusal by a rule', () => {
        setFormErrors({
            code: 'This code is already used.',
            kind: 'Choose a kind.',
            name: 'Enter a name of up to 150 characters.',
            form: 'Something refused this.',
        });

        create();

        expect(screen.getByText('This code is already used.')).toBeInTheDocument();
        expect(screen.getByText('Choose a kind.')).toBeInTheDocument();
        expect(screen.getByText('Enter a name of up to 150 characters.')).toBeInTheDocument();
        expect(screen.getByRole('alert')).toHaveTextContent('Something refused this.');
    });
});

describe('WarehouseForm: editing', () => {
    it('shows the code and the kind but does not let them change', () => {
        edit();

        expect(screen.getByText('DEPO2')).toBeInTheDocument();
        expect(screen.getByText('Company stock')).toBeInTheDocument();
        expect(screen.queryByLabelText('Code *')).toBeNull();
        expect(screen.queryByLabelText('Kind *')).toBeNull();
        expect(screen.getByText('The code and the kind cannot be changed once the warehouse exists.')).toBeInTheDocument();
    });

    it('starts with what the warehouse has and sends the changes to the update route', () => {
        edit();

        expect(screen.getByLabelText('Name *')).toHaveValue('Dépôt deux');
        expect(screen.getByLabelText('Active')).toBeChecked();

        fireEvent.change(screen.getByLabelText('Name *'), { target: { value: 'Dépôt 2' } });
        fireEvent.click(screen.getByLabelText('Active'));
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('put');
        expect(url).toBe('url:inventory.warehouses.update');
        expect(data).toMatchObject({ name: 'Dépôt 2', is_active: false });
    });

    it('marks the default warehouse and does not let it be switched off', () => {
        edit({ is_default: true });

        expect(screen.getAllByText('Default receiving warehouse')).toHaveLength(2);
        expect(screen.getByLabelText('Active')).toBeDisabled();
        expect(
            screen.getByText('The default receiving warehouse cannot be switched off. Choose another one first.'),
        ).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Make default' })).toBeNull();
    });

    it('asks before making a warehouse the default, then does it', async () => {
        edit();

        fireEvent.click(screen.getByRole('button', { name: 'Make default' }));

        const dialog = await screen.findByRole('dialog');

        expect(within(dialog).getByText('Make Dépôt deux the default receiving warehouse?')).toBeInTheDocument();
        expect(router.post).not.toHaveBeenCalled();

        fireEvent.click(within(dialog).getByRole('button', { name: 'Make default' }));

        expect(router.post).toHaveBeenCalledTimes(1);
        expect(router.post).toHaveBeenCalledWith(
            'url:inventory.warehouses.default',
            {},
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('does nothing when the question is answered no', async () => {
        edit();

        fireEvent.click(screen.getByRole('button', { name: 'Make default' }));

        const dialog = await screen.findByRole('dialog');
        fireEvent.click(within(dialog).getByRole('button', { name: 'Cancel' }));

        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
        expect(router.post).not.toHaveBeenCalled();
    });

    it('explains why a warehouse that cannot be the default has no button', () => {
        edit({ kind: 'quarantine', can_be_default: false });

        expect(screen.queryByRole('button', { name: 'Make default' })).toBeNull();
        expect(
            screen.getByText("Only a warehouse in use that holds the company's own stock can be the default."),
        ).toBeInTheDocument();
    });

    it('is translated', () => {
        edit({}, { dictionary: { 'Make default': 'Définir par défaut', 'Company stock': 'Stock de la société' } });

        expect(screen.getByText('Stock de la société')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Définir par défaut' })).toBeInTheDocument();
    });
});
