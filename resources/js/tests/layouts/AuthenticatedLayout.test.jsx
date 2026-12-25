import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { renderWithI18n } from '@/tests/helpers';
import { setPageProps } from '@/tests/inertiaMock';
import { fireEvent, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

beforeEach(() => {
    setPageProps({
        app: { name: 'RABT ERP' },
        auth: { user: { id: 1, name: 'Amel', email: 'amel@example.com' }, permissions: [] },
        locale: 'en',
        locales: [
            { code: 'ar', name: 'العربية', dir: 'rtl' },
            { code: 'en', name: 'English', dir: 'ltr' },
        ],
        flash: { success: 'Profile updated.' },
    });
});

const layout = () =>
    renderWithI18n(
        <AuthenticatedLayout header={<h2>Page title</h2>}>
            <p>Page content</p>
        </AuthenticatedLayout>,
    );

describe('AuthenticatedLayout', () => {
    it('shows the header, the content, the user and the language switch', () => {
        layout();

        expect(screen.getByText('Page title')).toBeInTheDocument();
        expect(screen.getByText('Page content')).toBeInTheDocument();
        expect(screen.getByText('Amel')).toBeInTheDocument();
        expect(screen.getByRole('combobox', { name: /Language/ })).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Dashboard' })).toBeInTheDocument();
    });

    it('shows flash messages as a toast', () => {
        layout();

        expect(screen.getByRole('status')).toHaveTextContent('Profile updated.');
    });

    it('opens the navigation drawer from the menu button', () => {
        layout();

        expect(screen.queryByRole('button', { name: 'Close menu' })).toBeNull();

        fireEvent.click(screen.getByRole('button', { name: 'Open menu' }));

        expect(screen.getByRole('button', { name: 'Close menu' })).toBeInTheDocument();
    });
});
