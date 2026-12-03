# Contributing to BrainLoop

Thank you for your interest in contributing to **BrainLoop**. Every thoughtful contribution helps make BrainLoop a more focused, accessible, and reliable learning tool.

This guide explains how to set up a development environment, follow project conventions, maintain security, test changes, and submit contributions. Please read it before making changes.

## 1. Getting Started

Before contributing, make sure you have:

1. Read the project documentation in `README.md`.
2. Set up your own local development environment.
3. Initialized a separate local database for development and testing.
4. Registered your own development account.
5. Confirmed that the application runs correctly before making changes.

Use only your own local configuration, database, account, and test data. Never use another contributor's credentials, database, or personal information.

## 2. Keep Contributions Focused

Each contribution should address one clearly defined feature, bug, or improvement.

- Create a dedicated branch for each change.
- Keep changes small, relevant, and easy to review.
- Avoid unrelated refactoring, formatting changes, or unnecessary file modifications.
- Follow the existing coding conventions and project structure.
- Do not include generated files, local development data, or private information.
- Update relevant documentation when a change affects existing behavior or development procedures.

A focused contribution makes reviews easier and reduces the risk of introducing unintended changes.

## 3. Preserve the Technology Stack

BrainLoop is intentionally built around a lightweight, server-rendered architecture. Contributions must preserve the existing technology stack:

- **PHP 8.2 or later**
- **PDO** with MySQL or MariaDB
- **HTML5**
- **CSS3**
- **Native HTML forms**
- **Server-side rendering**

Do not introduce:

- JavaScript or JavaScript-based dependencies.
- Frontend frameworks or client-side application architectures.
- Alternative database backends.
- External APIs or third-party runtime services.
- Package managers, bundlers, or additional build steps.

Keep implementations lightweight, maintainable, and consistent with the project's established architecture.

## 4. Follow the Project Architecture

Keep responsibilities clearly separated. Place new functionality in the appropriate application layer:

| Layer | Responsibility |
|---|---|
| **Models** | Database queries, data access, and resource ownership checks. |
| **Services** | Business logic, study scheduling, and reusable application rules. |
| **Controllers** | Request handling, input coordination, and application flow. |
| **Views** | Reusable presentation components and HTML rendering. |

Avoid placing database operations, business logic, request handling, and presentation code in a single component.

Prefer existing abstractions and reusable components over duplicated or unnecessarily complex implementations.

## 5. Security and Data Protection

Security is a fundamental requirement for every contribution. All changes must follow these practices:

- Use PDO prepared statements for database queries.
- Escape output appropriately before rendering it in HTML.
- Validate and normalize all untrusted input on the server.
- Protect state-changing requests with CSRF tokens.
- Enforce authorization and resource ownership checks for private user data.
- Use **POST** requests for all data-changing operations.
- Regenerate session identifiers when appropriate, particularly after authentication.
- Never rely exclusively on client-side validation or interface restrictions for security.

Pay particular attention to authentication, authorization, session management, user data isolation, and access to user-owned resources.

Never expose sensitive information through error messages, application logs, URLs, or rendered pages.

## 6. Testing and Quality Checks

Before submitting a pull request, run the project's test suite:

```bash
php tests/run.php
php tests/http.php
php tests/http.php --subdirectory
```

Also run PHP syntax checks on every PHP file you modify.

Database tests must use isolated MySQL schemas and dedicated test accounts. Never run tests against production data or another contributor's development database.

When modifying application logic, add meaningful tests covering:

- Expected functionality and application behavior.
- Relevant business rules and edge cases.
- Authentication, authorization, and resource ownership.
- Input validation and other applicable security scenarios.

For interface changes, also verify:

- Keyboard navigation and usability.
- Responsive layouts at **375px, 768px, 1024px, and 1440px**.
- Consistent presentation and behavior across affected pages and components.

Report verification results accurately. Do not claim that a test, syntax check, or quality check passed unless you actually ran it.

## 7. Pull Request Guidelines

Pull requests should be focused, descriptive, and straightforward to review.

Include the following information:

1. **Problem:** Explain the issue, limitation, or improvement being addressed.
2. **Changes:** Summarize the implementation and describe how the behavior has changed.
3. **Verification:** List the tests and checks you actually performed, including failures or checks you could not complete.
4. **Screenshots:** Provide before-and-after screenshots when they help demonstrate interface changes.

For visual changes, use sample study material and test accounts in screenshots. Never expose real credentials, private user information, account details, or personal study and review history.

Before submitting, review the complete diff to ensure that it contains only the intended changes.

## 8. Files and Information That Must Never Be Committed

Never include the following in a commit or pull request:

- Database files, database dumps, or production data.
- Passwords, credentials, password hashes, or API secrets.
- Session files, authentication tokens, or other authentication data.
- Private environment files or machine-specific configuration.
- Personal information or private user study and review history.
- Generated files or temporary development artifacts that do not belong in the repository.

Check your staged changes before committing. Pay particular attention to configuration files, database exports, logs, and files containing sensitive information.

## 9. Reporting Security Vulnerabilities

Do not disclose suspected security vulnerabilities through public issues, discussions, or pull requests.

Report potential vulnerabilities privately using the procedure described in [`SECURITY.md`](SECURITY.md).

Provide enough information to explain the suspected vulnerability and reproduce it safely. Do not include real user data, credentials, or other sensitive information in your report.

## 10. License and Project Attribution

By submitting a contribution, you agree that your contribution is made available under the project's **MIT License**.

Please preserve the existing project team attribution exactly as documented in the repository.

Do not invent or modify institutional affiliations, contributor biographies, academic credentials, or organizational endorsements.

---

Thank you for helping improve **BrainLoop**.

Every thoughtful contribution matters. We appreciate improvements that make the application more useful, secure, accessible, and reliable.
