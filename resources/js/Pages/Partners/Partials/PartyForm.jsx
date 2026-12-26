import Checkbox from '@/Components/Checkbox';
import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';
import TextArea from '@/Components/TextArea';
import TextInput from '@/Components/TextInput';
import { useTranslation } from '@/i18n/I18nProvider';
import { advanceLabels, salesChannelLabels } from '@/lib/customers';
import { kindLabels, routePrefix } from '@/lib/partners';
import { Link, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const textFields = [
    ['phone', 'Phone', { dir: 'ltr', inputMode: 'tel' }],
    ['email', 'Email', { dir: 'ltr', inputMode: 'email' }],
    ['address_line', 'Address', {}],
    ['city', 'City', {}],
    ['governorate', 'Governorate', {}],
];

/**
 * The form of a customer or a supplier (the same fields for both, and a few more for a customer).
 * Creating gives no code: it is made when the record is saved. Editing shows the code,
 * which never changes, and the active flag. A customer whose phone or tax ID another
 * customer already has is warned, and can save anyway.
 */
export default function PartyForm({ type, mode, party = null, kinds = [] }) {
    const { t } = useTranslation();
    const editing = mode === 'edit';
    const isCustomer = type === 'customer';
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
        sales_channel: party?.sales_channel ?? '',
        advance_type: party?.advance_type ?? 'none',
        advance_value: party?.advance_value ?? '',
        confirm_duplicate: false,
        payment_terms: party?.payment_terms ?? '',
    });

    const [confirming, setConfirming] = useState(false);

    const send = () => {
        if (editing) {
            put(route(`${prefix}.update`, party.id));
        } else {
            post(route(`${prefix}.store`));
        }
    };

    const submit = (event) => {
        event.preventDefault();
        send();
    };

    // "Save anyway": the answer is set first, and the form is sent once the new value is in place.
    useEffect(() => {
        if (confirming && data.confirm_duplicate) {
            setConfirming(false);
            send();
            setData('confirm_duplicate', false);
        }
    }, [confirming, data.confirm_duplicate]);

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

            {errors.duplicate && (
                <div role="alert" className="space-y-3 rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
                    <p>{errors.duplicate}</p>
                    <button
                        type="button"
                        className="rounded-md border border-amber-400 bg-white px-3 py-1 text-xs font-semibold uppercase tracking-widest text-amber-900 hover:bg-amber-100"
                        onClick={() => {
                            setData('confirm_duplicate', true);
                            setConfirming(true);
                        }}
                    >
                        {t('Save anyway')}
                    </button>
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

            {isCustomer && (
                <section className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                    <FormField id="sales_channel" label={t('Sales channel')} error={errors.sales_channel}>
                        <SelectInput
                            id="sales_channel"
                            className="block w-full"
                            value={data.sales_channel ?? ''}
                            onChange={(event) => setData('sales_channel', event.target.value)}
                        >
                            <option value="">{t('Not specified')}</option>
                            {Object.entries(salesChannelLabels).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {t(label)}
                                </option>
                            ))}
                        </SelectInput>
                    </FormField>

                    <FormField
                        id="advance_type"
                        label={t('Advance terms')}
                        error={errors.advance_type}
                        hint={t('The default advance copied to a new quote; changing it later does not alter quotes already made.')}
                    >
                        <SelectInput
                            id="advance_type"
                            className="block w-full"
                            value={data.advance_type ?? 'none'}
                            onChange={(event) => setData('advance_type', event.target.value)}
                        >
                            {Object.entries(advanceLabels).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {t(label)}
                                </option>
                            ))}
                        </SelectInput>
                    </FormField>

                    {data.advance_type && data.advance_type !== 'none' && (
                        <FormField id="advance_value" label={t('Advance value')} error={errors.advance_value}>
                            <TextInput
                                id="advance_value"
                                inputMode="decimal"
                                className="block w-full"
                                dir="ltr"
                                value={data.advance_value ?? ''}
                                onChange={(event) => setData('advance_value', event.target.value)}
                            />
                        </FormField>
                    )}
                </section>
            )}

            {type === 'supplier' && (
                <FormField id="payment_terms" label={t('Payment terms')} error={errors.payment_terms} hint={t('For example: 30 days end of month.')}>
                    <TextInput
                        id="payment_terms"
                        className="block w-full"
                        value={data.payment_terms ?? ''}
                        onChange={(event) => setData('payment_terms', event.target.value)}
                    />
                </FormField>
            )}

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
