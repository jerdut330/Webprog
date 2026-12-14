# GitHub Issues

Issues and specs live in [GitHub Issues for `raffeladitya/Webprog`](https://github.com/raffeladitya/Webprog/issues). Use `gh` from this checkout.

## Common operations

- Verify the target with `gh repo view --json nameWithOwner`. If the checkout points elsewhere, confirm the intended target before writing. Use `--repo raffeladitya/Webprog` when the checkout is ambiguous.
- Publish an issue with `gh issue create --title "<title>" --body-file <path>`.
- Fetch a ticket with `gh issue view <number> --json number,title,body,labels,comments`.
- List issues with `gh issue list --state open --json number,title,body,labels,comments`. Add `--label <label>` to filter by triage state.
- Add a sub-issue with `gh issue create --parent <parent> ...` or `gh issue edit <parent> --add-sub-issue <child>`. If sub-issues are unavailable, add the child to a task list on the parent and put `Part of #<parent>` in the child body.
- Record blockers with `gh issue create --blocked-by <blocker>,<blocker> ...` or `gh issue edit <child> --add-blocked-by <blocker>`. If native dependencies are unavailable, put `Blocked by: #<number>, #<number>` in the issue body. A ticket is unblocked when every blocker is closed.
- Count open native blockers with `gh api repos/raffeladitya/Webprog/issues/<number> --jq .issue_dependencies_summary.blocked_by`.
- Post comments with `gh issue comment <number> --body-file <path>`. Apply or remove triage labels with `gh issue edit <number> --add-label <label>` or `--remove-label <label>`. Use the [triage label mapping](triage-labels.md).
- To close an issue, post the explanation first, then run `gh issue close <number>`.

## Pull requests as a triage surface

**PRs as a request surface: no.**

Set this flag to `yes` if maintainers want to triage outside pull requests alongside issues. When enabled, read the pull request with `gh pr view <number>` and `gh pr view <number> --comments`, then inspect the diff with `gh pr diff <number>`. Review author association to identify outside contributors. Use the `gh pr` equivalents to comment, edit labels, or close. GitHub shares issue and pull request numbers. For an ambiguous number, try `gh pr view` first, then `gh issue view`.

## Wayfinding

- Create the map as one issue with the `wayfinder:map` label. Record notes, decisions, and open questions in its body.
- Attach tickets as sub-issues or use the task-list fallback above. Label each ticket `wayfinder:research`, `wayfinder:prototype`, `wayfinder:grilling`, or `wayfinder:task`.
- Take the first open, unassigned ticket in map order with no open blockers. List native sub-issues with `gh api --paginate repos/raffeladitya/Webprog/issues/<map>/sub_issues`. With the task-list fallback, inspect the listed tickets and their blockers.
- Claim the ticket with `gh issue edit <number> --add-assignee @me` before starting work.
- Resolve the ticket by commenting with the answer and closing it. Add a short summary and link under `## Decisions so far` in the map.
