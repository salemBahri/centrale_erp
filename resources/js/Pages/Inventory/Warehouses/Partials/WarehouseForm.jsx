import Badge from '@/Components/Badge';
import Checkbox from '@/Components/Checkbox';
import ConfirmDialog from '@/Components/ConfirmDialog';
import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import SelectInput from '@/Components/SelectInput';
import TextInput from '@/Components/TextInput';
import { useTranslation } from '@/i18n/I18nProvider';
import { kindHints, kindLabels } from '@/lib/warehouses';
import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

/**
 * The form of a warehouse. Creating chooses the code and the kind. Editing
 * shows them but fixes them; the name and the active flag can change, and
 * a warehouse that holds the company's stock can be made the default
 * receiving warehouse (which cannot be switched off).
 */
export default function WarehouseForm({ mode, warehouse = null, kinds = [] }) {
    const { t } = useTranslation();
    const editing = mode === 'edit';
    const [confirming, setConfirming] = useState(false);
    const [settingDefault, setSettingDefault] = useState(false);

    const { data, setData, post, put, processing, errors } = useForm({
        code: '',
        kind: '',
        name: warehouse?.name ?? '',
        is_active: warehouse?.is_active ?? true,
    });

    const submit = (event) => {
        event.preventDefault();

        if (editing) {
            put(route('inventory.warehouses.update', warehouse.id));
        } else {
            post(route('inventory.warehouses.store'));
        }
    };

    const makeDefault = () => {
        setSettingDefault(true);

        router.post(
            route('inventory.warehouses.default', warehouse.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    setSettingDefault(false);
                    setConfirming(false);
                },
            },
        );
    };

    const shownKind = editing ? warehouse.kind : data.kind;

    return (
        <>
            <form onSubmit={submit} className="space-y-6">
                {errors.form && (
                    <div role="alert" className="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                        {errors.form}
                    </div>
                )}

                <section className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    {editing ? (
                        <>
                            <div>
                                <p className="text-sm font-medium text-gray-700">{t('Code')}</p>
                                <p className="mt-1 font-mono text-gray-900">{warehouse.code}</p>
                            </div>
                            <div>
                                <p className="text-sm font-medium text-gray-700">{t('Kind')}</p>
                                <p className="mt-1 text-gray-900">{t(kindLabels[warehouse.kind] ?? warehouse.kind)}</p>
                            </div>
                            <p className="text-sm text-gray-500 sm:col-span-2">
                                {t('The code and the kind cannot be changed once the warehouse exists.')}
                            </p>
                        </>
                    ) : (
                        <>
                            <FormField id="code" label={t('Code')} error={errors.code} required hint={t('2 to 10 letters or digits.')}>
                                <TextInput
                                    id="code"
                                    className="block w-full font-mono"
                                    dir="ltr"
                                    value={data.code}
                                    onChange={(event) => setData('code', event.target.value)}
                                />
                            </FormField>

                            <FormField id="kind" label={t('Kind')} error={errors.kind} required>
                                <SelectInput
                                    id="kind"
                                    className="block w-full"
                                    value={data.kind}
                                    onChange={(event) => setData('kind', event.target.value)}
                                >
                                    <option value="">{t('Choose a kind')}</option>
                                    {kinds.map((kind) => (
                                        <option key={kind} value={kind}>
                                            {t(kindLabels[kind] ?? kind)}
                                        </option>
                                    ))}
                                </SelectInput>
                            </FormField>
                        </>
                    )}
                </section>

                {shownKind && kindHints[shownKind] && (
                    <p className="text-sm text-gray-500">{t(kindHints[shownKind])}</p>
                )}

                <FormField id="name" label={t('Name')} error={errors.name} required>
                    <TextInput
                        id="name"
                        className="block w-full"
                        value={data.name}
                        onChange={(event) => setData('name', event.target.value)}
                    />
                </FormField>

                {editing && (
                    <section>
                        <label className="flex items-center gap-2 text-sm text-gray-700">
                            <Checkbox
                                name="is_active"
                                checked={Boolean(data.is_active)}
                                disabled={warehouse.is_default}
                                onChange={(event) => setData('is_active', event.target.checked)}
                            />
                            {t('Active')}
                        </label>
                        {warehouse.is_default && (
                            <p className="mt-1 text-sm text-gray-500">
                                {t('The default receiving warehouse cannot be switched off. Choose another one first.')}
                            </p>
                        )}
                    </section>
                )}

                <div className="flex items-center justify-end gap-3">
                    <Link
                        href={route('inventory.warehouses.index')}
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
                <section className="mt-8 border-t border-gray-200 pt-6">
                    <h3 className="text-sm font-semibold text-gray-800">{t('Default receiving warehouse')}</h3>

                    {warehouse.is_default ? (
                        <p className="mt-2">
                            <Badge tone="blue">{t('Default receiving warehouse')}</Badge>
                        </p>
                    ) : warehouse.can_be_default ? (
                        <div className="mt-2">
                            <p className="mb-2 text-sm text-gray-500">
                                {t('Goods are received into this warehouse when nobody picks another one.')}
                            </p>
                            <SecondaryButton type="button" onClick={() => setConfirming(true)}>
                                {t('Make default')}
                            </SecondaryButton>
                        </div>
                    ) : (
                        <p className="mt-2 text-sm text-gray-500">
                            {t('Only a warehouse in use that holds the company\'s own stock can be the default.')}
                        </p>
                    )}

                    <ConfirmDialog
                        open={confirming}
                        title={t('Make :name the default receiving warehouse?', { name: warehouse.name })}
                        message={t('Goods are received into this warehouse when nobody picks another one.')}
                        confirmLabel={t('Make default')}
                        processing={settingDefault}
                        onConfirm={makeDefault}
                        onCancel={() => setConfirming(false)}
                    />
                </section>
            )}
        </>
    );
}
