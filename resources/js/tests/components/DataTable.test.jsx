import DataTable from '@/Components/DataTable';
import { renderWithI18n } from '@/tests/helpers';
import { screen, within } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const columns = [
    { key: 'name', label: 'Name' },
    { key: 'qty', label: 'Quantity', numeric: true },
];

const rows = [
    { id: 1, name: 'Oak board', qty: 12 },
    { id: 2, name: 'Fabric', qty: 40 },
];

describe('DataTable', () => {
    it('shows the column headers and one row per record', () => {
        renderWithI18n(<DataTable columns={columns} rows={rows} />);

        expect(screen.getByRole('columnheader', { name: 'Name' })).toBeInTheDocument();
        expect(screen.getByRole('columnheader', { name: 'Quantity' })).toBeInTheDocument();
        expect(screen.getAllByRole('row')).toHaveLength(3);
        expect(screen.getByText('Oak board')).toBeInTheDocument();
    });

    it('aligns numbers to the end and text to the start', () => {
        renderWithI18n(<DataTable columns={columns} rows={rows} />);

        expect(screen.getByText('12')).toHaveClass('text-end', 'tabular-nums');
        expect(screen.getByText('Oak board')).toHaveClass('text-start');
        expect(screen.getByRole('columnheader', { name: 'Quantity' })).toHaveClass('text-end');
    });

    it('lets a column draw its own cell', () => {
        const custom = [{ key: 'name', label: 'Name', render: (row) => <strong>{row.name}</strong> }];

        renderWithI18n(<DataTable columns={custom} rows={rows} />);

        expect(screen.getByText('Fabric').tagName).toBe('STRONG');
    });

    it('shows a message when there is no data', () => {
        renderWithI18n(<DataTable columns={columns} rows={[]} />);

        const cell = screen.getByText('No data to display');

        expect(cell).toHaveAttribute('colspan', '2');
    });

    it('translates the empty message and accepts a custom one', () => {
        const { unmount } = renderWithI18n(<DataTable columns={columns} rows={[]} />, {
            dictionary: { 'No data to display': 'Aucune donnée à afficher' },
        });

        expect(screen.getByText('Aucune donnée à afficher')).toBeInTheDocument();
        unmount();

        renderWithI18n(<DataTable columns={columns} rows={[]} emptyMessage="No orders yet" />);

        expect(screen.getByText('No orders yet')).toBeInTheDocument();
    });

    it('names the table with its caption', () => {
        renderWithI18n(<DataTable columns={columns} rows={rows} caption="Stock" />);

        expect(screen.getByRole('table', { name: 'Stock' })).toBeInTheDocument();
    });

    it('can use another field as the row key', () => {
        const byCode = [
            { code: 'A', name: 'One', qty: 1 },
            { code: 'B', name: 'Two', qty: 2 },
        ];

        renderWithI18n(<DataTable columns={columns} rows={byCode} rowKey="code" />);

        const body = screen.getAllByRole('rowgroup')[1];

        expect(within(body).getAllByRole('row')).toHaveLength(2);
    });
});
