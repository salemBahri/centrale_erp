import LocaleSwitcher from '@/Components/LocaleSwitcher';
import { renderWithI18n } from '@/tests/helpers';
import { router, setPageProps } from '@/tests/inertiaMock';
import { fireEvent, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

beforeEach(() => {
    setPageProps({
        locale: 'fr',
        locales: [
            { code: 'ar', name: 'العربية', dir: 'rtl' },
            { code: 'fr', name: 'Français', dir: 'ltr' },
            { code: 'en', name: 'English', dir: 'ltr' },
        ],
    });
});

describe('LocaleSwitcher', () => {
    it('lists the languages and selects the current one', () => {
        renderWithI18n(<LocaleSwitcher />);

        const select = screen.getByRole('combobox', { name: /Language/ });

        expect(select).toHaveValue('fr');
        expect(screen.getAllByRole('option').map((o) => o.textContent)).toEqual([
            'العربية',
            'Français',
            'English',
        ]);
    });

    it('asks the server to switch language', () => {
        renderWithI18n(<LocaleSwitcher />);

        fireEvent.change(screen.getByRole('combobox', { name: /Language/ }), {
            target: { value: 'ar' },
        });

        expect(router.post).toHaveBeenCalledWith(
            'url:locale.update',
            { locale: 'ar' },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: expect.any(Function),
            },
        );
    });

    it('labels the select in the current language', () => {
        renderWithI18n(<LocaleSwitcher />, { dictionary: { Language: 'Langue' } });

        expect(screen.getByRole('combobox', { name: /Langue/ })).toBeInTheDocument();
    });
});
