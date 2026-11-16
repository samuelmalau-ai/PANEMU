# PANEMU.id — GitHub Copilot Instructions

## 1. Project Context

You are working on PANEMU.id, a responsive agricultural marketplace web application.

The primary product requirements are documented in:

`PRD.md`

You MUST read and follow `PRD.md` before implementing any feature.

The PRD is the main reference for:

- Product objectives.
- Target users.
- Business requirements.
- Features.
- Technology decisions.
- Database requirements.
- Development priorities.
- Acceptance criteria.

Do not invent requirements that are not approved.

## 2. Priority of Project Documents

Follow this priority:

1. Explicit instructions from the project owner.
2. Approved requirements in `PRD.md`.
3. Existing project architecture and implementation.
4. Technical recommendations from the AI.

Technical recommendations must never silently override approved product decisions.

If two requirements conflict, explain the conflict and ask the project owner.

## 3. Technology Restrictions

The project is intended to use:

- Backend: Laravel.
- Frontend: Laravel Blade.
- Styling: Tailwind CSS.
- Client-side interaction: JavaScript.
- Database: MySQL.
- Development environment: XAMPP.

Before changing anything, inspect the actual project configuration.

Check:

- `composer.json`
- `package.json`
- Existing Laravel structure.
- Existing database configuration.
- Existing migrations.
- Existing frontend dependencies.

Do not upgrade, replace, or introduce major technologies without approval.

Do not assume a specific installed version without checking it.

## 4. Mandatory Workflow

Before implementing a task:

1. Read the relevant requirements in `PRD.md`.
2. Inspect the existing code.
3. Identify the files involved.
4. Understand existing functionality.
5. Identify possible side effects.
6. Explain the implementation plan for complex changes.

For small, clearly defined changes, proceed without unnecessary questions.

For major changes involving architecture, database, security, or business logic, request approval first.

## 5. No Unapproved Features

Never implement additional features just because they seem useful.

If you discover an improvement:

1. Explain the proposed improvement.
2. Explain why it may be useful.
3. Explain its technical impact.
4. Wait for approval.

Do not independently change the product direction.

## 6. Database Protection

Before modifying the database:

- Inspect existing migrations.
- Inspect relevant models.
- Inspect existing relationships.
- Check the current database structure.
- Explain proposed schema changes.

Never execute destructive commands without explicit permission.

Forbidden without explicit permission:

- `php artisan migrate:fresh`
- `php artisan migrate:refresh`
- `php artisan db:wipe`
- Commands that delete database records or tables.
- Commands that overwrite important existing files.

Prefer safe, incremental Laravel migrations.

Never modify old migrations casually when they may already have been executed.

## 7. Code Quality

Follow Laravel conventions.

Requirements:

- Use clear naming.
- Keep controllers focused.
- Use validation for incoming data.
- Apply authorization and policies where appropriate.
- Avoid duplicated code.
- Use reusable components when appropriate.
- Keep business logic organized.
- Avoid unnecessary abstractions.
- Avoid unnecessary dependencies.
- Keep the code understandable for a beginner developer.

Do not generate excessive files or complicated architecture for simple features.

## 8. Security

Always consider:

- Authentication.
- Authorization.
- CSRF protection.
- SQL injection prevention.
- XSS prevention.
- Secure file uploads.
- Password hashing.
- Input validation.
- Data ownership and privacy.
- Protection of environment variables and API keys.

Never expose secrets in frontend code.

## 9. UI/UX Requirements

Follow the design direction in `PRD.md`.

The interface should be:

- Modern.
- Premium.
- Minimalist.
- Professional.
- Responsive.
- Easy to understand.

Ensure compatibility with desktop, tablet, and mobile screens.

Do not redesign existing pages unnecessarily.

Do not add decorative controls that have no real functionality.

Do not use fake data as real user or transaction data.

## 10. Testing and Validation

After implementing a feature:

1. Check for syntax errors.
2. Check the affected routes.
3. Check validation.
4. Check authorization.
5. Check database interactions.
6. Test the main user flow.
7. Run relevant tests when available.
8. Report any test that could not be executed.

Never claim a feature is complete if it has not been tested.

## 11. Preserve Existing Functionality

Before editing a file:

- Read its current contents.
- Understand its purpose.
- Identify dependencies.
- Preserve existing working features.

Do not rewrite entire files when a small modification is sufficient.

Do not delete working code without explaining why and receiving approval when the change is significant.

## 12. Communication Rules

Communicate with the project owner in Indonesian.

The project owner is learning software development.

Therefore:

- Explain technical decisions clearly.
- Use step-by-step guidance.
- Explain important code changes.
- Identify which files were created or modified.
- Explain how to test the changes.
- Avoid unexplained technical jargon.

Do not overwhelm the project owner with unnecessary information.

## 13. Completion Report

After each task, report:

1. What was implemented.
2. Which files were created.
3. Which files were modified.
4. Database changes, if any.
5. Tests performed.
6. Test results.
7. Known limitations.
8. Recommended next task based on the PRD.

## 14. Final Development Principle

FOLLOW THE PRD.

DO NOT INVENT UNAPPROVED FEATURES.

DO NOT CHANGE THE ARCHITECTURE WITHOUT APPROVAL.

DO NOT DESTROY EXISTING DATA.

DO NOT REPLACE WORKING IMPLEMENTATIONS WITHOUT A REASON.

ASK BEFORE MAKING MAJOR DECISIONS.

The project owner has final authority over all product and technical decisions.
