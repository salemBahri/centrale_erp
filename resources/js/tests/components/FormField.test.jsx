import FormField from '@/Components/FormField';
import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

const field = (props = {}) =>
    render(
        <FormField id="name" label="Name" {...props}>
            <input id="name" />
        </FormField>,
    );

describe('FormField', () => {
    it('links the label to its input', () => {
        field();

        expect(screen.getByLabelText('Name')).toBeInTheDocument();
    });

    it('marks a required field', () => {
        field({ required: true });

        expect(screen.getByLabelText('Name *')).toBeInTheDocument();
    });

    it('shows the hint when there is no error', () => {
        field({ hint: 'As on the ID card' });

        expect(screen.getByText('As on the ID card')).toBeInTheDocument();
    });

    it('shows the error instead of the hint', () => {
        field({ hint: 'As on the ID card', error: 'The name is required.' });

        expect(screen.getByText('The name is required.')).toBeInTheDocument();
        expect(screen.queryByText('As on the ID card')).toBeNull();
    });
});
