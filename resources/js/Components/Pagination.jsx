import { useTranslation } from '@/i18n/I18nProvider';
import { Link } from '@inertiajs/react';

/** Previous / next with the range shown. Takes a Laravel paginator as sent by the server. */
export default function Pagination({ paginator, className = '' }) {
    const { t } = useTranslation();

    if (!paginator || paginator.total === 0) {
        return null;
    }

    const link = (url, label) =>
        url ? (
            <Link
                href={url}
                preserveScroll
                className="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50"
            >
                {label}
            </Link>
        ) : (
            <span className="rounded-md border border-gray-200 bg-gray-50 px-3 py-1.5 text-sm text-gray-400">
                {label}
            </span>
        );

    return (
        <nav
            className={
                'flex flex-wrap items-center justify-between gap-3 ' + className
            }
            aria-label="pagination"
        >
            <p className="text-sm text-gray-600">
                {t('Showing :from to :to of :total', {
                    from: paginator.from,
                    to: paginator.to,
                    total: paginator.total,
                })}
            </p>

            <div className="flex gap-2">
                {link(paginator.prev_page_url, t('Previous'))}
                {link(paginator.next_page_url, t('Next'))}
            </div>
        </nav>
    );
}
