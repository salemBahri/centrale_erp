import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { partyTexts } from '@/lib/partners';
import { Head } from '@inertiajs/react';
import PartyForm from './Partials/PartyForm';

export default function Create({ type, kinds }) {
    const { t } = useTranslation();
    const title = t(partyTexts[type].create);

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold leading-tight text-gray-800">{title}</h2>}>
            <Head title={title} />

            <div className="py-8">
                <div className="mx-auto max-w-4xl sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <PartyForm type={type} mode="create" kinds={kinds} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
