import { router } from '@inertiajs/react';
import {
    createContext,
    useCallback,
    useContext,
    useEffect,
    useMemo,
    useRef,
    useState,
} from 'react';
import { loadDictionary } from './dictionaries';
import { translate } from './translate';

const I18nContext = createContext({
    locale: 'en',
    direction: 'ltr',
    t: (key, params) => translate({}, key, params),
    applyLocale: () => {},
});

export function I18nProvider({
    initialLocale,
    initialDirection,
    initialDictionary,
    children,
}) {
    const [state, setState] = useState({
        locale: initialLocale,
        direction: initialDirection,
        dictionary: initialDictionary,
    });
    const currentLocale = useRef(initialLocale);
    const mounted = useRef(true);

    // Keep <html lang dir> in step with the language.
    useEffect(() => {
        document.documentElement.lang = state.locale;
        document.documentElement.dir = state.direction;
    }, [state.locale, state.direction]);

    // Switch to another language: load its dictionary, then change everything at once.
    const applyLocale = useCallback((locale, direction) => {
        if (!locale || locale === currentLocale.current) {
            return;
        }

        currentLocale.current = locale;

        loadDictionary(locale)
            .then((dictionary) => {
                if (mounted.current) {
                    setState({ locale, direction: direction || 'ltr', dictionary });
                }
            })
            .catch((error) => {
                // Let the next attempt retry instead of staying stuck on a language that never loaded.
                currentLocale.current = state.locale;
                console.error('Could not load the dictionary of "' + locale + '".', error);
            });
    }, [state.locale]);

    // A visit that brings another language (for instance after a redirect).
    useEffect(() => {
        mounted.current = true;

        const stop = router.on('navigate', (event) => {
            const { locale, direction } = event.detail.page.props;

            applyLocale(locale, direction);
        });

        return () => {
            mounted.current = false;
            stop();
        };
    }, [applyLocale]);

    const t = useCallback(
        (key, params) => translate(state.dictionary, key, params),
        [state.dictionary],
    );

    const value = useMemo(
        () => ({ locale: state.locale, direction: state.direction, t, applyLocale }),
        [state.locale, state.direction, t, applyLocale],
    );

    return (
        <I18nContext.Provider value={value}>{children}</I18nContext.Provider>
    );
}

export function useTranslation() {
    return useContext(I18nContext);
}
