import { ToastProvider, useToast } from '@/Components/Toast/ToastProvider';
import { renderWithI18n } from '@/tests/helpers';
import { setPageProps } from '@/tests/inertiaMock';
import { act, fireEvent, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

function Trigger() {
    const toast = useToast();

    return (
        <button type="button" onClick={() => toast.info('Hello there')}>
            fire
        </button>
    );
}

const renderToasts = (flash = {}, children = null) => {
    setPageProps({ flash });

    return renderWithI18n(<ToastProvider>{children}</ToastProvider>);
};

describe('ToastProvider', () => {
    it('shows nothing when there is no flash message', () => {
        renderToasts({});

        expect(screen.queryByRole('status')).toBeNull();
        expect(screen.queryByRole('alert')).toBeNull();
    });

    it('turns a success flash message into a toast', () => {
        renderToasts({ success: 'Saved' });

        expect(screen.getByRole('status')).toHaveTextContent('Saved');
    });

    it('announces an error flash message as an alert', () => {
        renderToasts({ error: 'Something failed' });

        expect(screen.getByRole('alert')).toHaveTextContent('Something failed');
    });

    it('shows each kind of flash message', () => {
        renderToasts({ success: 'Done', error: 'Oops', info: 'FYI' });

        expect(screen.getByText('Done')).toBeInTheDocument();
        expect(screen.getByText('Oops')).toBeInTheDocument();
        expect(screen.getByText('FYI')).toBeInTheDocument();
    });

    it('removes a toast when it is dismissed', () => {
        renderToasts({ success: 'Saved' });

        fireEvent.click(screen.getByRole('button', { name: 'Dismiss' }));

        expect(screen.queryByText('Saved')).toBeNull();
    });

    it('removes a toast by itself after five seconds', () => {
        vi.useFakeTimers();
        renderToasts({ success: 'Saved' });

        expect(screen.getByText('Saved')).toBeInTheDocument();

        act(() => {
            vi.advanceTimersByTime(5000);
        });

        expect(screen.queryByText('Saved')).toBeNull();
    });

    it('lets code show a toast', () => {
        renderToasts({}, <Trigger />);

        fireEvent.click(screen.getByRole('button', { name: 'fire' }));

        expect(screen.getByRole('status')).toHaveTextContent('Hello there');
    });

    it('translates the dismiss button', () => {
        setPageProps({ flash: { success: 'Enregistré' } });
        renderWithI18n(<ToastProvider />, { dictionary: { Dismiss: 'Fermer' } });

        expect(screen.getByRole('button', { name: 'Fermer' })).toBeInTheDocument();
    });
});
