---
paths:
  - 'app/Http/**'
---

# Http

## Auth is session-based, no registration
Auth is hand-written, Breeze-style session auth (login, logout, forgot/reset password, email verification). There is no registration route; users are created by seeders or admins. Users have `first_name`, `last_name`, nullable `mobile_phone` and `email`, with no `name` column. Share only `id`, `first_name`, `last_name` and `email` with Inertia, never the raw model.
