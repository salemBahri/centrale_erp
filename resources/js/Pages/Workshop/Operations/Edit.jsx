import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { Head } from '@inertiajs/react';
import OperationForm from './Partials/OperationForm';

export default function Edit({ operation, departments, workCenters }) {
    const { t } = useTranslation();

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('Edit operation')} <span className="font-mono">{operation.code}</span>
                </h2>
            }
        >
            <Head title={t('Edit operation')} />

            <div className="py-8">
                <div className="mx-auto max-w-3xl sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <OperationForm mode="edit" operation={operation} departments={departments} workCenters={workCenters} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
