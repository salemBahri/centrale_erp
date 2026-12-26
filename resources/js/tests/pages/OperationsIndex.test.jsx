import Index from '@/Pages/Workshop/Operations/Index';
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

const operations = [
    { id: 1, code: 'CUT1', name: 'Cutting', department: 'Woodworking', default_work_center: 'SAW1 - Saw table', is_active: true },
    { id: 2, code: 'STI1', name: 'Stitching', department: 'Sewing', default_work_center: null, is_active: true },
    { id: 3, code: 'OLD1', name: 'Old operation', department: 'Woodworking', default_work_center: null, is_active: false },
];

const page = (props = {}) =>
    renderWithI18n(
        <Index
            operations={operations}
            departments={departments}
            filters={{ search: '', department: '', show_inactive: false }}
            can={{ manage: true }}
            {...props}
        />,
    );

describe('Operations list', () => {
    it('shows one row per operation with its department and default work center', () => {
        page();

        expect(screen.getByRole('cell', { name: 'CUT1' })).toBeInTheDocument();
        expect(screen.getByRole('cell', { name: 'Cutting' })).toBeInTheDocument();
        expect(screen.getAllByRole('cell', { name: 'Woodworking' })).toHaveLength(2);
        expect(screen.getByRole('cell', { name: 'SAW1 - Saw table' })).toBeInTheDocument();
    });

    it('shows whether each operation is in use', () => {
        page();

        expect(screen.getAllByText('Active')).toHaveLength(2);
        expect(screen.getByText('Inactive')).toBeInTheDocument();
    });

    it('offers to add and edit only to those who may manage the workshop', () => {
        const { unmount } = page();
        expect(screen.getByRole('link', { name: 'Add operation' })).toHaveAttribute('href', 'url:workshop.operations.create');
        expect(screen.getAllByRole('link', { name: 'Edit' })).toHaveLength(3);
        unmount();

        page({ can: { manage: false } });
        expect(screen.queryByRole('link', { name: 'Add operation' })).toBeNull();
        expect(screen.queryByRole('link', { name: 'Edit' })).toBeNull();
    });

    it('says so when there is no operation', () => {
        page({ operations: [] });

        expect(screen.getByText('No operations found.')).toBeInTheDocument();
    });
});

describe('Operations list: filters', () => {
    const lastCall = () => router.get.mock.calls.at(-1);

    it('starts with the filters of the address', () => {
        page({ filters: { search: 'cut', department: '1', show_inactive: true } });

        expect(screen.getByPlaceholderText('Search by code or name')).toHaveValue('cut');
        expect(screen.getByLabelText('Department')).toHaveValue('1');
        expect(screen.getByLabelText('Show inactive operations')).toBeChecked();
    });

    it('filters by department and activity, searches, and clears with Reset', () => {
        page();

        fireEvent.change(screen.getByLabelText('Department'), { target: { value: '2' } });
        expect(lastCall()[1]).toEqual({ department: '2' });

        fireEvent.click(screen.getByLabelText('Show inactive operations'));
        expect(lastCall()[1]).toEqual({ department: '2', show_inactive: 1 });

        fireEvent.change(screen.getByPlaceholderText('Search by code or name'), { target: { value: ' stit ' } });
        fireEvent.click(screen.getByRole('button', { name: 'Filter' }));
        expect(lastCall()[1]).toEqual({ search: 'stit', department: '2', show_inactive: 1 });

        fireEvent.click(screen.getByRole('button', { name: 'Reset' }));
        expect(lastCall()[1]).toEqual({});
    });
});
