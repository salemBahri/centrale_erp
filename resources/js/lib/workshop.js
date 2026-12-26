/** Keeps only the filters that are set, so the address stays short. */
export function cleanWorkshopFilters(filters) {
    const params = {};

    if (filters.search && filters.search.trim() !== '') {
        params.search = filters.search.trim();
    }

    if (filters.department) {
        params.department = filters.department;
    }

    if (filters.show_inactive) {
        params.show_inactive = 1;
    }

    return params;
}
