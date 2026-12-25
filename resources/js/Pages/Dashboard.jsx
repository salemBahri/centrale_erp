import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { Head, usePage } from '@inertiajs/react';

export default function Dashboard() {
    const { t } = useTranslation();
    const { auth } = usePage().props;

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('Dashboard')}
                </h2>
            }
        >
            <Head title={t('Dashboard')} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                        <p className="text-lg font-medium text-gray-900">
                            {t('Welcome, :name', { name: auth.user.name })}
                        </p>
                        <p className="mt-1 text-sm text-gray-600">
                            {t(
                                'Your work areas will appear here once they are available.',
                            )}
                        </p>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
