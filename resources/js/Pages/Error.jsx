import { useTranslation } from '@/i18n/I18nProvider';
import { Head } from '@inertiajs/react';

const messages = {
    403: [
        'Forbidden',
        'You do not have permission to view this page.',
    ],
    404: [
        'Page not found',
        'The page you are looking for does not exist.',
    ],
    500: [
        'Server error',
        'Something went wrong on our side. Please try again later.',
    ],
    503: [
        'Service unavailable',
        'The service is temporarily unavailable. Please try again shortly.',
    ],
};

/**
 * Stands alone on purpose: on a 404 no middleware has run, so the shared
 * props (user, locale...) may be missing.
 */
export default function ErrorPage({ status }) {
    const { t } = useTranslation();
    const [title, message] = messages[status] ?? ['Error', ''];

    return (
        <>
            <Head title={t(title)} />

            <div className="flex min-h-screen flex-col items-center justify-center bg-gray-100 px-6 text-center">
                <p className="text-6xl font-bold text-gray-300" dir="ltr">
                    {status}
                </p>

                <h1 className="mt-4 text-2xl font-semibold text-gray-800">
                    {t(title)}
                </h1>

                {message && (
                    <p className="mt-2 max-w-md text-gray-600">{t(message)}</p>
                )}

                <div className="mt-8 flex gap-3">
                    <button
                        type="button"
                        onClick={() => window.history.back()}
                        className="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none"
                    >
                        {t('Go back')}
                    </button>

                    <a
                        href="/"
                        className="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700 focus:outline-none"
                    >
                        {t('Go to the home page')}
                    </a>
                </div>
            </div>
        </>
    );
}
