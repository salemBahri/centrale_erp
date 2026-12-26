import Checkbox from '@/Components/Checkbox';
import ConfirmDialog from '@/Components/ConfirmDialog';
import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';
import TextInput from '@/Components/TextInput';
import { useTranslation } from '@/i18n/I18nProvider';
import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

/**
 * The form of an employee. The code is given by the system when the employee is saved
 * and never changes. Switching a person off asks for confirmation: nobody is deleted.
 */
export default function EmployeeForm({ mode, employee = null, departments = [], users = [] }) {
    const { t } = useTranslation();
    const editing = mode === 'edit';
    const [confirming, setConfirming] = useState(false);

    const { data, setData, post, put, processing, errors } = useForm({
        name: employee?.name ?? '',
        department_id: employee?.department_id ?? '',
        user_id: employee?.user_id ?? '',
        phone: employee?.phone ?? '',
        job_title: employee?.job_title ?? '',
        is_active: employee?.is_active ?? true,
    });

    const save = () => {
        put(route('workshop.employees.update', employee.id), { onFinish: () => setConfirming(false) });
    };

    const submit = (event) => {
        event.preventDefault();

        if (!editing) {
            post(route('workshop.employees.store'));
        } else if (employee.is_active && !data.is_active) {
            setConfirming(true);
        } else {
            save();
        }
    };

    return (
        <>
            <form onSubmit={submit} className="space-y-6">
                <div>
                    <p className="text-sm font-medium text-gray-700">{t('Code')}</p>
                    {editing ? (
                        <p className="mt-1 font-mono text-gray-900">{employee.code}</p>
                    ) : (
                        <p className="mt-1 text-sm text-gray-500">{t('The code is given when you save.')}</p>
                    )}
                </div>

                <FormField id="name" label={t('Name')} error={errors.name} required>
                    <TextInput id="name" className="block w-full" value={data.name} onChange={(event) => setData('name', event.target.value)} />
                </FormField>

                <FormField id="department_id" label={t('Department')} error={errors.department_id} required>
                    <SelectInput
                        id="department_id"
                        className="block w-full"
                        value={data.department_id}
                        onChange={(event) => setData('department_id', event.target.value)}
                    >
                        <option value="">{t('Choose a department')}</option>
                        {departments.map((department) => (
                            <option key={department.id} value={department.id}>
                                {department.code} - {department.name}
                            </option>
                        ))}
                    </SelectInput>
                </FormField>

                <FormField id="job_title" label={t('Job title')} error={errors.job_title}>
                    <TextInput id="job_title" className="block w-full" value={data.job_title} onChange={(event) => setData('job_title', event.target.value)} />
                </FormField>

                <FormField id="phone" label={t('Phone')} error={errors.phone}>
                    <TextInput id="phone" className="block w-full" dir="ltr" value={data.phone} onChange={(event) => setData('phone', event.target.value)} />
                </FormField>

                <FormField id="user_id" label={t('User account')} error={errors.user_id} hint={t('Optional: the account this employee signs in with.')}>
                    <SelectInput id="user_id" className="block w-full" value={data.user_id ?? ''} onChange={(event) => setData('user_id', event.target.value)}>
                        <option value="">{t('No user account')}</option>
                        {users.map((user) => (
                            <option key={user.id} value={user.id}>
                                {user.name} ({user.email})
                            </option>
                        ))}
                    </SelectInput>
                </FormField>

                {editing && (
                    <section>
                        <label className="flex items-center gap-2 text-sm text-gray-700">
                            <Checkbox
                                name="is_active"
                                checked={Boolean(data.is_active)}
                                onChange={(event) => setData('is_active', event.target.checked)}
                            />
                            {t('Active')}
                        </label>
                    </section>
                )}

                <div className="flex items-center justify-end gap-3">
                    <Link
                        href={route('workshop.employees.index')}
                        className="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none"
                    >
                        {t('Cancel')}
                    </Link>
                    <PrimaryButton type="submit" disabled={processing}>
                        {t('Save')}
                    </PrimaryButton>
                </div>
            </form>

            {editing && (
                <ConfirmDialog
                    open={confirming}
                    danger
                    title={t('Deactivate :name?', { name: employee.code })}
                    message={t('It will no longer be offered when adding new records. Existing records keep it.')}
                    confirmLabel={t('Deactivate')}
                    processing={processing}
                    onConfirm={save}
                    onCancel={() => setConfirming(false)}
                />
            )}
        </>
    );
}
