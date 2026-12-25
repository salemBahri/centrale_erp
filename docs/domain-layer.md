# RABT ERP: domain layer

Pure PHP under `app/Domain`, no database and no framework. Tests: `php vendor/bin/phpunit --testsuite=Unit`.

## Contexts and what they hold

| Context | Content |
|---|---|
| Shared | Money, Quantity, Decimal, state machine, document numbers, permissions, events marker, `SettingsReader` port |
| Sales | Quote and order workflows, advance terms and status, advance planning check, order cancellation and deletion rules, manual pricing |
| Manufacturing | OF and work order workflows, OF generation, BOM versioning, planning facts, closure, variance report |
| Inventory | Stock level, reservation, planner, consumption, closure release, fabric separation, overconsumption, correction, incoming check |
| Quality | Non-conformity workflow |
| Purchasing | Purchase order workflow |
| Delivery | Delivery readiness, whole-order delivery plan |
| Costing | Planned and actual cost, variance, cost visibility |

## Conventions

- Workflows declare rules; `StateMachine` checks: transition exists, permission (any-of), reason, facts.
- Rules return plans or decisions; they do not persist anything.
- Every refusal is a `DomainRuleException` with a stable `CODE`.
- Permission names live in one file: `Shared/Permission.php`.
- Settings are read only through `SettingsReader`; defaults belong to the settings seed.

## Open decisions (not decided by the code)

| # | Decision | Where the code leaves room |
|---|---|---|
| O1-O3 | Accounting of advances, receipts, variances | No journal entries; events carry no posting |
| O4 | Value of scrap | Scrap is not valued |
| O5 | Stock valuation (average or FIFO) | Unit costs are inputs; a missing one raises `MISSING_UNIT_COST` |
| O6 | Rounding rule and decimals per currency | `RoundingStrategy` is injected; only a rejecting one ships |
| O7 | Currency conversion and exchange rates | Mixing currencies raises `CURRENCY_MISMATCH` |
| O8 | Legal numbering of invoices | `DocumentNumber` is a format only |
| O9 | Hourly rate: per work center or employee | `TimedOperation` carries the rate |
| O10 | Subcontract in actual cost | Optional amount in `CostBreakdown` |
| O12 | Who may cancel after production start | `order.cancel_after_start` is a name only |
| O13 | BOM derived from customization | Not modelled |
| O14 | Order revisions after confirmation | Not modelled |
| O15 | Who sees margin and purchase price | `costs.view` only |
| O16 | Overconsumption basis | Evaluated per component |
| O17 | Return of leftover customer fabric | Not modelled |
| O18 | OF for service and resale lines | Raises `OF_ELIGIBILITY_UNDECIDED` |
| O19 | Changing an OF after planning | Not modelled |
| O20 | Fate of rejected incoming goods | Only accepted quantity can enter stock |
| O21 | Quote validity and expected delivery | Not modelled |
| O22 | Advance in another currency | Mismatch is refused |
| O23 | Access to migrated history | Not modelled |

## Decided in this layer

- Overconsumption policy values: `block`, `override_with_permission`, `warn`; threshold always from settings.
- Advance policy: `off`, `warn`, `block`; Block needs the full requested advance.
- A cancelled order releases unconsumed reservations; consumed material is never returned.
- An order with active or closed OFs cannot be deleted.
- Delivery is whole-order: one finished-goods issue per live OF, no receipt at delivery.

## For the persistence phase

- Row locking, unique keys and idempotency keys must back the rules that the domain only decides
  (atomic reservation, one OF per order line, one finished-goods receipt per OF, one issue per OF).
- Fabric confirmation by the stock manager is a boolean input of `PlanningFacts`.
- Cost and margin must also be removed from responses, exports and PDFs for users without `costs.view`.
