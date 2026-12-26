# Testing notes

Lessons from the phase 2 test runs. Read before writing a new screen or test.

## Routes

- Laravel passes plain route values to a controller method by **position**, not by name.
  Values written in the address come first ({party}, {contact}); values from a route's
  `defaults()` (such as `type`) come last. Keep that order in every method signature.
- Route values are always text. Never type them as `int` in a controller method
  (the framework runs in strict types mode and raises a TypeError). Take `string` and
  let the query or a form request convert it.

## Tests

- `actingAs()` stays active until the end of the test. Test the guest (expects 401)
  **before** calling it, or in a separate test.
- A test about a rule "with no translation" must not use a real rule: it will be
  translated one day. Use an exception made inside the test.
- A list of permissions has no guaranteed order. Sort it before comparing.

## Before pushing

Run `bash scripts/check.sh`. Never commit when it does not end with `All checks passed.`
After any bulk git operation, run `git ls-files --deleted | wc -l`; it must print `0`.
