/** The English label of each warehouse kind; shown through t(). Keep in step with App\Domain\Inventory\Warehouses\WarehouseKind. */
export const kindLabels = {
    company: 'Company stock',
    customer_goods: 'Customer goods',
    quarantine: 'Quarantine',
};

/** One line saying what each kind holds, shown through t(). */
export const kindHints = {
    company: "The company's own stock. The only kind stock is reserved from.",
    customer_goods: "Goods that belong to a customer, such as their fabric. Never mixed with the company's stock.",
    quarantine: 'Company goods held back after a failed incoming check, until a decision is made.',
};

/** Keeps only the filters that are set, so the address stays short. */
export function cleanWarehouseFilters(filters) {
    const params = {};

    if (filters.search && filters.search.trim() !== '') {
        params.search = filters.search.trim();
    }

    if (filters.kind) {
        params.kind = filters.kind;
    }

    if (filters.show_inactive) {
        params.show_inactive = 1;
    }

    return params;
}
