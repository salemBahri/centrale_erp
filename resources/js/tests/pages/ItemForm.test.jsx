import ItemForm from '@/Pages/Inventory/Items/Partials/ItemForm';
import { renderWithI18n } from '@/tests/helpers';
import { formState, setFormErrors } from '@/tests/inertiaMock';
import { fireEvent, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const types = ['raw_material', 'fabric', 'service'];
const units = [
    { value: 'm', label: 'm - Metre' },
    { value: 'pce', label: 'pce - Piece' },
];

const item = {
    id: 7,
    code: 'FAB-00001',
    type: 'fabric',
    unit: 'm',
    names: { ar: 'مخمل', fr: 'Velours', en: '' },
    can_be_purchased: true,
    can_be_sold: false,
    tracks_stock: true,
    sale_price: '40.000',
    standard_cost: '25.500',
    is_active: true,
};

const create = (props = {}, options = {}) =>
    renderWithI18n(<ItemForm mode="create" types={types} units={units} {...props} />, options);

const edit = (props = {}, options = {}) =>
    renderWithI18n(<ItemForm mode="edit" item={item} {...props} />, options);

describe('ItemForm: creating', () => {
    it('asks for the type and the unit and offers the three names', () => {
        create();

        expect(screen.getByLabelText('Type *')).toBeInTheDocument();
        expect(screen.getByLabelText('Unit *')).toBeInTheDocument();
        expect(screen.getByLabelText('Name in Arabic')).toBeInTheDocument();
        expect(screen.getByLabelText('Name in French')).toBeInTheDocument();
        expect(screen.getByLabelText('Name in English')).toBeInTheDocument();
        expect(screen.queryByText('FAB-00001')).toBeNull();
    });

    it('lists the types by their names and the units as given', () => {
        create();

        expect(screen.getByRole('option', { name: 'Fabric' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'Raw material' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'm - Metre' })).toBeInTheDocument();
    });

    it('translates the type names', () => {
        create({}, { dictionary: { Fabric: 'Tissu', 'Choose a type': 'Choisir un type' } });

        expect(screen.getByRole('option', { name: 'Tissu' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'Choisir un type' })).toBeInTheDocument();
    });

    it('has no "Active" switch: a new item is active', () => {
        create();

        expect(screen.queryByLabelText('Active')).toBeNull();
    });

    it('shows the standard cost only to those who may see it', () => {
        const { unmount } = create({ canViewCosts: false });
        expect(screen.queryByLabelText('Standard cost')).toBeNull();
        expect(screen.getByLabelText('Sale price')).toBeInTheDocument();
        unmount();

        create({ canViewCosts: true });
        expect(screen.getByLabelText('Standard cost')).toBeInTheDocument();
    });

    it('sends what was typed to the store route', () => {
        create({ canViewCosts: true });

        fireEvent.change(screen.getByLabelText('Type *'), { target: { value: 'fabric' } });
        fireEvent.change(screen.getByLabelText('Unit *'), { target: { value: 'm' } });
        fireEvent.change(screen.getByLabelText('Name in French'), { target: { value: 'Velours' } });
        fireEvent.change(screen.getByLabelText('Sale price'), { target: { value: '40' } });
        fireEvent.change(screen.getByLabelText('Standard cost'), { target: { value: '25.5' } });
        fireEvent.click(screen.getByLabelText('Can be sold'));
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        expect(formState.submitted).toHaveLength(1);

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('post');
        expect(url).toBe('url:inventory.items.store');
        expect(data).toMatchObject({
            type: 'fabric',
            unit: 'm',
            names: { ar: '', fr: 'Velours', en: '' },
            can_be_purchased: true,
            can_be_sold: false,
            tracks_stock: true,
            sale_price: '40',
            standard_cost: '25.5',
        });
    });

    it('shows the errors the server found, field by field', () => {
        setFormErrors({
            type: 'Choose a type.',
            unit: 'Choose a unit.',
            'names.fr': 'A name can have at most 150 characters.',
            sale_price: 'Enter an amount in dinars with up to 3 decimals.',
            names: 'Enter a name in at least one language.',
        });

        create();

        expect(screen.getByText('Choose a type.')).toBeInTheDocument();
        expect(screen.getByText('Choose a unit.')).toBeInTheDocument();
        expect(screen.getByText('A name can have at most 150 characters.')).toBeInTheDocument();
        expect(screen.getByText('Enter an amount in dinars with up to 3 decimals.')).toBeInTheDocument();
        expect(screen.getByText('Enter a name in at least one language.')).toBeInTheDocument();
    });

    it('shows a business-rule refusal as an alert', () => {
        setFormErrors({ form: 'The unit kg is no longer in use.' });

        create();

        expect(screen.getByRole('alert')).toHaveTextContent('The unit kg is no longer in use.');
    });

    it('can go back to the list', () => {
        create();

        expect(screen.getByRole('link', { name: 'Cancel' })).toHaveAttribute('href', 'url:inventory.items.index');
    });
});

describe('ItemForm: editing', () => {
    it('shows the code, the type and the unit but does not let them change', () => {
        edit();

        expect(screen.getByText('FAB-00001')).toBeInTheDocument();
        expect(screen.getByText('Fabric')).toBeInTheDocument();
        expect(screen.getByText('m')).toBeInTheDocument();
        expect(screen.queryByLabelText('Type *')).toBeNull();
        expect(screen.queryByLabelText('Unit *')).toBeNull();
        expect(screen.getByText('The code, type and unit cannot be changed once the item exists.')).toBeInTheDocument();
    });

    it('starts with what the item has', () => {
        edit({ canViewCosts: true });

        expect(screen.getByLabelText('Name in Arabic')).toHaveValue('مخمل');
        expect(screen.getByLabelText('Name in French')).toHaveValue('Velours');
        expect(screen.getByLabelText('Name in English')).toHaveValue('');
        expect(screen.getByLabelText('Can be purchased')).toBeChecked();
        expect(screen.getByLabelText('Can be sold')).not.toBeChecked();
        expect(screen.getByLabelText('Sale price')).toHaveValue('40.000');
        expect(screen.getByLabelText('Standard cost')).toHaveValue('25.500');
        expect(screen.getByLabelText('Active')).toBeChecked();
    });

    it('writes the Arabic name from right to left', () => {
        edit();

        expect(screen.getByLabelText('Name in Arabic')).toHaveAttribute('dir', 'rtl');
        expect(screen.getByLabelText('Name in French')).toHaveAttribute('dir', 'ltr');
    });

    it('switches the item off and sends it to the update route', () => {
        edit({ canViewCosts: true });

        fireEvent.click(screen.getByLabelText('Active'));
        fireEvent.change(screen.getByLabelText('Sale price'), { target: { value: '45' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('put');
        expect(url).toBe('url:inventory.items.update');
        expect(data).toMatchObject({ is_active: false, sale_price: '45', standard_cost: '25.500' });
    });

    it('leaves the standard cost out for those who may not see it', () => {
        edit({ item: { ...item, standard_cost: undefined }, canViewCosts: false });

        expect(screen.queryByLabelText('Standard cost')).toBeNull();
    });
});
