import SupplierRatingSection from '@/Pages/Partners/Partials/SupplierRatingSection';
import { renderWithI18n } from '@/tests/helpers';
import { formState, setFormErrors } from '@/tests/inertiaMock';
import { fireEvent, screen, within } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const party = { id: 5, code: 'SUP-00005' };

const ratings = [
    { id: 2, stars: 2, note: 'Late twice', rated_by_name: 'Salem', rated_at: '2026-12-20 10:30' },
    { id: 1, stars: 4, note: null, rated_by_name: 'Amine', rated_at: '2026-11-02 09:00' },
];

const page = (rating = ratings[0], list = ratings) => renderWithI18n(<SupplierRatingSection party={party} rating={rating} ratings={list} />);

describe('Rating of a supplier', () => {
    it('says so when the supplier has not been rated', () => {
        page(null, []);

        expect(screen.getByText('Not rated yet.')).toBeInTheDocument();
        expect(screen.queryByRole('list')).toBeNull();
    });

    it('shows the current rating and the history with who rated and when', () => {
        page();

        expect(screen.getByLabelText('2 / 5')).toBeInTheDocument();

        const list = within(screen.getByRole('list'));

        expect(list.getAllByRole('listitem')).toHaveLength(2);
        expect(list.getByText('Late twice')).toBeInTheDocument();
        expect(list.getByText('Salem · 2026-12-20 10:30')).toBeInTheDocument();
        expect(list.getByText('Amine · 2026-11-02 09:00')).toBeInTheDocument();
    });

    it('sends the stars and the note to the ratings route of the supplier', () => {
        page(null, []);

        fireEvent.click(screen.getByLabelText('4 ★'));
        fireEvent.change(screen.getByLabelText('Rating note'), { target: { value: 'Fast delivery' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save rating' }));

        const { method, url, data } = formState.submitted[0];

        expect(method).toBe('post');
        expect(url).toBe('url:suppliers.ratings.store');
        expect(data).toMatchObject({ stars: 4, note: 'Fast delivery' });
    });

    it('shows the errors the server found', () => {
        setFormErrors({ stars: 'Choose a rating from 1 to 5.', note: 'This text is too long.' });

        page(null, []);

        expect(screen.getByText('Choose a rating from 1 to 5.')).toBeInTheDocument();
        expect(screen.getByText('This text is too long.')).toBeInTheDocument();
    });
});
