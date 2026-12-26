import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { Head } from '@inertiajs/react';
import UnitForm from './Partials/UnitForm';

export default function Edit({ unit, categories = [] }) {
    const { t } = useTranslation();

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('Edit unit')} <span className="font-mono">{unit.code}</span>
                </h2>
            }
        >
            <Head title={t('Edit unit')} />

            <div className="py-8">
                <div className="mx-auto max-w-4xl sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <UnitForm mode="edit" unit={unit} categories={categories} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
