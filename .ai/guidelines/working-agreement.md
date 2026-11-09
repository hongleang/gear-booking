## Working agreement

This project is built by one developer supervising AI agents. Follow these rules in every session.

### Process

- Plan first. Propose a plan and wait for approval before writing code.
- One ticket per branch. Keep changes small and focused on the ticket.
- Do not touch unrelated files or refactor code outside the ticket.
- If a requirement is unclear, ask. Never invent business rules.
- Do not add a package without asking first.
- Check project rules (`.ai/rules/index.md`) before editing a file, and use Laravel Boost tools (schema, docs search, last error) instead of guessing APIs.

### Quality gates

Before saying a task is done, run all of these and report the real output, including failures:

- `composer test`
- `composer lint`
- `composer analyse`
- `npm run lint`
- `npm run build`

Never disable, skip, or loosen tests, lint rules, or static analysis to get a green result. Never claim something works without running it.

### Definition of done

- Every acceptance criterion in the ticket is met
- Tests added and passing, including validation and unauthorised cases
- No N+1 queries on new list pages
- Formatting, static analysis, type check, and build all pass
- A short entry added to `AI_WORKFLOW.md`: what was delegated, what needed fixing, and how it was caught

### Security

- Never commit `.env` or secrets.
- Every controller action is protected by a Policy.
- Never pass raw models with hidden or sensitive fields to the frontend.
