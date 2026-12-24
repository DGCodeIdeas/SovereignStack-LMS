---
name: premium-frontend-ui
description: Synthesizes high-craft UI engineering, color/dark-mode token systems, micro-transitions, UX audits, and WCAG 2.2 AA accessibility fixes from SkillMD's premium-frontend-ui and linked frontend-ui skills. Use when crafting, restyling, darkening, animating, or auditing web UI components and pages.
metadata:
  source: https://skillmd.com/skills/github/premium-frontend-ui
---

# Premium Frontend UI Craftsmanship

Use this skill to deliver restrained, accessible, responsive, high-craft web UIs without generic AI SaaS tells or brittle client-side bloat. Combine expressive clarity on public/learner surfaces with disciplined density and speed on operational/admin views.

## Bundled Linked Skills (Read on Demand)

Read only the reference files needed for the active task:

- **UI Craft & States (`references/ui-craft.md`)**: Button loading/icon slots, empty/loading/error states, token tiering (primitive → semantic → component), 48 px touch targets, visible focus indicators.
- **Dark Mode (`references/dark-mode.md`)**: Surface elevation hierarchy (never naive color inversion), desaturated dark brand colors, theme persistence, contrast verification across light and dark schemes.
- **Color Architecture (`references/design-color.md`)**: Perceptual color systems, ink vs container contrast pairs, state-layer opacities, semantic error/warning/success/info separation.
- **Design Tokens (`references/design-token.md`)**: Naming taxonomy (`{category}-{property}-{variant}-{state}`), spacing/radius/elevation/motion scales.
- **UI Styling (`references/ui-styling.md`)**: Layered CSS architecture, layout discipline, avoiding un-tokenized hex drift.
- **Transitions & Motion (`references/transitions-dev.md`)**: Compositor-only (`transform`, `opacity`) motion tokens, calibrated durations (150–280 ms), mandatory `prefers-reduced-motion` suppression.
- **UX Audit (`references/ux.md`)**: Dual-mode screen/widget/token inventory and heuristic evaluation across loading, error, empty, overflow, and permission states.
- **Accessibility Audits & Fixes (`references/ui-a11y.md`, `references/fixing-accessibility.md`)**: WCAG 2.2 AA perceivable/operable/understandable/robust checks, `aria-describedby`/`aria-invalid` form error wiring, `role="alert"` vs `role="status"`, decorative `aria-hidden="true"` icons, and keyboard navigation.

## Execution Rules

1. **Preserve Server Semantics:** Keep native `<form>`, `<input>`, `<select>`, `<textarea>`, `<button>`, `<table>`, `<a>`, CSRF tokens, and server validation intact when upgrading styling.
2. **Enforce Complete States:** Every interactive control needs default, hover, focus-visible, active, disabled, and error/status feedback.
3. **Verify Contrast & States:** Check both light and dark contrast pairs (≥ 4.5:1 text, ≥ 3:1 UI/focus boundaries) and test narrow (`360px–390px`) and desktop (`1280px+`) viewports.
4. **Reject Slop:** Avoid gradient text, side-tab borders on rounded containers, neon dark glows, decorative kickers, and un-tokenized hex colors.
