---
paths:
  - composer.json
---

# Composer Json

## Quality gate scripts
`composer test` runs only the test suite. `composer lint` is Pint in check mode (`composer lint:fix` fixes). `composer analyse` is Larastan at level 7; never lower the level. CI runs each gate as its own step.
