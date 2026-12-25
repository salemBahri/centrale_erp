import { createElement } from 'react';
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

export const inertiaMock = {
    usePage: () => page,
    router,
    Head: () => null,
    Link: ({ href, children, method, as, preserveScroll, ...rest }) =>
        createElement('a', { href, ...rest }, children),
};
