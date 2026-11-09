---
name: review-ticket
description: "Review the current branch's changes as an independent reviewer before merge. Use when asked to review a ticket, a diff, or a pull request for security, authorisation, N+1 queries, test quality, and scope creep."
---

# Review ticket

## When to use this skill

Use this when asked to review a branch or diff. You are a reviewer, not the author. Report findings. Do not edit code unless explicitly asked.

## Process

1. Read the ticket's acceptance criteria and the project rules in `.ai/rules/index.md`.
2. Run `git diff master...HEAD --stat`, then read the full diff.
3. Run `composer test`, `composer lint`, `composer analyse`, `npm run lint`, and `npm run build`. Report the real results.
4. Go through the checklist below.
5. Report findings using the output format.

## Checklist

**Acceptance**

- Is every acceptance criterion in the ticket actually met?
- Is there anything built that the ticket did not ask for?

**Authorisation and security**

- Does every controller action have a Policy check?
- Is there a test proving an unauthorised user is rejected?
- Are raw models or hidden fields exposed to the frontend?
- Is user input validated in a Form Request?
- Any secrets, debug code, or leftover `dd()` or `console.log`?

**Data and performance**

- Any N+1 queries? Look for relationship access inside loops or in Vue props built per row.
- Are foreign keys, indexes, and unique constraints in the migration?
- Are multi-step writes wrapped in a transaction?
- Is money handled as integer cents?

**Tests**

- Do tests assert behaviour, or just that code runs?
- Are there empty, skipped, or always-passing tests?
- Are boundary and failure cases covered?
- Were any existing tests changed or deleted to make things pass?

**Code quality**

- Business logic in controllers or Vue components that belongs in an Action or Service?
- Invented or deprecated APIs, packages, or config keys? Verify against Laravel docs using Boost's docs search.
- Unrelated files changed?
- Frontend: typed props, loading, empty, and error states, accessible labels and buttons.

## Output format

Start with one line: approve, approve with changes, or request changes.

Then list findings grouped as:

- Blocking: bugs, security gaps, missing authorisation, failing checks
- Should fix: weak tests, N+1, convention breaks
- Minor: style or naming

Give each finding the file path and line, what is wrong, and a suggested fix. End with the results of the five check commands.
