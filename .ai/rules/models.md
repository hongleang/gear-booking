---
paths:
  - 'app/Models/**'
---

# Models

## Model fillable, casts and docs conventions
Declare mass-assignment as `protected $fillable = [...]`, never the `#[Fillable([...])]` attribute. Declare casts as `protected $casts = [...]` (a property array), never a `casts()` method. Do not write `@property` docblocks for columns; types come from `$casts` and the migrations. Keep PHPDoc generics on relationships (for example `@return BelongsTo<Customer, $this>`).
