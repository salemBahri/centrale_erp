import { installRoute, resetInertia } from '@/tests/inertiaMock';
import { cleanup } from '@testing-library/react';
import '@testing-library/jest-dom/vitest';
import { afterEach, beforeEach, vi } from 'vitest';

// jsdom lacks a few browser APIs that Headless UI uses.
window.ResizeObserver ??= class {
    observe() {}
    unobserve() {}
    disconnect() {}
};
window.matchMedia ??= (query) => ({
    matches: false,
    media: query,
    onchange: null,
    addListener() {},
    removeListener() {},
    addEventListener() {},
    removeEventListener() {},
    dispatchEvent: () => false,
});
Element.prototype.getAnimations ??= () => [];
Element.prototype.scrollIntoView ??= () => {};

beforeEach(() => {
    installRoute();
});

afterEach(() => {
    cleanup();
    vi.useRealTimers();
    vi.clearAllMocks();
    resetInertia();
    document.documentElement.removeAttribute('lang');
    document.documentElement.removeAttribute('dir');
});
