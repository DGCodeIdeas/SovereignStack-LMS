---
description: Run an independent fresh-eyes UI finish review and return a ship/fix/recapture/rebuild disposition.
agent: ui-finish-reviewer
subtask: true
---
Review the current UI changes in `$ARGUMENTS` (or `git diff` across `public/assets/` and `templates/`) as an independent finishing reviewer.

Check rendered DOM/computed-style evidence in light/dark and desktop/mobile viewports if available, run static MCP checks, and return your structured verdict (`disposition: ship|fix|recapture|rebuild`).
