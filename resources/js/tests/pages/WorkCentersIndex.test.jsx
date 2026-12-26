import Index from '@/Pages/Workshop/WorkCenters/Index';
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

const workCenters = [
    { id: 1, code: 'SAW1', name: 'Saw table', department_id: 1, department: 'Woodworking', is_active: true },
    { id: 2, code: 'MACH1', name: 'Sewing machine', department_id: 2, department: 'Sewing', is_active: true },
    { id: 3, code: 'OLD1', name: 'Old bench', department_id: 1, department: 'Woodworking', is_active: false },
];

const page = (props = {}, options = {}) =>
    renderWithI18n(
        <Index
            workCenters={workCenters}
            departments={departments}
            filters={{ search: '', department: '', show_inactive: false }}
            can={{ manage: true }}
            {...props}
        />,
        options,
    );

describe('Work centers list', () => {
    it('shows one row per work center with its code, name and department', () => {
        page();

        expect(screen.getByRole('cell', { name: 'SAW1' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Saw table' })).toBeInTheDocument();
        expect(screen.getAllByRole('cell', { name: 'Woodworking' })).toHaveLength(2);
        expect(screen.getByRole('cell', { name: 'Sewing' })).toBeInTheDocument();
    });

    it('shows whether each work center is in use', () => {
        page();

        expect(screen.getAllByText('Active')).toHaveLength(2);
        expect(screen.getByText('Inactive')).toBeInTheDocument();
    });

    it('offers to add and edit only to those who may manage the workshop', () => {
        const { unmount } = page();
        expect(screen.getByRole('link', { name: 'Add work center' })).toHaveAttribute('href', 'url:workshop.work-centers.create');
        expect(screen.getAllByRole('link', { name: 'Edit' })).toHaveLength(3);
        unmount();

        page({ can: { manage: false } });
        expect(screen.queryByRole('link', { name: 'Add work center' })).toBeNull();
        expect(screen.queryByRole('link', { name: 'Edit' })).toBeNull();
    });

    it('says so when there is no work center', () => {
        page({ workCenters: [] });

        expect(screen.getByText('No work centers found.')).toBeInTheDocument();
    });
});

describe('Work centers list: filters', () => {
    const lastCall = () => router.get.mock.calls.at(-1);

    it('starts with the filters of the address', () => {
        page({ filters: { search: 'saw', department: '1', show_inactive: true } });

        expect(screen.getByPlaceholderText('Search by code or name')).toHaveValue('saw');
        expect(screen.getByLabelText('Department')).toHaveValue('1');
        expect(screen.getByLabelText('Show inactive work centers')).toBeChecked();
    });

    it('lists every department to filter by', () => {
        page();

        expect(screen.getByRole('option', { name: 'All departments' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'WOOD - Woodworking' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'SEWING - Sewing' })).toBeInTheDocument();
    });

    it('filters by department and by activity at once', () => {
        page();

        fireEvent.change(screen.getByLabelText('Department'), { target: { value: '2' } });
        expect(lastCall()).toEqual([
            'url:workshop.work-centers.index',
            { department: '2' },
            { preserveState: true, preserveScroll: true, replace: true },
        ]);

        fireEvent.click(screen.getByLabelText('Show inactive work centers'));
        expect(lastCall()[1]).toEqual({ department: '2', show_inactive: 1 });
    });

    it('searches when the form is sent and clears everything with Reset', () => {
        page();

        fireEvent.change(screen.getByPlaceholderText('Search by code or name'), { target: { value: ' saw ' } });
        fireEvent.click(screen.getByRole('button', { name: 'Filter' }));
        expect(lastCall()[1]).toEqual({ search: 'saw' });

        fireEvent.click(screen.getByRole('button', { name: 'Reset' }));
        expect(lastCall()[1]).toEqual({});
    });
});
