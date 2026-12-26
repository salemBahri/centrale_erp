import Checkbox from '@/Components/Checkbox';
import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';
import TextInput from '@/Components/TextInput';
import { useTranslation } from '@/i18n/I18nProvider';
import { categoryLabels } from '@/lib/units';
import { Link, useForm } from '@inertiajs/react';

const nameFields = [
    ['ar', 'Name in Arabic'],
    ['fr', 'Name in French'],
    ['en', 'Name in English'],
];

/**
 * The form of a unit. Creating chooses the code, the category and the factor.
 * Editing shows the code and the category but fixes them; the factor can be
 * corrected only while nothing uses the unit (never on a base unit).
 */
export default function UnitForm({ mode, unit = null, categories = [] }) {
    const { t } = useTranslation();
    const editing = mode === 'edit';

    const { data, setData, post, put, processing, errors } = useForm({
        code: '',
        category: '',
        factor_to_base: unit?.factor_to_base ?? '',
        symbol: unit?.symbol ?? '',
        decimals: unit?.decimals ?? 3,
        names: unit?.names ?? { ar: '', fr: '', en: '' },
        is_active: unit?.is_active ?? true,
    });

    const submit = (event) => {
        event.preventDefault();

        if (editing) {
            put(route('inventory.units.update', unit.id));
        } else {
            post(route('inventory.units.store'));
        }
    };

    const base = categories.find((category) => category.value === (editing ? unit.category : data.category))?.base;
    const factorEditable = !editing || !unit.factor_locked;

    const factorHint = base
        ? t('How many :base make one of this unit.', { base })
        : t('Choose a category first.');

    return (
        <form onSubmit={submit} className="space-y-6">
            {errors.form && (
                <div role="alert" className="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                    {errors.form}
                </div>
            )}

            <section className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                {editing ? (
                    <>
                        <div>
                            <p className="text-sm font-medium text-gray-700">{t('Code')}</p>
                            <p className="mt-1 font-mono text-gray-900">{unit.code}</p>
                        </div>
                        <div>
                            <p className="text-sm font-medium text-gray-700">{t('Category')}</p>
                            <p className="mt-1 text-gray-900">{t(categoryLabels[unit.category] ?? unit.category)}</p>
                        </div>
                        <div>
                            <p className="text-sm font-medium text-gray-700">{t('Used by')}</p>
                            <p className="mt-1 text-gray-900">{unit.used_by}</p>
                        </div>
                        <p className="text-sm text-gray-500 sm:col-span-3">
                            {t('The code and the category cannot be changed once the unit exists.')}
                        </p>
                    </>
                ) : (
                    <>
                        <FormField id="code" label={t('Code')} error={errors.code} required hint={t('Letters, digits, dot, underscore or dash.')}>
                            <TextInput
                                id="code"
                                className="block w-full font-mono"
                                dir="ltr"
                                value={data.code}
                                onChange={(event) => setData('code', event.target.value)}
                            />
                        </FormField>

                        <FormField id="category" label={t('Category')} error={errors.category} required>
                            <SelectInput
                                id="category"
                                className="block w-full"
                                value={data.category}
                                onChange={(event) => setData('category', event.target.value)}
                            >
                                <option value="">{t('Choose a category')}</option>
                                {categories.map((category) => (
                                    <option key={category.value} value={category.value}>
                                        {t(categoryLabels[category.value] ?? category.value)}
                                    </option>
                                ))}
                            </SelectInput>
                        </FormField>
                    </>
                )}
            </section>

            <section className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                {factorEditable ? (
                    <FormField id="factor_to_base" label={t('Factor')} error={errors.factor_to_base} required={!editing} hint={factorHint}>
                        <TextInput
                            id="factor_to_base"
                            inputMode="decimal"
                            className="block w-full"
                            dir="ltr"
                            value={data.factor_to_base}
                            onChange={(event) => setData('factor_to_base', event.target.value)}
                        />
                    </FormField>
                ) : (
                    <div>
                        <p className="text-sm font-medium text-gray-700">{t('Factor')}</p>
                        <p className="mt-1 text-gray-900" dir="ltr">{unit.factor_to_base}</p>
                        <p className="mt-1 text-sm text-gray-500">
                            {unit.is_base
                                ? t('The factor of a base unit is always 1.')
                                : t('The factor cannot be changed because items already use this unit.')}
                        </p>
                    </div>
                )}

                <FormField id="symbol" label={t('Symbol')} error={errors.symbol} required>
                    <TextInput
                        id="symbol"
                        className="block w-full"
                        dir="ltr"
                        value={data.symbol}
                        onChange={(event) => setData('symbol', event.target.value)}
                    />
                </FormField>
            </section>

            <section className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                {editing && unit?.decimals_locked ? (
                    <div>
                        <p className="text-sm font-medium text-gray-700">{t('Decimals')}</p>
                        <p className="mt-1 text-gray-900" dir="ltr">{unit.decimals}</p>
                        <p className="mt-1 text-sm text-gray-500">
                            {t('The number of decimals cannot be changed because items already use this unit.')}
                        </p>
                    </div>
                ) : (
                    <FormField id="decimals" label={t('Decimals')} error={errors.decimals} hint={t('How many digits quantities in this unit keep after the decimal point.')}>
                        <TextInput
                            id="decimals"
                            inputMode="numeric"
                            className="block w-full"
                            dir="ltr"
                            value={data.decimals}
                            onChange={(event) => setData('decimals', event.target.value)}
                        />
                    </FormField>
                )}
            </section>

            <section className="space-y-4">
                {nameFields.map(([locale, label]) => (
                    <FormField key={locale} id={`name_${locale}`} label={t(label)} error={errors[`names.${locale}`]}>
                        <TextInput
                            id={`name_${locale}`}
                            className="block w-full"
                            dir={locale === 'ar' ? 'rtl' : 'ltr'}
                            value={data.names[locale] ?? ''}
                            onChange={(event) => setData('names', { ...data.names, [locale]: event.target.value })}
                        />
                    </FormField>
                ))}

                {errors.names && <p className="text-sm text-red-600">{errors.names}</p>}
            </section>

            {editing && (
                <section>
                    <label className="flex items-center gap-2 text-sm text-gray-700">
                        <Checkbox
                            name="is_active"
                            checked={Boolean(data.is_active)}
                            disabled={unit.is_base}
                            onChange={(event) => setData('is_active', event.target.checked)}
                        />
                        {t('Active')}
                    </label>
                    {unit.is_base && (
                        <p className="mt-1 text-sm text-gray-500">{t('A base unit cannot be switched off.')}</p>
                    )}
                </section>
            )}

            <div className="flex items-center justify-end gap-3">
                <Link
                    href={route('inventory.units.index')}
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
