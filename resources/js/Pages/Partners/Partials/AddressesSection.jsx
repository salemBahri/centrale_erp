import Badge from '@/Components/Badge';
import Checkbox from '@/Components/Checkbox';
import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import SelectInput from '@/Components/SelectInput';
import TextInput from '@/Components/TextInput';
import { useTranslation } from '@/i18n/I18nProvider';
import { addressKindLabels } from '@/lib/customers';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';

/** Adds an address (no `address`) or changes one. Each form has its own errors. */
function AddressForm({ party, address = null, onDone }) {
    const { t } = useTranslation();
    const idPrefix = address ? `address-${address.id}` : 'address-new';

    const { data, setData, post, put, processing, errors, reset } = useForm({
        kind: address?.kind ?? 'delivery',
        label: address?.label ?? '',
        address_line: address?.address_line ?? '',
        city: address?.city ?? '',
        governorate: address?.governorate ?? '',
        country: address?.country ?? '',
        is_default: address?.is_default ?? false,
        is_active: address?.is_active ?? true,
    });

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            if (!address) {
                reset();
            }

            onDone();
        },
    };

    const submit = (event) => {
        event.preventDefault();

        if (address) {
            put(route('customers.addresses.update', [party.id, address.id]), options);
        } else {
            post(route('customers.addresses.store', party.id), options);
        }
    };

    const field = (name, label, extra = {}, required = false) => (
        <FormField id={`${idPrefix}-${name}`} label={t(label)} error={errors[name]} required={required}>
            <TextInput
                id={`${idPrefix}-${name}`}
                className="block w-full"
                value={data[name] ?? ''}
                onChange={(event) => setData(name, event.target.value)}
                {...extra}
            />
        </FormField>
    );

    return (
        <form onSubmit={submit} className="space-y-4 rounded-md border border-gray-200 bg-gray-50 p-4">
            {errors.form && (
                <div role="alert" className="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                    {errors.form}
                </div>
            )}

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <FormField id={`${idPrefix}-kind`} label={t('Address kind')} error={errors.kind} required>
                    <SelectInput
                        id={`${idPrefix}-kind`}
                        className="block w-full"
                        value={data.kind}
                        onChange={(event) => setData('kind', event.target.value)}
                    >
                        {Object.entries(addressKindLabels).map(([value, label]) => (
                            <option key={value} value={value}>
                                {t(label)}
                            </option>
                        ))}
                    </SelectInput>
                </FormField>
                {field('label', 'Address label')}
                {field('address_line', 'Address', {}, true)}
                {field('city', 'City')}
                {field('governorate', 'Governorate')}
                {field('country', 'Country', { dir: 'ltr', maxLength: 2 })}
            </div>

            <div className="flex flex-wrap items-center gap-6">
                <label className="flex items-center gap-2 text-sm text-gray-700">
                    <Checkbox
                        name="is_default"
                        checked={Boolean(data.is_default)}
                        onChange={(event) => setData('is_default', event.target.checked)}
                    />
                    {t('Default address')}
                </label>

                {address && (
                    <label className="flex items-center gap-2 text-sm text-gray-700">
                        <Checkbox
                            name="is_active"
                            checked={Boolean(data.is_active)}
                            onChange={(event) => setData('is_active', event.target.checked)}
                        />
                        {t('Active')}
                    </label>
                )}
            </div>

            <div className="flex justify-end gap-3">
                <SecondaryButton type="button" onClick={onDone}>
                    {t('Cancel')}
                </SecondaryButton>
                <PrimaryButton type="submit" disabled={processing}>
                    {t('Save')}
                </PrimaryButton>
            </div>
        </form>
    );
}

/** The billing and delivery addresses of a customer: listed, added, changed, switched off. */
export default function AddressesSection({ party, addresses = [] }) {
    const { t } = useTranslation();
    const [adding, setAdding] = useState(false);
    const [editingId, setEditingId] = useState(null);

    return (
        <section aria-labelledby="addresses-title" className="space-y-4">
            <div className="flex items-center justify-between gap-4">
                <h3 id="addresses-title" className="text-lg font-semibold text-gray-800">
                    {t('Addresses')}
                </h3>

                {!adding && (
                    <SecondaryButton type="button" onClick={() => setAdding(true)}>
                        {t('Add address')}
                    </SecondaryButton>
                )}
            </div>

            {adding && <AddressForm party={party} onDone={() => setAdding(false)} />}

            {addresses.length === 0 && !adding && <p className="text-sm text-gray-500">{t('No addresses yet.')}</p>}

            <ul className="divide-y divide-gray-200">
                {addresses.map((address) => (
                    <li key={address.id} className="py-3">
                        {editingId === address.id ? (
                            <AddressForm party={party} address={address} onDone={() => setEditingId(null)} />
                        ) : (
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p className="font-medium text-gray-900">
                                        {t(addressKindLabels[address.kind] ?? address.kind)}
                                        {address.label ? ` · ${address.label}` : ''}
                                        {address.is_default && (
                                            <Badge tone="blue" className="ms-2">
                                                {t('Default')}
                                            </Badge>
                                        )}
                                        {!address.is_active && (
                                            <Badge tone="gray" className="ms-2">
                                                {t('Inactive')}
                                            </Badge>
                                        )}
                                    </p>
                                    <p className="text-sm text-gray-600">
                                        {[address.address_line, address.city, address.governorate, address.country].filter(Boolean).join(', ')}
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    className="text-sm text-indigo-600 hover:text-indigo-800"
                                    onClick={() => setEditingId(address.id)}
                                    aria-label={`${t('Edit')} ${address.address_line}`}
                                >
                                    {t('Edit')}
                                </button>
                            </div>
                        )}
                    </li>
                ))}
            </ul>
        </section>
    );
}
