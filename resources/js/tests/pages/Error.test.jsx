import ErrorPage from '@/Pages/Error';
import { renderWithI18n } from '@/tests/helpers';
import { fireEvent, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

describe('Error page', () => {
    it.each([
        [403, 'Forbidden', 'You do not have permission to view this page.'],
        [404, 'Page not found', 'The page you are looking for does not exist.'],
        [500, 'Server error', 'Something went wrong on our side. Please try again later.'],
        [503, 'Service unavailable', 'The service is temporarily unavailable. Please try again shortly.'],
    ])('explains a %i', (status, title, message) => {
        renderWithI18n(<ErrorPage status={status} />);

        expect(screen.getByText(String(status))).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: title })).toBeInTheDocument();
        expect(screen.getByText(message)).toBeInTheDocument();
    });

    it('has a generic title for another status and no message', () => {
        renderWithI18n(<ErrorPage status={418} />);

        expect(screen.getByRole('heading', { name: 'Error' })).toBeInTheDocument();
        expect(screen.queryByText(/permission|exist|wrong|unavailable/)).toBeNull();
    });

    it('is translated', () => {
        renderWithI18n(<ErrorPage status={404} />, {
            dictionary: {
                'Page not found': 'Page introuvable',
                'The page you are looking for does not exist.': "La page que vous cherchez n'existe pas.",
                'Go to the home page': "Retour à l'accueil",
            },
        });

        expect(screen.getByRole('heading', { name: 'Page introuvable' })).toBeInTheDocument();
        expect(screen.getByRole('link', { name: "Retour à l'accueil" })).toBeInTheDocument();
    });

    it('leads back to the home page', () => {
        renderWithI18n(<ErrorPage status={404} />);

        expect(screen.getByRole('link', { name: 'Go to the home page' })).toHaveAttribute('href', '/');
    });

    it('goes back in the browser history', () => {
        const back = vi.spyOn(window.history, 'back').mockImplementation(() => {});

        renderWithI18n(<ErrorPage status={403} />);
        fireEvent.click(screen.getByRole('button', { name: 'Go back' }));

        expect(back).toHaveBeenCalledTimes(1);
    });
});
