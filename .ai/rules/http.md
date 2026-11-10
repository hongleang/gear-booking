---
paths:
  - 'app/Http/**'
---

# Http

## Controllers return API Resources, never raw models
Every controller action that sends model data to Inertia wraps it in an Eloquent API Resource: `new UserResource($user)` for a single model and `UserResource::collection($users)` for lists. Do not create dedicated `*Collection` classes (`ResourceCollection`); use `Resource::collection()`. Create resources with `php artisan make:resource`, in `app/Http/Resources`. List endpoints paginate (`paginate()` or `cursorPaginate()`, with `withQueryString()`) and pass the paginator to `Resource::collection()`, so the response carries `data`, `links` and `meta`. Resources list their fields explicitly, so hidden or sensitive attributes never reach the frontend.

## Auth is session-based, no registration
Auth is hand-written, Breeze-style session auth (login, logout, forgot/reset password, email verification). There is no registration route; users are created by seeders or admins. Users have `first_name`, `last_name`, nullable `mobile_phone` and `email`, with no `name` column. Share only `id`, `first_name`, `last_name` and `email` with Inertia, never the raw model.
