import Badge from '@/Components/Badge';
import Pagination from '@/Components/Pagination';
import SelectInput from '@/Components/SelectInput';
import { renderWithI18n } from '@/tests/helpers';
import { fireEvent, render, screen } from '@testing-library/react';
import { createRef } from 'react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

describe('Badge', () => {
    it('shows its text in the chosen tone', () => {
        render(<Badge tone="green">Active</Badge>);

        expect(screen.getByText('Active')).toHaveClass('bg-green-100', 'text-green-800');
    });

    it('is gray when the tone is unknown or not given', () => {
        render(<Badge tone="purple">One</Badge>);
        expect(screen.getByText('One')).toHaveClass('bg-gray-100');
    });
});

describe('SelectInput', () => {
    it('is a select with its options, its value and its change handler', () => {
        const onChange = vi.fn();

        render(
            <SelectInput aria-label="Unit" value="m" onChange={onChange}>
                <option value="m">m</option>
                <option value="pce">pce</option>
            </SelectInput>,
        );

        const select = screen.getByRole('combobox', { name: 'Unit' });

        expect(select).toHaveValue('m');

        fireEvent.change(select, { target: { value: 'pce' } });

        expect(onChange).toHaveBeenCalledTimes(1);
    });

    it('hands its element to a ref', () => {
        const ref = createRef();

        render(
            <SelectInput ref={ref} aria-label="Unit">
                <option value="m">m</option>
            </SelectInput>,
        );

        expect(ref.current.tagName).toBe('SELECT');
    });
});

describe('Pagination', () => {
    const paginator = (extra = {}) => ({
        from: 26,
        to: 50,
        total: 80,
        prev_page_url: '/items?page=1',
        next_page_url: '/items?page=3',
        ...extra,
    });

    it('shows nothing when there is nothing to page', () => {
        const { container } = renderWithI18n(<Pagination paginator={{ total: 0 }} />);

        expect(container).toBeEmptyDOMElement();
    });

    it('shows the range and both ways when there are pages on each side', () => {
        renderWithI18n(<Pagination paginator={paginator()} />);

        expect(screen.getByText('Showing 26 to 50 of 80')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Previous' })).toHaveAttribute('href', '/items?page=1');
        expect(screen.getByRole('link', { name: 'Next' })).toHaveAttribute('href', '/items?page=3');
    });

    it('does not offer a way that does not exist', () => {
        renderWithI18n(<Pagination paginator={paginator({ prev_page_url: null, next_page_url: null })} />);

        expect(screen.queryByRole('link', { name: 'Previous' })).toBeNull();
        expect(screen.queryByRole('link', { name: 'Next' })).toBeNull();
        expect(screen.getByText('Previous')).toBeInTheDocument();
        expect(screen.getByText('Next')).toBeInTheDocument();
    });

    it('is translated', () => {
        renderWithI18n(<Pagination paginator={paginator()} />, {
            dictionary: { 'Showing :from to :to of :total': 'Affichage de :from à :to sur :total', Next: 'Suivant' },
        });

        expect(screen.getByText('Affichage de 26 à 50 sur 80')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Suivant' })).toBeInTheDocument();
    });
});
