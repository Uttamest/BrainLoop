# Contributing to BrainLoop

Thank you for your interest in contributing to **BrainLoop**. Every improvement helps make the project a more focused, accessible, and reliable study tool.

This guide outlines the development standards, security requirements, and submission process for contributing to the project. Please review it before making changes.

## 1. Get Started

Before making changes:

1. Read the project documentation in `README.md`.
2. Set up your own local development environment and initialize a separate database.
3. Register your own development account.
4. Verify that the application runs correctly before modifying the code.

Use your own local configuration and test data. Never use another contributor's credentials, database, or personal information.

## 2. Create a Focused Change

- Create a dedicated branch for each feature, fix, or improvement.
- Keep each contribution focused on one clearly defined objective.
- Avoid unrelated refactoring, formatting changes, or unnecessary modifications.
- Do not include generated files, local development data, or private information in your changes.
- Follow the existing project conventions and architecture.

## 3. Preserve the Technology Stack

BrainLoop uses a deliberately lightweight, server-rendered architecture. Contributions must preserve the existing technology stack:

- PHP 8.2 or later
- PDO with MySQL or MariaDB
- HTML5
- CSS3
- Native HTML forms
- Server-side rendering

Do not introduce JavaScript, frontend frameworks, alternative database backends, external APIs, or package build steps.

Keep the implementation simple, maintainable, and consistent with the project's existing architecture.

## 4. Follow the Project Architecture

Keep responsibilities separated and place new functionality in the appropriate layer:

- **Models:** Database queries, data access, and resource ownership checks.
- **Services:** Business logic, study scheduling, and reusable application rules.
- **Controllers:** Request handling, input coordination, and application flow.
- **Views:** Reusable presentation and HTML rendering.

Avoid mixing database operations, business logic, request handling, and presentation in a single component.

## 5. Security and Data Protection

Security is a core requirement for every contribution. All changes must follow these practices:

- Use prepared statements for database queries.
- Escape output appropriately before rendering it in HTML.
- Validate and normalize input on the server.
- Protect state-changing requests with CSRF tokens.
- Enforce resource ownership checks for all private user data.
- Use **POST** for all data-changing operations.
- Never rely solely on client-side validation or interface restrictions for security.

Pay particular attention to authentication, authorization, session handling, data isolation, and access to user-owned resources.

## 6. Testing and Quality Checks

Before opening a pull request, run the project's test suite:

```bash
php tests/run.php
php tests/http.php
php tests/http.php --subdirectory
```

Also run PHP syntax checks on the PHP files you have changed.

Database tests must use isolated MySQL schemas and scoped test accounts. Do not run tests against production data or another user's development database.

When changing application logic, add meaningful tests covering the affected business rules, expected behavior, and relevant security scenarios.

When changing the interface, also verify:

- Keyboard navigation and usability.
- Responsive layouts at **375px, 768px, 1024px, and 1440px**.
- Consistent behavior across the affected pages and components.

Report test results accurately. Do not claim that a check passed unless you actually ran it.

## 7. Pull Request Guidelines

Keep pull requests focused, descriptive, and easy to review.

Include:

1. **Problem:** Describe the issue or limitation being addressed.
2. **Changes:** Explain what you changed and how the resulting behavior differs.
3. **Verification:** List the checks and tests you actually ran, including any that failed or could not be completed.
4. **Screenshots:** Include before-and-after screenshots when they help demonstrate visual changes.

For screenshots, use sample study material only. Do not expose private user information, credentials, account details, or personal study history.

## 8. Files and Information That Must Never Be Committed

Never include the following in a contribution:

- Database files, database dumps, or production data.
- Credentials, passwords, password hashes, or API secrets.
- Session files or authentication data.
- Private environment files or local configuration.
- Personal information or private study and review history.

Before submitting a pull request, inspect your changes and ensure that no sensitive or generated files have been included.

## 9. Reporting Security Vulnerabilities

Do not disclose potential security vulnerabilities in public issues or pull requests.

Report suspected vulnerabilities privately by following the instructions in [`SECURITY.md`](SECURITY.md).

Provide enough information to explain the potential issue and reproduce it safely, without exposing real user data or credentials.

## 10. License and Project Attribution

By submitting a contribution, you agree that your contribution is made available under the project's **MIT License**.

Preserve the existing project team attribution exactly as documented in the repository. Do not invent or modify institutional affiliations, contributor biographies, academic credentials, or organizational endorsements.

---

Thank you for helping make **BrainLoop** better. Thoughtful, secure, well-tested contributions are always welcome.
