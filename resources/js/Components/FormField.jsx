import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';

/**
 * Label + input + hint + validation error. Pass the input as children and
 * give it the same id.
 */
export default function FormField({
    id,
    label,
    error,
    hint,
    required = false,
    children,
    className = '',
}) {
    return (
        <div className={className}>
            <InputLabel htmlFor={id} value={required ? `${label} *` : label} />

            <div className="mt-1">{children}</div>

            {hint && !error && (
                <p className="mt-1 text-sm text-gray-500">{hint}</p>
            )}

            <InputError message={error} className="mt-2" />
        </div>
    );
}
