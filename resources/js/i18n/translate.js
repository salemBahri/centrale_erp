const escapeForRegExp = (text) => text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

/**
 * Looks a phrase up in a dictionary (the same lang/<locale>.json files that
 * Laravel uses; the key is the English phrase). A missing key falls back to
 * the key itself. ":name" placeholders are replaced from params in a single
 * pass: longer names win (":names" before ":name") and a replaced value is
 * never scanned again.
 */
export function translate(dictionary, key, params = {}) {
    const text = dictionary?.[key] ?? key;
    const names = Object.keys(params).sort((a, b) => b.length - a.length);

    if (names.length === 0) {
        return text;
    }

    const pattern = new RegExp(`:(${names.map(escapeForRegExp).join('|')})`, 'g');

    return text.replace(pattern, (_match, name) => String(params[name]));
}
