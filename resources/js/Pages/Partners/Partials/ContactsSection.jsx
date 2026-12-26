import Badge from '@/Components/Badge';
import Checkbox from '@/Components/Checkbox';
import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { useTranslation } from '@/i18n/I18nProvider';
import { routePrefix } from '@/lib/partners';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';

/** Adds a contact (no `contact`) or changes one. Each form has its own errors. */
function ContactForm({ type, party, contact = null, onDone }) {
    const { t } = useTranslation();
    const prefix = routePrefix[type];
    const idPrefix = contact ? `contact-${contact.id}` : 'contact-new';

    const { data, setData, post, put, processing, errors, reset } = useForm({
        name: contact?.name ?? '',
        role: contact?.role ?? '',
        phone: contact?.phone ?? '',
        email: contact?.email ?? '',
        is_active: contact?.is_active ?? true,
    });

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            if (!contact) {
                reset();
            }

            onDone();
        },
    };

    const submit = (event) => {
        event.preventDefault();

        if (contact) {
            put(route(`${prefix}.contacts.update`, [party.id, contact.id]), options);
        } else {
            post(route(`${prefix}.contacts.store`, party.id), options);
        }
    };

    const field = (name, label, extra = {}) => (
        <FormField id={`${idPrefix}-${name}`} label={t(label)} error={errors[name]} required={name === 'name'}>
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
                {field('name', 'Name')}
                {field('role', 'Role')}
                {field('phone', 'Phone', { dir: 'ltr', inputMode: 'tel' })}
                {field('email', 'Email', { dir: 'ltr', inputMode: 'email' })}
            </div>

            {contact && (
                <label className="flex items-center gap-2 text-sm text-gray-700">
                    <Checkbox
                        name="is_active"
                        checked={Boolean(data.is_active)}
                        onChange={(event) => setData('is_active', event.target.checked)}
                    />
                    {t('Active')}
                </label>
            )}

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

/** The people to talk to at a customer or a supplier: listed, added, changed, switched off. */
export default function ContactsSection({ type, party, contacts }) {
    const { t } = useTranslation();
    const [adding, setAdding] = useState(false);
    const [editingId, setEditingId] = useState(null);

    return (
        <section aria-labelledby="contacts-title" className="space-y-4">
            <div className="flex items-center justify-between gap-4">
                <h3 id="contacts-title" className="text-lg font-semibold text-gray-800">
                    {t('Contacts')}
                </h3>

                {!adding && (
                    <SecondaryButton type="button" onClick={() => setAdding(true)}>
                        {t('Add contact')}
                    </SecondaryButton>
                )}
            </div>

            {adding && <ContactForm type={type} party={party} onDone={() => setAdding(false)} />}

            {contacts.length === 0 && !adding && <p className="text-sm text-gray-500">{t('No contacts yet.')}</p>}

            <ul className="divide-y divide-gray-200">
                {contacts.map((contact) => (
                    <li key={contact.id} className="py-3">
                        {editingId === contact.id ? (
                            <ContactForm type={type} party={party} contact={contact} onDone={() => setEditingId(null)} />
                        ) : (
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p className="font-medium text-gray-900">
                                        {contact.name}
                                        {!contact.is_active && (
                                            <Badge tone="gray" className="ms-2">
                                                {t('Inactive')}
                                            </Badge>
                                        )}
                                    </p>
                                    <p className="text-sm text-gray-600">
                                        {[contact.role, contact.phone, contact.email].filter(Boolean).join(' · ')}
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    className="text-sm text-indigo-600 hover:text-indigo-800"
                                    onClick={() => setEditingId(contact.id)}
                                    aria-label={`${t('Edit')} ${contact.name}`}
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
