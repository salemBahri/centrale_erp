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

## Items (batch 2.2)

- One table for every kind of item: raw material, fabric, foam, accessory, packaging, semi-finished, finished product, service. The type is a choice.
- Each item has: a generated code, names in Arabic / French / English (at least one), a type, a stock unit, "can be purchased", "can be sold", "tracks stock", a sale price, a standard cost (TND, 3 decimals, either can be unknown) and an active flag.
- A service is counted and reserved like any other item by default. If a particular service must not have stock, its "tracks stock" flag is switched off.
- The code is generated: `PREFIX-00001`. The prefix of each type and the number of digits are settings (`item_code_prefix_<type>`, `item_code_width`). The counter belongs to the prefix, so two types with the same prefix share it. A code never changes once given.
- Everything is checked before a number is taken: a refused item never uses up a code. If the surrounding work is rolled back the number is given back.
- The code, the type and the unit are fixed after creation. Changing a unit once there is stock needs a conversion and comes later with stock movements.
- Items are deactivated, never deleted. Deactivating an item that has stock or open documents will be refused once those exist.
- Creating and changing items needs the `items.manage` permission (the administrator only, until roles exist).

## Warehouses (batch 2.3)

- The warehouse is the unit stock is tracked in. There are no locations (shelves, zones) inside a warehouse for now; they can be added later without breaking what exists.
- Fields: a code (2 to 10 capital letters or digits, fixed), a name (one language, up to 150 characters), a kind (fixed), an active flag.
- Three kinds. **Company** holds the company's own stock and is the only kind stock is reserved from. **Customer goods** holds what belongs to a customer (their fabric) and never mixes with company stock. **Quarantine** holds company goods kept back after a failed incoming check, until a decision is made; it cannot be reserved from.
- `WarehouseRules` states what each kind receives: customer goods only into a customer-goods warehouse, company goods only into company or quarantine warehouses.
- The default receiving warehouse is the setting `default_receiving_warehouse` (a warehouse code, `MAIN` at first). It must exist, be in use and be a company warehouse; the error says which of these failed. The default cannot be deactivated: choose another one first.
- The seeder creates `MAIN` (Dépôt principal) when missing and never touches an existing warehouse.
- Warehouses are deactivated, never deleted. Deactivating one that holds stock will be refused once stock exists.
- Creating and changing warehouses needs the `warehouses.manage` permission (the administrator only, until roles exist).
