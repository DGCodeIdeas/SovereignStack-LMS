# Mobile-First LMS and Installable PWA Transformation Plan

| Field | Value |
|---|---|
| Document ID | SS-LMS-MOBILE-PWA-001 |
| Version | 0.3 — small-phone evidence, app-shell specification, and expanded reference audit |
| Date | 2026-12-26 |
| Baseline | SovereignStack-LMS after PR #53; Twig + owned Material Design 3 CSS; SPA-0 and SPA-1 implemented |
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

- Treat 320 CSS pixels as the contractual WCAG 2.2 reflow baseline: essential content and operations must remain usable at 320px and at 400% zoom.
- Treat 240px and 280px as first-class stress cases for the M1 shell and every screen-to-screen transformation. The user population may include low-cost phones narrower than the common 320–390px range, so 240/280 must be tested before a mobile-first release.
- Also inspect 360px and 390px portrait, plus 768px and 1280px. Treat 240–280 as “must remain graceful and usable” for essential tasks; use product research and real devices to decide whether this is a contractual floor or a documented graceful-degradation tier.
- Meet WCAG 2.2 AA reflow expectations at 320 CSS pixels and at 400% zoom; preserve meaningful content and operations without two-dimensional scrolling except where the criterion allows it.
- Never let a fixed-width badge or adjacent control shrink a lesson/course title into a narrow vertical column. At narrow widths, stack title and status text vertically and let the title take the full remaining row width.
- Support portrait first and landscape where the task benefits from it. No essential operation may depend on landscape-only use.
- Use CSS safe-area insets for persistent controls where the browser exposes them, and keep the page usable when those values are absent.

### 4.3 Input and reach

- Keep the current project goal of 44px minimum touch targets and 48px for form/auth controls; add enough spacing that adjacent actions are not easy to activate accidentally.
- Put primary actions within comfortable thumb reach when practical. Do not put destructive actions beside common primary actions without separation and confirmation.
- Provide visible text labels for important actions. Icons alone do not carry navigation or status meaning.
- Make every action keyboard-operable and screen-reader discoverable. Do not depend on hover, drag, multi-touch, or precise swipes.

## 5. Mobile information architecture

### 5.1 Navigation

Validate this app-shell starting pattern through a mobile task study:

- A compact top app bar with page title, back/navigation affordance, and a small number of global actions.
- A persistent four-destination learner bottom navigation with labels and icons for Home, My learning, Explore, and Account. Test fit and reach on the narrowest target devices; fall back to a compact labeled menu if the bar crowds content or the keyboard.
- A navigation drawer or dedicated menu for lower-frequency destinations, with accessible focus management and a visible close action.
- Contextual course navigation in the learner workspace, collapsible on small screens but discoverable and usable with assistive technology.
- Role and permission changes must update available server-rendered links on the next server response; the client must not create a security boundary.

All navigation choices need an explicit active-page label, predictable browser back behavior, and links that work without JavaScript. Never hide a required task behind a gesture or hover state.

### 5.2 Page structure

At narrow widths, pages should use a single primary column. Convert repeated desktop sidebars into in-flow sections, disclosures, or compact navigation. Use sticky positioning only when it does not cover focused fields, browser controls, banners, or the on-screen keyboard.

For 240–320px, apply a stricter “content never becomes a sliver” rule:

- Use one primary column and do not let two interactive/text blocks compete horizontally.
- Put long titles on their own row and let them occupy the full available width.
- Stack secondary status chips below titles rather than beside them when the combined minimum widths would crowd the title.
- Give every interactive row a minimum 44px hit area and enough surrounding spacing, even when its visible text wraps.
- Avoid vertical/wrapped sliver text caused by fixed-width badges; if a status label is long, shorten it visually with an accessible full label or move it to a second row.
- Keep primary progress and submit actions near the current content and out of the reach/tap-shadow penalty zone where possible.

Keep headings, labels, progress, and primary actions near the content they describe. Avoid layouts that force a learner to scroll past a large hero, decorative image, or dashboard chart before reaching the next lesson.

### 5.3 Density and plain language

Use short labels and direct instructions. State what is saved, what still needs a network connection, and what will happen after an action. Avoid abbreviations that only make sense to staff. Prefer a concise lesson outline and progress summary over ornamental dashboards on a small screen.

### 5.4 App-like continuity and interaction

“App-like” should describe how connected and predictable the experience feels, not just whether a browser offers an install button. A user should feel that the LMS is one coherent learning tool from the first tap through lesson completion.

Starting design recommendation for learner screens:

- Keep a stable app bar with the LMS identity, current destination or course, and a small number of contextual actions.
- Keep a persistent four-destination learner bottom navigation: Home, My learning, Explore, and Account, with text labels and icons. Validate fit at 320px and on researched 240–280px devices. If the bar crowds the smallest target devices, use a compact labeled menu while preserving the same stable destinations.
- Keep course and lesson navigation inside the learning context. Do not stack a second persistent bar over the global bar; give the lesson player a clear previous/next control and an accessible course outline.
- Account for device safe areas, short viewports, browser chrome, and the on-screen keyboard. Persistent navigation must not cover focused fields, submit controls, lesson controls, or validation messages.
- Use the same shell and interaction vocabulary on installed and browser launches. Keep the server-rendered auth and account flows visually consistent while leaving them as MPA routes.

For frequent learner actions, use the existing progressive islands to avoid unnecessary full-page resets. Preserve real URLs, deep links, browser back/forward, and server-rendered HTML fallback. The course journey should retain context when the learner opens a course, switches lessons, marks progress, returns to the course list, or resumes after leaving the tab.

| Interaction | Expected app-like response | Required integrity |
|---|---|---|
| Open a destination | Show the selected destination immediately and retain a stable app shell | URL and browser history remain correct |
| Switch lesson | Update the lesson in place, move focus to its heading, preserve useful reading position, and keep course context | Lesson URL can be shared; server HTML remains the fallback |
| Submit progress or a form | Show immediate pressed/busy feedback and prevent duplicate taps | Do not call an action saved until the server confirms it |
| Receive a server conflict | Keep the current context and entered draft text; explain the conflict and offer a safe refresh/retry path | Never discard unsaved content silently |
| Lose connection | Show a clear connection state without clearing the whole screen or inventing a success state | Do not silently queue personalized mutations |
| Return with browser Back/Forward | Restore the expected destination, selected lesson, and sensible scroll/focus position | Do not rely on private data persisted in web storage |

Use subtle, short transitions only when they clarify a state change. Respect reduced motion and avoid delaying content or actions for an animation. Use brief accessible confirmation for completed actions and persistent inline/banner errors for unresolved problems; do not make a toast the only record of a failure. Keep every transition usable with keyboard, screen reader, touch, and reduced motion.

The existing SPA-1 lesson switching, focus movement, scroll memory, URL update, server-confirmed progress, and 409/401 handling are the strongest current foundation for this feel. Extend that interaction contract to catalogue filtering and authoring only when each island keeps native forms and server authority.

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

Prefer server-rendered first paint, small dependency-free modules, self-hosted assets, explicit image dimensions, and no unnecessary dashboard chart or animation.

Current owned-asset baseline at PR #53:

| Asset family | Raw on disk | gzip -9 |
|---|---:|---:|
| Four owned CSS files (`tokens`, `material-symbols`, `base`, `components`) | 41.5 KB | 7.7 KB |
| Two current SPA modules (`spa-api.js` + `learner-workspace.js`) | 16.0 KB | 4.0 KB |

The learner workspace page also serialized to about 22.5 KB of DOM HTML in a 240px smoke test. These are small compared with the retained third-party bundles, but they are not a network-transfer guarantee; route-level compression, caching, fonts, and content still need to be measured. Avoid adding a framework or build step solely to meet the PWA label.

## 12. UI component and content rules

- Use the owned Material Design 3 tokens and components. Do not add a second design system.
- Keep controls at the project’s 44px minimum touch target and 48px for forms/auth.
- Use CSS Grid/Flexbox with content-driven breakpoints; avoid device-name breakpoints.
- In any row that combines a title and status/action, use `min-width: 0`, allow the title to wrap horizontally, and place the status on a new row when the minimum widths would crowd it. Do not allow a badge to force long text into a narrow vertical column.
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
| M1 — Mobile design system and shell | Establish a stable app bar and learner navigation, narrow-screen typography/spacing, safe areas, responsive lists, forms, banners, and network states; fix the current title/status sliver defect on very small phones | UI owner and accessibility review; screenshots/smoke tests at 240/280/320/360/390/768/1280; no hidden essential action; shell remains coherent across routes |
| M2 — Learner mobile journeys | Make home, catalogue, course overview, lesson player, progress, and completion feel continuous on small screens | SPA-1 regression; SPA-3 decisions; deep links/history; server form fallback; responsive and assistive-technology evidence |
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
| Width | 240, 280, 320, 360, 390, 768, and 1280 CSS pixels; portrait plus representative landscape. Treat 320 as the accessibility/release baseline and 240/280 as the small-phone stress tier. |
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
- At 240px and 280px, every essential task either remains usable or has a pre-agreed graceful-degradation path; no title/status row is squeezed into a vertical sliver and no essential control is hidden.
- The learner shell and active destination remain visually consistent across core routes; high-frequency lesson and progress actions avoid unnecessary full-page resets while retaining URL, Back/Forward, and server-rendered fallback behavior.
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
| Fixed-width badges squeeze long titles into vertical slivers | Stack title/status rows on narrow screens; use `min-width: 0`; smoke-test 240/280/320 with long and translated titles |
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
| Mobile navigation | Start with a compact top bar and four labeled learner destinations; verify reach, clarity, keyboard behavior, and fit with users | Design + Accessibility |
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

## 19. Audit of retained UI references

This audit treats everything under meta/external as third-party reference material. It is not runtime source and does not change the owned Material Design 3 system.

### 19.1 Inventory and provenance

The folder contains 694 files and occupies about 19 MB on disk. The zip and source checkout intentionally double-count the same MDB release.

| Reference | Files | On disk | Contents | Finding |
|---|---:|---:|---|---|
| [meta/external/material-kit](../external/material-kit/README.md) | 294 | 12 MB | Creative Tim Material Kit showcase/theme: 185 SCSS files, 26 HTML pages, 22 JPGs, 20 JS files, 14 SVGs, fonts/images/maps, docs, and package metadata | Bootstrap-based marketing/component kit, not an LMS or mobile app |
| [meta/external/mdb-ui-kit](../external/mdb-ui-kit/README.md) | 399 | 5.5 MB | MDB Standard UI Kit Free 9.4.0 source checkout: 234 SCSS files, 127 JS files, 29 source maps, two compiled CSS variants, one starter HTML page, package/license metadata | Component mechanics reference, not a product information architecture |
| [MDB5-STANDARD-UI-KIT-Free-9.4.0.zip](../external/MDB5-STANDARD-UI-KIT-Free-9.4.0.zip) | 397 archive entries | 1.1 MB | Same MDB 9.4.0 release payload as the checkout | Provenance snapshot; not an additional design direction |

A content comparison found that 396 of the archive’s 397 files match the source checkout byte for byte. The only differing common file is package metadata; the checkout additionally has README.md and .gitignore. The ZIP and checkout should therefore be read as two copies of the same MDB reference release. The archive can establish provenance; it does not provide a second independent design direction.

The Creative Tim folder has a naming/version mismatch: its README calls it Material Kit 2, the demo and component documentation call it Material Kit 3, package metadata reports 3.0.4, and the changelog/CSS documentation refers to 3.1.0 and Bootstrap 5.3.3. Its changelog describes the theme as Material Design 2. Treat exact version claims from that folder cautiously; it is not the project’s owned Material Design 3 system.

Static scan findings:

- 0 manifest references and 0 service-worker references.
- 27 HTML files have viewport metadata, but viewport support is not a small-phone usability or accessibility claim.
- 51 inline style attributes and 69 inline event-handler attributes are present. The strict project CSP forbids importing those patterns.
- 128 remote script references and 294 remote stylesheet references appear across retained demos, including Google Fonts, FontAwesome, Google Maps, Creative Tim demos/docs, Bootstrap docs, and MDBootstrap. None may enter runtime.
- 1 Google Maps API key is repeated in 20 demo HTML files. Treat it as third-party sample content; do not copy or use it.
- Material Kit’s largest demo media is about 0.9 MB (`bg5.jpg`), with several 0.5 MB or larger images. MDB’s minified CSS is about 372 KB and its ES module bundle is about 259 KB, with source maps up to about 549 KB. Material Kit’s minified theme CSS is about 432 KB. These sizes are raw on disk, not route-transfer sizes, but they reinforce that either full kit is unsuitable as an owned small-phone runtime.
- The reference folder retains upstream YAML/YML metadata under `meta/external`. Those are third-party reference files, not active project configuration; the project YAML guard excludes the reference folder.

### 19.1.1 Component and interaction inventory

Material Kit’s HTML pages cover navigation, inputs/forms, alerts, modals, tooltips/popovers, buttons, dropdowns, badges, breadcrumbs, progress bars, toggles, avatars, typography, features, and hero sections. Its optional plugins include Choices, Flatpickr, Moment, Prism, Rellax, and Tilt. These show hierarchy and familiar component states, but not an LMS task flow.

MDB’s free source modules include alert, button, carousel, collapse, dropdown, input, modal, popover, range, ripple, scrollspy, tab, toast, and tooltip. Its auto-initialization is selector-driven through `data-mdb-*` attributes. This is useful for studying interaction mechanics, but the project should keep explicit, accessible progressive-enhancement hooks instead of a broad framework/auto-init layer.

Useful reference behaviors to adapt are state visibility, compact navigation, form affordances, progress/badge feedback, tabs/disclosures, and limited-layer overlays. Reject wholesale shell/component adoption because it would conflict with the owned M3 token system, zero-build rule, CSP, and performance goals.

### 19.2 What each reference contains

The [Creative Tim reference](../external/material-kit/README.md) includes a [presentation page](../external/material-kit/presentation.html), a component showcase and pages for about, author, contact, and sign-in. The component pages cover navigation, inputs/forms, alerts, modals, tooltips/popovers, buttons, dropdowns, badges, breadcrumbs, progress bars, toggles, avatars, typography, features, and hero sections. The assets include multiple photography and illustration files, logo and shape SVGs, Nucleo icon fonts, Bootstrap-related JavaScript, and optional plugins such as Choices, Flatpickr, Moment, Prism, Rellax, and Tilt.

Its examples use Bootstrap 5 responsive grid and collapsed top navigation. The visual direction uses a large title, strong color surfaces, cards, imagery, and layered sections. Those patterns can help establish hierarchy and responsive breakpoints. The pages are promotional and component demos; they do not show a learner home, course catalogue, lesson player, progress flow, course outline, or instructor workflow. The retained files do not include a web app manifest or service worker.

The [MDB README](../external/mdb-ui-kit/README.md) and 9.4.0 source contain Bootstrap-oriented SCSS and JavaScript, compiled left-to-right and RTL CSS, source maps, and free component modules including alerts, buttons, carousel, collapse, dropdown, input, modal, offcanvas, popover, range, ripple, scrollspy, tabs, toast, and tooltip. Its documentation also points to drawer, offcanvas, side-navbar, search, table filtering, and page-transition examples. The kit is useful for studying component states and interaction mechanics, but its distribution is not a product information architecture.

The retained compiled theme files are also large: Material Kit’s minified theme CSS is about 432 KB; MDB’s minified CSS is about 372 KB, with separate 256 KB ES-module and 124 KB UMD JavaScript bundles. These are raw on-disk sizes, not measured route-transfer sizes, but they reinforce that importing either full kit would needlessly burden small devices.

Neither reference proves small-phone usability, WCAG 2.2 AA conformance, low-end device performance, data-budget compliance, or LMS workflow correctness. A viewport meta tag and responsive Bootstrap classes are not evidence of those outcomes.

### 19.3 Patterns worth adapting

| Reference pattern | Why it helps a fluid app feel | LMS adaptation |
|---|---|---|
| Collapsed navigation and drawer/offcanvas examples | Compact access to destinations while leaving lesson content room | Stable labeled learner navigation plus a focused secondary course outline; make focus, close, and back behavior explicit |
| Tabs and segmented content patterns | Keep closely related information together without sending the learner through unrelated pages | Use for same-context views such as course overview/resources only when the controls expose selected state and remain deep-linkable where needed |
| Progress bars and status badges | Make course state visible at a glance | Pair progress visuals with text, counts, and server-confirmed lesson state; never rely on color alone |
| Toast, alert, and loading states | Acknowledge actions without resetting the entire screen | Immediate busy state for a tap, accessible confirmation after server success, persistent banner for conflict/failure |
| Form controls and validation examples | Reduce uncertainty during mobile entry | Keep native form semantics, visible labels, server errors, autocomplete, and large controls |
| Cards and responsive grid examples | Organize course summaries at narrow widths | Use compact course cards with title, progress, and Continue; avoid marketing-style mosaics and image-heavy card grids |
| Breadcrumb and pagination examples | Orient users and bound large collections | Use clear course context and server pagination; avoid long breadcrumb trails on a phone |

### 19.4 Patterns and assets to reject

- Do not import either Bootstrap/MDB package, their CSS/JavaScript, compiled bundles, source maps, icon fonts, or theme assets into runtime. The repo requires owned M3 CSS, vanilla modules, zero build requirement, self-hosted fonts, and strict CSP.
- Do not copy the large hero sections, marketing photo backgrounds, dense showcase grids, multi-level hover menus, dashboard counters, or decorative animation as the learner home. They spend screen height, bandwidth, and CPU without helping the next learning task.
- Do not treat the included sign-in example as an auth implementation. Preserve the project’s MPA, CSRF, session, and account flows.
- Do not treat an offcanvas or modal demo as automatically accessible or suitable for a course outline. Audit focus movement, escape/close behavior, screen-reader announcements, tap targets, and on-screen keyboard interaction.
- Do not treat responsive CSS or a web app icon as PWA support. Neither reference includes an app manifest or service-worker architecture.
- The HTML demos load remote fonts, icons, images, social links, and other third-party resources. Several reference pages contain inline styles or event handlers; the main showcase contains many inline handlers. The Material Kit pages also contain a hardcoded third-party Maps demo credential. Do not copy any of these integrations or credential values into this project.
- MIT licensing identifies the reference kit license but does not make a Bootstrap dependency, a third-party runtime, or an unreviewed asset appropriate for this project.

### 19.5 Product decision from the audit

The strongest reference lesson is component behavior and hierarchy, not the template shell. The LMS should feel like a small, task-focused learning app with a stable labeled shell, app-like continuity through high-frequency learner tasks, quick server-backed feedback, and compact content-first screens. Build those behaviors with the existing M3 tokens, Twig, and focused islands. Keep URL navigation and native forms as the dependable fallback, and keep authentication and sensitive account operations server-rendered.

The small-phone evidence moves one requirement above preference: a 320px no-overflow test is necessary but insufficient. At 240–320px, title/status/action rows must preserve readable text measure and effective target shape. Otherwise the learner sees a technically responsive page that still feels broken.

### 19.6 Audit method and limits

The audit classified every file under `meta/external`, reviewed both READMEs, licenses, package metadata and the Material Kit changelog, compared every shared ZIP/source file, inventoried the HTML/component and SCSS/JavaScript families, and checked the retained pages for remote dependencies, inline handlers/styles, hardcoded credentials, and PWA markers. It also extracted common component selectors, breakpoint mixins, free component modules, and auto-init selector maps.

Static totals for the combined retained folder:

| Signal | Count | Interpretation |
|---|---:|---|
| Inline event-handler attributes | 69 | Incompatible with the project’s strict CSP pattern |
| Inline `style=` attributes | 51 | Opposes owned-token styling and CSP discipline |
| Remote script references | 128 | Third-party runtime/CDN dependency; reject in runtime |
| Remote stylesheet references | 294 | Third-party fonts/themes/docs; reject in runtime |
| Manifest references | 0 | Neither reference is an installable PWA example |
| Service-worker references | 0 | Neither reference is an offline architecture example |
| Viewport metadata | 27 files | Necessary but far from sufficient for small-phone UX |

### 19.7 Small-phone Playwright evidence

Playwright MCP smoke tests were run against locally served reference pages and the current learner workspace. These are directional UX probes, not repeatable CI evidence or an accessibility conformance review.

| Target and viewport | Observed result | Transformation lesson |
|---|---|---|
| Material Kit presentation, 240x640 | No horizontal overflow; hamburger toggle about 53x45; body text 16px and h1 about 27.84px; long marketing page with many sections/links | The collapsed nav and type hierarchy are useful cues, but the page is promotional and spends vertical space on marketing rather than learner tasks |
| Material Kit sign-in, 240x640 | No horizontal overflow; email/password about 183x40; sign-in button 182x40; remember-me checkbox about 30x15; inputs/labels use 14px; no autocomplete attributes; FontAwesome returned 403 and Google Maps warned about non-async loading | Do not copy the auth UI. Use 48px form controls, visible labels, autocomplete/inputmode, and no third-party runtime |
| MDB starter `index.html`, 240x640 | Only a short welcome card and tutorial button; no component gallery or PWA behavior | MDB’s value is component mechanics, not an app shell or product IA |
| Current LMS learner workspace, 240x640 | No horizontal overflow (document scroll width about 225px), one-column layout about 171px, nav not sticky, four local CSS/JS asset requests, DOM serialized about 22.5 KB; but lesson rows became 498/354/378px tall. The status chip occupied 87px, squeezing the lesson title to about 12px, so text wrapped into a vertical sliver | The current page is technically reflow-safe but fails the “fluid app” test on very small phones. Lesson rows need title-first stacked status chips and explicit `min-width: 0` |
| Current LMS learner workspace, 280x640 | No overflow; one-column layout 191px; lesson link 157x186, title 32x168, status chip 87x32 | Same defect persists at 280px |
| Current LMS learner workspace, 320x640 | No overflow; one-column layout 231px; lesson link 197x90, title 72x72, status chip 87x32 | The WCAG 320px baseline can pass overflow while still producing poor reading ergonomics; target-size alone is not enough |

These findings raise the mobile floor from “no sideways scroll” to “no squeezed sliver text, stable reading measure, visible state, and comfortable action rows.” The first mobile implementation milestone should include a regression test for long lesson titles plus status chips at 240/280/320.

The screenshot tool previously timed out while waiting for the reference page’s external fonts. This audit is not a pixel-by-pixel review of every demo page and does not establish accessibility or performance conformance. Its findings are sufficient to classify the contents and extract design guidance; any implementation still needs real LMS screens, target devices, and full accessibility/performance verification.

## Change record

| Date | Change |
|---|---|
| 2026-12-26 | Initial mobile-first product, responsive UX, resilience, installability, shell-only offline, security, accessibility, performance, rollout, and verification proposal. |
| 2026-12-26 | Added the retained external UI reference audit and explicit app-like shell, continuity, navigation, and interaction requirements. |
| 2026-12-26 | Version 0.3: expanded the external inventory/risk audit and added Playwright evidence from Material Kit, MDB, and the current learner workspace at 240–320px. Added the small-phone stress tier, measured asset baseline, title/status row rules, and remediation criteria. |
