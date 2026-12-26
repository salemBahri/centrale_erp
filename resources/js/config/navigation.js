/**
 * Sidebar navigation: one config file. `label` is an English phrase that is
 * translated with t(). `route` is a Ziggy route name (`match` is the pattern
 * that marks the entry as current); `permission` is the permission needed to
 * see the entry (null = everyone signed in). The server enforces access
 * anyway: hiding an entry is only for usability.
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
    {
        key: 'inventory',
        label: 'Inventory',
        items: [
            {
                key: 'items',
                label: 'Items',
                route: 'inventory.items.index',
                match: 'inventory.items.*',
                permission: 'items.view',
            },
            {
                key: 'units',
                label: 'Units',
                route: 'inventory.units.index',
                match: 'inventory.units.*',
                permission: 'units.view',
            },
            {
                key: 'warehouses',
                label: 'Warehouses',
                route: 'inventory.warehouses.index',
                match: 'inventory.warehouses.*',
                permission: 'warehouses.view',
            },
        ],
    },
    {
        key: 'partners',
        label: 'Customers and suppliers',
        items: [
            {
                key: 'customers',
                label: 'Customers',
                route: 'customers.index',
                match: 'customers.*',
                permission: 'customers.view',
            },
            {
                key: 'suppliers',
                label: 'Suppliers',
                route: 'suppliers.index',
                match: 'suppliers.*',
                permission: 'suppliers.view',
            },
        ],
    },
    {
        key: 'workshop',
        label: 'Workshop',
        items: [
            {
                key: 'departments',
                label: 'Departments',
                route: 'workshop.departments.index',
                match: 'workshop.departments.*',
                permission: 'workshop.view',
            },
            {
                key: 'work-centers',
                label: 'Work centers',
                route: 'workshop.work-centers.index',
                match: 'workshop.work-centers.*',
                permission: 'workshop.view',
            },
            {
                key: 'operations',
                label: 'Operations',
                route: 'workshop.operations.index',
                match: 'workshop.operations.*',
                permission: 'workshop.view',
            },
            {
                key: 'employees',
                label: 'Employees',
                route: 'workshop.employees.index',
                match: 'workshop.employees.*',
                permission: 'employees.view',
            },
        ],
    },
];
