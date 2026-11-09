---
paths:
  - 'tests/**'
---

# Tests

## Use PHPUnit, not Pest
Tests are PHPUnit 12 class-style feature tests created with `php artisan make:test --phpunit`. Do not add Pest. Cover validation failures and unauthorised/guest access, not just the happy path. Use model factories and their states (for example `User::factory()->unverified()`).
