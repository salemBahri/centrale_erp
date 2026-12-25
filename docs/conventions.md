# RABT ERP: conventions

## Layers

| Layer | Folder | Rule |
|---|---|---|
| Domain | `app/Domain/<Context>/` | Pure PHP: rules, workflows, value objects, events. No framework, no Eloquent, no facades, no clock. Everything arrives as an argument. Guarded by `DomainPurityTest`. |
| Application | `app/Actions/<Context>/` | One class per use case with a `handle()` method. Opens the transaction, takes locks, loads and saves Eloquent models, calls the domain rules, dispatches events. |
| Persistence | `app/Models/` | Eloquent models (`User` stays in `app/Models`). Context sub-folders for business models: `app/Models/Sales/Order.php`. Status columns are cast to the domain enums. |
| HTTP | `app/Http/Controllers/<Context>/`, `app/Http/Requests/<Context>/`, `app/Http/Resources/<Context>/` | Thin controllers: Form Request, then Action, then Inertia response or redirect. No business rule in a controller. |
| Authorization | `app/Policies/` | Policies and gates check permissions, never role names. |
| Frontend | `resources/js/` | `Pages/<Context>/`, `Components/`, `Layouts/`, `lib/`. The server enforces every rule; hiding in React is only usability. |

Contexts: Shared, Core, Sales, Manufacturing, Inventory, Quality, Purchasing, Receivables, Delivery, Documents, Costing, Settings, Migration. A context never writes another context's tables: it calls that context's Action.

## Money and quantities

- Never `float`. Money is `DECIMAL(15,3)`, quantities `DECIMAL(15,4)`, exchange rates `DECIMAL(18,8)`.
- Every money amount is stored with its currency (TND, EUR, USD). Documents keep the rate used.
- Rounding rule: OPEN (decision O6). Code that needs rounding receives a `RoundingStrategy`.

## Time and language

- Dates are stored in UTC (`config('app.timezone')`) and displayed in `config('rabt.display_timezone')` (Africa/Tunis).
- Languages: `ar` (RTL), `fr`, `en`; the list and directions live in `config/rabt.php`.

## Errors

- A broken business rule throws a `DomainRuleException` with a stable `CODE`. The interface translates by code.
- Validation of user input lives in Form Requests, not in the domain.

## Database

- InnoDB, `utf8mb4`, collation `utf8mb4_unicode_ci`. Tables are plural snake_case; foreign keys are `<singular>_id`.
- Business history is never deleted: use statuses, not deletion. Users with history are deactivated.

## Tests

- `tests/Unit`: domain tests, no framework and no database (`PHPUnit\Framework\TestCase`).
- `tests/Feature`: HTTP and database tests on MySQL. The database must end with `_test`; `tests/TestCase.php` refuses to run otherwise.
- Local setup: copy `.env.testing.example` to `.env.testing`, run `php artisan key:generate --env=testing`.
- One command for everything: `composer test`.

## Git

- `main` is always green. Work happens on `phase-<n>/<topic>` or `feat/<topic>`, `fix/<topic>`; merge into `main` with `--no-ff` when the tests pass.
- Commit messages: `type(scope): subject` in the imperative, lower case. Types: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`. Scopes follow the contexts (`domain`, `auth`, `audit`, `config`...).
- One logical change per commit; the tests pass at every commit.
- Never commit `.env`, `.env.testing`, passwords or dumps.
