import Badge from '@/Components/Badge';
import Checkbox from '@/Components/Checkbox';
import DataTable from '@/Components/DataTable';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import SelectInput from '@/Components/SelectInput';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { cleanPartyFilters, kindLabels, partyTexts, routePrefix } from '@/lib/partners';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const buttonLink =
    'inline-flex items-center rounded-md border border-transparent bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-gray-700 focus:outline-none';

export default function Index({ type, parties, filters, kinds, can }) {
    const { t } = useTranslation();
    const prefix = routePrefix[type];
    const texts = partyTexts[type];

    const [form, setForm] = useState({
        search: filters.search ?? '',
        kind: filters.kind ?? '',
        show_inactive: Boolean(filters.show_inactive),
    });

    const apply = (next) => {
        router.get(route(`${prefix}.index`), cleanPartyFilters(next), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const change = (patch, applyNow = false) => {
        const next = { ...form, ...patch };
        setForm(next);

        if (applyNow) {
            apply(next);
        }
    };

    const submit = (event) => {
        event.preventDefault();
        apply(form);
    };

    const reset = () => {
        const empty = { search: '', kind: '', show_inactive: false };
        setForm(empty);
        apply(empty);
    };

    const columns = [
        { key: 'code', label: t('Code'), render: (row) => <span className="font-mono">{row.code}</span> },
        { key: 'name', label: t('Name') },
        { key: 'kind', label: t('Kind'), render: (row) => t(kindLabels[row.kind] ?? row.kind) },
        { key: 'phone', label: t('Phone'), render: (row) => (row.phone ? <span dir="ltr">{row.phone}</span> : '—') },
        { key: 'city', label: t('City'), render: (row) => row.city ?? '—' },
        {
            key: 'is_active',
            label: t('Status'),
            render: (row) =>
                row.is_active ? <Badge tone="green">{t('Active')}</Badge> : <Badge tone="gray">{t('Inactive')}</Badge>,
        },
    ];

    if (can.manage) {
        columns.push({
            key: 'actions',
            label: t('Actions'),
            render: (row) => (
                <Link href={route(`${prefix}.edit`, row.id)} className="text-indigo-600 hover:text-indigo-800">
                    {t('Edit')}
                </Link>
            ),
        });
    }

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between gap-4">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">{t(texts.title)}</h2>

                    {can.manage && (
                        <Link href={route(`${prefix}.create`)} className={buttonLink}>
                            {t(texts.add)}
                        </Link>
                    )}
                </div>
            }
        >
            <Head title={t(texts.title)} />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 sm:px-6 lg:px-8">
                    <form onSubmit={submit} className="flex flex-wrap items-end gap-3 bg-white p-4 shadow-sm sm:rounded-lg">
                        <div className="min-w-[14rem] flex-1">
                            <label htmlFor="search" className="sr-only">
                                {t('Search')}
                            </label>
                            <TextInput
                                id="search"
                                type="search"
                                className="block w-full"
                                placeholder={t('Search by code, name, phone, email or tax ID')}
                                value={form.search}
                                onChange={(event) => change({ search: event.target.value })}
                            />
                        </div>

                        <div>
                            <label htmlFor="kind" className="sr-only">
                                {t('Kind')}
                            </label>
                            <SelectInput id="kind" value={form.kind} onChange={(event) => change({ kind: event.target.value }, true)}>
                                <option value="">{t('All kinds')}</option>
                                {kinds.map((kind) => (
                                    <option key={kind} value={kind}>
                                        {t(kindLabels[kind] ?? kind)}
                                    </option>
                                ))}
                            </SelectInput>
                        </div>

                        <label className="flex items-center gap-2 text-sm text-gray-700">
                            <Checkbox
                                checked={form.show_inactive}
                                onChange={(event) => change({ show_inactive: event.target.checked }, true)}
                            />
                            {t(texts.showInactive)}
                        </label>

                        <PrimaryButton type="submit">{t('Filter')}</PrimaryButton>
                        <SecondaryButton type="button" onClick={reset}>
                            {t('Reset')}
                        </SecondaryButton>
                    </form>

                    <DataTable columns={columns} rows={parties.data} caption={t(texts.title)} emptyMessage={t(texts.empty)} />

                    <Pagination paginator={parties} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
