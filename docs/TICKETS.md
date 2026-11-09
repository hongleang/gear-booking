## Ticket 1: Project setup, tooling, and app shell

**Goal:** a clean, runnable skeleton with quality tooling and CI in place, plus a polished empty dashboard shell, so every later ticket starts from a working base.

Run as two branches: `ticket-1a-tooling-ci` and `ticket-1b-app-shell`.

**Scope**

- Create a new Laravel project from the Vue starter kit (Inertia + Vue + TypeScript + Tailwind). In the plan, list what you will keep and what you will remove. Keep login and logout. Remove anything not needed yet (registration, settings pages, demo content, unused components).
- Frontend tooling, minimal: ESLint, Prettier, and a `vue-tsc` type check. npm scripts: `lint`, `format`, `types`, `build`.
- Backend tooling: Pest, Larastan (start at level 5, raise later), and Pint. Install only what the starter kit does not already provide.
- Install Laravel Boost (dev) and run `boost:install` (guidelines, skills, rules, MCP server for Claude Code). - Add the project's AI setup:
- `.ai/guidelines/working-agreement.md`
- `.ai/skills/hire-booking-development/SKILL.md` - `.ai/skills/review-ticket/SKILL.md`
- Run `boost:update`. Record the project rules with the `record-rule` tool. - Composer scripts: `test`, `lint` (Pint in check mode), `analyse` (Larastan).
- GitHub Actions workflow that runs on pull requests: install PHP and Node dependencies (with caching), Pest, Pint, Larastan, ESLint, `vue-tsc`, and the frontend build. Use SQLite for tests.
- `README.md` stub with setup steps and the commands above.
- `AI_WORKFLOW.md` in the project root, using the template. - Move `TICKETS.md` into `docs/`.
- Design foundations in Tailwind: a small set of colour tokens (one primary colour, neutral greys, success/warning/danger), one font (Inter or similar), consistent spacing and radius. Define these once in the Tailwind config or CSS theme. - Layout: collapsible sidebar navigation, top bar with a user menu, and a main content area. Responsive: sidebar becomes a slide-over menu on mobile. - A small base component set in `resources/js/components/ui`: button, input, card, badge, and a sidebar nav item. Prefer plain Vue with Tailwind. Add a headless library only where interaction is hard (for example the mobile menu or the user dropdown), and ask before adding it. - One dashboard page with static placeholder content: a few stat cards, an empty-state panel ("No bookings yet"), and a skeleton loading state. No real data, no business logic. - Sidebar links for the planned sections (Equipment, Customers, Bookings) can be shown disabled or marked "coming soon".
  Propose a plan first and wait for approval. In the plan for Part A, show exactly which starter kit files you intend to delete. Ask before adding any package not named in this ticket.

**Acceptance criteria**
- A fresh clone runs by following the README steps only - `composer test`, `composer lint`, `composer analyse`, `npm run lint`, `npm run types`, and `npm run build` all pass locally - CI is green on a pull request - A deliberately failing test turns CI red (verify, then revert) - `.ai/rules/index.md` exists and lists the recorded rules - `.ai/rules/` and `AI_WORKFLOW.md` are committed
- Looks clean and consistent at 375px (mobile) and 1280px (desktop) - Fully keyboard navigable, with visible focus states and labelled controls - No console errors or warnings - Colours and spacing come from the shared tokens, with no one-off values - `npm run lint`, `npm run types`, and `npm run build` pass
