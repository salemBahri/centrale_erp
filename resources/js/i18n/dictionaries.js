const loaders = import.meta.glob('../../../lang/*.json');

/** Loads lang/<locale>.json; an unknown or empty locale gives an empty dictionary. */
export async function loadDictionary(locale) {
    const load = loaders[`../../../lang/${locale}.json`];

    if (!load) {
        return {};
    }

    const module = await load();

    return module.default ?? module;
}
