import ApplicationLogo from '@/Components/ApplicationLogo';
import { navigation } from '@/config/navigation';
import { useTranslation } from '@/i18n/I18nProvider';
import { visibleGroups } from '@/lib/navigation';
import { Link, usePage } from '@inertiajs/react';

function Brand({ onClick, className = '' }) {
    const { app } = usePage().props;

    return (
        <Link
            href={route('dashboard')}
            onClick={onClick}
            className={
                'flex h-16 shrink-0 items-center gap-3 px-4 ' + className
            }
        >
            <ApplicationLogo className="h-8 w-8 fill-current text-gray-800" />
            <span className="truncate font-semibold text-gray-800">
                {app.name}
            </span>
        </Link>
    );
}

function NavList({ groups, onNavigate }) {
    const { t } = useTranslation();

    return (
        <nav
            className="flex-1 space-y-6 overflow-y-auto px-3 py-4"
            aria-label={t('Main navigation')}
        >
            {groups.map((group) => (
                <div key={group.key}>
                    {group.label && (
                        <p className="mb-2 px-3 text-xs font-semibold uppercase tracking-wide text-gray-400">
                            {t(group.label)}
                        </p>
                    )}

                    <ul className="space-y-1">
                        {group.items.map((item) => {
                            const active = route().current(
                                item.match ?? item.route,
                            );

                            return (
                                <li key={item.key}>
                                    <Link
                                        href={route(item.route)}
                                        onClick={onNavigate}
                                        aria-current={active ? 'page' : undefined}
                                        className={
                                            'block border-s-4 px-3 py-2 text-sm font-medium transition ' +
                                            (active
                                                ? 'border-indigo-500 bg-indigo-50 text-indigo-700'
                                                : 'border-transparent text-gray-600 hover:bg-gray-50 hover:text-gray-900')
                                        }
                                    >
                                        {t(item.label)}
                                    </Link>
                                </li>
                            );
                        })}
                    </ul>
                </div>
            ))}
        </nav>
    );
}

export default function Sidebar({ open, onClose }) {
    const { auth } = usePage().props;
    const { t } = useTranslation();
    const groups = visibleGroups(navigation, auth.permissions);

    return (
        <>
            <aside className="hidden lg:fixed lg:inset-y-0 lg:start-0 lg:z-30 lg:flex lg:w-64 lg:flex-col lg:border-e lg:border-gray-200 lg:bg-white">
                <Brand className="border-b border-gray-200" />
                <NavList groups={groups} />
            </aside>

            {open && (
                <div className="lg:hidden">
                    <div
                        className="fixed inset-0 z-40 bg-gray-900/50"
                        onClick={onClose}
                        aria-hidden="true"
                    />

                    <aside className="fixed inset-y-0 start-0 z-50 flex w-64 flex-col bg-white shadow-xl">
                        <div className="flex items-center border-b border-gray-200 pe-2">
                            <Brand onClick={onClose} className="flex-1" />
                            <button
                                type="button"
                                onClick={onClose}
                                aria-label={t('Close menu')}
                                className="rounded-md p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600 focus:outline-none"
                            >
                                <svg
                                    className="h-6 w-6"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>

                        <NavList groups={groups} onNavigate={onClose} />
                    </aside>
                </div>
            )}
        </>
    );
}
