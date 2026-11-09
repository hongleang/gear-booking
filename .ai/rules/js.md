---
paths:
  - 'resources/js/**'
---

# Js

## Frontend formatting and linting
Prettier formats the frontend: 2 spaces, single quotes, no trailing commas (`.prettierrc`). ESLint uses the Vue 3 flat/recommended config. Run `npm run format`, `npm run lint`, `npm run types` before finishing. Do not disable lint rules to get green; fix the code (for example `defineOptions({ name })` for single-word page components).
