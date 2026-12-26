import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { partyTexts } from '@/lib/partners';
import { Head } from '@inertiajs/react';
import AddressesSection from './Partials/AddressesSection';
import ContactsSection from './Partials/ContactsSection';
import CustomerPanels from './Partials/CustomerPanels';
import PartyForm from './Partials/PartyForm';

export default function Edit({ type, party, kinds, contacts, addresses = [] }) {
    const { t } = useTranslation();
    const title = t(partyTexts[type].edit);

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {title} <span className="font-mono">{party.code}</span>
                </h2>
            }
        >
            <Head title={title} />

            <div className="space-y-6 py-8">
                <div className="mx-auto max-w-4xl sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <PartyForm type={type} mode="edit" party={party} kinds={kinds} />
                    </div>
                </div>

                {type === 'customer' && (
                    <div className="mx-auto max-w-4xl sm:px-6 lg:px-8">
                        <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                            <AddressesSection party={party} addresses={addresses} />
                        </div>
                    </div>
                )}

                <div className="mx-auto max-w-4xl sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <ContactsSection type={type} party={party} contacts={contacts} />
                    </div>
                </div>

                {type === 'customer' && (
                    <div className="mx-auto max-w-4xl sm:px-6 lg:px-8">
                        <CustomerPanels />
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
