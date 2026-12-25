import { I18nProvider, useTranslation } from '@/i18n/I18nProvider';
import { router } from '@/tests/inertiaMock';
import { act, render, screen, waitFor } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

function Probe() {
    const { t, locale, direction } = useTranslation();

    return (
        <div>
            <span data-testid="locale">{locale}</span>
            <span data-testid="direction">{direction}</span>
            <p>{t('Dashboard')}</p>
        </div>
    );
}

const renderProvider = (props = {}) =>
    render(
        <I18nProvider
            initialLocale="fr"
            initialDirection="ltr"
            initialDictionary={{ Dashboard: 'Tableau de bord' }}
            {...props}
        >
            <Probe />
        </I18nProvider>,
    );

const navigateTo = (locale, direction) => {
    const [event, handler] = router.on.mock.calls[0];

    expect(event).toBe('navigate');

    act(() => handler({ detail: { page: { props: { locale, direction } } } }));
};

describe('I18nProvider', () => {
    it('translates with the initial dictionary', () => {
        renderProvider();

        expect(screen.getByText('Tableau de bord')).toBeInTheDocument();
        expect(screen.getByTestId('locale')).toHaveTextContent('fr');
    });

    it('writes the language and direction on the html element', () => {
        renderProvider();

        expect(document.documentElement.lang).toBe('fr');
        expect(document.documentElement.dir).toBe('ltr');
    });

    it('switches language and direction when a visit brings another language', async () => {
        renderProvider();

        navigateTo('ar', 'rtl');

            await waitFor(() => {
            expect(screen.getByText('لوحة التحكم')).toBeInTheDocument();
            expect(document.documentElement.dir).toBe('rtl');
            expect(document.documentElement.lang).toBe('ar');
        });
        expect(screen.getByTestId('locale')).toHaveTextContent('ar');
    });

    it('ignores a visit that keeps the same language', async () => {
        renderProvider();

        navigateTo('fr', 'ltr');
        await Promise.resolve();

        expect(screen.getByText('Tableau de bord')).toBeInTheDocument();
    });

    it('stops listening when it is removed', () => {
        const stop = vi.fn();
        router.on.mockReturnValueOnce(stop);

        const { unmount } = renderProvider();
        unmount();

        expect(stop).toHaveBeenCalledTimes(1);
    });

    it('shows the phrase itself when there is no provider', () => {
        render(<Probe />);

        expect(screen.getByText('Dashboard')).toBeInTheDocument();
    });
});
