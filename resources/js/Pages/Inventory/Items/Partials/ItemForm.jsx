import Checkbox from '@/Components/Checkbox';
import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';
import TextInput from '@/Components/TextInput';
import { useTranslation } from '@/i18n/I18nProvider';
import { typeLabels } from '@/lib/items';
import { Link, useForm } from '@inertiajs/react';

const nameFields = [
    ['ar', 'Name in Arabic'],
    ['fr', 'Name in French'],
    ['en', 'Name in English'],
];

/**
 * The form of an item, to create it (mode "create": type and unit are
 * chosen) or to edit it (mode "edit": code, type and unit are shown but
 * fixed, and the item can be switched off).
 */
export default function ItemForm({
    mode,
    item = null,
    types = [],
    units = [],
    canViewCosts = false,
}) {
    const { t } = useTranslation();
    const editing = mode === 'edit';

    const { data, setData, post, put, processing, errors } = useForm({
        type: '',
        unit: '',
        names: item?.names ?? { ar: '', fr: '', en: '' },
        can_be_purchased: item?.can_be_purchased ?? true,
        can_be_sold: item?.can_be_sold ?? true,
        tracks_stock: item?.tracks_stock ?? true,
        sale_price: item?.sale_price ?? '',
        standard_cost: item?.standard_cost ?? '',
        is_active: item?.is_active ?? true,
    });

    const submit = (event) => {
        event.preventDefault();

        if (editing) {
            put(route('inventory.items.update', item.id));
        } else {
            post(route('inventory.items.store'));
        }
    };

    const flag = (name, label) => (
        <label className="flex items-center gap-2 text-sm text-gray-700">
            <Checkbox
                name={name}
                checked={Boolean(data[name])}
                onChange={(event) => setData(name, event.target.checked)}
            />
            {t(label)}
        </label>
    );

    return (
        <form onSubmit={submit} className="space-y-6">
            {errors.form && (
                <div
                    role="alert"
                    className="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800"
                >
                    {errors.form}
                </div>
            )}

            <section className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                {editing ? (
                    <>
                        <div>
                            <p className="text-sm font-medium text-gray-700">{t('Code')}</p>
                            <p className="mt-1 font-mono text-gray-900">{item.code}</p>
                        </div>
                        <div>
                            <p className="text-sm font-medium text-gray-700">{t('Type')}</p>
                            <p className="mt-1 text-gray-900">
                                {t(typeLabels[item.type] ?? item.type)}
                            </p>
                        </div>
                        <div>
                            <p className="text-sm font-medium text-gray-700">{t('Unit')}</p>
                            <p className="mt-1 text-gray-900">{item.unit}</p>
                        </div>
                        <p className="text-sm text-gray-500 sm:col-span-3">
                            {t('The code, type and unit cannot be changed once the item exists.')}
                        </p>
                    </>
                ) : (
                    <>
                        <FormField id="type" label={t('Type')} error={errors.type} required>
                            <SelectInput
                                id="type"
                                className="block w-full"
                                value={data.type}
                                onChange={(event) => setData('type', event.target.value)}
                            >
                                <option value="">{t('Choose a type')}</option>
                                {types.map((type) => (
                                    <option key={type} value={type}>
                                        {t(typeLabels[type] ?? type)}
                                    </option>
                                ))}
                            </SelectInput>
                        </FormField>

                        <FormField id="unit" label={t('Unit')} error={errors.unit} required>
                            <SelectInput
                                id="unit"
                                className="block w-full"
                                value={data.unit}
                                onChange={(event) => setData('unit', event.target.value)}
                            >
                                <option value="">{t('Choose a unit')}</option>
                                {units.map((unit) => (
                                    <option key={unit.value} value={unit.value}>
                                        {unit.label}
                                    </option>
                                ))}
                            </SelectInput>
                        </FormField>
                    </>
                )}
            </section>

            <section className="space-y-4">
                {nameFields.map(([locale, label]) => (
                    <FormField
                        key={locale}
                        id={`name_${locale}`}
                        label={t(label)}
                        error={errors[`names.${locale}`]}
                    >
                        <TextInput
                            id={`name_${locale}`}
                            className="block w-full"
                            dir={locale === 'ar' ? 'rtl' : 'ltr'}
                            value={data.names[locale] ?? ''}
                            onChange={(event) =>
                                setData('names', { ...data.names, [locale]: event.target.value })
                            }
                        />
                    </FormField>
                ))}

                {(errors.names || errors['names.required']) && (
                    <p className="text-sm text-red-600">{errors.names ?? errors['names.required']}</p>
                )}
            </section>

            <section className="flex flex-wrap gap-x-8 gap-y-3">
                {flag('can_be_purchased', 'Can be purchased')}
                {flag('can_be_sold', 'Can be sold')}
                {flag('tracks_stock', 'Tracks stock')}
                {editing && flag('is_active', 'Active')}
            </section>

            <section className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <FormField
                    id="sale_price"
                    label={t('Sale price')}
                    error={errors.sale_price}
                    hint={t('Amounts are in dinars (TND), up to 3 decimals.')}
                >
                    <TextInput
                        id="sale_price"
                        inputMode="decimal"
                        className="block w-full"
                        dir="ltr"
                        value={data.sale_price ?? ''}
                        onChange={(event) => setData('sale_price', event.target.value)}
                    />
                </FormField>

                {canViewCosts && (
                    <FormField
                        id="standard_cost"
                        label={t('Standard cost')}
                        error={errors.standard_cost}
                    >
                        <TextInput
                            id="standard_cost"
                            inputMode="decimal"
                            className="block w-full"
                            dir="ltr"
                            value={data.standard_cost ?? ''}
                            onChange={(event) => setData('standard_cost', event.target.value)}
                        />
                    </FormField>
                )}
            </section>

            <div className="flex items-center justify-end gap-3">
                <Link
                    href={route('inventory.items.index')}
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
