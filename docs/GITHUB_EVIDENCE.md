# BrainLoop repository evidence

Checked on **2 December 2026** using GitHub's repository, commit, pull-request, tree, workflow-run and job APIs, plus revision-pinned source files. This record updates the earlier November 30 local-only audit. On 4 December 2026 we only added notes on the newer local release (not pushed) and its local test total; the snapshot facts below are still those from 2 December.

## Revision and integration

- Repository: [Uttamest/BrainLoop](https://github.com/Uttamest/BrainLoop)
- Branch: `main`
- Inspected commit: [`fe61f0323a33703415148997999663a2fdb28716`](https://github.com/Uttamest/BrainLoop/tree/fe61f0323a33703415148997999663a2fdb28716)
- Commit time: **1 December 2026, 23:35:37 UTC**, which is **2 December 2026, 08:35:37 in Korea**.
- [Pull request #4](https://github.com/Uttamest/BrainLoop/pull/4), “Cover first-run installer controller policies,” merged at this revision. Other observed merged changes include scheduler rules (#2), overview ownership (#5), search feedback (#6), study results (#8) and study request checks (#9).

The public history demonstrates recorded commits and merges. It does not independently establish each student's hours, historical pair programming, formal review attendance or test-first chronology. Team contribution areas follow the members' confirmed account of their work.

## Hosted checks observed at this revision

| Workflow | Conclusion | Evidence |
| --- | --- | --- |
| Study result checks | success | [Recorded run](https://github.com/Uttamest/BrainLoop/actions/runs/46771256944) |
| Study checks | success | [Recorded run](https://github.com/Uttamest/BrainLoop/actions/runs/46771256803) |
| Installer checks | success | [Recorded run](https://github.com/Uttamest/BrainLoop/actions/runs/46771256664) |
| Overview checks | success | [Recorded run](https://github.com/Uttamest/BrainLoop/actions/runs/46771256621) |
| pages build and deployment | success | [Recorded run](https://github.com/Uttamest/BrainLoop/actions/runs/46771255811) |

The four targeted PHP workflows run on PHP **8.2, 8.3 and 8.4**. The inspected YAML covers installer behavior, overview ownership/search, study lifecycle and honest result rendering. The “pages build and deployment” run concerns static GitHub Pages. It does **not** host the dynamic PHP/MySQL application.

The local `.github/workflows/ci.yml` is a separate fuller MySQL regression configuration. No hosted run for that local file/revision was established. Local results keep their own dates and scope: **330 assertions** on **30 November**, and **493 assertions** for the current local release on **4 December** (see [VERIFICATION.md](VERIFICATION.md)). Neither is a hosted run.

## Local release and remote source are different snapshots

The Desktop and htdocs folders are the local class release. Neither folder contains `.git` metadata. At this audit, the remote README still described an alternative database option and provisioning a generated database password. The local release instead requires actual MySQL, supports the requested root/blank-password loopback setup, includes `START_LOCAL.cmd`, and seeds three example decks through the shared sample-content service.

The gap has grown since this check. The Learn increment (Learn and Quick review, with the `learn_sessions` and `learn_session_items` tables) and the 4 December interface refinement exist only in the local Desktop and htdocs copies. We have **not pushed** them: the public repository was not updated in the 4 December pass, so the hosted checks above do not cover them.

Use the **local README and the local release folder** for this classroom installation. Do not substitute the older remote setup instructions. Reconcile the local changes in a reviewed branch before a future publication. This audit made no remote commits, pushes or deployment changes.

The actual [revision-pinned LICENSE](https://github.com/Uttamest/BrainLoop/blob/fe61f0323a33703415148997999663a2fdb28716/LICENSE) contains the **MIT License**. GitHub's automatic license metadata returned `NOASSERTION`; the checked file text is the evidence for this inventory. External runtimes and the team photograph retain their own terms.

## Configuration management for the next change

1. Work from a separate clone of the real repository and review the local class-release differences.
2. Use a short feature/fix branch for one requirement or defect. Agree on shared file ownership.
3. Keep configuration, database dumps, passwords and session data outside the commit.
4. Review both sides of any conflict against the requirement, combine the intended behavior, then rerun affected and regression checks.
5. Record the actual reviewer and run URLs. Branch protection and signed peer-review records have not been verified.
6. Release only after the approved source, local instructions, test evidence and installed copy agree.

Machine-readable evidence: [github-evidence.json](github-evidence.json).
