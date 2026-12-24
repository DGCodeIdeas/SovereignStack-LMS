---
description: Audit templates and CSS for Material Design 3 compliance, WCAG 2.2 AA accessibility, dark mode, and anti-slop craft.
agent: ui-finish-reviewer
---
Run a thorough UI/UX, WCAG 2.2 AA, dark-mode, and anti-slop audit on `$ARGUMENTS` (default to `public/assets/css` and `templates` if empty).

Use the `ui-craft` MCP tools (`ui_detect_antipatterns`, `ui_a11y_audit_twig`, `ui_contrast_audit`, `ui_design_tokens_inspect`) plus `php bin/console lint:twig templates`.
Report findings strictly using the `ui-finish-reviewer` output contract (`disposition:` followed by `evidence`, `fidelity`, `accessibility`, `material_fixes`, `keep`).
