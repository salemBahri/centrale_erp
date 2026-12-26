import Index from '@/Pages/Workshop/Departments/Index';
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
    { id: 1, code: 'WOOD', name: 'Woodworking', is_active: true, active_work_centers: 2 },
    { id: 2, code: 'SEWING', name: 'Sewing', is_active: true, active_work_centers: 0 },
    { id: 3, code: 'OLD1', name: 'Old department', is_active: false, active_work_centers: 1 },
];

const page = (props = {}, options = {}) =>
    renderWithI18n(
        <Index
            departments={departments}
            filters={{ search: '', show_inactive: false }}
            can={{ manage: true }}
            {...props}
        />,
        options,
    );

describe('Departments list', () => {
    it('shows one row per department with its code, name and active work centers', () => {
        page();

        expect(screen.getByRole('cell', { name: 'WOOD' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Woodworking' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Old department' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: '2' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: '0' })).toBeInTheDocument();
    });

    it('shows whether each department is in use', () => {
        page();

        expect(screen.getAllByText('Active')).toHaveLength(2);
        expect(screen.getByText('Inactive')).toBeInTheDocument();
    });

    it('offers to add and edit only to those who may manage the workshop', () => {
        const { unmount } = page();
        expect(screen.getByRole('link', { name: 'Add department' })).toHaveAttribute('href', 'url:workshop.departments.create');
        expect(screen.getAllByRole('link', { name: 'Edit' })).toHaveLength(3);
        unmount();

        page({ can: { manage: false } });
        expect(screen.queryByRole('link', { name: 'Add department' })).toBeNull();
        expect(screen.queryByRole('link', { name: 'Edit' })).toBeNull();
    });

    it('says so when there is no department', () => {
        page({ departments: [] });

        expect(screen.getByText('No departments found.')).toBeInTheDocument();
    });

    it('translates the interface', () => {
        page({}, { dictionary: { 'Add department': 'Ajouter un département', Inactive: 'Inactif' } });

        expect(screen.getByRole('link', { name: 'Ajouter un département' })).toBeInTheDocument();
        expect(screen.getByText('Inactif')).toBeInTheDocument();
    });
});

describe('Departments list: filters', () => {
    const lastCall = () => router.get.mock.calls.at(-1);

    it('starts with the filters of the address', () => {
        page({ filters: { search: 'wood', show_inactive: true } });

        expect(screen.getByPlaceholderText('Search by code or name')).toHaveValue('wood');
        expect(screen.getByLabelText('Show inactive departments')).toBeChecked();
    });

    it('searches when the form is sent', () => {
        page();

        fireEvent.change(screen.getByPlaceholderText('Search by code or name'), { target: { value: ' wood ' } });
        fireEvent.click(screen.getByRole('button', { name: 'Filter' }));

        expect(lastCall()).toEqual([
            'url:workshop.departments.index',
            { search: 'wood' },
            { preserveState: true, preserveScroll: true, replace: true },
        ]);
    });

    it('shows the inactive ones at once when asked', () => {
        page();

        fireEvent.click(screen.getByLabelText('Show inactive departments'));

        expect(lastCall()[1]).toEqual({ show_inactive: 1 });
    });

    it('clears everything with Reset', () => {
        page({ filters: { search: 'wood', show_inactive: true } });

        fireEvent.click(screen.getByRole('button', { name: 'Reset' }));

        expect(lastCall()[1]).toEqual({});
    });
});
