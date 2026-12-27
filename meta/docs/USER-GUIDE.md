# SovereignStack-LMS — User Guide

| Field | Value |
|---|---|
| Document ID | SS-LMS-USER-GUIDE-001 |
| Version | 0.1 — role-based user guide |
| Date | 2026-12-27 |
| Audience | Learners, instructors/course authors, organisation administrators, platform administrators, support staff |
| Code baseline | `main` at `a2470da`; application features merged through PR #53 |
| Related docs | [Project overview](PROJECT-OVERVIEW.md), [Technical manual](TECHNICAL-MANUAL.md), [Glossary](GLOSSARY.md), [Project status](PROJECT-STATUS.md) |

This guide explains how to use the features that exist today. It does not claim features that are planned for later phases. Where a task requires a technical operator or a future release, that is stated explicitly.

---

## 1. Navigation and common controls

After signing in, the top navigation bar offers:

- **Courses** — the learner course catalogue.
- **My enrollments** — your enrolments and learner workspace.
- **Organisations** — organisations where you have an active membership.
- **Admin** — user administration when your account has access.
- **Account** — your email, status, roles, and permissions.
- **Change password** — change your password.
- **Log out** — ends your session using a secure form submission.

A **Skip to main content** link appears for keyboard and screen-reader users.

### Course-authoring pages

The course-authoring area is available to authorised instructors and administrators at `/courses`. There is no separate top-navigation link for course authoring yet; use the direct path or a bookmark.

### Very small phones

The interface works down to narrow widths, but the mobile-first/PWA transformation is not implemented yet. A known layout issue on very small screens (240–320px) can make lesson titles narrow beside status chips; this is scheduled for the first mobile milestone. Use the native fallback controls if a page is difficult to use and report the device width and page.

---

## 2. Creating an account and signing in

### 2.1 Create an account

1. Open **Create account** or `/register`.
2. Enter:
   - **Email address**
   - **Display name**
   - **Password**
   - **Confirm password**
3. Submit the form.
4. If the account is created successfully, follow the verification link sent to your email address. The link is single-use and expires after 24 hours.
5. If the link expires, request a new verification email from the sign-in/reset flow (the account remains inactive until verification).

A newly registered account receives the global `lms:learner` role. It becomes usable for sign-in after email verification.

### 2.2 Sign in

1. Open **Sign in** or `/login`.
2. Enter your email address and password.
3. Submit **Sign in**.
4. You land on **Your account**, which shows your email, status, roles, and permissions.

Security behaviour:

- Repeated failed sign-ins are throttled: **5 attempts per 15 minutes**.
- **5 consecutive failures** lock the account for **15 minutes**.
- A successful sign-in resets the failure counter.
- Suspended/deactivated accounts cannot sign in.
- Sessions expire after inactivity or age limits.

### 2.3 Forgot or reset your password

1. Open `/reset-password` or use the reset link on the sign-in flow.
2. Enter your email address.
3. For privacy, the page does not reveal whether an account exists.
4. If you have an active account, follow the single-use reset link sent to your email address. Reset links expire after **1 hour**.
5. Choose and confirm a new password.
6. Sign in with the new password.

### 2.4 Change your password while signed in

1. Choose **Change password** in the top bar or open `/account/password`.
2. Enter your current password.
3. Enter and confirm a new password.
4. Submit the form.

A successful password change updates the account and invalidates the current session. Sign in again with the new password.

### 2.5 Log out

Use the **Log out** button in the top navigation bar. Logout is a secure POST form. Opening old `GET /logout` links does not log you out; it returns a method-not-allowed response. Use the sign-out control or sign-in page instead.

---

## 3. Your account page

The **Account** page (`/account`) shows:

- **Email** — your sign-in identity.
- **Status** — normally `active`; other statuses are `pending_verification`, `suspended`, or `deactivated`.
- **Roles** — role codes currently effective for you.
- **Permissions** — effective permission codes derived from your roles and active memberships.

If a role or permission seems missing, check:

1. whether your account is active and verified;
2. whether the role is global or scoped to an organisation;
3. whether your organisation membership is active.

Ending an organisation membership removes organisation-scoped permissions immediately, even though the role assignment history remains.

---

## 4. Learner guide

### 4.1 Browse available courses

1. Choose **Courses** in the top bar or open `/learn/courses`.
2. The catalogue lists published courses visible to you through your active organisation memberships.
3. Select a course or open `/learn/courses/{courseId}`.

Course preview shows the course title, description, modules, and lessons. Only published version content is shown. If you do not see an expected course, confirm that you are an active member of the owning organisation.

### 4.2 Enrol in a course

From the course preview:

1. Choose **Enrol in this course**.
2. A new active enrolment is created for the currently published course version.

Rules:

- You must be signed in.
- The course must have a published version.
- Visibility and organisation membership rules are enforced on the server.
- At most one **active** enrolment is allowed per learner per course.
- Enrolment is version-pinned: later publication of a new course version does not change your existing enrolment's lessons.
- If you cancel or complete, you may enrol again in a new enrolment bound to the then-current published version; historical rows remain.

### 4.3 Open your learner workspace

1. Choose **My enrollments** or open `/enrollments`.
2. Select an enrolment, or open `/enrollments/{enrollmentId}`.

The learner workspace contains:

- **Lesson progress** — lesson navigation on the left (desktop) or above the content (narrow screens), and the active lesson on the right/below.
- **Lesson list** — modules and their lessons, with required/optional markers and status labels.
- **Active lesson** — title, status, sanitized lesson content, and progress controls.
- **Enrollment details** — course, version, status, enrolled time, completion time, cancellation time.
- **Course actions** — **Complete course** and **Cancel enrollment** while the enrolment is active.

### 4.4 Read lessons and switch between lessons

- Use the lesson list to select another lesson.
- On supported browsers, the workspace switches lessons without a full page reload and updates the address to a deep link such as `?lesson=<lessonId>`.
- Refresh or share the link to return to the same lesson.
- Browser Back and Forward move between selected lessons.
- Keyboard focus moves to the selected lesson heading; each lesson remembers its reading position during the visit.
- Without JavaScript, lesson links still load the selected server-rendered lesson normally.

### 4.5 Record lesson progress

Inside an active lesson:

- Choose **Mark in progress** to record that you have started the lesson.
- Choose **Mark completed** to record completion.

Rules:

- Progress only moves forward: `not_started → in_progress → completed`.
- Repeating the current status is harmless and does not create duplicate work.
- Moving backwards is rejected as a conflict.
- Module progress is derived automatically: a module is completed when it has lessons and all its lessons are completed.
- A **409 conflict** message means the enrolment changed while you were working. Use **Reload latest** to refresh the current state before trying again.
- If your session has expired or been revoked, the workspace redirects you to sign in again.
- The workspace does not store your lesson/course data in browser storage; state is kept only for the current page.

### 4.6 Complete a course

1. Complete all lessons in every **required** module. Optional modules do not block completion.
2. Choose **Complete course**.

Completion rules:

- The course must contain at least one required module.
- Every required module must have at least one lesson, and all required module lessons must be completed.
- Completion is recorded once; retrying is safe.
- The enrolment status becomes `completed`, and the completion timestamp is shown in **Enrollment details**.
- Completed enrolments cannot return to active; enrol again to start a new enrolment.

### 4.7 Cancel an enrollment

1. Choose **Cancel enrollment** while the enrolment is active.
2. The status becomes `cancelled`, and the cancellation timestamp is shown.

Cancellation is a terminal state for that enrolment. Enrol again if you need to restart; the new enrolment uses the currently published course version.

---

## 5. Instructor and course-author guide

### 5.1 Access the course-authoring area

Open `/courses` (the **Courses** top-nav link is the learner catalogue). Authorised course authors see **Courses you can author**.

Who can author?

- Platform/LMS administrators with scoped organisation authority.
- Course owners.
- Instructors assigned to the course with an effective assignment window.
- Instructors require the relevant `course.*` permissions; the seeded `lms:instructor` role provides authoring permissions.

If you cannot access a course, confirm that you are an instructor for that course or have the right organisation-scoped permission.

### 5.2 Create a course draft

1. Open **Create course** at `/courses/new`.
2. Choose the owning organisation.
3. Enter a title, description, and unique URL slug (lowercase letters, numbers, hyphens).
4. Submit **Create draft course**.

A draft course version is created. Only draft versions can be edited.

### 5.3 Edit course metadata

On the course edit page (`/courses/{courseId}`), **Course metadata** lets you update:

- Title
- Description
- Slug
- Visibility: `organisation_only`, `restricted`, `public`, or `archived`

Choose **Save course details**.

Published and archived versions are immutable. To change a published course, create a new draft version first.

### 5.4 Build modules

Under **Modules**:

- Use **Add module** to create a module with title, description, and required/optional setting.
- Use **Move module up** / **Move module down** to reorder modules. Ordering is exact and transactional.
- Use **Remove module** to remove a module from the draft.

### 5.5 Build lessons and content

Inside each module:

- **Add lesson** creates a new ordered lesson.
- **Move lesson up** / **Move lesson down** reorder lessons.
- **Remove lesson** removes a lesson from the draft.
- **Save lesson content** stores HTML content and optional JSON metadata for the lesson.

Lesson HTML is sanitised on the server before storage. Unsafe tags/attributes such as scripts, iframes, event handlers, and inline styles are removed. Links and media are restricted to allowed schemes; HTTPS can be enforced by configuration.

Current editing limitation: lesson content is entered in a plain HTML textarea. A rich-text editor (HugeRTE) is planned, not implemented.

### 5.6 Assign instructors

Under **Instructors**:

1. Enter the instructor's user ID (helper suggestions show candidate email/display name).
2. Optionally set **Effective from** and **Effective until**.
3. Choose **Assign instructor**.

Effective windows are inclusive from the start and exclusive at the end. If an end time is provided, it must be after the start time. Direct instructor assignments are course-level grants and are independent of organisation memberships.

### 5.7 Submit a course for review

On a draft:

1. Ensure the draft has at least one module with a non-empty title.
2. Choose **Submit for review**.

The version status becomes `review`. It is no longer editable until rejected back to draft or published.

### 5.8 Review, publish, archive, and new drafts

Lifecycle controls are shown on the course edit page:

- **Reject review** — administrator-only; moves `review → draft`.
- **Publish** — administrator-only; requires review status, a required module with content, and at least one required lesson; publishes atomically and updates the course's published pointer.
- **Archive** — administrator-only; moves a published version to `archived` and clears the published pointer.
- **New draft version** — administrator-only; creates the next draft only when the latest version is published or archived and no other draft exists.

In the current implementation, the seeded `lms:instructor` role can submit for review but does not have the scoped `user.manage` authority required for publish/reject/archive. Organisation/platform administrators perform those steps.

Once published, version content (modules, lessons, HTML, title/description) is immutable. A new draft creates the next version.

### 5.9 Preview and test

Use the learner catalogue and an enrolment on a test account to verify:

- visibility and organisation membership;
- published version content and progress behaviour;
- completion requirements;
- learner workspace interactions and mobile layout.

---

## 6. Organisation administrator guide

### 6.1 View your organisations

Choose **Organisations** or open `/organisations`.

You see organisations where you have an active membership. Empty state means you are not an active member of any organisation or no organisations have been created yet.

### 6.2 Create an organisation

Users with the global **`user.manage`** permission (platform administrators in the current seed) see **Create an organisation**.

1. Enter **Name**.
2. Enter a unique **Slug** (lowercase letters, numbers, hyphens).
3. Choose **Create organisation**.

The creator receives an active membership in the new organisation. The current implementation does not provide a public self-service organisation signup flow beyond this permission-gated form.

### 6.3 View and manage members

Open an organisation's **Members** page.

- The member table lists user ID, status, joined time, and ended time.
- With **`organisation.members.manage`**, an **Actions** column allows ending an active membership.
- With management permission, **Add a member** accepts an existing user's **User ID**.

Important behaviour:

- Adding an existing active member is rejected as a duplicate.
- There is no user search picker on the member-add form yet; ask the platform administrator for the user ID.
- Ending membership sets the membership status to `ended`. Organisation-scoped role permissions stop being effective immediately.
- Global role assignments remain effective regardless of organisation membership.
- Existing ended memberships remain in history.

### 6.4 Permissions and boundaries

- All organisation membership and role checks are enforced server-side.
- A user who only has `organisation.members.view` can view the member list but will not see add/end controls.
- A learner sees no create/member-management controls.
- Organisation creation requires global `user.manage`.

---

## 7. Platform administrator guide

### 7.1 Create the first platform administrator

If no platform administrator exists, an operator can run:

```bash
php bin/console app:bootstrap-platform-admin
```

The command asks for email, display name, and password interactively and creates the user with the global `platform:admin` role. It aborts if a platform administrator already exists.

Do not store the test password in the repository or documentation.

### 7.2 Search users

Open **Admin** (visible when permitted) or `/admin/users`.

You can filter by:

- search text across email or display name;
- account status;
- role code.

The list shows user identity, status, roles, and links to details.

### 7.3 View and manage a user

Open a user detail page (`/admin/users/{id}`) to see:

- email, display name, status, created time, last login, email verification;
- role assignments (global or organisation-scoped);
- organisation memberships;
- account actions for other users.

Available actions (subject to permission):

- **Assign role** — choose a role and optionally an organisation; blank organisation means global.
  - `platform:admin` can only be assigned globally.
  - `lms:learner` is seeded globally on registration.
  - Organisation-scoped assignments are only effective while the user has an active membership in that organisation.
- **Revoke** — removes a role assignment.
- **Suspend user** — sets status to `suspended`, revoking active sessions on their next request.
- **Deactivate user** — sets status to `deactivated`, revoking active sessions.
- **Reactivate user** — restores an eligible suspended/deactivated account to active where allowed.

Safety guards:

- You cannot suspend/deactivate yourself from this UI; account-action controls are hidden for your own account.
- The **last active global platform administrator** cannot be deactivated, suspended, revoked, or otherwise removed by role/status actions. Assign a replacement administrator first.
- Administrative changes are audited inside the relevant transaction.
- Concurrency locks prevent two simultaneous admin actions from leaving the platform without an administrator.

### 7.4 Role and permission reference

| Role | Typical purpose | Scope rules |
|---|---|---|
| `platform:admin` | Platform-level administration | Global only; all 20 permissions |
| `lms:admin` | LMS/organisation administration | Global or organisation-scoped; all 20 permissions |
| `lms:instructor` | Course authoring/instructor workflows | Global or organisation-scoped; course view/create/update/publish/archive, view-any enrollments/progress, member view, files |
| `lms:learner` | Learner workflows | Global or organisation-scoped; course viewing, self enrolment/cancel/view and progress |

Permission families include course create/update/publish/archive, enrollment and progress access, organisation member view/manage, role assignment, user management, audit view, and file upload/download. See the [Glossary](GLOSSARY.md) for every code.

---

## 8. Messages and troubleshooting

| Situation | What it means | What to do |
|---|---|---|
| “Sign in” page after an action | Session expired, account status changed, or password was changed elsewhere | Sign in again |
| `403 Forbidden` | You lack permission, membership, or CSRF/origin validation | Check roles/membership; reload the page and retry; ask an administrator |
| `404 Not found` | Resource does not exist or is outside your permitted scope | Check the URL, enrolment/course ownership, or visibility |
| `400` validation error | Submitted data is missing or malformed (including invalid JSON for SPA actions) | Fix the field or reload and retry |
| `409 Conflict` in the workspace | The enrolment/progress changed concurrently or a progress attempt tried to move backwards | Choose **Reload latest**, review the current state, retry only valid forward progress |
| “This enrollment changed while you were working” | Optimistic/concurrent update conflict | Reload latest; do not assume your change was saved |
| “Last platform administrator” error | The action would leave no active global platform admin | Assign/activate another platform admin first |
| “No content has been published…” | Version has empty lesson content or no course content | Author/publish content first |
| “Cannot complete empty course” / “required modules incomplete” | Completion prerequisites are not met | Add/complete lessons in every required module |
| Course edit controls missing | You are not the owner, assigned instructor, or scoped administrator; or the version is not draft | Check course access/version status |
| Admin navigation hidden | Account lacks required admin role/permission | Ask a platform administrator |
| Verification/reset email not received | Mail delivery may be unavailable or the account may be inactive/unknown | Wait/retry; in local development ask the operator to inspect mail/logs |
| Form rejects repeated submit | CSRF token/session changed | Reload the page and submit again |
| Very-small-phone layout cramped | Mobile-first transformation is pending | Rotate/use a wider phone if possible; report device width and page |

### Accessibility and browser use

- Use current Chrome/Firefox/Safari/Edge with JavaScript enabled for the smooth learner workspace.
- Native forms remain usable without JavaScript.
- Keyboard users can use **Skip to main content**, tab through controls, and see visible focus rings.
- The interface respects light/dark colour schemes and reduced-motion preferences.
- Touch targets are designed for at least 44px (48px in forms/auth).
- Screen readers announce form errors, status banners, and async workspace updates.

---

## 9. Current limitations summary

- No assessments, assignments, grades, certificates, communication tools, analytics dashboards, or commerce.
- No public API, webhooks, LTI, xAPI/LRS, SCORM/QTI/H5P/Common Cartridge, or SIS integrations.
- No SSO/SCIM/MFA, DSAR automation, full localisation/RTL, or completed accessibility conformance report.
- Course authoring UI is server-rendered; the planned SPA Course Studio is not implemented.
- No rich-text editor yet; lesson content is entered as HTML and sanitised server-side.
- No user-facing file upload/media library UI yet.
- No PWA/offline/installability; no monolithic SPA.
- UI2–UI4 and mobile-first small-phone improvements remain pending.
- Not production-certified; local and test environments only at this stage.

See [Project status](PROJECT-STATUS.md) for the current work register and [Project overview](PROJECT-OVERVIEW.md) for the plain-language roadmap.

---

## 10. Change record

| Date | Change |
|---|---|
| 2026-12-27 | Initial role-based user guide for learners, instructors/authors, organisation admins, platform admins, and common troubleshooting. |
