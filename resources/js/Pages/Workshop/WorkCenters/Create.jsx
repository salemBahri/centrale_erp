import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { Head } from '@inertiajs/react';
import WorkCenterForm from './Partials/WorkCenterForm';

export default function Create({ departments }) {
    const { t } = useTranslation();

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">{t('New work center')}</h2>
            }
        >
            <Head title={t('New work center')} />

            <div className="py-8">
                <div className="mx-auto max-w-3xl sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <WorkCenterForm mode="create" departments={departments} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
