---
paths:
  - 'tests/**'
---

# Tests

## Test method names are camelCase
Name test methods in camelCase with the `test` prefix, never snake_case: `testUsersCanBeCreated`, not `test_users_can_be_created`. Describe the behaviour, for example `testGuestsAreRedirectedToLogin`.

## Use PHPUnit, not Pest
Tests are PHPUnit 12 class-style feature tests created with `php artisan make:test --phpunit`. Do not add Pest. Cover validation failures and unauthorised/guest access, not just the happy path. Use model factories and their states (for example `User::factory()->unverified()`).
