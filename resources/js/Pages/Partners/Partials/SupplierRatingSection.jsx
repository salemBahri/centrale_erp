import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { useTranslation } from '@/i18n/I18nProvider';
import { useForm } from '@inertiajs/react';

const stars = (count) => '★'.repeat(count) + '☆'.repeat(5 - count);

/** The current rating of a supplier, a new rating, and the history (who rated, when). Ratings are only added. */
export default function SupplierRatingSection({ party, rating = null, ratings = [] }) {
    const { t } = useTranslation();

    const { data, setData, post, processing, errors, reset } = useForm({ stars: null, note: '' });

    const submit = (event) => {
        event.preventDefault();

        post(route('suppliers.ratings.store', party.id), { preserveScroll: true, onSuccess: () => reset() });
    };

    return (
        <section aria-labelledby="rating-title" className="space-y-4">
            <h3 id="rating-title" className="text-lg font-semibold text-gray-800">
                {t('Rating')}
            </h3>

            {rating ? (
                <p className="text-2xl text-amber-500" aria-label={`${rating.stars} / 5`}>
                    {stars(rating.stars)}
                </p>
            ) : (
                <p className="text-sm text-gray-500">{t('Not rated yet.')}</p>
            )}

            <form onSubmit={submit} className="space-y-4 rounded-md border border-gray-200 bg-gray-50 p-4">
                <fieldset>
                    <legend className="text-sm font-medium text-gray-700">{t('New rating')}</legend>
                    <div className="mt-2 flex flex-wrap gap-4">
                        {[1, 2, 3, 4, 5].map((count) => (
                            <label key={count} className="inline-flex items-center gap-1 text-sm text-gray-700">
                                <input
                                    type="radio"
                                    name="stars"
                                    value={count}
                                    checked={data.stars === count}
                                    onChange={() => setData('stars', count)}
                                />
                                {`${count} ★`}
                            </label>
                        ))}
                    </div>
                    {errors.stars && <p className="mt-2 text-sm text-red-600">{errors.stars}</p>}
                </fieldset>

                <FormField id="rating-note" label={t('Rating note')} error={errors.note}>
                    <TextInput
                        id="rating-note"
                        className="block w-full"
                        value={data.note ?? ''}
                        onChange={(event) => setData('note', event.target.value)}
                    />
                </FormField>

                <div className="flex justify-end">
                    <PrimaryButton type="submit" disabled={processing}>
                        {t('Save rating')}
                    </PrimaryButton>
                </div>
            </form>

            {ratings.length > 0 && (
                <div>
                    <h4 className="text-sm font-semibold text-gray-700">{t('Rating history')}</h4>
                    <ul className="mt-2 divide-y divide-gray-200">
                        {ratings.map((entry) => (
                            <li key={entry.id} className="flex flex-wrap items-baseline justify-between gap-2 py-2 text-sm">
                                <span>
                                    <span className="font-medium text-gray-900">{`${entry.stars} ★`}</span>
                                    {entry.note && <span className="ms-2 text-gray-700">{entry.note}</span>}
                                </span>
                                <span className="text-gray-500">{[entry.rated_by_name, entry.rated_at].filter(Boolean).join(' · ')}</span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </section>
    );
}
