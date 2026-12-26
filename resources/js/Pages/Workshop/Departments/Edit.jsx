import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { Head } from '@inertiajs/react';
import DepartmentForm from './Partials/DepartmentForm';

export default function Edit({ department }) {
    const { t } = useTranslation();

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('Edit department')} <span className="font-mono">{department.code}</span>
                </h2>
            }
        >
            <Head title={t('Edit department')} />

            <div className="py-8">
                <div className="mx-auto max-w-3xl sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <DepartmentForm mode="edit" department={department} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
