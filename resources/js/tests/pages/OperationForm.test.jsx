import OperationForm from '@/Pages/Workshop/Operations/Partials/OperationForm';
import { renderWithI18n } from '@/tests/helpers';
import { formState, setFormErrors } from '@/tests/inertiaMock';
import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const departments = [
    { id: 1, code: 'WOOD', name: 'Woodworking' },
    { id: 2, code: 'SEWING', name: 'Sewing' },
];

const workCenters = [
    { id: 1, code: 'SAW1', name: 'Saw table', department_id: 1 },
    { id: 2, code: 'MACH1', name: 'Sewing machine', department_id: 2 },
];

const operation = {
    id: 8,
    code: 'CUT1',
    names: { ar: '', fr: 'Découpe', en: 'Cutting' },
    department_id: 1,
    default_work_center_id: 1,
    is_active: true,
};

const create = () => renderWithI18n(<OperationForm mode="create" departments={departments} workCenters={workCenters} />);
const edit = (override = {}) =>
    renderWithI18n(<OperationForm mode="edit" operation={{ ...operation, ...override }} departments={departments} workCenters={workCenters} />);

describe('OperationForm: creating', () => {
    it('asks for the code, the department, the default work center and the names', () => {
        create();

        expect(screen.getByLabelText('Code *')).toBeInTheDocument();
        expect(screen.getByLabelText('Department *')).toBeInTheDocument();
        expect(screen.getByLabelText('Default work center')).toBeInTheDocument();
        expect(screen.getByLabelText('Name in English')).toBeInTheDocument();
        expect(screen.queryByLabelText('Active')).toBeNull();
    });

    it('offers only the work centers of the chosen department', () => {
        create();

        expect(screen.queryByRole('option', { name: 'SAW1 - Saw table' })).toBeNull();

        fireEvent.change(screen.getByLabelText('Department *'), { target: { value: '1' } });

        expect(screen.getByRole('option', { name: 'SAW1 - Saw table' })).toBeInTheDocument();
        expect(screen.queryByRole('option', { name: 'MACH1 - Sewing machine' })).toBeNull();
    });

    it('forgets the default work center when the department changes', () => {
        create();

        fireEvent.change(screen.getByLabelText('Department *'), { target: { value: '1' } });
        fireEvent.change(screen.getByLabelText('Default work center'), { target: { value: '1' } });
        expect(screen.getByLabelText('Default work center')).toHaveValue('1');

        fireEvent.change(screen.getByLabelText('Department *'), { target: { value: '2' } });
        expect(screen.getByLabelText('Default work center')).toHaveValue('');
    });

    it('sends what was typed to the store route', () => {
        create();

        fireEvent.change(screen.getByLabelText('Code *'), { target: { value: 'cut2' } });
        fireEvent.change(screen.getByLabelText('Department *'), { target: { value: '1' } });
        fireEvent.change(screen.getByLabelText('Default work center'), { target: { value: '1' } });
        fireEvent.change(screen.getByLabelText('Name in English'), { target: { value: 'Second cut' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('post');
        expect(url).toBe('url:workshop.operations.store');
        expect(data).toMatchObject({ code: 'cut2', department_id: '1', default_work_center_id: '1', names: { ar: '', fr: '', en: 'Second cut' } });
    });

    it('shows the errors the server found', () => {
        setFormErrors({
            code: 'This code is already used.',
            department_id: 'Choose a department.',
            default_work_center_id: 'Choose an active work center of this department.',
        });

        create();

        expect(screen.getByText('This code is already used.')).toBeInTheDocument();
        expect(screen.getByText('Choose a department.')).toBeInTheDocument();
        expect(screen.getByText('Choose an active work center of this department.')).toBeInTheDocument();
    });
});

describe('OperationForm: editing', () => {
    it('shows the code but does not let it change, and starts with what the operation has', () => {
        edit();

        expect(screen.getByText('CUT1')).toBeInTheDocument();
        expect(screen.queryByLabelText('Code *')).toBeNull();
        expect(screen.getByLabelText('Department *')).toHaveValue('1');
        expect(screen.getByLabelText('Default work center')).toHaveValue('1');
        expect(screen.getByLabelText('Name in English')).toHaveValue('Cutting');
    });

    it('asks before deactivating, then does it', async () => {
        edit();

        fireEvent.click(screen.getByLabelText('Active'));
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const dialog = await screen.findByRole('dialog');

        expect(within(dialog).getByText('Deactivate CUT1?')).toBeInTheDocument();
        expect(formState.submitted).toHaveLength(0);

        fireEvent.click(within(dialog).getByRole('button', { name: 'Deactivate' }));

        expect(formState.submitted[0]).toMatchObject({ method: 'put', url: 'url:workshop.operations.update' });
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
