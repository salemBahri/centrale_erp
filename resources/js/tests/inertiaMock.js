import { createElement, useState } from 'react';
import { vi } from 'vitest';

/**
 * A stand-in for @inertiajs/react and Ziggy's route(). In a test file:
 *
 *   vi.mock('@inertiajs/react', async () => (await import('@/tests/inertiaMock')).inertiaMock);
 *   setPageProps({ auth: { user: {...} } });
 */
export const page = { props: {} };

export const router = {
    post: vi.fn(),
    get: vi.fn(),
    on: vi.fn(() => () => {}),
};

/** What useForm reports: errors to show, and what was submitted. */
export const formState = { errors: {}, submitted: [] };

export function setFormErrors(errors) {
    formState.errors = errors;
}

export function setPageProps(props) {
    page.props = props;
}

let currentRoute = null;

export function setCurrentRoute(name) {
    currentRoute = name;
}

export function resetInertia() {
    page.props = {};
    currentRoute = null;
    formState.errors = {};
    formState.submitted.length = 0;
}

export function installRoute() {
    globalThis.route = (name) =>
        name === undefined
            ? {
                  current: (pattern) =>
                      pattern === undefined
                          ? currentRoute
                          : pattern === currentRoute,
              }
            : `url:${name}`;
}

function useForm(initial) {
    const [data, setDataState] = useState(initial);

    const setData = (keyOrObject, value) =>
        setDataState((current) =>
            typeof keyOrObject === 'string'
                ? { ...current, [keyOrObject]: value }
                : { ...current, ...keyOrObject },
        );

    const record = (method) => (url) => {
        formState.submitted.push({ method, url, data });
    };

    return {
        data,
        setData,
        errors: formState.errors,
        processing: false,
        post: record('post'),
        put: record('put'),
        patch: record('patch'),
        reset: () => {},
    };
}

export const inertiaMock = {
    useForm,
    usePage: () => page,
    router,
    Head: () => null,
    Link: ({ href, children, method, as, preserveScroll, ...rest }) =>
        createElement('a', { href, ...rest }, children),
};
