import UnitForm from '@/Pages/Inventory/Units/Partials/UnitForm';
import { renderWithI18n } from '@/tests/helpers';
import { formState, setFormErrors } from '@/tests/inertiaMock';
import { fireEvent, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const categories = [
    { value: 'length', base: 'm' },
    { value: 'mass', base: 'kg' },
];

const unit = {
    id: 9,
    code: 'yd',
    category: 'length',
    symbol: 'yd',
    names: { ar: '', fr: 'Yard', en: '' },
    factor_to_base: '0.9144',
    is_base: false,
    is_active: true,
    used_by: 0,
    factor_locked: false,
};

const create = (props = {}, options = {}) =>
    renderWithI18n(<UnitForm mode="create" categories={categories} {...props} />, options);

const edit = (override = {}, options = {}) =>
    renderWithI18n(<UnitForm mode="edit" unit={{ ...unit, ...override }} categories={categories} />, options);

describe('UnitForm: creating', () => {
    it('asks for the code, the category, the factor, the symbol and the names', () => {
        create();

        expect(screen.getByLabelText('Code *')).toBeInTheDocument();
        expect(screen.getByLabelText('Category *')).toBeInTheDocument();
        expect(screen.getByLabelText('Factor *')).toBeInTheDocument();
        expect(screen.getByLabelText('Symbol *')).toBeInTheDocument();
        expect(screen.getByLabelText('Name in Arabic')).toBeInTheDocument();
        expect(screen.queryByLabelText('Active')).toBeNull();
    });

    it('lists the categories by their names', () => {
        create();

        expect(screen.getByRole('option', { name: 'Length' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'Mass' })).toBeInTheDocument();
    });

    it('says what the factor is measured against once a category is chosen', () => {
        create();

        expect(screen.getByText('Choose a category first.')).toBeInTheDocument();

        fireEvent.change(screen.getByLabelText('Category *'), { target: { value: 'mass' } });

        expect(screen.getByText('How many kg make one of this unit.')).toBeInTheDocument();
    });

    it('sends what was typed to the store route', () => {
        create();

        fireEvent.change(screen.getByLabelText('Code *'), { target: { value: 'yd' } });
        fireEvent.change(screen.getByLabelText('Category *'), { target: { value: 'length' } });
        fireEvent.change(screen.getByLabelText('Factor *'), { target: { value: '0.9144' } });
        fireEvent.change(screen.getByLabelText('Symbol *'), { target: { value: 'yd' } });
        fireEvent.change(screen.getByLabelText('Name in French'), { target: { value: 'Yard' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('post');
        expect(url).toBe('url:inventory.units.store');
        expect(data).toMatchObject({
            code: 'yd',
            category: 'length',
            factor_to_base: '0.9144',
            symbol: 'yd',
            names: { ar: '', fr: 'Yard', en: '' },
        });
    });

    it('shows the errors the server found and a refusal by a rule', () => {
        setFormErrors({
            code: 'This code is already used.',
            category: 'Choose a category.',
            factor_to_base: 'Enter a positive number with up to 8 decimals.',
            symbol: 'Enter a symbol of up to 16 characters, without spaces.',
            names: 'Enter a name in at least one language.',
            form: 'This category already has a base unit.',
        });

        create();

        expect(screen.getByText('This code is already used.')).toBeInTheDocument();
        expect(screen.getByText('Choose a category.')).toBeInTheDocument();
        expect(screen.getByText('Enter a positive number with up to 8 decimals.')).toBeInTheDocument();
        expect(screen.getByText('Enter a symbol of up to 16 characters, without spaces.')).toBeInTheDocument();
        expect(screen.getByText('Enter a name in at least one language.')).toBeInTheDocument();
        expect(screen.getByRole('alert')).toHaveTextContent('This category already has a base unit.');
    });
});

describe('UnitForm: editing', () => {
    it('shows the code, the category and how many items use the unit, but does not let them change', () => {
        edit({ used_by: 4, factor_locked: true });

        expect(screen.getByText('yd', { selector: 'p' })).toBeInTheDocument();
        expect(screen.getByText('Length')).toBeInTheDocument();
        expect(screen.getByText('4')).toBeInTheDocument();
        expect(screen.queryByLabelText('Code *')).toBeNull();
        expect(screen.queryByLabelText('Category *')).toBeNull();
        expect(screen.getByText('The code and the category cannot be changed once the unit exists.')).toBeInTheDocument();
    });

    it('lets the factor be corrected while nothing uses the unit', () => {
        edit();

        expect(screen.getByLabelText('Factor')).toHaveValue('0.9144');
        expect(screen.getByText('How many m make one of this unit.')).toBeInTheDocument();
    });

    it('fixes the factor of a unit in use and says why', () => {
        edit({ used_by: 3, factor_locked: true });

        expect(screen.queryByLabelText('Factor')).toBeNull();
        expect(screen.getByText('0.9144')).toBeInTheDocument();
        expect(screen.getByText('The factor cannot be changed because items already use this unit.')).toBeInTheDocument();
    });

    it('fixes the factor of a base unit and cannot switch it off', () => {
        edit({ code: 'm', symbol: 'm', factor_to_base: '1', is_base: true, factor_locked: true });

        expect(screen.getByText('The factor of a base unit is always 1.')).toBeInTheDocument();
        expect(screen.getByLabelText('Active')).toBeDisabled();
        expect(screen.getByText('A base unit cannot be switched off.')).toBeInTheDocument();
    });

    it('starts with what the unit has', () => {
        edit();

        expect(screen.getByLabelText('Symbol *')).toHaveValue('yd');
        expect(screen.getByLabelText('Name in French')).toHaveValue('Yard');
        expect(screen.getByLabelText('Name in Arabic')).toHaveAttribute('dir', 'rtl');
        expect(screen.getByLabelText('Active')).toBeChecked();
    });

    it('sends the changes to the update route', () => {
        edit();

        fireEvent.change(screen.getByLabelText('Symbol *'), { target: { value: 'yrd' } });
        fireEvent.click(screen.getByLabelText('Active'));
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('put');
        expect(url).toBe('url:inventory.units.update');
        expect(data).toMatchObject({ symbol: 'yrd', is_active: false, factor_to_base: '0.9144' });
    });
});
