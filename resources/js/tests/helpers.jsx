import { I18nProvider } from '@/i18n/I18nProvider';
import { render } from '@testing-library/react';

export function renderWithI18n(
    ui,
    { locale = 'en', direction = 'ltr', dictionary = {} } = {},
) {
    return render(
        <I18nProvider
            initialLocale={locale}
            initialDirection={direction}
            initialDictionary={dictionary}
        >
            {ui}
        </I18nProvider>,
    );
}
