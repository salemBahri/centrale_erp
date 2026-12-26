import WorkCenterForm from '@/Pages/Workshop/WorkCenters/Partials/WorkCenterForm';
import { renderWithI18n } from '@/tests/helpers';
import { formState, setFormErrors } from '@/tests/inertiaMock';
import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const departments = [
    { id: 1, code: 'WOOD', name: 'Woodworking' },
    { id: 2, code: 'SEWING', name: 'Sewing' },
];

const workCenter = {
    id: 7,
    code: 'SAW1',
    department_id: 1,
    names: { ar: '', fr: 'Scie', en: 'Saw' },
    is_active: true,
};

const create = (options = {}) => renderWithI18n(<WorkCenterForm mode="create" departments={departments} />, options);
const edit = (override = {}, options = {}) =>
    renderWithI18n(
        <WorkCenterForm mode="edit" workCenter={{ ...workCenter, ...override }} departments={departments} />,
        options,
    );

describe('WorkCenterForm: creating', () => {
    it('asks for the code, the department and the names', () => {
        create();

        expect(screen.getByLabelText('Code *')).toBeInTheDocument();
        expect(screen.getByLabelText('Department *')).toBeInTheDocument();
        expect(screen.getByLabelText('Name in French')).toBeInTheDocument();
        expect(screen.queryByLabelText('Active')).toBeNull();
        expect(screen.getByRole('option', { name: 'WOOD - Woodworking' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'SEWING - Sewing' })).toBeInTheDocument();
    });

    it('sends what was typed to the store route', () => {
        create();

        fireEvent.change(screen.getByLabelText('Code *'), { target: { value: 'saw2' } });
        fireEvent.change(screen.getByLabelText('Department *'), { target: { value: '2' } });
        fireEvent.change(screen.getByLabelText('Name in English'), { target: { value: 'Second saw' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('post');
        expect(url).toBe('url:workshop.work-centers.store');
        expect(data).toMatchObject({ code: 'saw2', department_id: '2', names: { ar: '', fr: '', en: 'Second saw' } });
    });

    it('shows the errors the server found', () => {
        setFormErrors({ code: 'This code is already used.', department_id: 'Choose a department.' });

        create();

        expect(screen.getByText('This code is already used.')).toBeInTheDocument();
        expect(screen.getByText('Choose a department.')).toBeInTheDocument();
    });
});

describe('WorkCenterForm: editing', () => {
    it('shows the code but does not let it change, and starts with the department it has', () => {
        edit();

        expect(screen.getByText('SAW1')).toBeInTheDocument();
        expect(screen.queryByLabelText('Code *')).toBeNull();
        expect(screen.getByLabelText('Department *')).toHaveValue('1');
        expect(screen.getByLabelText('Name in English')).toHaveValue('Saw');
    });

    it('moves the work center to another department and saves straight away', () => {
        edit();

        fireEvent.change(screen.getByLabelText('Department *'), { target: { value: '2' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('put');
        expect(url).toBe('url:workshop.work-centers.update');
        expect(data).toMatchObject({ department_id: '2', is_active: true });
        expect(screen.queryByRole('dialog')).toBeNull();
    });

    it('asks before deactivating, then does it', async () => {
        edit();

        fireEvent.click(screen.getByLabelText('Active'));
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const dialog = await screen.findByRole('dialog');

        expect(within(dialog).getByText('Deactivate SAW1?')).toBeInTheDocument();
        expect(formState.submitted).toHaveLength(0);

        fireEvent.click(within(dialog).getByRole('button', { name: 'Deactivate' }));

        expect(formState.submitted).toHaveLength(1);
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
});
