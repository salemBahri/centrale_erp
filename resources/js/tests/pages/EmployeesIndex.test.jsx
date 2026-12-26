import Index from '@/Pages/Workshop/Employees/Index';
import { renderWithI18n } from '@/tests/helpers';
import { router, setPageProps } from '@/tests/inertiaMock';
import { fireEvent, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

beforeEach(() =>
    setPageProps({
        app: { name: 'RABT ERP' },
        auth: { user: { id: 1, name: 'Amel', email: 'amel@example.com' }, permissions: [] },
        locale: 'en',
        locales: [{ code: 'en', name: 'English', dir: 'ltr' }],
        flash: {},
    }),
);

const departments = [
    { id: 1, code: 'WOOD', name: 'Woodworking' },
    { id: 2, code: 'SEWING', name: 'Sewing' },
];

const employees = [
    { id: 1, code: 'EMP-00001', name: 'Karim Ben Ali', department: 'Woodworking', phone: '20123456', job_title: 'Carpenter', has_account: true, account: 'karim@example.com', is_active: true },
    { id: 2, code: 'EMP-00002', name: 'Salma Trabelsi', department: 'Sewing', phone: null, job_title: null, has_account: false, account: null, is_active: true },
    { id: 3, code: 'EMP-00003', name: 'Old Timer', department: 'Woodworking', phone: null, job_title: null, has_account: false, account: null, is_active: false },
];

const page = (props = {}, options = {}) =>
    renderWithI18n(
        <Index
            employees={employees}
            departments={departments}
            filters={{ search: '', department: '', show_inactive: false }}
            can={{ manage: true }}
            {...props}
        />,
        options,
    );

describe('Employees list', () => {
    it('shows one row per employee with its code, name, department and job', () => {
        page();

        expect(screen.getByRole('cell', { name: 'EMP-00001' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Karim Ben Ali' })).toBeInTheDocument();
        expect(screen.getAllByRole('cell', { name: 'Woodworking' })).toHaveLength(2);
        expect(screen.getByRole('cell', { name: 'Carpenter' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: '20123456' })).toBeInTheDocument();
    });

    it('shows the sign-in address to those who may see it, and only that an account exists to the others', () => {
        const { unmount } = page();
        expect(screen.getByText('karim@example.com')).toBeInTheDocument();
        unmount();

        page({ employees: [{ ...employees[0], account: null }], can: { manage: false } });
        expect(screen.queryByText('karim@example.com')).toBeNull();
        expect(screen.getByText('Linked')).toBeInTheDocument();
    });

    it('shows whether each employee is in use', () => {
        page();

        expect(screen.getAllByText('Active')).toHaveLength(2);
        expect(screen.getByText('Inactive')).toBeInTheDocument();
    });

    it('offers to add and edit only to those who may manage employees', () => {
        const { unmount } = page();
        expect(screen.getByRole('link', { name: 'Add employee' })).toHaveAttribute('href', 'url:workshop.employees.create');
        expect(screen.getAllByRole('link', { name: 'Edit' })).toHaveLength(3);
        unmount();

        page({ can: { manage: false } });
        expect(screen.queryByRole('link', { name: 'Add employee' })).toBeNull();
        expect(screen.queryByRole('link', { name: 'Edit' })).toBeNull();
    });

    it('says so when there is no employee', () => {
        page({ employees: [] });

        expect(screen.getByText('No employees found.')).toBeInTheDocument();
    });
});

describe('Employees list: filters', () => {
    const lastCall = () => router.get.mock.calls.at(-1);

    it('starts with the filters of the address', () => {
        page({ filters: { search: 'karim', department: '2', show_inactive: true } });

        expect(screen.getByPlaceholderText('Search by code, name or phone')).toHaveValue('karim');
        expect(screen.getByLabelText('Department')).toHaveValue('2');
        expect(screen.getByLabelText('Show inactive employees')).toBeChecked();
    });

    it('searches when the form is sent', () => {
        page();

        fireEvent.change(screen.getByPlaceholderText('Search by code, name or phone'), { target: { value: ' karim ' } });
        fireEvent.click(screen.getByRole('button', { name: 'Filter' }));

        expect(lastCall()).toEqual([
            'url:workshop.employees.index',
            { search: 'karim' },
            { preserveState: true, preserveScroll: true, replace: true },
        ]);
    });

    it('filters by department and by activity at once, and clears with Reset', () => {
        page();

        fireEvent.change(screen.getByLabelText('Department'), { target: { value: '1' } });
        fireEvent.click(screen.getByLabelText('Show inactive employees'));
        expect(lastCall()[1]).toEqual({ department: '1', show_inactive: 1 });

        fireEvent.click(screen.getByRole('button', { name: 'Reset' }));
        expect(lastCall()[1]).toEqual({});
    });
});
