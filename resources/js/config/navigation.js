/**
 * Sidebar navigation: one config file. `label` is an English phrase that is
 * translated with t(). `route` is a Ziggy route name; `permission` is the
 * permission needed to see the entry (null = everyone signed in). The server
 * enforces access anyway: hiding an entry is only for usability.
 */
export const navigation = [
    {
        key: 'overview',
        label: null,
        items: [
            {
                key: 'dashboard',
                label: 'Dashboard',
                route: 'dashboard',
                permission: null,
            },
        ],
    },
];
