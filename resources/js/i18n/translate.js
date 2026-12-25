/**
 * Looks a phrase up in a dictionary (the same lang/<locale>.json files that
 * Laravel uses; the key is the English phrase). A missing key falls back to
 * the key itself. ":name" placeholders are replaced from params.
 */
export function translate(dictionary, key, params = {}) {
    let text = dictionary?.[key] ?? key;

    for (const [name, value] of Object.entries(params)) {
        text = text.replaceAll(`:${name}`, String(value));
    }

    return text;
}
