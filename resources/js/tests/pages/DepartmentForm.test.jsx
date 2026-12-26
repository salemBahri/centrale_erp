import DepartmentForm from '@/Pages/Workshop/Departments/Partials/DepartmentForm';
import { renderWithI18n } from '@/tests/helpers';
import { formState, setFormErrors } from '@/tests/inertiaMock';
import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const department = {
    id: 4,
    code: 'WOOD',
    names: { ar: 'نجارة', fr: 'Menuiserie', en: 'Woodworking' },
    is_active: true,
    active_work_centers: 0,
};

const create = (options = {}) => renderWithI18n(<DepartmentForm mode="create" />, options);
const edit = (override = {}, options = {}) =>
    renderWithI18n(<DepartmentForm mode="edit" department={{ ...department, ...override }} />, options);

describe('DepartmentForm: creating', () => {
    it('asks for the code and the names, and has no active switch', () => {
        create();

        expect(screen.getByLabelText('Code *')).toBeInTheDocument();
        expect(screen.getByLabelText('Name in Arabic')).toBeInTheDocument();
        expect(screen.getByLabelText('Name in French')).toBeInTheDocument();
        expect(screen.getByLabelText('Name in English')).toBeInTheDocument();
        expect(screen.queryByLabelText('Active')).toBeNull();
    });

    it('sends what was typed to the store route', () => {
        create();

        fireEvent.change(screen.getByLabelText('Code *'), { target: { value: 'paint' } });
        fireEvent.change(screen.getByLabelText('Name in French'), { target: { value: 'Peinture' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('post');
        expect(url).toBe('url:workshop.departments.store');
        expect(data).toMatchObject({ code: 'paint', names: { ar: '', fr: 'Peinture', en: '' } });
    });

    it('shows the errors the server found', () => {
        setFormErrors({
            code: 'This code is already used.',
            names: 'Enter a name in at least one language.',
            'names.fr': 'A name can have at most 100 characters.',
        });

        create();

        expect(screen.getByText('This code is already used.')).toBeInTheDocument();
        expect(screen.getByText('Enter a name in at least one language.')).toBeInTheDocument();
        expect(screen.getByText('A name can have at most 100 characters.')).toBeInTheDocument();
    });
});

describe('DepartmentForm: editing', () => {
    it('shows the code but does not let it change', () => {
        edit();

        expect(screen.getByText('WOOD')).toBeInTheDocument();
        expect(screen.queryByLabelText('Code *')).toBeNull();
        expect(screen.getByText('The code cannot be changed once the record exists.')).toBeInTheDocument();
    });

    it('starts with the names it has and saves a change straight away', () => {
        edit();

        expect(screen.getByLabelText('Name in English')).toHaveValue('Woodworking');
        expect(screen.getByLabelText('Active')).toBeChecked();

        fireEvent.change(screen.getByLabelText('Name in English'), { target: { value: 'Carpentry' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('put');
        expect(url).toBe('url:workshop.departments.update');
        expect(data).toMatchObject({ names: { ar: 'نجارة', fr: 'Menuiserie', en: 'Carpentry' }, is_active: true });
        expect(screen.queryByRole('dialog')).toBeNull();
    });

    it('asks before deactivating, then does it', async () => {
        edit();

        fireEvent.click(screen.getByLabelText('Active'));
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const dialog = await screen.findByRole('dialog');

        expect(within(dialog).getByText('Deactivate WOOD?')).toBeInTheDocument();
        expect(formState.submitted).toHaveLength(0);

        fireEvent.click(within(dialog).getByRole('button', { name: 'Deactivate' }));

        expect(formState.submitted).toHaveLength(1);
        expect(formState.submitted[0]).toMatchObject({ method: 'put', url: 'url:workshop.departments.update' });
        expect(formState.submitted[0].data.is_active).toBe(false);
    });

    it('does nothing when the question is answered no', async () => {
        edit();

        fireEvent.click(screen.getByLabelText('Active'));
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const dialog = await screen.findByRole('dialog');
        fireEvent.click(within(dialog).getByRole('button', { name: 'Cancel' }));

        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
        expect(formState.submitted).toHaveLength(0);
    });

    it('does not let a department with active work centers be switched off', () => {
        edit({ active_work_centers: 2 });

        expect(screen.getByLabelText('Active')).toBeDisabled();
        expect(screen.getByText('A department with active work centers cannot be deactivated.')).toBeInTheDocument();
    });

    it('switches an inactive department back on without asking', () => {
        edit({ is_active: false });

        fireEvent.click(screen.getByLabelText('Active'));
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        expect(screen.queryByRole('dialog')).toBeNull();
        expect(formState.submitted[0].data.is_active).toBe(true);
    });

    it('is translated', () => {
        edit({}, { dictionary: { Save: 'Enregistrer', 'Name in English': "Nom en anglais" } });

        expect(screen.getByRole('button', { name: 'Enregistrer' })).toBeInTheDocument();
        expect(screen.getByLabelText('Nom en anglais')).toBeInTheDocument();
    });
});
