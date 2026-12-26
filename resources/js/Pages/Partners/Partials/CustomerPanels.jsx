import { useTranslation } from '@/i18n/I18nProvider';

/** Placeholders: the balance and the order history are filled in when sales and invoicing exist. */
export default function CustomerPanels() {
    const { t } = useTranslation();

    return (
        <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
            {['Balance', 'Order history'].map((title) => (
                <section key={title} className="rounded-lg border border-dashed border-gray-300 bg-white p-4 sm:p-6">
                    <h3 className="text-lg font-semibold text-gray-800">{t(title)}</h3>
                    <p className="mt-2 text-sm text-gray-500">{t('Coming with the sales module.')}</p>
                </section>
            ))}
        </div>
    );
}
