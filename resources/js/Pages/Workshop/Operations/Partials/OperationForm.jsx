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
 * The form of an operation. Creating chooses the code; editing shows it but fixes it. The default
 * work center must belong to the chosen department. Switching an operation off asks first.
 */
export default function OperationForm({ mode, operation = null, departments = [], workCenters = [] }) {
    const { t } = useTranslation();
    const editing = mode === 'edit';
    const [confirming, setConfirming] = useState(false);

    const { data, setData, post, put, processing, errors } = useForm({
        code: '',
        department_id: operation?.department_id ?? '',
        default_work_center_id: operation?.default_work_center_id ?? '',
        names: operation?.names ?? { ar: '', fr: '', en: '' },
        is_active: operation?.is_active ?? true,
    });

    const centers = workCenters.filter((center) => String(center.department_id) === String(data.department_id));

    const save = () => {
        put(route('workshop.operations.update', operation.id), { onFinish: () => setConfirming(false) });
    };

    const submit = (event) => {
        event.preventDefault();

        if (!editing) {
            post(route('workshop.operations.store'));
        } else if (operation.is_active && !data.is_active) {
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
                        <p className="mt-1 font-mono text-gray-900">{operation.code}</p>
                        <p className="mt-1 text-sm text-gray-500">{t('The code cannot be changed once the record exists.')}</p>
                    </div>
                ) : (
                    <FormField id="code" label={t('Code')} error={errors.code} required hint={t('2 to 10 letters or digits.')}>
                        <TextInput id="code" className="block w-full font-mono" dir="ltr" value={data.code} onChange={(event) => setData('code', event.target.value)} />
                    </FormField>
                )}

                <FormField id="department_id" label={t('Department')} error={errors.department_id} required>
                    <SelectInput
                        id="department_id"
                        className="block w-full"
                        value={data.department_id}
                        onChange={(event) => setData({ ...data, department_id: event.target.value, default_work_center_id: '' })}
                    >
                        <option value="">{t('Choose a department')}</option>
                        {departments.map((department) => (
                            <option key={department.id} value={department.id}>
                                {department.code} - {department.name}
                            </option>
                        ))}
                    </SelectInput>
                </FormField>

                <FormField id="default_work_center_id" label={t('Default work center')} error={errors.default_work_center_id}>
                    <SelectInput
                        id="default_work_center_id"
                        className="block w-full"
                        value={data.default_work_center_id ?? ''}
                        onChange={(event) => setData('default_work_center_id', event.target.value)}
                    >
                        <option value="">{t('No default work center')}</option>
                        {centers.map((center) => (
                            <option key={center.id} value={center.id}>
                                {center.code} - {center.name}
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
                    </section>
                )}

                <div className="flex items-center justify-end gap-3">
                    <Link
                        href={route('workshop.operations.index')}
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
                    title={t('Deactivate :name?', { name: operation.code })}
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
