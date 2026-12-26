/** The English label of each item type; shown through t(). Keep in step with App\Domain\Inventory\Items\ItemType. */
export const typeLabels = {
    raw_material: 'Raw material',
    fabric: 'Fabric',
    foam: 'Foam',
    accessory: 'Accessory',
    packaging: 'Packaging',
    semi_finished: 'Semi-finished product',
    finished_product: 'Finished product',
    service: 'Service',
};

/** Keeps only the filters that are set, so the address stays short. */
export function cleanFilters(filters) {
    const params = {};

    if (filters.search && filters.search.trim() !== '') {
        params.search = filters.search.trim();
    }

    if (filters.type) {
        params.type = filters.type;
    }

    if (filters.show_inactive) {
        params.show_inactive = 1;
    }

    return params;
}
