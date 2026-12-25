import { useTranslation } from '@/i18n/I18nProvider';
import { router, usePage } from '@inertiajs/react';

export default function LocaleSwitcher({ className = '' }) {
    const { locales, locale } = usePage().props;
    const { t } = useTranslation();

    const change = (event) => {
        router.post(
            route('locale.update'),
            { locale: event.target.value },
            { preserveScroll: true, preserveState: true },
        );
    };

    return (
        <label className={'inline-flex items-center ' + className}>
            <span className="sr-only">{t('Language')}</span>
            <select
                value={locale}
                onChange={change}
                className="rounded-md border-gray-300 py-1 pe-8 ps-2 text-sm text-gray-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            >
                {locales.map((item) => (
                    <option key={item.code} value={item.code}>
                        {item.name}
                    </option>
                ))}
            </select>
        </label>
    );
}
