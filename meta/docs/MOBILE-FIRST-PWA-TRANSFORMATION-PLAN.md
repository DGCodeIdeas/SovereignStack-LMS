# Mobile-First LMS and Installable PWA Transformation Plan

| Field | Value |
|---|---|
| Document ID | SS-LMS-MOBILE-PWA-001 |
| Version | 0.1 — product and architecture proposal |
| Date | 2026-12-26 |
| Baseline | SovereignStack-LMS after PR #52; Twig + owned Material Design 3 CSS; SPA-0 and SPA-1 implemented |
| Scope | Transform the LMS experience so learners and staff can complete essential work from small, low-cost smartphones, with an optional installable PWA experience |
| Status | Requested design proposal; implementation approval and product decisions are pending |
| Related documents | [Hybrid SPA Architecture Plan](HYBRID-SPA-ARCHITECTURE-PLAN.md), [Material Design UI/UX Migration](MATERIAL-DESIGN-UI-UX-MIGRATION.md), [Material Design Tokens](MATERIAL-DESIGN-TOKENS.md), [Production Readiness Plan](PRODUCTION-READINESS-PLAN.md), [Production Readiness Tracker](PRODUCTION-READINESS-TODO.md) |

---

## 1. Purpose

Some learners may have only an entry-level smartphone. A laptop, tablet, large screen, stable broadband connection, large storage allocation, and recent operating system cannot be assumptions for access to core LMS tasks.

This plan makes the phone experience a first-class product surface. The target is a responsive LMS that works in a mobile browser, can be installed where the platform supports PWA installation, and remains usable when bandwidth is slow or intermittent. The install prompt must never be a prerequisite for learning.

This is a design and delivery proposal. It does not authorize a PWA implementation, service worker, offline content, new browser support promises, or a change to the approved hybrid architecture. Those decisions require owner review and implementation gates.

## 2. Product outcome

A learner with a small smartphone should be able to:

1. Sign in, recover access, and complete account tasks using familiar browser forms and mobile keyboard features.
2. Find the right course with a small number of clear controls.
3. Read lesson content and use required learning media without needing a wide screen.
4. Understand course structure, current progress, and the next useful action.
5. Save progress through explicit, visible server-confirmed actions.
6. Recover from a dropped connection without losing the page context or being shown stale private data as current.
7. Use the browser version without installing an app or granting optional permissions.

Instructors and organisation/platform staff should be able to perform agreed essential tasks from a phone. Dense or complex workflows must be redesigned for the narrow viewport or have an explicitly documented accessible alternative. A desktop-only control is not an acceptable hidden dependency for an essential role task.

## 3. Architecture direction

### 3.1 Keep the existing hybrid foundation

Use the existing Symfony, Twig, Material Design 3, same-origin cookie session, and selective JavaScript island architecture. Server-rendered pages remain the dependable baseline. Islands enhance high-interaction tasks where they reduce navigation burden.

Treat installability and offline behavior as a progressive enhancement over that foundation, not as a reason to rewrite every route into a client-side router. Continue to keep authentication, verification, reset, account-password, and platform-admin routes server-rendered.

The existing /spa-api/v1 BFF remains same-origin and cookie-authenticated. Keep CSRF, origin, tenant, membership, permission, and service-level checks on the server. Client-side permission state remains presentation guidance only.

### 3.2 Progressive enhancement levels

| Level | Available experience | Required behavior |
|---|---|---|
| Level 0: HTML | Basic browser with JavaScript disabled or unavailable | Core navigation and native forms work; content and errors are understandable |
| Level 1: Responsive web | JavaScript available, app not installed | Mobile layouts, progressive islands, and normal browser navigation |
| Level 2: Installed PWA | Browser/platform supports installation | App icon, standalone launch where supported, safe update handling, same account/session rules |
| Level 3: Limited offline shell | A service worker is approved and installed | Generic offline guidance and approved public static assets only; personalized operations require the network |

No level may require local storage of credentials or private learning data. Failure or absence of an enhancement must leave a usable lower level.

## 4. Audience, device, and access assumptions

### 4.1 Primary audience

Design for learners using one-handed, portrait-oriented, entry-level smartphones with touch input. Also cover instructors, organisation managers, and platform administrators who may need to respond while away from a computer.

Device conditions to account for:

- Narrow CSS viewports, including 320px as the standards-based reflow baseline and research into devices around 240–320px wide.
- Low-resolution screens, browser zoom, large user font settings, and display cutouts.
- Limited RAM, slow CPUs, older but still supported browsers, and aggressive tab/process suspension.
- Metered or expensive mobile data, variable latency, and connections that disappear during a form submission.
- Low device storage and browser-managed eviction of cached data.
- On-screen keyboard covering fields, autofill, password managers, assistive technologies, and users who cannot use precise gestures.
- Shared devices and privacy-sensitive environments.

Do not make the assumption that every user has a smartphone, reliable data, or a supported browser. During product discovery, confirm whether feature phones, shared community devices, school connectivity, or downloadable printed alternatives are part of the access plan. This web proposal alone does not solve those access gaps.

### 4.2 Viewport and orientation targets

- Design and manually inspect at 320px, 360px, and 390px viewport widths, plus 768px and 1280px.
- Research common user devices before selecting a supported minimum viewport. Evaluate 240px and 280px widths where target hardware can be identified.
- Meet WCAG 2.2 AA reflow expectations at 320 CSS pixels and at 400% zoom; preserve meaningful content and operations without two-dimensional scrolling except where the criterion allows it.
- Support portrait first and landscape where the task benefits from it. No essential operation may depend on landscape-only use.
- Use CSS safe-area insets for persistent controls where the browser exposes them, and keep the page usable when those values are absent.

### 4.3 Input and reach

- Keep the current project goal of 44px minimum touch targets and 48px for form/auth controls; add enough spacing that adjacent actions are not easy to activate accidentally.
- Put primary actions within comfortable thumb reach when practical. Do not put destructive actions beside common primary actions without separation and confirmation.
- Provide visible text labels for important actions. Icons alone do not carry navigation or status meaning.
- Make every action keyboard-operable and screen-reader discoverable. Do not depend on hover, drag, multi-touch, or precise swipes.

## 5. Mobile information architecture

### 5.1 Navigation

The navigation pattern should be selected after a mobile task study. Candidate pattern:

- A compact top app bar with page title, back/navigation affordance, and a small number of global actions.
- A bottom navigation bar only if research shows three or four stable, high-frequency destinations. Keep it out of forms and content areas where it consumes needed vertical space.
- A navigation drawer or dedicated menu for lower-frequency destinations, with accessible focus management and a visible close action.
- Contextual course navigation in the learner workspace, collapsible on small screens but discoverable and usable with assistive technology.
- Role and permission changes must update available server-rendered links on the next server response; the client must not create a security boundary.

All navigation choices need an explicit active-page label, predictable browser back behavior, and links that work without JavaScript. Never hide a required task behind a gesture or hover state.

### 5.2 Page structure

At narrow widths, pages should use a single primary column. Convert repeated desktop sidebars into in-flow sections, disclosures, or compact navigation. Use sticky positioning only when it does not cover focused fields, browser controls, banners, or the on-screen keyboard.

Keep headings, labels, progress, and primary actions near the content they describe. Avoid layouts that force a learner to scroll past a large hero, decorative image, or dashboard chart before reaching the next lesson.

### 5.3 Density and plain language

Use short labels and direct instructions. State what is saved, what still needs a network connection, and what will happen after an action. Avoid abbreviations that only make sense to staff. Prefer a concise lesson outline and progress summary over ornamental dashboards on a small screen.

## 6. Core workflow requirements

### 6.1 Sign-in and account recovery

Keep the existing server-rendered security flows. Optimize them for mobile with:

- Correct email and password input types, autocomplete tokens, mobile keyboard hints, and password-manager compatibility.
- Large labels and controls, visible validation messages next to fields, and preservation of safe non-secret values after server validation errors.
- No forced orientation, no CAPTCHA-only path, and no interaction that requires copying an authentication token.
- Clear network and session-expired errors that do not expose private page content behind a login redirect.
- A secure, visible logout action using the existing POST plus CSRF contract.

### 6.2 Learner home and course discovery

- Put in-progress courses and a clear continue action before secondary recommendations or staff announcements.
- Search and filtering must fit narrow widths without horizontal toolbars. Apply filters through a simple disclosure or separate filter page where helpful.
- Show course title, short summary, instructor or provider where relevant, and enrollment status without relying on color alone.
- Use pagination or bounded result pages. Do not fetch an unbounded catalogue into browser memory.
- Make empty, loading, no-results, and failed-network states distinct and understandable.

### 6.3 Course overview and lesson player

- At a small viewport, present the current lesson first, then previous/next navigation and a compact module/lesson outline.
- Keep progress state visible with both text and visual representation.
- Preserve the server-rendered lesson and native-form fallback. Island enhancements must support focus movement and deep links without trapping keyboard users.
- Use readable text measure, line height, and font scaling. Images and media fit the viewport and expose useful alternatives or captions.
- Provide transcript or equivalent text for required audio/video. Do not autoplay media. Show media size and expected data use before a large download when that capability is introduced.
- The user must be able to tell whether progress was saved by the server. If a request times out, show a retry/reload option and avoid claiming success.

### 6.4 Assessment and course completion

Assessment types are not fully in scope yet. Before adding them, define mobile interaction and interruption behavior for each type. The default requirements are:

- One-column questions with large controls and clear question numbers/progress.
- No answer loss on ordinary page navigation when the server confirms a save.
- Clear distinction between locally entered, submitted, and server-confirmed answers.
- No silent offline submission or background answer upload.
- Screen-reader announcements for validation and submission results.
- Confirmation before an irreversible final submission, with a route back to review answers.

### 6.5 Instructor and author workflows

- Course list, course details, metadata, instructor assignment, publishing state, module/lesson order, and lesson editing must work with touch and keyboard.
- Replace drag-only reorder with explicit move-up/move-down buttons and accessible announcements. Keep the existing keyboard reorder requirement in SPA-2.
- Editing forms should use one column; keep unsaved-change warnings clear and preserve draft text after a server conflict.
- Preview content in a way that remains readable on small screens and uses server-sanitized lesson HTML.
- For large authoring tasks, define a mobile workflow or clearly mark a specific task as requiring a larger screen before the role is assigned. Do not imply full instructor parity if this has not been built and tested.

### 6.6 Organisation and platform administration

- Membership and user lists should become readable cards or carefully selected columns at narrow widths. Each record must retain its identity, status, and available actions.
- Filters should stack vertically or open a focused filter form; avoid tables that require repeated sideways scrolling for routine decisions.
- Keep permission-denied, last-administrator protection, and destructive-action confirmation behavior clear on touch devices.
- Administrative actions remain server-authorized and server-rendered unless a separately reviewed island has a concrete interaction benefit.
- Define emergency/support actions that must be available on mobile before claiming mobile admin readiness.

## 7. Resilience and low-data behavior

### 7.1 Network states

Every request that can change data needs distinct states: ready, submitting, confirmed, rejected, and connection outcome unknown. A timeout does not prove that the server rejected a mutation. Offer a safe way to check the current server state before retrying non-idempotent actions.

When the browser is offline:

- Explain that private course content and changes require a connection under the initial proposal.
- Keep the last visible page only as an already-rendered screen in memory; do not write private content to persistent browser storage.
- Do not silently queue progress, assessment answers, drafts, enrollment changes, or admin changes.
- Do not make a stale cached screen appear to be current server state.
- Provide a generic path back when online, while preserving safe navigation context in the current page only.

### 7.2 Initial offline boundary

Recommended first release scope, if PWA implementation is later approved:

- Cache only explicitly allowlisted, versioned, public static shell assets required to render the app chrome, such as CSS, self-hosted fonts, icons, and the manifest.
- Keep all authenticated HTML, all login/account/token pages, every /spa-api response, course content, progress, grades, drafts, and user-specific data network-only and uncached.
- On an offline navigation failure, return a generic offline page with no user or course data. Never serve a previously cached authenticated HTML response as a fallback.
- Do not use Background Sync to send queued mutations.
- Do not add offline course downloads, offline editing, push notifications, or persistent media caching in this phase.

Browser-managed storage is quota-limited and may be evicted. Even a technically available storage API is not a guarantee that downloaded material will remain available. If future offline learning is proposed, it needs a separate product, privacy, security, safeguarding, licensing, and storage-retention decision, including shared-device behavior and deletion controls.

### 7.3 Download and media policy

The LMS should avoid large nonessential assets on mobile pages. Images must have responsive sizes and compression appropriate to their actual use. Video/audio delivery, captions, downloadable resources, and third-party embed behavior need a defined data-cost and privacy policy before implementation. No external CDN or third-party asset is introduced by this plan.

## 8. Installable PWA behavior

If approved, the PWA layer should:

- Use a valid web app manifest with app name, short name, start URL, scope, display mode, theme/background colors, and properly sized local icons.
- Work over HTTPS in deployed environments; local development may use an approved secure-context setup.
- Explain installation through platform-appropriate browser guidance. Do not repeatedly interrupt, block core tasks, or claim every browser exposes the same installation UI.
- Open directly to the authenticated or public start route according to the existing session. Session expiration still returns the user to the normal login flow.
- Use a stable app identity and launch URL that preserve tenant/organisation context only when doing so is privacy-safe.
- Provide a controlled update lifecycle. Tell the user when a new version is ready, avoid interrupting active form work, and prevent old shell code from making requests incompatible with the current server.
- Respect operating-system theme, text scaling, reduced motion, safe-area insets, and installed-window navigation conventions.
- Remain usable in ordinary browser tabs if installation is unsupported, dismissed, or later removed.

A manifest can support installation metadata; offline behavior is a separate service-worker and cache design. The presence of an install icon must not be advertised as a promise that course content works offline.

## 9. Security and privacy requirements

All current project security requirements remain. A future worker implementation must receive a focused threat review before merge.

- Keep Symfony HttpOnly, SameSite=Lax cookie sessions. Do not put session identifiers, JWTs, bearer tokens, CSRF values, passwords, or recovery tokens in web storage, URL state, analytics, or service-worker caches.
- Preserve CSRF and same-origin checks for every mutation. Do not add CORS to /spa-api/.
- Keep all permission and organisation-membership checks on the server.
- Keep private responses no-store. Confirm proxy/CDN behavior also honors private cache headers.
- Use a narrow static-asset cache allowlist and versioned cache names. Never use a broad cache-first rule for navigations or API calls.
- Do not cache login, logout, verification, password reset, account-password, administration, or authenticated pages.
- Do not register a worker on routes where it is unnecessary if route scoping can reduce exposure. Keep worker scope and update behavior reviewable.
- Review CSP worker-src behavior, cache deletion on update/unregister, logout behavior, session revocation, shared-device account switching, and offline error pages.
- Do not include personal or course data in install prompts, notifications, diagnostics, telemetry, or cache keys.
- Do not add analytics or push permission prompts as a side effect of installability.
- Server-side lesson HTML sanitization remains mandatory. Client-side preview is never a substitute.

## 10. Accessibility and inclusive use

Target WCAG 2.2 AA and test the whole workflow, not only the base shell.

- Reflow at 320 CSS pixels and at 400% zoom, with no loss of content or function.
- Meet contrast requirements in both themes and in forced-colors/high-contrast modes.
- Keep focus visible, in a logical order, and not obscured by sticky UI or dialogs.
- Provide labels, instructions, inline errors, status announcements, and programmatic relationships.
- Respect reduced motion. Avoid motion as the only indicator of state.
- Support browser text enlargement and user-selected font/contrast settings without clipped controls.
- Provide keyboard alternatives for gestures and touch alternatives for keyboard-only patterns.
- Test with TalkBack on Android and VoiceOver on iOS for the main learner flows; include keyboard and desktop screen reader checks for staff workflows.
- Ensure captions, transcripts, meaningful image alternatives, and accessible documents are part of course-content guidance, not only application chrome.
- Avoid time limits or provide an accessible extension path when timed activities are introduced.
- Test the on-screen keyboard, password manager, autofill, zoom, and text entry on the target device matrix.

## 11. Performance and data budgets

The performance budget should be measured on current project pages before it becomes a release gate. Candidate targets:

| Measure | Candidate target | Scope |
|---|---:|---|
| Largest Contentful Paint | ≤ 2.5 seconds at the 75th percentile | Mobile field data where available; otherwise representative throttled-device lab runs |
| Interaction to Next Paint | ≤ 200 milliseconds at the 75th percentile | Mobile field data where available |
| Cumulative Layout Shift | ≤ 0.1 at the 75th percentile | Mobile field data where available |
| Initial route JavaScript | ≤ 100 KB compressed, excluding browser cache | Candidate budget; measure dependencies and actual island payload |
| Initial route non-media transfer | ≤ 500 KB compressed after cache miss | Candidate budget; review fonts and images against this |
| Main task | Complete a basic lesson open/read/mark-progress flow without downloading optional media | Verify on representative low-end hardware and throttled network |

The Core Web Vitals values are current web.dev “good” thresholds, not a guarantee of good access for a particular region. The byte budgets are proposed project targets and must be validated against a measured baseline, hosting behavior, fonts, localization, and actual course content before adoption.

Prefer server-rendered first paint, small dependency-free modules, self-hosted assets, explicit image dimensions, and no unnecessary dashboard chart or animation. Avoid adding a framework or build step solely to meet the PWA label.

## 12. UI component and content rules

- Use the owned Material Design 3 tokens and components. Do not add a second design system.
- Keep controls at the project’s 44px minimum touch target and 48px for forms/auth.
- Use CSS Grid/Flexbox with content-driven breakpoints; avoid device-name breakpoints.
- Keep field labels visible; placeholders are examples, not labels.
- Put error text in the reading and focus order near the affected field.
- Use progressive disclosure for secondary detail while keeping the disclosure label and state accessible.
- Prefer cards at narrow widths only where they preserve all identity, status, and actions from the source list.
- For tables that remain tabular, identify the record and column context to assistive technology and provide a usable narrow-screen alternative when horizontal scrolling becomes burdensome.
- Do not use inline scripts, styles, event handlers, external fonts, or external CDNs under the current CSP and repository rules.

## 13. Phased delivery proposal

This sequence is a proposal for planning. It does not supersede the existing UI2–UI4, SPA-2–SPA-3, or P0 gates.

| Phase | Outcome | Dependencies and exit evidence |
|---|---|---|
| M0 — Audience and access discovery | Confirm target devices, languages, connectivity, shared-device use, role tasks, and whether feature phones or non-web access must be supported | User research; device/browser inventory; representative bandwidth profile; named product, accessibility, and privacy owners |
| M1 — Mobile design system and shell | Establish narrow-screen navigation, typography, spacing, safe areas, responsive tables/cards, forms, banners, and offline/network messaging patterns | UI owner and accessibility review; screenshots at 320/360/390/768/1280; no hidden essential action |
| M2 — Learner mobile journeys | Refine home, catalogue, course overview, lesson player, progress, and completion for small screens | SPA-1 regression; SPA-3 decisions; server form fallback; responsive and assistive-technology evidence |
| M3 — Low-data and interruption handling | Add explicit request states, safe retry/reload patterns, measured asset budgets, media/data guidance, and network-failure UX | Baseline performance report; no false success state; no silent mutation queue |
| M4 — Installability and shell-only offline | Add manifest and, if separately approved, a tightly scoped worker and generic offline page | Product/security/privacy approval; HTTPS; CSP and cache tests; static allowlist; logout/session-revocation verification |
| M5 — Mobile staff workflows | Deliver agreed instructor, organisation, and admin tasks, including authoring reorder and safe conflict handling | SPA-2/UI2/UI3 design; role-task parity statement; functional and browser evidence at small widths |
| M6 — Optional offline learning capabilities | Consider explicit downloads, offline drafts, synchronization, or push only as a separate programme | Separate decision, threat model, privacy/legal/licensing/accessibility review, storage lifecycle, conflict UX, and device research |

### Recommended implementation order

1. Conduct M0 research and approve the supported audience/device matrix.
2. Design and implement M1 foundations alongside, not in place of, the existing M3 migration.
3. Complete and measure M2 learner flows, using server-rendered HTML as the fallback.
4. Deliver M3 resilience and performance work.
5. Seek a separate explicit approval for M4 manifest and shell-only offline behavior.
6. Build M5 staff workflows from validated phone tasks.
7. Leave M6 out of scope until it has its own decision record and review.

## 14. Verification matrix

For each phase, test the key flows at these widths and conditions:

| Dimension | Minimum evidence |
|---|---|
| Width | 320, 360, 390, 768, and 1280 CSS pixels; portrait plus representative landscape; investigate 240/280 where target devices justify |
| Zoom and text | 200% and 400% browser zoom; enlarged system text; no clipped action or inaccessible content |
| Theme | Light, dark, and forced-colors/high-contrast where supported |
| Input | Touch, keyboard only, switch/assistive input where available; no hover-only controls |
| Network | Fast Wi-Fi, constrained mobile profile, high latency, offline before load, offline during read, disconnect during mutation, reconnect |
| Session | Fresh login, expired session, revoked session, logout, account switch on shared device |
| Browser | Approved Android and iOS browser versions, ordinary tab and installed display mode; record unsupported behavior |
| Screen readers | Android TalkBack and iOS VoiceOver on learner start, catalogue, lesson selection, progress, form error, and confirmation |
| Fallback | JavaScript disabled for server-rendered flows; install dismissed or unavailable; worker absent/unregistered |
| Security/cache | Inspect caches and network requests; confirm no authenticated HTML, course data, progress, grade, draft, or token is persisted |
| Content | Long titles, large text, 0/1/many lessons, validation errors, empty lists, long tables, media alternatives, translated strings when available |

A browser E2E harness is not currently present. The project must make an explicit tooling and CI decision before treating automated browser coverage as an established gate. Manual Playwright MCP inspection can provide interim evidence but does not replace repeatable, committed coverage for a production claim.

## 15. Acceptance criteria for a mobile-first release

A release may claim mobile-first readiness only when all of the following are evidenced:

- Every named essential learner task can be completed at 320px without a desktop-only control or horizontal page scrolling.
- Small-screen forms support password managers, autofill, correct input types, screen readers, and visible server validation errors.
- Main learner journeys have a documented phone-first information hierarchy and no essential action relies on hover, drag, or multi-touch.
- Progress and other mutations show server-confirmed state; timeouts do not claim success and safe recovery is documented.
- Staff role owners have reviewed which essential staff tasks work on phones and which have an approved alternative.
- The WCAG 2.2 AA review covers responsive, keyboard, screen reader, zoom, color, motion, and course content/media requirements.
- Performance has been measured on representative low-end hardware and constrained-network settings; accepted thresholds and exceptions are recorded.
- A PWA installation claim is made only after install behavior is verified on named supported platform/browser versions.
- If a service worker is enabled, tests prove that authenticated HTML, API responses, course/user data, grades, drafts, and tokens are never cached.
- Browser-only use remains complete for the agreed tasks when install is unsupported, declined, or removed.
- Privacy, security, accessibility, and product owners accept the evidence and unresolved limitations.

## 16. Risks and mitigations

| Risk | Mitigation |
|---|---|
| A PWA label is mistaken for offline access to lessons | Explain the shell-only boundary in product copy and install guidance; require separate approval for content downloads |
| Desktop layouts are merely compressed onto a phone | Reorder tasks for the narrow viewport, test real flows with target users, and redesign dense lists and authoring controls |
| Small screen hides actions or context | Use explicit labels, responsive cards, accessible disclosures, and task-based acceptance checks |
| Unstable network causes duplicate or false progress state | Distinguish unknown outcomes from server rejection; use idempotency where supported; reload authoritative state before retry |
| Service worker shows stale authenticated data | Cache only an explicit public static allowlist; never cache navigations or APIs; test logout and account switching |
| Low-cost devices cannot render heavy pages | Set measured budgets, avoid framework/runtime additions, limit optional media, and test real low-end devices |
| Shared phones expose another learner’s material | Keep private responses no-store, clear in-memory island state on page lifecycle events, and never persist private content |
| Staff tasks remain desktop-only without warning | Agree role task matrices and disclose limitations before role assignment; build mobile workflows for essential tasks |
| Device/browser range is over-promised | Publish a researched support matrix and communicate gracefully degraded unsupported behavior |
| Mobile-only learners have no reliable data or smartphone | Research institutional/community access and offline alternatives; treat this as a service/access programme beyond responsive UI |

## 17. Decisions required before implementation

| Decision | Recommended starting point | Owner |
|---|---|---|
| Supported devices and browser versions | Research actual learner devices; publish minimum supported browser/OS versions | Product + Engineering |
| Narrowest supported viewport | WCAG 320px baseline; investigate 240/280px based on field research | Product + Accessibility |
| Mobile navigation | Validate compact top bar and optional 3–4 destination bottom nav with users | Design + Accessibility |
| Offline scope | Public static shell only; personalized learning stays network-only in first release | Product + Security + Privacy |
| Staff task parity | Name essential instructor, organisation, and admin phone tasks before UI work | Product + role owners |
| PWA installation | Optional; no install gate, no repeated prompt, browser use remains complete | Product |
| Offline downloads, drafts, sync, and push | Excluded from initial scope; each requires a separate decision | Product + Security + Privacy |
| Performance budgets | Measure baseline first; then ratify the candidate targets in §11 | Engineering + Product |
| Browser E2E and CI | Decide whether to add a committed browser harness and supported CI runner | Engineering |
| Privacy and analytics | No new analytics or permissions as a side effect of PWA work | Privacy + Product |
| Accessibility evidence | Assign named reviewer and agree WCAG 2.2 AA evidence and remediation ownership | Accessibility |
| Funding for non-web access gaps | Decide whether device, connectivity, or assisted-learning provisions are required | Product + Institution |

## 18. References

- [W3C Web Content Accessibility Guidelines (WCAG) 2.2](https://www.w3.org/TR/WCAG22/) — accessibility conformance criteria, including reflow and target-size requirements.
- [MDN: Making PWAs installable](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Guides/Making_PWAs_installable) — manifest and installation concepts.
- [MDN: Offline and background operation](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Guides/Offline_and_background_operation) — service-worker offline/background behavior.
- [MDN: Caching](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Guides/Caching) — cache strategies and lifecycle considerations.
- [MDN: Using service workers](https://developer.mozilla.org/en-US/docs/Web/API/Service_Worker_API/Using_Service_Workers) — service-worker registration, scope, secure contexts, and lifecycle.
- [MDN: Storage quotas and eviction criteria](https://developer.mozilla.org/en-US/docs/Web/API/Storage_API/Storage_quotas_and_eviction_criteria) — browser-managed storage constraints and eviction.
- [web.dev: Web Vitals](https://web.dev/articles/vitals) — current “good” Core Web Vitals thresholds.

---

## Change record

| Date | Change |
|---|---|
| 2026-12-26 | Initial mobile-first product, responsive UX, resilience, installability, shell-only offline, security, accessibility, performance, rollout, and verification proposal. |
