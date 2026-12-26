import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { Head } from '@inertiajs/react';
import ItemForm from './Partials/ItemForm';

export default function Edit({ item, canViewCosts }) {
    const { t } = useTranslation();

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('Edit item')} <span className="font-mono">{item.code}</span>
                </h2>
            }
        >
            <Head title={t('Edit item')} />

            <div className="py-8">
                <div className="mx-auto max-w-4xl sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <ItemForm mode="edit" item={item} canViewCosts={canViewCosts} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
