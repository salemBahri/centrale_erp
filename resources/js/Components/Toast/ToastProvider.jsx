import { useTranslation } from '@/i18n/I18nProvider';
import { usePage } from '@inertiajs/react';
import {
    createContext,
    useCallback,
    useContext,
    useEffect,
    useMemo,
    useState,
} from 'react';

const LIFETIME_MS = 5000;

const styles = {
    success: 'border-green-200 bg-green-50 text-green-800',
    error: 'border-red-200 bg-red-50 text-red-800',
    info: 'border-blue-200 bg-blue-50 text-blue-800',
};

const ToastContext = createContext({
    success: () => {},
    error: () => {},
    info: () => {},
});

let nextId = 1;

/**
 * Shows short messages. Server flash messages (success, error, info) become
 * toasts automatically; code can also call useToast().success('...').
 */
export function ToastProvider({ children }) {
    const { t } = useTranslation();
    const flash = usePage().props.flash;
    const [toasts, setToasts] = useState([]);

    const dismiss = useCallback((id) => {
        setToasts((current) => current.filter((toast) => toast.id !== id));
    }, []);

    const push = useCallback(
        (type, message) => {
            if (!message) {
                return;
            }

            const id = nextId++;

            setToasts((current) => [...current, { id, type, message }]);
            setTimeout(() => dismiss(id), LIFETIME_MS);
        },
        [dismiss],
    );

    useEffect(() => {
        push('success', flash?.success);
        push('error', flash?.error);
        push('info', flash?.info);
    }, [flash?.success, flash?.error, flash?.info, push]);

    const api = useMemo(
        () => ({
            success: (message) => push('success', message),
            error: (message) => push('error', message),
            info: (message) => push('info', message),
        }),
        [push],
    );

    return (
        <ToastContext.Provider value={api}>
            {children}

            <div
                aria-live="polite"
                className="pointer-events-none fixed bottom-4 end-4 z-[60] flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2"
            >
                {toasts.map((toast) => (
                    <div
                        key={toast.id}
                        role={toast.type === 'error' ? 'alert' : 'status'}
                        className={
                            'pointer-events-auto flex items-start gap-3 rounded-md border p-3 text-sm shadow-lg ' +
                            styles[toast.type]
                        }
                    >
                        <p className="flex-1">{toast.message}</p>
                        <button
                            type="button"
                            onClick={() => dismiss(toast.id)}
                            aria-label={t('Dismiss')}
                            className="text-lg leading-none opacity-60 hover:opacity-100 focus:outline-none"
                        >
                            &times;
                        </button>
                    </div>
                ))}
            </div>
        </ToastContext.Provider>
    );
}

export function useToast() {
    return useContext(ToastContext);
}
