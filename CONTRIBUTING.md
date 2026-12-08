# Contributing to BrainLoop

Thank you for helping improve a focused, accessible study tool.!!

1. Read `README.md`, initialize your own local database, and register your own development account.
2. Create a branch for one clear change. Keep unrelated formatting and private data out of the diff.
3. Preserve the stack: PHP 8.2+, PDO MySQL, HTML5, CSS3, native forms, and server rendering. Do not add JavaScript, frontend frameworks, alternative database backends, external APIs, or a package build step.
4. Keep SQL and ownership checks in the model, scheduling in its service, request handling in controllers, and presentation in reusable views.
5. Use prepared statements, escaped output, server-side validation, CSRF tokens, and owner checks on all private resources. Mutations must use POST.
6. Run the model, demo/import, root and mounted HTTP, Apache-copy, and Learn checks listed in [the testing guide](docs/TESTING.md), plus PHP syntax checks, before opening a pull request. All database tests use isolated MySQL schemas and scoped test accounts. Add meaningful tests for business rules and security changes. Check keyboard usability, visible focus, text contrast and the 375, 768, 1024, and 1440px layouts when changing presentation.

Describe the concrete problem, resulting behavior, and checks actually run in your pull request. Include screenshots for visual changes using sample study material and no private user information. Do not claim unrun checks passed.

Keep personal database dumps, private credentials, learner password hashes, session files and personal review history out of source control. The checked-in starter SQL intentionally contains the public sample account's hash and starter cards. Report potential vulnerabilities privately using `SECURITY.md`.

## Version control for the handoff

The local class-release folder has no .git metadata. On December 2 we verified the separate public [repository](https://github.com/Uttamest/BrainLoop), its merged pull requests and targeted check history. See [repository evidence](docs/GITHUB_EVIDENCE.md). The Learn increment and the 4 December interface refinement exist only in this local release; they have not been pushed. The following policy applies to the next maintained release; it does not assert unverified branch protection or formal reviews.

1. Clone the actual repository into a separate development folder, review its differences from the local class release, and configure each developer's real name and email. Preserve both release copies and private data.
2. Review .gitignore before bringing the agreed local-release changes into a branch. Commit the PHP source, CSS, schema, starter SQL, tests, documentation and license; keep private runtime files outside Git.
3. Create one branch per change, such as feature/deck-filter or fix/review-retry. Agree on ownership before editing shared controllers, templates or stylesheets.
4. Use a small commit that states the problem and resulting behavior. Share the branch through the team's actual repository.
5. Ask another member to review the diff and the relevant tests. Resolve comments before merging to main.
6. If two edits conflict, compare both intended behaviors, resolve the affected lines, remove conflict markers and rerun the relevant checks. Keep the team's original changes available until the merge is verified.
7. Update the verification record and copy the approved source to htdocs. Compare file hashes after synchronization.

Uttam coordinates integration and backend changes. Manisha and Suraj coordinate shared UI files. Shraddha reviews test cases and regression results. These responsibilities follow our team allocation; a future review record should name the actual reviewer and result.

Contributions are licensed under the MIT License. Preserve the exact project team attribution and avoid inventing an institution, member biography, or academic affiliation.
