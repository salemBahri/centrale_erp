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

    // Keep <html lang dir> in step with the language.
    useEffect(() => {
        document.documentElement.lang = state.locale;
        document.documentElement.dir = state.direction;
    }, [state.locale, state.direction]);

    // When a visit brings another language, load its dictionary and switch.
    useEffect(() => {
        let active = true;

        const stop = router.on('navigate', (event) => {
            const { locale, direction } = event.detail.page.props;

            if (!locale || locale === currentLocale.current) {
                return;
            }

            currentLocale.current = locale;

            loadDictionary(locale).then((dictionary) => {
                if (active) {
                    setState({ locale, direction, dictionary });
                }
            });
        });

        return () => {
            active = false;
            stop();
        };
    }, []);

    const t = useCallback(
        (key, params) => translate(state.dictionary, key, params),
        [state.dictionary],
    );

    const value = useMemo(
        () => ({ locale: state.locale, direction: state.direction, t }),
        [state.locale, state.direction, t],
    );

    return (
        <I18nContext.Provider value={value}>{children}</I18nContext.Provider>
    );
}

export function useTranslation() {
    return useContext(I18nContext);
}
