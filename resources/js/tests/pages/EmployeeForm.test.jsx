import EmployeeForm from '@/Pages/Workshop/Employees/Partials/EmployeeForm';
import { renderWithI18n } from '@/tests/helpers';
import { formState, setFormErrors } from '@/tests/inertiaMock';
import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const departments = [
    { id: 1, code: 'WOOD', name: 'Woodworking' },
    { id: 2, code: 'SEWING', name: 'Sewing' },
];

const users = [
    { id: 10, name: 'Amel', email: 'amel@example.com' },
    { id: 11, name: 'Nabil', email: 'nabil@example.com' },
];

const employee = {
    id: 5,
    code: 'EMP-00005',
    name: 'Karim Ben Ali',
    department_id: 1,
    user_id: 10,
    phone: '20123456',
    job_title: 'Carpenter',
    is_active: true,
};

const create = () => renderWithI18n(<EmployeeForm mode="create" departments={departments} users={users} />);
const edit = (override = {}) =>
    renderWithI18n(<EmployeeForm mode="edit" employee={{ ...employee, ...override }} departments={departments} users={users} />);

describe('EmployeeForm: creating', () => {
    it('asks for the person and says the code is given on saving', () => {
        create();

        expect(screen.getByLabelText('Name *')).toBeInTheDocument();
        expect(screen.getByLabelText('Department *')).toBeInTheDocument();
        expect(screen.getByLabelText('Job title')).toBeInTheDocument();
        expect(screen.getByLabelText('Phone')).toBeInTheDocument();
        expect(screen.getByLabelText('User account')).toBeInTheDocument();
        expect(screen.getByText('The code is given when you save.')).toBeInTheDocument();
        expect(screen.queryByLabelText('Active')).toBeNull();
    });

    it('offers the departments and the free accounts', () => {
        create();

        expect(screen.getByRole('option', { name: 'WOOD - Woodworking' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'No user account' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'Amel (amel@example.com)' })).toBeInTheDocument();
    });

    it('sends what was typed to the store route', () => {
        create();

        fireEvent.change(screen.getByLabelText('Name *'), { target: { value: 'Salma' } });
        fireEvent.change(screen.getByLabelText('Department *'), { target: { value: '2' } });
        fireEvent.change(screen.getByLabelText('Phone'), { target: { value: '55111222' } });
        fireEvent.change(screen.getByLabelText('User account'), { target: { value: '11' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('post');
        expect(url).toBe('url:workshop.employees.store');
        expect(data).toMatchObject({ name: 'Salma', department_id: '2', phone: '55111222', user_id: '11' });
    });

    it('shows the errors the server found', () => {
        setFormErrors({
            name: 'Enter a name of up to 150 characters.',
            department_id: 'Choose a department.',
            user_id: 'This user account is already linked to another employee.',
        });

        create();

        expect(screen.getByText('Enter a name of up to 150 characters.')).toBeInTheDocument();
        expect(screen.getByText('Choose a department.')).toBeInTheDocument();
        expect(screen.getByText('This user account is already linked to another employee.')).toBeInTheDocument();
    });
});

describe('EmployeeForm: editing', () => {
    it('shows the code but does not let it change, and starts with what the employee has', () => {
        edit();

        expect(screen.getByText('EMP-00005')).toBeInTheDocument();
        expect(screen.getByLabelText('Name *')).toHaveValue('Karim Ben Ali');
        expect(screen.getByLabelText('Department *')).toHaveValue('1');
        expect(screen.getByLabelText('User account')).toHaveValue('10');
        expect(screen.getByLabelText('Active')).toBeChecked();
    });

    it('saves a change straight away through the update route', () => {
        edit();

        fireEvent.change(screen.getByLabelText('Job title'), { target: { value: 'Foreman' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('put');
        expect(url).toBe('url:workshop.employees.update');
        expect(data).toMatchObject({ job_title: 'Foreman', is_active: true });
        expect(screen.queryByRole('dialog')).toBeNull();
    });

    it('asks before deactivating, then does it', async () => {
        edit();

        fireEvent.click(screen.getByLabelText('Active'));
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        const dialog = await screen.findByRole('dialog');

        expect(within(dialog).getByText('Deactivate EMP-00005?')).toBeInTheDocument();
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
