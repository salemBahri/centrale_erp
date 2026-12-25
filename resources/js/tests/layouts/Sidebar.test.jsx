import Sidebar from '@/Layouts/Sidebar';
import { renderWithI18n } from '@/tests/helpers';
import { setCurrentRoute, setPageProps } from '@/tests/inertiaMock';
import { fireEvent, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);
vi.mock('@/config/navigation', () => ({
    navigation: [
        {
            key: 'main',
            label: null,
            items: [
                { key: 'dashboard', label: 'Dashboard', route: 'dashboard', permission: null },
                { key: 'orders', label: 'Orders', route: 'orders.index', permission: 'orders.view' },
            ],
        },
    ],
}));

const props = (permissions = []) =>
    setPageProps({ app: { name: 'RABT ERP' }, auth: { permissions } });

beforeEach(() => props());

describe('Sidebar', () => {
    it('shows the application name and the entries the user may see', () => {
        renderWithI18n(<Sidebar open={false} onClose={() => {}} />);

        expect(screen.getByText('RABT ERP')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Dashboard' })).toHaveAttribute('href', 'url:dashboard');
        expect(screen.queryByRole('link', { name: 'Orders' })).toBeNull();
    });

    it('shows an entry once the user holds its permission', () => {
        props(['orders.view']);

        renderWithI18n(<Sidebar open={false} onClose={() => {}} />);

        expect(screen.getByRole('link', { name: 'Orders' })).toBeInTheDocument();
    });

    it('marks the current page', () => {
        setCurrentRoute('dashboard');

        renderWithI18n(<Sidebar open={false} onClose={() => {}} />);

        expect(screen.getByRole('link', { name: 'Dashboard' })).toHaveAttribute('aria-current', 'page');
    });

    it('translates the entries', () => {
        renderWithI18n(<Sidebar open={false} onClose={() => {}} />, {
            dictionary: { Dashboard: 'Tableau de bord' },
        });

        expect(screen.getByRole('link', { name: 'Tableau de bord' })).toBeInTheDocument();
    });

    it('has only the desktop navigation while the drawer is closed', () => {
        renderWithI18n(<Sidebar open={false} onClose={() => {}} />);

        expect(screen.getAllByRole('navigation')).toHaveLength(1);
        expect(screen.queryByRole('button', { name: 'Close menu' })).toBeNull();
    });

    it('adds the drawer when open and closes it from its button', () => {
        const onClose = vi.fn();

        renderWithI18n(<Sidebar open={true} onClose={onClose} />);

        expect(screen.getAllByRole('navigation')).toHaveLength(2);

        fireEvent.click(screen.getByRole('button', { name: 'Close menu' }));

        expect(onClose).toHaveBeenCalledTimes(1);
    });
});
