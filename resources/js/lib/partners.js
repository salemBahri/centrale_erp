/** The route prefix of each list: customers.index, suppliers.edit... */
export const routePrefix = {
    customer: 'customers',
    supplier: 'suppliers',
};

/** The English texts of each list; shown through t(). */
export const partyTexts = {
    customer: {
        title: 'Customers',
        add: 'Add customer',
        create: 'New customer',
        edit: 'Edit customer',
        empty: 'No customers found.',
        showInactive: 'Show inactive customers',
    },
    supplier: {
        title: 'Suppliers',
        add: 'Add supplier',
        create: 'New supplier',
        edit: 'Edit supplier',
        empty: 'No suppliers found.',
        showInactive: 'Show inactive suppliers',
    },
};

/** The English label of each party kind; shown through t(). Keep in step with App\Domain\Core\Parties\PartyKind. */
export const kindLabels = {
    company: 'Company',
    individual: 'Individual',
    architect: 'Architect',
    shop: 'Shop',
};

/** Keeps only the filters that are set, so the address stays short. */
export function cleanPartyFilters(filters) {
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
