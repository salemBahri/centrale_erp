import { useTranslation } from '@/i18n/I18nProvider';

const alignment = (column) =>
    column.numeric ? 'text-end tabular-nums' : 'text-start';

/**
 * Presentational table. columns: [{ key, label, numeric?, render?(row) }].
 * Alignment uses logical classes, so it follows the language direction.
 * Sorting and paging come from the server and are added with the first
 * real list.
 */
export default function DataTable({
    columns,
    rows,
    rowKey = 'id',
    caption,
    emptyMessage,
    className = '',
}) {
    const { t } = useTranslation();

    return (
        <div
            className={
                'overflow-x-auto rounded-lg bg-white shadow-sm ' + className
            }
        >
            <table className="min-w-full divide-y divide-gray-200 text-sm">
                {caption && <caption className="sr-only">{caption}</caption>}

                <thead className="bg-gray-50">
                    <tr>
                        {columns.map((column) => (
                            <th
                                key={column.key}
                                scope="col"
                                className={
                                    'px-4 py-3 font-semibold text-gray-600 ' +
                                    alignment(column)
                                }
                            >
                                {column.label}
                            </th>
                        ))}
                    </tr>
                </thead>

                <tbody className="divide-y divide-gray-100">
                    {rows.length === 0 ? (
                        <tr>
                            <td
                                colSpan={columns.length}
                                className="px-4 py-8 text-center text-gray-500"
                            >
                                {emptyMessage ?? t('No data to display')}
                            </td>
                        </tr>
                    ) : (
                        rows.map((row) => (
                            <tr key={row[rowKey]} className="hover:bg-gray-50">
                                {columns.map((column) => (
                                    <td
                                        key={column.key}
                                        className={
                                            'px-4 py-3 text-gray-900 ' +
                                            alignment(column)
                                        }
                                    >
                                        {column.render
                                            ? column.render(row)
                                            : row[column.key]}
                                    </td>
                                ))}
                            </tr>
                        ))
                    )}
                </tbody>
            </table>
        </div>
    );
}
