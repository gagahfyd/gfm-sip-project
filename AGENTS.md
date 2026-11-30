## GFM SIP — Agent Instructions

## 1. Project Context

GFM SIP is an internal procurement management information system for PT Golden Fortune Makmur.

Full project requirements are documented in:

- docs/PRD.md

- docs/REFERENCES.md

- docs/UI_GUIDELINES.md

- docs/IMPLEMENTATION_PLAN.md

Read the relevant documentation before implementing any feature.

The PRD is the source of truth for business requirements and workflows.

The UI Guidelines are the source of truth for interface design and visual consistency.

## 2. Development Principles

- Implement only the requested scope.

- Work incrementally.

- Prioritize correctness, maintainability, usability, and consistency.

- Avoid unnecessary complexity.

- Do not invent requirements or business rules.

- Do not implement future phases unless explicitly requested.

- Do not claim that a feature is complete without verifying it.

## 3. Before Making Changes

Before writing code:

- 1. Inspect the existing project structure.

- 2. Read relevant project documentation.

- 3. Inspect existing implementations before modifying them.

- 4. Identify which files need to change.

- 5. Understand the current architecture and dependencies.

- 6. Explain any important ambiguity before making assumptions.

Do not overwrite existing code without understanding its purpose.

## 4. Scope Control

Implement only the current requested task or phase.


## Do not:

- Implement unrelated modules

- Add extra features without approval

- Redesign unrelated pages

- Refactor unrelated code

- Generate an entire application in one step

- Create unnecessary files

- Add unnecessary dependencies

If a task requires changes outside the requested scope, explain why before proceeding.

## 5. Business Rules

All business rules must come from the PRD.

## Do not invent:

- Approval rules

- Statuses

- Transaction workflows

- Financial calculations

- Permissions

- Validation rules

- Data relationships

If the PRD does not define a required rule, identify the ambiguity and ask for clarification.

Financial calculations must be handled on the backend and must not rely on client-side calculations as the source of truth.

## 6. Architecture

Follow Laravel conventions and the existing project architecture.

Prefer simple, readable implementations.

## Avoid unnecessary:

- Repository patterns

- Base controllers

- Generic CRUD frameworks

- Service classes without clear responsibilities

- Excessive abstractions

- Duplicate logic

- Dependencies

Use abstractions only when they solve a real problem or improve maintainability.


## 7. Backend and Security

- Validate all user inputs on the backend.

- Enforce authorization on the backend.

- Do not rely only on hiding UI elements.

- Protect sensitive financial information based on role permissions.

- Use Laravel's established security practices.

- Prevent unauthorized access to records and actions.

- Use appropriate database constraints.

- Avoid mass-assignment vulnerabilities.

- Do not expose sensitive data in responses or logs.

## 8. UI and UX

Follow docs/UI_GUIDELINES.md.

- Reuse existing layouts and components.

- Maintain consistent spacing, typography, colors, and table styles.

- Do not introduce unnecessary visual decoration.

- Do not change established UI patterns without a reason.

- Use real application data.

- Implement functional interactions.

- Ensure responsive behavior.

- Handle loading, empty, success, and error states.

Do not create fake dashboards, fake charts, fake data, or nonfunctional buttons.

Do not use placeholder links such as href="#" for unfinished actions.

## 9. Database

- Follow Laravel migration conventions.

- Use appropriate data types.

- Define foreign keys and indexes where necessary.

- Avoid destructive migrations unless explicitly approved.

- Never reset or delete existing data without permission.

- Ensure database changes match the documented requirements.

## 10. Testing and Verification

After implementation:

- 1. Run relevant tests.

- 2. Verify routes.

- 3. Verify migrations when applicable.

- 4. Verify form validation.

- 5. Verify database persistence.

- 6. Verify authorization and role restrictions.


- 7. Check for regressions in affected functionality.

- 8. Report any tests that could not be run.

Do not claim tests passed if they were not executed.

## 11. Working Process

For each task:

- 1. Briefly explain the implementation approach.

- 2. Identify the scope and files involved.

- 3. Implement the requested changes.

- 4. Test and verify.

- 5. Report the results.

The final report must include:

- What was implemented

- Files created or modified

- Tests performed

- Test results

- Known issues

- Unresolved questions

## 12. Stop Conditions

Stop and ask for clarification when:

- Business rules are ambiguous.

- Required information is missing.

- Implementation would exceed the requested scope.

- A destructive action is required.

- Existing architecture conflicts with the requested implementation.

- A feature requires an assumption that may affect business behavior.

Do not silently make important assumptions.

<!-- antislop:start -->
## antislop
For UI, copy, people, mobile layout, code comments, or a pixel clone from a reference, read these installed skill files directly (use these paths even if a same-named global skill exists):
- Core filter, always on: `antislop`: `.agents/skills/antislop/SKILL.md`
- UI / visual: `antislop-ui`: `.agents/skills/antislop-ui/SKILL.md`
- People: `antislop-human`: `.agents/skills/antislop-human/SKILL.md`
- Mobile / responsive: `antislop-layoutmobile`: `.agents/skills/antislop-layoutmobile/SKILL.md`
- Code comments: `antislop-code`: `.agents/skills/antislop-code/SKILL.md`
Before starting, follow the core's "Two Usage Modes" section in strict order: explicit session instruction first, then global preference, then ask. A session instruction always wins. For a resolved mode, say `antislop active: <mode> (session override).` or `antislop active: <mode> (global preference).` once before presenting findings or making edits, using the actual mode and source. Acknowledging the user's request without naming the source does not replace this notice.
Only an explicit choice of antislop during or after selects a session mode. A request to review, audit, or avoid file edits does not select a mode; read the global preference in that case. Another skill's mode does not select antislop's mode.
If the mode is unresolved, ask during/after and end the response; wait for the answer before any UI review, planning, or concept. For read-only tasks, put the active-mode notice only at the start of the final answer, never in progress messages. For editing tasks, announce before the first edit and omit it from the final answer.
To update antislop later: `npx antislop-ai --update`, or run `npx antislop-ai` and pick Overwrite them.
<!-- antislop:end -->
