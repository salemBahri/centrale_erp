/**
 * Keeps the entries the user may see and drops groups that become empty.
 */
export function visibleGroups(groups, permissions = []) {
    const allowed = new Set(permissions);

    return groups
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (item) => !item.permission || allowed.has(item.permission),
            ),
        }))
        .filter((group) => group.items.length > 0);
}
