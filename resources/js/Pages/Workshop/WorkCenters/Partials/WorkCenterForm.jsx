import Checkbox from '@/Components/Checkbox';
import ConfirmDialog from '@/Components/ConfirmDialog';
import FormField from '@/Components/FormField';
import NameFields from '@/Components/NameFields';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';
import TextInput from '@/Components/TextInput';
import { useTranslation } from '@/i18n/I18nProvider';
import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

/**
 * The form of a work center. Creating chooses the code; editing shows it but fixes it.
 * Switching a record off asks for confirmation first: it is deactivated, never deleted.
 */
export default function WorkCenterForm({ mode, workCenter = null, departments = [] }) {
    const { t } = useTranslation();
    const record = workCenter;
    const editing = mode === 'edit';
    const [confirming, setConfirming] = useState(false);

    const { data, setData, post, put, processing, errors } = useForm({
        code: '',
        department_id: workCenter?.department_id ?? '',
        names: record?.names ?? { ar: '', fr: '', en: '' },
        is_active: record?.is_active ?? true,
    });

    const save = () => {
        put(route('workshop.work-centers.update', record.id), { onFinish: () => setConfirming(false) });
    };

    const submit = (event) => {
        event.preventDefault();

        if (!editing) {
            post(route('workshop.work-centers.store'));
        } else if (record.is_active && !data.is_active) {
            setConfirming(true);
        } else {
            save();
        }
    };

    return (
        <>
            <form onSubmit={submit} className="space-y-6">
                {editing ? (
                    <div>
                        <p className="text-sm font-medium text-gray-700">{t('Code')}</p>
                        <p className="mt-1 font-mono text-gray-900">{record.code}</p>
                        <p className="mt-1 text-sm text-gray-500">{t('The code cannot be changed once the record exists.')}</p>
                    </div>
                ) : (
                    <FormField id="code" label={t('Code')} error={errors.code} required hint={t('2 to 10 letters or digits.')}>
                        <TextInput
                            id="code"
                            className="block w-full font-mono"
                            dir="ltr"
                            value={data.code}
                            onChange={(event) => setData('code', event.target.value)}
                        />
                    </FormField>
                )}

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

                <NameFields names={data.names} errors={errors} onChange={(names) => setData('names', names)} />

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
                        {errors.is_active && <p className="mt-1 text-sm text-red-600">{errors.is_active}</p>}
                    </section>
                )}

                <div className="flex items-center justify-end gap-3">
                    <Link
                        href={route('workshop.work-centers.index')}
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
                    title={t('Deactivate :name?', { name: record.code })}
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
