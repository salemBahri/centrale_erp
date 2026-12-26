import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { Head } from '@inertiajs/react';
import ItemForm from './Partials/ItemForm';

export default function Create({ types, units, canViewCosts }) {
    const { t } = useTranslation();

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('New item')}
                </h2>
            }
        >
            <Head title={t('New item')} />

            <div className="py-8">
                <div className="mx-auto max-w-4xl sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <ItemForm
                            mode="create"
                            types={types}
                            units={units}
                            canViewCosts={canViewCosts}
                        />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
