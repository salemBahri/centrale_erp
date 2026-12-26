/** The English label of each unit category; shown through t(). Keep in step with App\Domain\Shared\Quantity\UnitCategory. */
export const categoryLabels = {
    count: 'Count',
    length: 'Length',
    area: 'Area',
    volume: 'Volume',
    mass: 'Mass',
};

/** Keeps only the filters that are set, so the address stays short. */
export function cleanUnitFilters(filters) {
    const params = {};

    if (filters.search && filters.search.trim() !== '') {
        params.search = filters.search.trim();
    }

    if (filters.category) {
        params.category = filters.category;
    }

    if (filters.show_inactive) {
        params.show_inactive = 1;
    }

    return params;
}
