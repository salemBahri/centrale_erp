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

## Customers and suppliers (batch 2.4)

- Two separate lists, `customers` and `suppliers`, with the same fields. A firm that is both is entered in each; the two entries are not linked.
- Fields: a generated code, a name (one language, up to 150 characters), a kind (company or individual), phone, email, address (line, city, governorate, country code), tax identifier (matricule fiscal), notes, and an active flag. Everything but the name and the kind is optional; empty means "not given".
- Checks: the phone may hold a plus sign, digits, spaces, dots, dashes and brackets (6 to 30 characters); the email is checked and stored in lower case; the country is a 2-letter code in capitals; the tax identifier loses its spaces and is stored in capitals (3 to 30 characters of capitals, digits, slash, dot, dash). Two parties may have the same name or the same tax identifier: a head office and its branches do.
- The code is generated: `CLI-00001` for customers, `FOU-00001` for suppliers. The prefixes and the number of digits are settings (`customer_code_prefix`, `supplier_code_prefix`, `party_code_width`). The counter belongs to the prefix. A refused entry never uses up a number. The code never changes.
- Contacts are the people to talk to at a customer or a supplier (name, role, phone, email). They are switched off when the person leaves, never deleted.
- Customers, suppliers and their contacts are deactivated, never deleted. Deactivating one that has open documents will be refused once those exist.
- Creating and changing customers needs `customers.manage`; suppliers need `suppliers.manage` (the administrator only, until roles exist).

## Item screens (batch 2.5)

- Pages: `/inventory/items` (list), `/inventory/items/create`, `/inventory/items/{item}/edit`. Controllers stay thin: a Form Request, then the Action, then an Inertia response or a redirect.
- Who can do what, until roles exist: any signed-in user may look at items (`items.view`); creating and changing needs `items.manage`; the standard cost needs `costs.view` (the administrator only). The cost is removed from the response itself, not only hidden: the controller leaves the field out, and a person who may not see costs can neither read nor change the standard cost (it stays as it is when they save).
- The list shows 25 items a page, ordered by code; it searches the code and the names in the three languages without regard to capitals, filters by type, and hides inactive items unless asked.
- Creating chooses the type and the unit. Editing shows the code, the type and the unit but does not accept them: they are not read from the form. An item is switched off from its edit page (the "Active" box).
- A refusal by a business rule is shown at the top of the form, in the person's language, from `lang/<locale>/errors.php` (by code, then reason). Validation messages come from the Form Requests and `lang/<locale>.json`.
- The same checks guard translations: every `t('...')` phrase of the interface must exist in `lang/fr.json` and `lang/ar.json`; `errors.php` must define the same messages in the three languages.

## Unit screens (batch 2.6)

- Pages: `/inventory/units` (list), `/inventory/units/create`, `/inventory/units/{unit}/edit`. The list is not paged: a company has tens of units, not thousands.
- Any signed-in user may look at units (`units.view`); adding and changing needs `units.manage` (the administrator only, until roles exist).
- Adding: a code (letters, digits, `.` `_` `-`, up to 16, stored in lower case), a category, a factor against the base unit of the category (positive, up to 8 decimals), a symbol (up to 16 characters, no spaces) and at least one name. A new unit is never a base unit.
- Editing: names, symbol and the active flag. The code and the category never change. The factor can be corrected only while no item uses the unit; the factor of a base unit is always 1. A base unit cannot be switched off. The reason is shown on the form in the person's language.
- "In use" is counted in one place, `UnitUsage`; each context that starts to refer to units (stock, purchase lines) adds its count there.
- Changing a unit refreshes the cached unit catalog, so conversions follow at once.

## Warehouse screens (batch 2.7)

- Pages: `/inventory/warehouses` (list), `/inventory/warehouses/create`, `/inventory/warehouses/{warehouse}/edit`. Any signed-in user may look at warehouses (`warehouses.view`); adding and changing needs `warehouses.manage` (the administrator only, until roles exist).
- The list searches the code and the name, filters by kind, hides inactive warehouses unless asked, and marks the default receiving warehouse. It is not paged.
- Adding chooses the code (2 to 10 letters or digits, stored in capitals) and the kind (company stock, customer goods, quarantine) with a line explaining the kind chosen. Editing shows both but fixes them; the name and the active flag can change.
- The default receiving warehouse is chosen from the edit page ("Make default", after a confirmation). Only a warehouse that is in use and holds the company's own stock can be the default. The choice is made through the settings, so it is recorded with who made it and the old and new value. The default cannot be switched off: choose another one first.

## Customer and supplier screens (batch 2.8)

- Pages: `/customers` and `/suppliers` (list), `/create`, `/{id}/edit`. One controller serves both: the route says which list, and the two lists never mix (a supplier's id is not found under customers).
- Customers and suppliers hold names, phones and e-mails: only the administrator may look at them (`customers.view`, `suppliers.view`) or change them (`customers.manage`, `suppliers.manage`) until roles exist.
- The list searches the code, the name, the phone, the e-mail and the tax ID, filters by kind (company or individual), hides inactive ones unless asked, and shows 25 a page in code order.
- Adding takes a name and a kind (everything else is optional) and gives the next code of the list (`CLI-00001`, `FOU-00001`); the person lands on the edit page to add contacts. The code never changes. Details are cleaned by the domain (e-mail in lower case, country and tax ID in capitals, empty text becomes "not given").
- A customer or supplier is switched off from its edit page, never deleted.
- Contacts (the people to talk to) are listed, added, changed and switched off on the edit page; a contact is reachable only through its own customer or supplier.
