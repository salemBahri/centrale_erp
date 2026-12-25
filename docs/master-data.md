# Master data

## Units of measure (batch 2.1)

- A unit has a code (`m`, `ml`, `cm`, `m2`, `kg`...), a category (count, length, area, volume, mass) and a factor to the base unit of its category: 1 cm = 0.01 m.
- The base units are `pce`, `m`, `m2`, `m3`, `kg`. A category has exactly one base unit, in the domain (`UnitCatalog`) and in the database (unique `units.base_category`).
- The metre (`m`, used for fabric) and the linear metre (`ml`, boards and profiles) are two different units with factor 1. A quantity in one is never added to a quantity in the other by accident; converting between them is explicit.
- `Quantity` keeps its rule: adding or comparing needs the same unit. `UnitConverter` converts within a category and refuses to round unless it is given a `RoundingStrategy` (decision O6).
- Units are deactivated, never deleted. Changing the factor or the category of a unit that is in use is refused by the screens that come with batch 2.5.
- Conversions that belong to an item (a roll of 50 m, a set of 4 chairs) are not units: they come with purchasing.

## Where master data lives

| Data | Context |
|---|---|
| Units, customers and suppliers | Core |
| Items, warehouses | Inventory |

## Decided

- Item types are a choice in one table: raw material, fabric, foam, accessory, packaging, semi-finished, finished product, service.
- Each item has two flags: can be purchased, can be sold.
- One currency (TND), 3 decimals.
- One factory, several warehouses.
- Item code format comes from settings (batch 2.2).
