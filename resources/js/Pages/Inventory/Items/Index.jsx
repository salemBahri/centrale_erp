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
import { cleanFilters, typeLabels } from '@/lib/items';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const buttonLink =
    'inline-flex items-center rounded-md border border-transparent bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-gray-700 focus:outline-none';

export default function Index({ items, filters, types, can }) {
    const { t } = useTranslation();
    const [form, setForm] = useState({
        search: filters.search ?? '',
        type: filters.type ?? '',
        show_inactive: Boolean(filters.show_inactive),
    });

    const apply = (next) => {
        router.get(route('inventory.items.index'), cleanFilters(next), {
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
        const empty = { search: '', type: '', show_inactive: false };
        setForm(empty);
        apply(empty);
    };

    const amount = (value) => (value === null || value === undefined ? '—' : value);

    const columns = [
        {
            key: 'code',
            label: t('Code'),
            render: (row) => <span className="font-mono">{row.code}</span>,
        },
        { key: 'name', label: t('Name') },
        {
            key: 'type',
            label: t('Type'),
            render: (row) => t(typeLabels[row.type] ?? row.type),
        },
        { key: 'unit', label: t('Unit') },
        {
            key: 'flags',
            label: (
                <span className="sr-only">
                    {t('Purchase')} / {t('Sale')}
                </span>
            ),
            render: (row) => (
                <span className="flex flex-wrap gap-1">
                    {row.can_be_purchased && <Badge tone="blue">{t('Purchase')}</Badge>}
                    {row.can_be_sold && <Badge tone="amber">{t('Sale')}</Badge>}
                </span>
            ),
        },
        {
            key: 'sale_price',
            label: t('Sale price'),
            numeric: true,
            render: (row) => amount(row.sale_price),
        },
    ];

    if (can.view_costs) {
        columns.push({
            key: 'standard_cost',
            label: t('Standard cost'),
            numeric: true,
            render: (row) => amount(row.standard_cost),
        });
    }

    columns.push({
        key: 'is_active',
        label: t('Status'),
        render: (row) =>
            row.is_active ? (
                <Badge tone="green">{t('Active')}</Badge>
            ) : (
                <Badge tone="gray">{t('Inactive')}</Badge>
            ),
    });

    if (can.manage) {
        columns.push({
            key: 'actions',
            label: t('Actions'),
            render: (row) => (
                <Link
                    href={route('inventory.items.edit', row.id)}
                    className="text-indigo-600 hover:text-indigo-800"
                >
                    {t('Edit')}
                </Link>
            ),
        });
    }

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between gap-4">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        {t('Items')}
                    </h2>

                    {can.manage && (
                        <Link href={route('inventory.items.create')} className={buttonLink}>
                            {t('Add item')}
                        </Link>
                    )}
                </div>
            }
        >
            <Head title={t('Items')} />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="flex flex-wrap items-end gap-3 bg-white p-4 shadow-sm sm:rounded-lg"
                    >
                        <div className="min-w-[14rem] flex-1">
                            <label htmlFor="search" className="sr-only">
                                {t('Search')}
                            </label>
                            <TextInput
                                id="search"
                                type="search"
                                className="block w-full"
                                placeholder={t('Search by code or name')}
                                value={form.search}
                                onChange={(event) => change({ search: event.target.value })}
                            />
                        </div>

                        <div>
                            <label htmlFor="type" className="sr-only">
                                {t('Type')}
                            </label>
                            <SelectInput
                                id="type"
                                value={form.type}
                                onChange={(event) => change({ type: event.target.value }, true)}
                            >
                                <option value="">{t('All types')}</option>
                                {types.map((type) => (
                                    <option key={type} value={type}>
                                        {t(typeLabels[type] ?? type)}
                                    </option>
                                ))}
                            </SelectInput>
                        </div>

                        <label className="flex items-center gap-2 text-sm text-gray-700">
                            <Checkbox
                                checked={form.show_inactive}
                                onChange={(event) =>
                                    change({ show_inactive: event.target.checked }, true)
                                }
                            />
                            {t('Show inactive items')}
                        </label>

                        <PrimaryButton type="submit">{t('Filter')}</PrimaryButton>
                        <SecondaryButton type="button" onClick={reset}>
                            {t('Reset')}
                        </SecondaryButton>
                    </form>

                    <DataTable
                        columns={columns}
                        rows={items.data}
                        caption={t('Items')}
                        emptyMessage={t('No items found.')}
                    />

                    <Pagination paginator={items} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
