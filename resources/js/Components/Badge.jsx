const tones = {
    gray: 'bg-gray-100 text-gray-700',
    green: 'bg-green-100 text-green-800',
    blue: 'bg-blue-100 text-blue-800',
    amber: 'bg-amber-100 text-amber-800',
};

/** A small label: a status or a yes/no flag. */
export default function Badge({ tone = 'gray', children, className = '' }) {
    return (
        <span
            className={
                'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ' +
                (tones[tone] ?? tones.gray) +
                ' ' +
                className
            }
        >
            {children}
        </span>
    );
}
