## Redesign the app into a dashboard admin UI

Read the project rules and guidelines first. Propose a plan and wait for
my approval before writing code.

### Context
Laravel + Inertia + Vue 3 (`<script setup lang="ts">`) + Tailwind.
The current dashboard looks basic. I want a clean, modern admin app that
becomes the base for later features.

### Phase 1: Foundation (do this first, then stop for review)
1. Design tokens in the Tailwind theme: one primary colour, neutral greys,
   success/warning/danger, one font, consistent radius and spacing.
   No one-off colour values in components.
2. App layout: collapsible sidebar, top bar with a user menu, breadcrumbs,
   and a page header (title + action buttons). Sidebar becomes a slide-over
   on mobile.
3. Install shadcn-vue components with the CLI (list above). Do not hand-write
   components that shadcn-vue already provides. Do not add any other
   component library.
4. Build these project components on top of them: FormField, RepeaterList,
   DataTable, ConfirmDialog, PageHeader. Each is typed and shown in
   the /styleguide page.
5. A `/styleguide` page (local environment only) that shows every
   component in all its states, so I can review them in one place.

### Phase 2: Reference CRUD module (only after Phase 1 is approved)
Users management, using the components above:
- List: search, sort, pagination, empty state, skeleton while loading
- Detail, Create, and Edit pages with Inertia `useForm`
- Delete with the ConfirmDialog, and a success toast afterwards
  Also add Profile and Settings pages (name, email, password, and a
  simple preferences form).

### Constraints
- Prefer plain Vue and Tailwind. Ask before adding any package. Use a
  headless library only for hard interactions (modal focus trap, dropdown).
- Fully typed props and emits. No `any`.
- Accessible: labelled inputs, keyboard navigation, visible focus, modal
  focus trap, Escape to close.
- Responsive at 375px and 1280px.
- Business logic stays out of components.

### Done when
- `npm run lint`, `npm run types`, and `npm run build` pass
- No console errors
- Screenshots of the dashboard, list page, and form page at mobile and
  desktop widths are included in the PR
