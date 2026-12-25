import ConfirmDialog from '@/Components/ConfirmDialog';
import { renderWithI18n } from '@/tests/helpers';
import { fireEvent, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);

const setup = (props = {}, options = {}) => {
    const onConfirm = vi.fn();
    const onCancel = vi.fn();

    renderWithI18n(
        <ConfirmDialog
            open={true}
            title="Delete this order?"
            message="This cannot be undone."
            onConfirm={onConfirm}
            onCancel={onCancel}
            {...props}
        />,
        options,
    );

    return { onConfirm, onCancel };
};

describe('ConfirmDialog', () => {
    it('shows nothing while closed', () => {
        setup({ open: false });

        expect(screen.queryByText('Delete this order?')).toBeNull();
    });

    it('shows the title, the message and the two buttons when open', () => {
        setup();

        expect(screen.getByRole('dialog')).toBeInTheDocument();
        expect(screen.getByText('Delete this order?')).toBeInTheDocument();
        expect(screen.getByText('This cannot be undone.')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Confirm' })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Cancel' })).toBeInTheDocument();
    });

    it('calls onConfirm when confirmed', () => {
        const { onConfirm, onCancel } = setup();

        fireEvent.click(screen.getByRole('button', { name: 'Confirm' }));

        expect(onConfirm).toHaveBeenCalledTimes(1);
        expect(onCancel).not.toHaveBeenCalled();
    });

    it('calls onCancel when cancelled', () => {
        const { onConfirm, onCancel } = setup();

        fireEvent.click(screen.getByRole('button', { name: 'Cancel' }));

        expect(onCancel).toHaveBeenCalledTimes(1);
        expect(onConfirm).not.toHaveBeenCalled();
    });

    it('accepts its own button labels', () => {
        setup({ confirmLabel: 'Delete', cancelLabel: 'Keep' });

        expect(screen.getByRole('button', { name: 'Delete' })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Keep' })).toBeInTheDocument();
    });

    it('disables both buttons while processing', () => {
        setup({ processing: true });

        expect(screen.getByRole('button', { name: 'Confirm' })).toBeDisabled();
        expect(screen.getByRole('button', { name: 'Cancel' })).toBeDisabled();
    });

    it('translates the default labels', () => {
        setup({}, { dictionary: { Confirm: 'Confirmer', Cancel: 'Annuler' } });

        expect(screen.getByRole('button', { name: 'Confirmer' })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Annuler' })).toBeInTheDocument();
    });
});
