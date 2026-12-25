import { translate } from '@/i18n/translate';
import { describe, expect, it } from 'vitest';

describe('translate', () => {
    const dictionary = {
        Dashboard: 'Tableau de bord',
        'Welcome, :name': 'Bienvenue, :name',
    };

    it('returns the translation of a known phrase', () => {
        expect(translate(dictionary, 'Dashboard')).toBe('Tableau de bord');
    });

    it('falls back to the phrase itself when it is not translated', () => {
        expect(translate(dictionary, 'Unknown phrase')).toBe('Unknown phrase');
    });

    it('works without a dictionary', () => {
        expect(translate(undefined, 'Dashboard')).toBe('Dashboard');
        expect(translate({}, 'Dashboard')).toBe('Dashboard');
    });

    it('replaces placeholders', () => {
        expect(translate(dictionary, 'Welcome, :name', { name: 'Amel' })).toBe('Bienvenue, Amel');
    });

    it('replaces placeholders in an untranslated phrase too', () => {
        expect(translate({}, 'Hello :name', { name: 'Amel' })).toBe('Hello Amel');
    });

    it('accepts numbers and replaces every occurrence', () => {
        expect(translate({}, ':n of :n', { n: 3 })).toBe('3 of 3');
    });

    it('does not let a short placeholder damage a longer one', () => {
        expect(translate({}, ':names and :name', { name: 'A', names: 'B' })).toBe('B and A');
    });

    it('keeps special replacement characters in values as they are', () => {
        expect(translate({}, 'Total: :value', { value: 'a$&b$1' })).toBe('Total: a$&b$1');
    });

    it('does not scan a replaced value again', () => {
        expect(translate({}, 'Hi :a', { a: ':b', b: 'X' })).toBe('Hi :b');
    });

    it('leaves unknown placeholders untouched', () => {
        expect(translate({}, 'Hi :who')).toBe('Hi :who');
    });
});
