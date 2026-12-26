import Badge from '@/Components/Badge';
import Checkbox from '@/Components/Checkbox';
import DataTable from '@/Components/DataTable';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import SelectInput from '@/Components/SelectInput';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { cleanWorkshopFilters } from '@/lib/workshop';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const buttonLink =
    'inline-flex items-center rounded-md border border-transparent bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-gray-700 focus:outline-none';

export default function Index({ employees, filters, departments, can }) {
    const { t } = useTranslation();
    const [form, setForm] = useState({
        search: filters.search ?? '',
        department: filters.department ?? '',
        show_inactive: Boolean(filters.show_inactive),
    });

    const apply = (next) => {
        router.get(route('workshop.employees.index'), cleanWorkshopFilters(next), {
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
        const empty = { search: '', department: '', show_inactive: false };
        setForm(empty);
        apply(empty);
    };

    const columns = [
        { key: 'code', label: t('Code'), render: (row) => <span className="font-mono">{row.code}</span> },
        { key: 'name', label: t('Name') },
        { key: 'department', label: t('Department') },
        { key: 'job_title', label: t('Job title'), render: (row) => row.job_title ?? '' },
        { key: 'phone', label: t('Phone'), render: (row) => <span dir="ltr">{row.phone ?? ''}</span> },
        {
            key: 'account',
            label: t('Account'),
            render: (row) => (row.has_account ? <Badge tone="blue">{row.account ?? t('Linked')}</Badge> : ''),
        },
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
                <Link href={route('workshop.employees.edit', row.id)} className="text-indigo-600 hover:text-indigo-800">
                    {t('Edit')}
                </Link>
            ),
        });
    }

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between gap-4">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">{t('Employees')}</h2>

                    {can.manage && (
                        <Link href={route('workshop.employees.create')} className={buttonLink}>
                            {t('Add employee')}
                        </Link>
                    )}
                </div>
            }
        >
            <Head title={t('Employees')} />

            <div className="py-8">
                <div className="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                    <form onSubmit={submit} className="flex flex-wrap items-end gap-3 bg-white p-4 shadow-sm sm:rounded-lg">
                        <div className="min-w-[14rem] flex-1">
                            <label htmlFor="search" className="sr-only">
                                {t('Search')}
                            </label>
                            <TextInput
                                id="search"
                                type="search"
                                className="block w-full"
                                placeholder={t('Search by code, name or phone')}
                                value={form.search}
                                onChange={(event) => change({ search: event.target.value })}
                            />
                        </div>

                        <div>
                            <label htmlFor="department" className="sr-only">
                                {t('Department')}
                            </label>
                            <SelectInput
                                id="department"
                                value={form.department}
                                onChange={(event) => change({ department: event.target.value }, true)}
                            >
                                <option value="">{t('All departments')}</option>
                                {departments.map((department) => (
                                    <option key={department.id} value={department.id}>
                                        {department.code} - {department.name}
                                    </option>
                                ))}
                            </SelectInput>
                        </div>

                        <label className="flex items-center gap-2 text-sm text-gray-700">
                            <Checkbox
                                checked={form.show_inactive}
                                onChange={(event) => change({ show_inactive: event.target.checked }, true)}
                            />
                            {t('Show inactive employees')}
                        </label>

                        <PrimaryButton type="submit">{t('Filter')}</PrimaryButton>
                        <SecondaryButton type="button" onClick={reset}>
                            {t('Reset')}
                        </SecondaryButton>
                    </form>

                    <DataTable columns={columns} rows={employees} caption={t('Employees')} emptyMessage={t('No employees found.')} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
