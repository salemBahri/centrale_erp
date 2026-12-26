import FormField from '@/Components/FormField';
import TextInput from '@/Components/TextInput';
import { useTranslation } from '@/i18n/I18nProvider';

const nameFields = [
    ['ar', 'Name in Arabic'],
    ['fr', 'Name in French'],
    ['en', 'Name in English'],
];

/** The name of a record in Arabic, French and English; at least one is required (the server checks). */
export default function NameFields({ names, errors, onChange }) {
    const { t } = useTranslation();

    return (
        <section className="space-y-4">
            {nameFields.map(([locale, label]) => (
                <FormField key={locale} id={`name_${locale}`} label={t(label)} error={errors[`names.${locale}`]}>
                    <TextInput
                        id={`name_${locale}`}
                        className="block w-full"
                        dir={locale === 'ar' ? 'rtl' : 'ltr'}
                        value={names[locale] ?? ''}
                        onChange={(event) => onChange({ ...names, [locale]: event.target.value })}
                    />
                </FormField>
            ))}

            {errors.names && <p className="text-sm text-red-600">{errors.names}</p>}
        </section>
    );
}
