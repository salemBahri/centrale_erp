import Checkbox from '@/Components/Checkbox';
import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';
import TextArea from '@/Components/TextArea';
import TextInput from '@/Components/TextInput';
import { useTranslation } from '@/i18n/I18nProvider';
import { kindLabels, routePrefix } from '@/lib/partners';
import { Link, useForm } from '@inertiajs/react';

const textFields = [
    ['phone', 'Phone', { dir: 'ltr', inputMode: 'tel' }],
    ['email', 'Email', { dir: 'ltr', inputMode: 'email' }],
    ['address_line', 'Address', {}],
    ['city', 'City', {}],
    ['governorate', 'Governorate', {}],
];

/**
 * The form of a customer or a supplier (the same fields for both). Creating
 * gives no code: it is made when the record is saved. Editing shows the code,
 * which never changes, and the active flag.
 */
export default function PartyForm({ type, mode, party = null, kinds = [] }) {
    const { t } = useTranslation();
    const editing = mode === 'edit';
    const prefix = routePrefix[type];

    const { data, setData, post, put, processing, errors } = useForm({
        name: party?.name ?? '',
        kind: party?.kind ?? 'company',
        phone: party?.phone ?? '',
        email: party?.email ?? '',
        address_line: party?.address_line ?? '',
        city: party?.city ?? '',
        governorate: party?.governorate ?? '',
        country: party?.country ?? '',
        tax_id: party?.tax_id ?? '',
        notes: party?.notes ?? '',
        is_active: party?.is_active ?? true,
    });

    const submit = (event) => {
        event.preventDefault();

        if (editing) {
            put(route(`${prefix}.update`, party.id));
        } else {
            post(route(`${prefix}.store`));
        }
    };

    const text = (name, label, extra = {}) => (
        <FormField key={name} id={name} label={t(label)} error={errors[name]}>
            <TextInput
                id={name}
                className="block w-full"
                value={data[name] ?? ''}
                onChange={(event) => setData(name, event.target.value)}
                {...extra}
            />
        </FormField>
    );

    return (
        <form onSubmit={submit} className="space-y-6">
            {errors.form && (
                <div role="alert" className="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                    {errors.form}
                </div>
            )}

            {editing && (
                <div>
                    <p className="text-sm font-medium text-gray-700">{t('Code')}</p>
                    <p className="mt-1 font-mono text-gray-900">{party.code}</p>
                    <p className="mt-1 text-sm text-gray-500">{t('The code is given when the record is saved and never changes.')}</p>
                </div>
            )}

            <section className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                <div className="sm:col-span-2">
                    <FormField id="name" label={t('Name')} error={errors.name} required>
                        <TextInput
                            id="name"
                            className="block w-full"
                            value={data.name}
                            onChange={(event) => setData('name', event.target.value)}
                        />
                    </FormField>
                </div>

                <FormField id="kind" label={t('Kind')} error={errors.kind} required>
                    <SelectInput
                        id="kind"
                        className="block w-full"
                        value={data.kind}
                        onChange={(event) => setData('kind', event.target.value)}
                    >
                        {kinds.map((kind) => (
                            <option key={kind} value={kind}>
                                {t(kindLabels[kind] ?? kind)}
                            </option>
                        ))}
                    </SelectInput>
                </FormField>
            </section>

            <section className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                {textFields.map(([name, label, extra]) => text(name, label, extra))}

                <FormField id="country" label={t('Country')} error={errors.country} hint={t('Two-letter country code, such as TN.')}>
                    <TextInput
                        id="country"
                        className="block w-full uppercase"
                        dir="ltr"
                        maxLength={2}
                        value={data.country ?? ''}
                        onChange={(event) => setData('country', event.target.value)}
                    />
                </FormField>

                <FormField id="tax_id" label={t('Tax ID')} error={errors.tax_id}>
                    <TextInput
                        id="tax_id"
                        className="block w-full"
                        dir="ltr"
                        value={data.tax_id ?? ''}
                        onChange={(event) => setData('tax_id', event.target.value)}
                    />
                </FormField>
            </section>

            <FormField id="notes" label={t('Notes')} error={errors.notes}>
                <TextArea
                    id="notes"
                    className="block w-full"
                    value={data.notes ?? ''}
                    onChange={(event) => setData('notes', event.target.value)}
                />
            </FormField>

            {editing && (
                <label className="flex items-center gap-2 text-sm text-gray-700">
                    <Checkbox
                        name="is_active"
                        checked={Boolean(data.is_active)}
                        onChange={(event) => setData('is_active', event.target.checked)}
                    />
                    {t('Active')}
                </label>
            )}

            <div className="flex items-center justify-end gap-3">
                <Link
                    href={route(`${prefix}.index`)}
                    className="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none"
                >
                    {t('Cancel')}
                </Link>
                <PrimaryButton type="submit" disabled={processing}>
                    {t('Save')}
                </PrimaryButton>
            </div>
        </form>
    );
}
