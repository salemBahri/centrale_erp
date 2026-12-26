import TextArea from '@/Components/TextArea';
import { fireEvent, render, screen } from '@testing-library/react';
import { createRef } from 'react';
import { describe, expect, it, vi } from 'vitest';

describe('TextArea', () => {
    it('is a multi-line field of three rows with the shared look', () => {
        render(<TextArea aria-label="Notes" className="block w-full" />);

        const field = screen.getByRole('textbox', { name: 'Notes' });

        expect(field.tagName).toBe('TEXTAREA');
        expect(field).toHaveAttribute('rows', '3');
        expect(field).toHaveClass('rounded-md', 'border-gray-300', 'block', 'w-full');
    });

    it('takes its value and its change handler', () => {
        const onChange = vi.fn();

        render(<TextArea aria-label="Notes" value="Pays comptant." onChange={onChange} rows={5} />);

        const field = screen.getByRole('textbox', { name: 'Notes' });

        expect(field).toHaveValue('Pays comptant.');
        expect(field).toHaveAttribute('rows', '5');

        fireEvent.change(field, { target: { value: 'Autre' } });

        expect(onChange).toHaveBeenCalledTimes(1);
    });

    it('hands its element to a ref', () => {
        const ref = createRef();

        render(<TextArea ref={ref} aria-label="Notes" />);

        expect(ref.current.tagName).toBe('TEXTAREA');
    });
});
