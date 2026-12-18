# NoelClark.com — V1 Technical Status Register

Living technical evidence register maintained by Cursor engineering agents.

This document does **not** replace owner/ChatGPT creative authority documents
(`NOELCLARK_PRODUCT_MODEL.md`, `WEBSITE_VISUAL_AUTHORITY.md`,
`PROJECT_CONSTITUTION.md`, Mail Room / Contact authority docs, roadmap, or
handoff narratives). Historical creative approvals remain with those sources.

Status vocabulary used below (do not collapse into a generic COMPLETE):

- Proposed
- Owner approved
- Implemented locally
- Deployed to Development
- Runtime verified
- Owner verified
- Repository reconciled
- Integrated
- Promoted

Last register preparation: **December 18, 2026** (America/New_York).  
Evidence basis: prior Dec 8–9 baseline plus Mail Room Themes (Dec 11);
consolidated `development/v1` baseline (Dec 18); two final targeted
corrections (optional-empty unpublish reason + Open Journal centering)
owner-verified on Development and reconciled to the repository.

---

## A. Current engineering baseline

| Item | Value |
|---|---|
| Repository | `noelclarkwalker/plant-your-flag-landing` |
| Designated baseline branch | `development/v1` |
| **Consolidated V1 baseline (Dec 18, 2026)** | `origin/development/v1` after reconcile (prior tip `03eb5375d68e8c0c352e8af5493c7ec7debd9dc1`) |
| Implementation commits secured | `22cc772` Mail Room · `ec07af9` Homepage/About · `0c85ab3` P.S./RTN · `1b49e1c` docs · tip-SHA follow-up(s) |
| Prior Organic B runtime tip | `436a687fca87be432545481bf65e42c3a075979b` (already in ancestry; formally closed Dec 18) |
| Default branch | `main` (unchanged; **not** the V1 engineering baseline) |
| Dedicated engineering worktree | `/agent/repos/plant-your-flag-landing-v1` |

`development/v1` advances only under scoped authorization. Full ancestry
preserved (no squash/rebase/reconstruction of history).

**Not authorized by baseline creation alone:** merges, Staging/Production
promotion, default-branch change, or new feature work without scoped approval.

### Repository vs environments (Dec 18 consolidation)

| Layer | Status |
|---|---|
| **GitHub `development/v1`** | Consolidated approved V1 implementation + docs (this reconcile) |
| **Development (WP Engine)** | Runtime already carries the evening/Mail Room/Homepage deploys; commit does **not** by itself redeploy |
| **Staging** | Not deployed; not authorized |
| **Production** | Not deployed; not authorized; not launch-ready |

Committing implementation ≠ activating dormant features (Terms prod3/prod5, schema v5, public highlighter, commercial grants).

---

## B. Development environment and parity limitations

| Item | Status |
|---|---|
| Environment | WP Engine Development |
| Theme SFTP chroot | `noelclark-v1` root `/` |
| Dev HTTP Basic Auth | Preserved (as of Dec 8, 2026 cleanup) |
| Sampled runtime alignment to `436a687` | Strongly supported |
| Full recursive theme parity | **Not established** |
| Staging/Production parity | **Not performed** |

Known remaining Dev vs repository discrepancy (do not “fix” without auth):

- `inc/social/reactions.php` — comment/docblock wording only; executable code
  equal after stripping comments/whitespace (Project Stabilization inspection).

Unexpected Dev-only file previously present:

- `inc/mail-room/admin-inbox.phpput` — **removed** Dec 8, 2026 (see §J).

Organic B temporary Development test page — **removed** Dec 18, 2026 (America/New_York early morning follow-up):

- Former title: Organic B Dev Test — DELETE ME  
- Former Page ID: 41  
- Former path: `/organic-b-dev-test-delete-me/`  
- Removal verified: HTTP 404 + REST `[]`. One-shot cleanup file removed from Development after success.  
- Organic B implementation, authoring metabox, and published P.S. content **preserved**.

---

## C. Feature implementation inventory (technical)

Statuses are technical/evidence statuses, not creative sign-off unless noted.

| Feature | Implementation | Development | Runtime / owner notes |
|---|---|---|---|
| Plant Your Flag / Arrival / Manifesto / Homepage Two Doors / returning visitor | Implemented in V1 theme lineage @ baseline | Present on Dev (sampled) | Docs claim complete; live re-approval **UNKNOWN** |
| Global social counters | Implemented (`inc/social/reactions.php` + assets) | Present; minor comment drift vs repo | Runtime not re-proven in latest audits |
| Contemporary Mail Room visitor frontend | Implemented (approved V4 envelopes + letters) | Deployed on Dev; runtime hashes matched worktree Dec 9 | Owner: native **iPhone** experience approved Dec 9 |
| Historical Mail Room correspondence (seed + V4 envelopes/letters) | Implemented (approved V4 + postage eligibility) | Deployed on Dev; runtime hashes matched worktree Dec 9 | Owner: native **iPhone** experience approved Dec 9; constrained iPad/in-app defects **deferred** |
| Mail Room submission backend | Implemented | Present | Destructive retests not authorized Dec 8 |
| Mail Room private admin | Implemented (`admin-inbox.php` et al.) | Present on Dev | Letter-detail hierarchy + Themes management **Owner verified** Dec 11; Handoff text still stale vs code |
| Mail Room private editorial Themes | **Implemented locally** + **Deployed to Development** (feature-scoped storage; assign/persist; inbox filter/search; soft consolidate; management UI) | **Installed** on Dev (owner-triggered installer after DB backup); runtime files hash-matched Dec 11 | **Owner verified** on Development Dec 11 (create/assign/persist/inbox/filter/management/combine). Offline suite PASS. Private-only — never public tags/REST/feeds. See §F Themes |
| Mail Room publication backend | **Implemented locally** (admin → `nc_mr_publications` → allowlisted `publishedArtifacts` merge with seed; Name Withheld; recipient approval; correspondence-date prep; no render-time slug) | **Deployed to Development** Dec 9, 2026 (limited runtime package; remote SHA matched); optional-empty unpublish reason fix **Dev-deployed** Dec 18 | Offline focused STATUS/P0/privacy asserts **PASS** (incl. empty-reason unpublish → default reason); suite still has **2 pre-existing unrelated FAILs** (FNV pickStable; approved-letters.css checksum); non-mutating public HTTP smoke done; **authenticated admin / owner E2E still outstanding** (distinct from offline); Terms prod3 pending legal review / not active |
| Open Journal reading column centering | **Implemented locally** (`ps.css` under `body.ps-highlights-public-off`) | **Deployed to Development** Dec 18 (`two-fixes-deploy-20261218T060044Z`); live SHA **MATCH** | **Owner verified** Dec 18 — composition centered; body text remains start-aligned; highlighter remains off |
| Mail Room commercial publication rights | **Owner-approved product direction**; derived private indicator + inbox filter (batch events; filter-before-pagination) + dormant submission notice under prod1; synthetic Terms offline-only | **Deployed to Development** (module + wiring); **Terms not activated**; **Not legally effective** | Runtime allowlist empty; commercial notice gated off on Dev; qualified legal review + distinct Terms version still required; documented-grant UI **not** activated |
| P.S. Journey | Implemented | Present | Owner approval **UNKNOWN** beyond copy commits |
| Writing / Music / Art formats | Templates + browse registry present | Present | Collective room completion **UNKNOWN** |
| EGO/VULNERABILITY (Invisible Thread) | Page/assets present | Template present | Owner approval **UNKNOWN** |
| Interactive Pull Quotes Phase 1 | Implemented (block + PHP + tests) | Block + PHP present | Editor/owner verification **UNKNOWN**; no dedicated PR |
| Highlighter / visitor highlights / notes | Implemented (code + data preserved) | Present on Dev; **public UI temporarily disabled** Dec 18 evening | Gate: `noelclark_v1_ps_highlights_public_ui_enabled()` → `false`; admin/REST/storage intact; re-enable by returning `true` |
| Organic B supplemental links | **Implemented** | **Deployed to Development** | **Owner formally approved** Dec 18, 2026 — see Organic B snapshot / §F |

---

## D. Branch and PR inventory (as of Dec 8, 2026)

### Designated baseline

- `development/v1` — advancing under scoped authorization (see §L for HEADs)

### Active linear ancestry tip (same commit)

`feature/wordpress` → `mail-room-window` → `two-doors-ps-artwork` →
`mail-room-admin-recovery` → `mail-room-ipad-focus-polish` →
`interactive-pull-quotes-phase1` → `ps-icon-strip-phase-ab` →
`ps-icon-strip-organic-b` (= `development/v1` tip)

### Open PRs (historical stack; do not treat as trunk integration)

| PR | Head → Base | Notes |
|---|---|---|
| #1 | `mail-room-window` → `feature/wordpress` | OPEN |
| #2 | `two-doors-ps-artwork` → `mail-room-window` | OPEN |
| #4 | `mail-room-admin-recovery` → `two-doors` | OPEN |
| #5 | `mail-room-ipad-focus-polish` → `admin-recovery` | OPEN |
| #6 | `ps-icon-strip-organic-b` → `phase-ab` | OPEN; Organic B + hover |

Merged PRs found in audit: **none**.  
`main` remains far behind the V1 feature line.

### Worktrees

| Path | Branch / HEAD | Role |
|---|---|---|
| `/agent/repos/plant-your-flag-landing` | `cursor/mail-room-ipad-focus-polish-011f` @ `a4ab053` | Primary owner worktree (older tip) |
| `/agent/repos/plant-your-flag-landing-v1` | `development/v1` | Dedicated V1 engineering workspace |
| `/tmp/organic-b-a11y-44-011f` | organic-b (behind remote) | Preserve; disposable risk under `/tmp` |
| `/tmp/organic-b-hover-ipad-011f` | detached `436a687` | Preserve; disposable risk under `/tmp` |

---

## E. Owner-confirmed approvals (evidence-supported)

| Item | Status | Evidence class |
|---|---|---|
| Organic B resting design (sizes, curves, composition, spacing) | Owner approved / **LOCKED** | Owner statements in scoped assignments |
| Organic B four supplemental links | Owner confirmed working | Owner testing |
| Organic B native iPad trackpad hover | Owner confirmed working | Owner iPad testing after Dev CSS deploy |
| Organic B formal implementation (glow, lift, hover, touch, authoring, smaller combinations, empty strip) | **Owner formally approved** Dec 18, 2026 | Owner completed outstanding manual tests; all passed |
| Mail Room approved envelope + opened-letter designs | Owner approved / **LOCKED** (no further redesign) | Owner decision Dec 9, 2026 |
| Mail Room native iPhone composition | Owner verified — described as perfect | Owner device testing Dec 9, 2026 |
| Mail Room comprehensive native iPad responsive acceptance | **Not claimed** | Constrained multitasking / in-app defects deferred |
| Creative authority locks in product/visual docs | Owner/ChatGPT domain | Authority documents (not re-audited line-by-line here) |

Do **not** infer owner visual approval for other features from code presence or Dev deploy alone.

---

## F. Outstanding technical verification

### Organic B

| Checkpoint | Status |
|---|---|
| Offline suite | **222 PASS / 0 FAIL** |
| Development deployment | **Verified** |
| Repository reconciliation | Complete (`436a687` / PR #6 updated) |
| Formal implementation sign-off | **COMPLETE** — owner Dec 18, 2026 (all outstanding manual tests passed) |
| Temporary test-page cleanup | **COMPLETE** — page removed Dec 18, 2026; stamp `organic-b-test-page-remove-20261218T053442Z` |
| Touch / glow / lift / hover / authoring / &lt;4 icons / empty strip | **Owner verified** |
| Locked composition | Centered strip, icon treatments, curves, spacing, glow/lift, responsive behavior, editable titles/URLs — **preserve; do not reopen** |
| Staging / Production / `main` | Not promoted |
| Prior HTTP 429 under heavy Dev testing | Risk remains (hosting; separate from Organic B) |

### Mail Room administrative publication workflow (Dec 9, 2026)

| Checkpoint | Status |
|---|---|
| Product / editorial decisions (Name Withheld; independent recipient privacy; three date records; Terms revisions A–E) | **Owner-approved** product/editorial direction; **Pending legal review** for Terms |
| Local implementation (Public Version visibility, chips, public feed, Name Withheld, operative recipient approval, correspondence-date prep, draft/live separation helpers, admin envelope/letter preview, destination correction, Terms prod3 snapshot, schema v5 prep) | **Implemented locally** on `development/v1` @ HEAD `2cb7b77` (**Uncommitted**) |
| Phase B / final local corrections / deploy-turn corrections (shared preview; **no render-time slug**; Save-draft identity; admin CSS isolation; schema-4 live lock; strict redaction) | **Implemented locally** + **Deployed to Development** Dec 9, 2026 |
| Offline suite `tests/mail-room-publication/run-offline-checks.php` | **Offline tested** — **149 PASS / 0 FAIL** after runtime-failure corrections (offline/simulation only; not WP/MySQL integration) |
| Active Terms | Still `mail-room-submission-terms-2026-10-11-prod1` (SHA `22c2a8c7…`) — **unchanged** (code/config + Dev submit localization) |
| Proposed Terms snapshot | `mail-room-submission-terms-2026-12-09-prod3` (SHA `8540b31e…`) — **Pending legal review**; **Pending Terms activation authorization**; seed prepared, **not executed**; **not uploaded** |
| Schema v5 (correspondence_date + publication draft/live presentation columns) | Prepared in `schema-v5-pending.php` only — **not** wired into `install.php` / `functions.php`; `SCHEMA_VERSION` remains **4** — **Pending migration authorization**; **not uploaded** |
| Development deploy / remote checksum verification | **Deployed to Development**; 16/16 runtime files remote SHA **MATCH**; protected public CSS **unchanged**; excluded files **not** uploaded |
| Non-mutating public HTTP smoke | **Performed** on `[REDACTED_DEV_HOST].wpengine.com` (landing/home/Mail Room/submit localization/assets/seed data); no fatals observed |
| Authenticated wp-admin / publication E2E | **Deferred to owner** (no authorized admin session in this assignment) |
| Owner device testing of new publication controls | **Suspended Dec 9** after iPad Safari submission failures; **agent Chrome interactive retest PASS** after Terms-panel wiring; **owner iPad retest still pending** |
| Edge-cache verification after publish/unpublish | **Pending** (page `cache-control` headers observed ≠ edge proof) |
| Commit / push / PR | **Not authorized** — cumulative work remains **uncommitted** |
| Deferred constrained iPad / embedded-browser defects | **Not fixed** (unchanged) |

Deploy-turn local corrections notes (Dec 9, 2026):

- Permanent `public_slug` is **not** allocated when Public Version merely renders; explicit **Save draft** (or other existing explicit publication-prep writes) inserts the publication row and assigns identity. Pre-save note instructs the owner to save once for stable public presentation.
- Admin public CSS/JS enqueue is limited to authenticated letter-detail; `mail-room-admin.css` adds containment / WP chrome font restoration; public `mail-room.css` SHA unchanged.
- Recipient private card remains reference + protective withhold; Approve and publish remains explicit.
- Schema 4: ordinary operative recipient edits blocked while published; protective private withhold allowed.
- Redaction validation remains token-subset based; initials inventing new tokens are **not** auto-accepted — documented policy gap.
- Recipient-specific author-request handling is **not** implemented; protective withhold/unpublish remain available.





### Mail Room P0 privacy / public eligibility (Dec 13, 2026)

| Layer | Status |
|---|---|
| Shared visitor-submission eligibility (`visitor_submission_public_eligibility` / `public_effective_permission`) | **Implemented locally** — Currently Public + public feed aligned; fail closed on missing/ambiguous permission or non-empty `protective_hold` |
| Credit / takedown / anonymous author holds | **Hide** public artifacts without changing stored credit or sharing choice; auto-sync `protective_hold` tokens |
| Owner-granted withdrawal → §20 WITHDRAWN | **Implemented locally** — unpublish with typed `availability=withdrawn`; Published editorial retained; original immutable |
| Admin Unpublish | Remains **REMOVED** |
| Offline tests (isolated HEAD + P0) | **PASS** publication / notify / Themes / SEO |
| Development / Production runtime | **Not deployed / not verified** |
| Edge/CDN cache invalidation for localized `publishedArtifacts` | **Documented requirement** — DONOTCACHEPAGE/no-store present; purge not configured in this assignment |

**RED creative-use (owner decision recorded):** RED correspondence must **not** be used as inspiration or source material for new creative works. Private Themes/notes remain permitted. **Conflicts** with current `MAIL_ROOM_BACKEND_PRODUCT_AUTHORITY.md` §9.1 independent-inspiration language and pending prod5 Terms §10. Active Terms remain **prod1** (not rewritten). Counsel review required before Terms activation — **not** done in this assignment.

**Admin representation of temporary hold:** visibility may remain `approved`; label **Temporarily held — not publicly available**; not classified as WITHDRAWN/REMOVED; editorial Published unchanged.

**Withdrawal atomicity (P0b):** Grant + WITHDRAWN unpublish now share one DB transaction (failed unpublish rolls back the grant). Independent fail-closed: committed `operative_treatment=not_public` / completed withdrawal standing already excludes public feed even if visibility were still approved. Idempotent recovery completes WITHDRAWN on sync if a legacy partial state exists. Hold release clears only `protective_hold` and cannot revive unpublished WITHDRAWN/REMOVED rows.

### Mail Room simplified owner workflow (Dec 14, 2026)

Owner-approved functional simplification of the private admin experience.
**Visual design preserved** (layout, typography, cards, banners, colors, spacing, icons).

| Layer | Status |
|---|---|
| Owner-facing statuses (Unread / Read / Published / Unpublished / Withdrawn / On Hold) | **Implemented** — presentation over stored editorial + availability + holds; legacy Selected / Not Selected retained in storage only |
| Automatic Read on open | **Implemented** — `new` → `reviewed`; not publication approval |
| Direct Publish / Republish / Unpublish from status icon | **Implemented** — Publish activates existing Public version preview + one Confirm; Unpublish is Confirm with optional reason |
| Mandatory Reviewed / Selected stages removed from everyday UI | **Implemented** |
| Author-request restore → actionable Publish now (no auto-publish) | **Implemented** |
| Authority amendments (`MAIL_ROOM_BACKEND_PRODUCT_AUTHORITY.md` §§15–16 / §20 / §36) | **Included** |
| Offline / synthetic regressions | **PASS** — publication (+ owner-status assertions), notify, Themes, SEO |
| Development deploy (isolated package; Schema 5 / Terms excluded) | **Deployed** Dec 14, 2026 — 8/8 remote SHA MATCH; backup `backups/dev-mail-room-20261214-0523ET-owner-status-direct/` |
| Owner browser verification on Development | **PASS (scoped)** — direct **Publish** and **Unpublish** interactions confirmed intuitive |
| Commit / push checkpoint | **This commit** on `development/v1` |
| Staging / Production | **Not deployed** |
| Migration / Terms activation | **Not done** |

**Owner-verified in this checkpoint:** Publish; Unpublish.
**Not claimed as owner-verified here:** Republish; restore→Publish now; filter retrieval; RED/hold enforcement in the owner browser session (covered by offline/synthetic suites and prior checkpoints where applicable).

**Excluded from this commit (remain local pending):** Schema 5 / revision storage / Review All migrator wiring; commercial / prod5 Terms seeds and allowlist; unrelated UX prototypes and backups.

### Mail Room Schema 5 + Review All (Dec 14–16, 2026)

Development schema advanced to **5** on `WP Engine Development` only. Active Terms remain **prod1**. Prod5 remains parked. Staging/Production were not migrated.

| Layer | Status |
|---|---|
| Schema 5 helpers + explicit WP-CLI migrator (no `init` auto-migrate) | **Deployed to Development** at checkpoint `6745727` |
| Hosted Schema 5 migration | **Completed** Dec 14, 2026 ~8:15 PM ET — option **5**; five presentation columns; InnoDB `mr_publication_revisions` |
| Migration-time revision seed | **Recorded** — 3 `migration_existing_draft` + 1 `migration_existing_live` |
| Review All nested in Restore Original Letter | **Owner verified** Dec 16, 2026 — dropdown, private preview, save-creates-version, previous versions remain, restore-to-draft, confirmation + success |
| Original / live isolation after owner Review All session | **Database-verified** (read-only) — published live still matches migration-captured draft; intervening `draft_save` remains and differs from original/live/current draft; no new `publication_approved` event after the Dec 14 publish |
| Icon / Review All wording / publication-label corrections | **Deployed to Development** — 4/4 remote SHA MATCH; backup `backups/dev-mail-room-20261216-0135ET-review-all-corrections/`. Runtime WP-CLI: labels use recorded capture dates; Publish / Publish Changes / Republish wording present. Authenticated owner re-check of the corrected icons/labels **not** claimed in this turn. |
| Commercial / prod5 Terms | **Not included / not activated** |

**Owner-verified vs automated/database:** Owner browser checks cover Review All interaction. Offline suites and read-only SQL cover code contracts, revision preservation, and original/live hashes. These are not substitutes for each other.

### Mail Room P4 editorial privacy safeguards (Dec 16, 2026)

Schema remains **5**. Active Terms **prod1**. Prod5 parked. No additional migration.

| Layer | Status |
|---|---|
| Advisory identifying-detail detection, click-to-locate, read-only original comparison, exact-version confirm | **Deployed to Development** |
| Owner browser verification on synthetic letter DEVTEST-YEL-1210 | **PASS (scoped)** — detection flagged the synthetic name; click selected editor text; save updated draft; comparison showed removal; Publish Changes accessible; success message **Published changes. The public letter now shows this confirmed version.** |
| Database verification after owner Publish Changes | **PASS** — live matches confirmed draft; synthetic name absent from live; original hash unchanged; `publication_snapshot` recorded; prior revisions intact; new `publication_approved` at 2026-12-16 07:06:25 UTC (2:06 AM ET) |
| Confirm strip hides ordinary Publish / Publish Changes / Republish | **Implemented** in this checkpoint |
| Offline regressions | **PASS** — P4, publication, Schema 5, MariaDB synth, Themes, Notify, SEO |

**Owner-verified vs automated/database:** The success message is owner-observed UI. Live/draft/snapshot/history facts above are read-only database checks. Neither replaces the other.

### Mail Room publication + status/availability (Dec 13, 2026)

| Layer | Status |
|---|---|
| Automatic offline tests | **PASS** — publication, notify, Themes, SEO/public-feed probes; PHP lint of publication runtime files (isolated candidate @ schema 4 / prod1) |
| Development deploy of status/availability correction | **Deployed** Dec 13, 2026 (4 runtime files; checksum-matched) |
| P0/P0b privacy eligibility Development deploy | **Deployed** Dec 13, 2026 (5 runtime files; remote SHA MATCH; cache purge owner-pending) |
| Owner browser verification on Development | **PASS** — RED restrictions; YELLOW anonymous attribution; manual identifying-detail removal; YELLOW publish; Published editorial status + filter; Currently Public; draft≠live; unpublish + Published retained; Removed filter; GREEN credited public name |
| Production | **Not deployed / not verified** |

**Automatically tested vs owner-verified:** Offline suites prove code/simulation invariants. Owner browser checks prove Dev admin/public behavior. They are not substitutes for each other.

**Remaining unresolved verification:** live DB transaction/storage-engine proof; withdrawal-linked public availability enforcement; Production cache invalidation; complete public-content provenance; legal/privacy/accessibility launch reviews.

**Upcoming (recorded):** P4 editorial safeguards (identifying-detail scanner; original-vs-edited comparison; exact-version confirmation integrated into the single Publish confirm) — not implemented in the simplified-workflow checkpoint. Prelaunch privacy / cache purge remain owner/ops. Schema 5 / revision storage remain **local pending** (not in the simplified-workflow commit).

**Boundaries:** schema remains **4**; active Terms **prod1**; **prod5** parked; Dev-verified `commercial-publication.php` (empty capable-Terms allowlist) remains a required runtime dependency; pending prod5 commercial wording/allowlist and Terms seeds remain local/uncommitted.

### Mail Room commercial publication rights (Dec 9, 2026)

| Aspect | Status |
|---|---|
| Owner-approved product direction | **Recorded** — commercial eligibility from existing sharing permission + accepted Terms + documented restrictions; no separate writer commercial question |
| Approved submission notice wording | **Prepared** in submit JS; **inactive** on Dev (`commercialNoticeEnabled` empty; prod1 active) |
| Local implementation (derived private indicator + inbox filter + dormant notice + legal schedule + fail-closed grants + offline-only synthetic Terms) | **Dev-verified empty-allowlist module committed with publication stack (Dec 13)**; pending prod5 commercial wording/allowlist **still local/uncommitted**; **Deployed to Development** |
| Detail/filter consistency | Same `noelclark_v1_mail_room_commercial_publication_status()` for detail + inbox; inbox batches commercial events; commercial/share filters run on unpaged population then paginate |
| Offline tests | **149 PASS / 0 FAIL** including commercial provenance / synthetic isolation / notice gating / Terms panel wiring / CONTINUE+Send gates |
| Legal drafting | **Pending** — see `MAIL_ROOM_SUBMISSION_TERMS-COMMERCIAL-CHANGE-SCHEDULE.md`; prod3 needs further commercial revision; do not overwrite prod1/prod3 |
| Qualified legal review | **Pending** |
| Commercial evidence / documented-grant admin control | **Inspected / documented**; **not activated** (no new recording UI; no actual grants created) |
| Schema implications | **No new DB columns** for the indicator (derived). Event type `commercial_authorization_documented` (trusted only with provenance). Schema-5 unrelated. |
| Deployment | **Deployed to Development** (runtime module present; remote SHA matched) |
| Runtime verification (admin indicator/filter) | **Pending owner** authenticated checks |
| Terms activation | **Pending** — administrative indicator is **not** legal effectiveness |

Do **not** treat commercial publishing rights as legally effective merely because the administrative indicator exists.

### Mail Room private editorial Themes (Dec 11, 2026)

Owner-verified private administrative vocabulary for organizing correspondence.
Themes describe letters/experiences — not people. **Private editorial metadata
only** (never public tags, feeds, REST, or visitor UI).

| Checkpoint | Status |
|---|---|
| Product direction (organic vocabulary; soft consolidate; private-only; RED/YELLOW/GREEN letters all eligible) | **Owner approved** |
| Letter-detail administrative hierarchy A–D (correspondence → editorial workspace → letter info → collapsed Sharing reference) | **Owner approved** (browser evaluation; not a visitor redesign) |
| Themes management interface (Theme / Letters / Manage; Edit → New Name + Combine sections; named combine confirmation) | **Owner approved** / **Owner verified** on Development Dec 11 |
| Feature-scoped schema (`schema-themes-pending.php`; option `noelclark_v1_mail_room_themes_schema_version`) | **Installed on Development** by owner after WP Engine DB backup; **does not** advance main `SCHEMA_VERSION` |
| Main Mail Room schema | Remains **4** |
| Active Submission Terms | Remain **prod1** |
| Prod5 / legal review | **Parked** — not activated |
| Schema-5 pending work | **Unchanged / parked** |
| Local implementation (`themes.php`, `admin-themes.php`, `schema-themes-pending.php`, admin-read/inbox wiring, `mail-room-admin.css`, offline tests) | **Committed** on `development/v1` (scoped Themes reconcile; commercial help-text hunk kept uncommitted locally) |
| Development deployments (successive scoped uploads Dec 11) | Themes storage UI → assignment POST fix + hierarchy → management workflow → sections/select-height refinement; final stamp `themes-mgmt-sections-dev-deploy-20261211T220733Z` |
| Theme create / assign / persist / inbox Theme filter / Themes management / combine | **Owner verified** on Development Dec 11 (**owner browser** on authenticated Dev — not agent WP/MySQL E2E) |
| Transactional soft consolidation (InnoDB; associations preserved; no letter deletion; source soft-merged into destination) | **Deployed**; owner exercised combine path; offline contract coverage PASS — **not** a claim of comprehensive database-integrity proof under injected failures |
| Administrative preview scroll unlock | **Separately verified** earlier; preserved through Themes CSS deploys |
| Deferred minor white-arrow administrative preview defect | **Deferred** cosmetic/UX polish — **not** a launch blocker; do not reopen with Themes work |
| Offline suite `tests/mail-room-themes/run-offline-checks.php` | **Offline tested** — all checks PASS (syntax/static/contract only; **not** WP/MySQL integration; **not** exhaustive private free-text search coverage) |
| Public Mail Room / private-boundary smoke after deploys | **Runtime checked** (HTTP 200; no public fatals; no private Themes markup on public HTML) |
| Authenticated agent WP/MySQL E2E | **Not performed** in agent sessions (owner browser covered management/assign/combine paths on Dev) |
| Comment-only Development/runtime discrepancy | Dev `admin-inbox.php` still has mangled PHPDoc fragments (`Next steps/**`, `Changes the writer asked for/**`) from hierarchy package assembly. **Local/commit copy repairs comments only.** Executable hierarchy owner-verified. **No separate comment-repair deploy authorized.** |
| Unrelated commercial help-text (local) | Pending wording refinement preserved **uncommitted** in worktree (`Documented authorization…`); excluded from Themes commit |
| Repository reconcile commit / push | **Committed and pushed** to `origin/development/v1` (`f72a37e`) |
| Staging / Production | **Not deployed** |

**Boundaries (do not collapse):** installed Themes storage ≠ main schema migration;
owner-verified admin UX ≠ Staging/Production promotion; offline PASS ≠ full
WP/MySQL integration proof; owner browser verification ≠ exhaustive free-text search or DB integrity audit;
administrative hierarchy approval ≠ visitor-facing redesign;
deferred white-arrow ≠ launch blocker.

### Website SEO / social metadata foundation (Dec 12, 2026)

Theme-owned `inc/seo.php` (Person + WebSite JSON-LD; Jetpack OG suppressed via filter).

| Checkpoint | Status |
|---|---|
| Owner-approved destination descriptions (7 revised + preserved John Clark / Return to Nature / Contact) | **Owner approved** Dec 12, 2026 — implemented exactly; **confirmed on Development HTML** |
| Automation default for future eligible public works | **Owner approved** — public catalog summary / safe fallbacks; no routine owner SEO fields |
| P.S. medium query URLs | Distinct social title/description/image; **canonical = `/ps/`**; **`og:url` = `/ps/?medium=…`** (local refinement); **out of sitemap** |
| Individual public P.S. work pages | Independent canonical + automatic metadata **confirmed on Dev** (representative works) |
| Mail Room | Page-level meta only; `?letter=` → canonical `/mail-room/` + noindex; letter body/private fields **not** in `<head>` |
| Document titles | Existing approved parts **preserved**; WP Engine tagline **absent** on verified destinations |
| Nonproduction indexing | Basic Auth 401 without credentials; `robots.txt` `Disallow: /`; meta `noindex,nofollow`; `wp-sitemap.xml` **404** |
| Production indexing | **Not activated** — launch authorization required |
| Local offline SEO suite | **120 PASS / 0 FAIL** |
| Development runtime verification | **16 PASS** (stamp `seo-canonical-og-dev-deploy-20261212T093936Z` final `seo.php`) |
| Homepage canonical | Dev runtime: exactly one `link rel=canonical` → environment `home_url('/')` |
| Platform social preview crawlers | **Not verified** |
| Protected / members SEO boundaries | Offline fixtures; Dev `/ps/lavender-nostalgia/` → **404**; public `<head>` + letter deep-link privacy runtime-verified |
| Deferred | Per-letter SEO/share cards (owner approval); dedicated landscape share asset |
| Entrance restructuring (homepage direct) | **Owner-verified on Development** (stamp `two-doors-entrance-dev-deploy-20261212T100856Z`); HTTP + browser PASS; interim `?replay=1`; Dev cache isolation verified; **Production cache isolation outstanding**; **reconcile prepared / no commit/push**; no Staging/Production |
| Production Jetpack coexistence | Filter coded; **Production verification outstanding** |
| Production indexing | **Not activated** — separate launch authorization |
| Repository reconciliation (SEO foundation) | SEO-only inclusion previously prepared; Dev publication drift in `functions.php`/`enqueue.php` excluded |
| Repository reconciliation (homepage entrance) | **Prepared** — entrance runtime + tests + authority docs; `functions.php` entrance-only construct (publication requires **excluded**); `enqueue.php` untouched; **no commit/push yet** |

Do not treat correspondence-led positioning discussion or Dec 11 manifesto copy as Product Model amendments here.

### Mail Room owner runtime test failures + corrections (Dec 9, 2026)

| Item | Status |
|---|---|
| Alternate hostname `[REDACTED_DEV_HOST].wpengine.com` initialization | Owner reported no envelopes / WRITE inert on iPad Safari. Agent Chrome with CDP Basic Auth **did** render envelopes; fonts still CORS-blocked from powered.com absolute URLs. **Canonical siteurl/home is powered.com** — alternate host is **not** the intended complete interactive target; do not change siteurl/home/DNS/auth without separate authorization. |
| Owner powered.com hostname observations | Envelopes + WRITE worked; REVIEW & SEND blocked by Terms-unavailable message; after back-nav, age checkbox checked but CONTINUE reportedly inert on actual iPad Safari. |
| Submission Terms retrieval failure | **Root cause:** `#mail-submit-terms` never rendered — `noelclark_v1_mail_room_render_terms_panel()` existed but was **never called** from `page-mail-room.php` (pre-existing wiring gap; **not** introduced by the 16-file publication package). No Terms HTTP fetch exists; fail-closed JS requires `data-terms-status="ok"`. |
| Correction | Wired `noelclark_v1_mail_room_render_terms_panel()` into `page-mail-room.php` submit dialog. After deploy: `data-terms-status="ok"`; prod1 body present via legal registry (application HTML evidence; no DB mutation). |
| CONTINUE / back-navigation | Agent Chrome could not reproduce dead CONTINUE after back-nav. Hardened anyway: Continue uses `aria-disabled` (not `disabled`) so WebKit clicks fire; age checkbox DOM/state sync on click+change; goNext still enforces age. |
| Send enablement | SEND now `disabled` until Terms accepted; re-render on agreement checkbox change. |
| Deployment | Development-only upload of `page-mail-room.php` + `assets/js/mail-room-submit.js`; remote SHA MATCH; scoped backup `backups/dev-mail-room-20261209-1635ET-runtime-fix`; original `backups/dev-mail-room-20261209-1620ET` preserved. |
| Interactive browser verification | Agent Chrome (820px, not actual iPad): items 1–15, 17–23 PASS; item 16 PASS after Send-gate revision. **No actual submission.** |
| Recipient/date collection | **Intentionally inactive** under schema 4 / prod1 — not a defect. |
| Commercial notice | Remains inactive under prod1. |
| Owner iPad verification | **Remaining** — owner testing suspended pending retest on powered.com. |

### Other

| Checkpoint | Status |
|---|---|
| Private Mail Room wp-admin menu visual smoke | Partially superseded Dec 11 — Themes + letter-detail hierarchy **Owner verified**; broader menu chrome smoke still not claimed |
| Pull Quotes editor/runtime owner verification | **UNKNOWN** / outstanding |
| Highlights live submit/display owner verification | **UNKNOWN** / outstanding |
| Full recursive Dev↔repo theme hash | Not done |
| Staging/Production parity | Not done |

---

## G. Known bugs and risks

1. Repository default branch (`main`) does not contain the active V1 line.  
2. Primary worktree tip (`a4ab053`) is older than `development/v1` — drift risk if used as a start point.  
3. Stacked open PRs can confuse “merged” vs “deployed” vs “baselined.”  
4. `PROJECT_HANDOFF_v2.0.md` stale on Mail Room admin UI (“not implemented”) vs code present.  
5. Mail Room success-copy conflict vs locked authority text (historical).  
6. Product Model monogram entrance text vs monogram-free implemented entrance (historical).  
7. Dev HTTP 429 under aggressive testing.  
8. `reactions.php` comment drift on Development.

Previously addressed in code (do not reopen without new evidence):

- P.S. highlight REST nonce alignment (`a4ab053` lineage + tests).  
- Highlight idempotency not keyed by IP (tests present).

---

## H. Deferred technical assignments

- ~~Formal Organic B implementation sign-off~~ — **complete** Dec 18, 2026 (owner formally approved).  
- ~~Organic B test-page cleanup~~ — **complete** Dec 18, 2026 (temporary page removed; implementation preserved).  
- Trunk/integration strategy (`development/v1` → durable trunk / `main`).  
- Doc reconciliation for stale Handoff admin-UI wording.  
- Pull Quotes Phase 1 verification + PR housekeeping.  
- Highlights live verification pass.  
- Contact abuse-control beyond nonce/honeypot (authority open item).  
- Mail Room publication workflow **owner E2E on Development** (limited schema-4/prod1 runtime package **deployed** Dec 9, 2026; migration / Terms activation still separately authorized).
- Mail Room Terms prod3 **qualified legal review**, registry verification, then authorized seed + activation order.
- Mail Room commercial evidence workflow UI activation (after legal/evidence requirements approved).
- Mail Room schema v5 migration authorization (keep SCHEMA_VERSION at 4 until approved).
- Recipient-specific author-request / privacy lifecycle review (broader assignment; not implemented here).
- Policy decision on whether initials/abbreviations that invent new tokens may count as privacy redactions.
- Verify `hi@noelclark.com` operational monitoring before Terms activation dependency claims.
- WP Engine edge-cache fresh-load tests after publication / unpublication / permission changes (HTTP headers ≠ edge proof).

- Crossing legacy vocabulary hygiene (Feature 01 notes).  
- Mail Room constrained-window responsive polish (see §H2) — **STOP** further
  responsive design work until separately authorized.
- Mail Room administrative preview **white-arrow** minor defect — **deferred**
  cosmetic/UX polish (**not** a launch blocker; preview scroll unlock separately
  verified; do not bundle with Themes).

### H2. Mail Room deferred responsive defects (acknowledged; not resolved)

Recorded Dec 9, 2026 after owner iPhone acceptance. Do **not** treat as fixed:

1. Extremely small iPad multitasking windows.  
2. Embedded / in-app browser composition.  
3. Occasional envelope/shelf misalignment in constrained windows.  
4. Write to The Mail Room button extending into the footer at constrained dimensions.  
5. Possible Menu/envelope collision in unusually small resized windows.

Native iPhone visual acceptance is confirmed. Comprehensive native iPad
responsive acceptance is **not** claimed.

---

## I. Outstanding creative assignments (owner + ChatGPT)

Mail Room envelope + opened-letter redesigns: **owner-approved and locked**
(Dec 9, 2026). Do not redesign further without new creative authorization.

Still outstanding / separate from the approved V4 lock:

1. Historical correspondence accordion implementation reconciliation (if still
   required by creative authority — confirm before engineering).  
2. Any future Mail Room creative changes beyond the locked V4 designs.

---

## J. Completed security remediation (targeted)

| Item | Result |
|---|---|
| File | `inc/mail-room/admin-inbox.phpput` |
| Action | Deleted from Development Dec 8, 2026 |
| Former authenticated URL | **404 Not Found** |
| PHP source disclosure at that URL | **Eliminated** |
| Legitimate `admin-inbox.php` | Unchanged; SHA matched `436a687` |
| Dev Basic Auth | Preserved |
| Scope | Targeted stray-file cleanup — **not** a comprehensive security audit |
| Owner backup | Attested (“Before Mail Room Stray PHP File Security Cleanup”); ID/timestamp not independently verified |

---

## K. Standard future engineering and deployment procedure

1. Verify current `origin/development/v1` HEAD; record exact commit.  
2. Use the dedicated V1 worktree (`/agent/repos/plant-your-flag-landing-v1`); confirm clean status.  
3. Compare affected runtime paths against Development (read-only) before editing.  
4. Implement only the authorized scope; protect locked features (especially Organic B).  
5. Run relevant offline tests; preserve prior coverage.  
6. Obtain **separate** authorization before any Development upload (exact file list).  
7. After upload, verify deployed runtime hashes and targeted smoke checks.  
8. Obtain required owner verification before claiming Owner verified.  
9. Reconcile approved changes into `development/v1` (commit/push only when authorized).  
10. Update this technical status register.

Avoid unnecessary long-lived side branches from obsolete tips.

---

## L. Latest verification dates and commit references

| Event | Date | Commit / note |
|---|---|---|
| Organic B hover reconciled to repo / PR #6 | Dec 8, 2026 | `436a687` |
| Organic B Dev CSS deploy + owner iPad hover confirm | Dec 8, 2026 | Dev matched `436a687` CSS |
| Master reconciliation audit | Dec 8, 2026 | Read-only |
| Stabilization / `.phpput` security investigation | Dec 8, 2026 | Read-only |
| `.phpput` deletion | Dec 8, 2026 | Dev-only; no repo commit |
| `development/v1` baseline branch created | Dec 8, 2026 | Points at `436a687` |
| Dedicated V1 worktree established | Dec 8, 2026 | `/agent/repos/plant-your-flag-landing-v1` |
| V1 register + engineering workflow docs | Dec 8–9, 2026 | `a9ee1aa` |
| Mail Room V4 + responsive corrections on Dev | Dec 8–9, 2026 | Dev theme; `mail-room.css` SHA `6bb942ca…` |
| Owner native iPhone Mail Room acceptance | Dec 9, 2026 | Device testing (owner) |
| Mail Room Dev↔repo reconciliation on `development/v1` | Dec 9, 2026 | `2cb7b775cd7cea3b884f8e9a6f2c47004f442b62` |
| Administrative publication workflow local implementation | Dec 9, 2026 | Local only @ baseline `2cb7b77`; not committed/deployed |
| Publication workflow Phase A completion (Name Withheld, recipient approval, date prep, Terms prod3, preview) | Dec 9, 2026 | Local only @ `2cb7b77`; uncommitted; Terms not active; migration not run |
| Publication workflow Phase B predeployment review | Dec 9, 2026 | Local corrections + offline review; uncommitted |
| Publication workflow final local corrections | Dec 9, 2026 | Shared preview, schema-4 live lock, strict redaction, Dev package prep; uncommitted |
| Commercial publication rights local implementation | Dec 9, 2026 | Derived indicator + filter + dormant notice + legal schedule; uncommitted; Terms not activated |
| Controlled Development deployment (16-file runtime manifest) | Dec 9, 2026 | Scoped backup `backups/dev-mail-room-20261209-1620ET`; remote SHA MATCH; offline 143 PASS; public HTTP smoke; uncommitted; no Staging/Production |
| Owner runtime Terms/CONTINUE failures + Dev correction deploy | Dec 9, 2026 | Wired Terms panel in `page-mail-room.php`; submit.js Continue/Send gates; backup `…1635ET-runtime-fix`; offline 149 PASS; Chrome interactive verify; owner iPad retest pending; uncommitted |
| Private editorial Themes local implementation | Dec 11, 2026 | Feature-scoped schema + helpers + admin UI; offline suite; uncommitted |
| Themes Dev install (owner) + assignment blocker investigation | Dec 11, 2026 | Storage installed after DB backup; `mr_id` load + POST `mr` fix |
| Letter-detail hierarchy + Sharing reference spacing on Dev | Dec 11, 2026 | Owner-approved hierarchy; spacing refinement deployed |
| Themes management UI final refinement on Dev | Dec 11, 2026 | Stamp `themes-mgmt-sections-dev-deploy-20261211T220733Z`; Safari select height fix |
| Themes workstream owner verification on Development | Dec 11, 2026 | Create/assign/persist/inbox/management/combine **Owner verified** |
| Themes repository reconciliation preparation | Dec 11, 2026 | Dev↔worktree alignment + register update; prep only |
| Themes scoped reconcile commit on `development/v1` | Dec 11, 2026 | Owner-verified Themes workstream + admin preview correction + docs; commercial help-text hunk excluded |
| Themes push to `origin/development/v1` | Dec 11, 2026 | Remote HEAD `f72a37e` |
| SEO foundation local implementation + owner description approval | Dec 12, 2026 | `inc/seo.php`; approved copy + medium canonical `/ps/`; offline PASS |
| SEO foundation scoped Development deploy + runtime verification | Dec 12, 2026 | Stamp `seo-foundation-dev-deploy-20261212T092522Z`; 3 files; backups + SHA MATCH; Basic Auth HTML/HTTP verify; no Staging/Production; no commit/push |
| SEO local refinement (home canonical + medium og:url) | Dec 12, 2026 | `inc/seo.php` + offline suite; no commit/push |
| SEO canonical/og refinement scoped Development deploy | Dec 12, 2026 | Stamp `seo-canonical-og-dev-deploy-20261212T093936Z`; `inc/seo.php` only; backup prior SHA `41087cf4…`; deployed `6e47c702…`; runtime 16/16 PASS; no commit/push |
| SEO repository reconciliation preparation | Dec 12, 2026 | SEO-only proposed commit from `f72a37e`; Dev publication drift excluded; offline SEO 120 + Themes suite; docs updated; **no commit/push** |
| Two final corrections (optional unpublish reason + Open Journal center) Dev deploy | Dec 18, 2026 | Stamp `two-fixes-deploy-20261218T060044Z`; owner verified; one-shot removed |
| Two final corrections repository reconcile on `development/v1` | Dec 18, 2026 | `publish.php` + `ps.css` + offline empty-reason assert + status register; live Dev SHA MATCH; no redeploy |

---

## Organic B snapshot (locked)

| Axis | Status |
|---|---|
| Resting visual design | Owner approved / **LOCKED** |
| Glow + lift interactions | Owner verified |
| Desktop hover | Owner verified |
| Touchscreen interaction | Owner verified |
| Authoring (add/edit/remove, save/reopen, &lt;4 icons, empty) | Owner verified |
| Native iPad trackpad hover | Owner confirmed working |
| Offline tests | **222 PASS / 0 FAIL** |
| Deployed to Development | **Verified** |
| Automatically tested | **Yes** (offline suite) |
| Owner-verified | **Yes** |
| Formally approved | **Yes** — Dec 18, 2026 |
| Repository reconciled | Complete |
| Integrated to `main` | No |
| Promoted Staging/Production | No |
| Temporary test page | **Removed** Dec 18, 2026 (implementation preserved) |

---

## Documentation conflict notes (do not silent-resolve)

- `PROJECT_HANDOFF_v2.0.md` vs implemented Mail Room admin UI code.  
- Product Model monogram entrance wording vs monogram-free implementation.  
- Mail Room success copy vs locked authority wording.

Creative resolution belongs to owner/ChatGPT authority process.


---

## M. Permanent engineering rules

### A. Creative approval protection

An **UNKNOWN** owner approval status does **not** authorize redesign,
replacement, or removal of an existing feature.

Preserve existing implementations until a specific change is authorized.

Do not infer creative approval from technical implementation, Development
deployment, automated testing, or repository status alone.

### B. Creative source authority

Before modifying an existing feature, consult the relevant creative authority
documents and applicable owner decisions.

Where authorities conflict, document the conflict and seek resolution.
Do not silently choose between conflicting creative requirements.

The technical register is supplementary and does **not** supersede owner /
ChatGPT creative authority documents.

### C. Project continuity

Update this living technical register after substantive authorized assignments.

Record, as applicable:

- Exact files changed
- Relevant source revisions
- Tests performed
- Deployment status
- Owner verification, if applicable
- Known limitations
- Outstanding work
- Next recommended action

Preserve historical verification evidence.
Distinguish **current** status from **historical** status.

The register should support a new agent or conversation resuming the project
without relying exclusively on chat history.

### D. Performance and simplicity

Prioritize:

- Reliability
- Mobile-first behavior
- Accessibility
- Fast loading
- Progressive enhancement
- Existing WordPress functionality
- Simple authoring controls
- Uninterrupted visitor experiences

Avoid unnecessary dependencies, custom systems, excessive animation,
JavaScript overhead, and overengineering.

### E. Owner experience

The owner is not expected to write code, manually assemble technical
instructions, or independently perform GitHub operations that Cursor can
execute under authorization.

Keep owner-facing controls intuitive and explanations understandable.
Provide complete, copyable instructions rather than fragmented additions.
Minimize unnecessary administrative work and repeated verification.

---

## N. Baseline record clarification

**Original runtime baseline** (V1 engineering/runtime reference tip):

`436a687fca87be432545481bf65e42c3a075979b`

That commit remains the runtime implementation baseline referenced by
Development-aligned sampled verification at the time this register was first
prepared.

**`development/v1` repository HEAD** may advance with documentation-only or
later authorized commits. A documentation-only commit is **not** a runtime
implementation change and does **not** by itself alter Development theme files.

Do not treat repository HEAD advancement for docs as Staging/Production
promotion or as creative redesign authorization.

### P1 — Administrative workflow simplification + named restore correction

**Checkpoint package** Dec 14, 2026. Baseline `03797f4` + P0/P0b preserved. Schema 4 / active prod1 / prod5 parked.

- Inbox cards show authoritative editorial status (not binary Unreviewed/Reviewed).
- Icon-driven status confirm + Cancel; Unpublish from Published; auto Reviewed history on New→Selected/Not Selected.
- Adaptive author-request fields; Pending/Done/Declined wording; clearer messages; expired-form redirects.
- **Named-sharing restoration correction:** Putting it back up reads `author_share_choice_restore`; eligible named+credit originals offer Anonymously and With their name (credit shown); Keep it private not offered; completed-withdrawal blocks ordinary Sharing widen but allows explicit restore within ceiling; restore does not auto-publish; invalid/empty named credit fails closed.
- Offline publication / notify / Themes / SEO suites PASS on isolated candidate (synthetic fixtures). Authenticated browser verification of the restore correction **not** claimed.
| P0/P0b/P1 + restore correction Development deploy | **Deployed** Dec 14, 2026 — 8 runtime files to theme-relative SFTP paths; remote SHA **MATCH**; authority §15/16/20 amended |
| Named restore automated verification | **PASS** (offline/synthetic); authenticated browser verification of restore UI **not** claimed |
| Non-mutating HTTP smoke this checkpoint | **Blocked** by Cloudflare challenge (403); prior owner/agent Basic Auth smokes remain historical; checksum + remote source markers verified |

**Remaining (unchanged):** live DB transaction/storage-engine proof; Production cache protection; comprehensive public exposure verification; legal review; accessibility review; public-content provenance. Mail Room is **not** characterized as fully privacy verified or launch ready.

## Mail Room approved room checkpoint

**December 16, 2026.** Local implementation only. No Development deployment, commit, push, migration, or Terms activation. Schema 5 unchanged. Terms remain prod1. Prod5 remains parked.

- Baseline worktree: `development/v1` at `03eb537`.
- Approved room assembled from the recovered component assets, with live envelopes seated in the acrylic holder.
- Active scenery rotation restored to 21 scenes. Saved settings cannot re-enable the 20 excluded originals.
- Offline window, publication, P4, Schema 5, themes, notify, and SEO suites passed. WordPress runtime and owner visual review remain outstanding.

## Homepage creative redesign checkpoint

**December 18, 2026.** Owner-directed. Implemented from `docs/homepage-creative-authority-2026-12-18/`. Deployed to Development only after local verification. No commit, push, migration, Staging, or Production.

- Homepage uses equal Mail Room / Personal Seal room entries with supplied artwork.
- Later same-day copy refinement: “People in their own words.” / “P.S. There's art, too.” plus refined room blurbs; prior long curated opening superseded.
- Homepage header switches to compact MENU before tablet/mid-width wrap; Mail Room chrome unchanged.
- Monogram, paint splash, and superseded Homepage slogans/descriptions removed from the public Homepage.
- Philosophy / former entrance scenes and room interiors unchanged.

## Mail Room asset-loading optimization (frontend)

**December 18, 2026 (evening).** Owner-authorized after HTTP 429 investigation. Development-only. No commit/push. No Cloudflare/WP Engine security changes. Staging/Production not touched and not inferred.

**Frontend (theme) — done:**
- Removed the temporary unconditional `ncretry` / cache-busted recovery helper from `mail-room.js`, scenery window loader, and plate error handling.
- Offscreen envelope postage uses `data-src` + rail IntersectionObserver hydration; first sill envelopes remain eager so visible/approaching stamps stay immediate.
- Shared texture/stamp/cancel URLs stay cacheable (no cache-bust probes). Confirmed helper-driven duplicate texture probes eliminated.

**Hosting / Cloudflare — remaining, separate from frontend:**
- Development still sits behind Cloudflare challenge mitigation (`server: cloudflare`, `cf-mitigated: challenge`).
- Under sequential Homepage → Mail Room testing from a cloud IP, Cloudflare may still 429 individual asset or document requests. That is a hosting/WAF posture issue for WP Engine/Cloudflare review, not a missing asset or theme-path defect.
- Development behavior must not be assumed for Production.

## Opened-letter counter and About portrait checkpoint

**December 17, 2026.** Owner-directed. Deployed to Development only after local verification. No commit, push, migration, Staging, or Production.

- Opened Contemporary and Historical letters no longer render `01/01` or equivalent page counts. Date, rule, typography, paper, and continuous scrolling remain.
- The About page opening portrait is removed from the page markup. `nc-portrait.jpg` remains in the theme image files.
- These decisions are recorded in `docs/DECISIONS.md` and `WEBSITE_VISUAL_AUTHORITY.md`.

## Evening visual refinement checkpoint

**December 18, 2026 (late evening, America/New_York).** Owner-authorized Development-only refinements before private sharing. No commit/push. No Staging/Production. No Cloudflare/WP Engine config changes. No migrations. Homepage and Mail Room assignments not reopened.

### Temporarily disabled

- **P.S. public highlighter / visitor notes UI.** Gate `noelclark_v1_ps_highlights_public_ui_enabled()` returns `false`. Public assets skipped in enqueue; body class `ps-highlights-public-off`; pilot template pen/notes/sheet markup PHP-gated. Code, stored highlights, notes, DB records, REST, and admin tooling preserved. Normal browser text selection, pull quotes, and Organic B strip unaffected. Reversible by returning the gate to `true`.

### Completed visual corrections (Dev-deployed)

- **P.S. landing full-bleed discovery/content.** `.ps-field` black extends edge-to-edge under the hero through listing sections; inner `.ps-field__layout` keeps content margins. Shared white header/footer preserved. Chrome Dev geometry: field `0…1440` on 1440 viewport (`fullBleed: true`).
- **Return to Nature opening.** “magical” no longer clipped (overflow visible; line-height/padding on `.rtn-open__line--2`). Excess open→gateway gap reduced (`gapPx: 0` measured desktop/tablet/mobile Chrome). Portrait, pink period, colorful blocks, copy, destinations preserved. About opening portrait not restored.
- **P.S. essay pre-title chrome removed** (owner follow-up). Visible brand/meta labels (“Personal Seal, P.S.” / “Writing” / “Noèl Clark”) removed from Open Journal + Writing Essay templates; SEO/author classification metadata retained. Editorial 4px rule preserved via rule-only `.ps-writing__top--rule`. Empty desktop meta columns removed (grid starts at col 1).
- **Open Journal style regression fixed** (same evening follow-up). Root cause: highlighter public-off early-return in `noelclark_v1_enqueue_ps_highlights_pilot_assets()` also skipped `ps-writing.css` + Hanken/IBM fonts. Split enqueue: `noelclark_v1_enqueue_ps_writing_pilot_assets()` always loads writing chrome on the pilot page; highlighter CSS/JS remain gated. Dev deploy stamp `ps-essay-restore-deploy-20261218T043845Z`. Verified Chrome desktop/tablet/mobile + WebKit desktop: warm bg `rgb(247,246,242)`, title Hanken 64px desktop, rule 4px, lavender crop aspect ~1.50, no pen/highlights JS, labels absent.

### Organic B — formal completion

**December 18, 2026.** Owner completed all outstanding manual tests and confirmed all passed.

- Status: **implemented**, **Development-deployed**, **automatically tested** (222 PASS), **owner-verified**, **formally approved**.
- Preserve locked centered strip, icon treatments, curves, spacing, glow/lift, responsive behavior, and editable supplemental titles/URLs. **Do not reopen or redesign.**
- Temporary Development test page `/organic-b-dev-test-delete-me/` (ID 41) **removed** (stamp `organic-b-test-page-remove-20261218T053442Z`; HTTP 404 + REST empty). One-shot cleanup removed from theme after success. Authoring + implementation + existing P.S. content preserved.

## Consolidation — secure V1 Development baseline (December 18, 2026)

**Owner-authorized repository reconcile only.** No Staging/Production deploy. No force-push. No merge to `main`. No new features.

**Previous remote tip:** `03eb5375d68e8c0c352e8af5493c7ec7debd9dc1`  
**New remote tip:** use `git rev-parse origin/development/v1` (reconcile series begins `22cc772`)  
**Secured commits:** `22cc772` · `ec07af9` · `0c85ab3` · `1b49e1c` · follow-up tip documentation commit(s)

### Included (approved / Dev-deployed or approved local assets)

- Mail Room approved room/scenery, concealed supports, letter counter removal, asset-loading optimization.
- Homepage redesign + final copy/artwork/MENU navigation; About opening portrait removal.
- P.S. full-bleed landing; reversible public highlighter off; restored essay writing CSS; visible essay labels removed.
- Return to Nature typography/spacing corrections.
- Organic B already in ancestry; formal closure + test-page removal recorded.
- Authority docs / tests / creative assets.

### Explicitly not changed by this reconcile

- Public highlighter remains **temporarily disabled** (reversible).
- Development Cloudflare challenge residual — **deferred** (hosting).
- Standalone Replay — **deferred** (assessment only; interim `?replay=1` preserved).
- Schema v5 / Terms prod3–prod5 / commercial grants — **dormant**; not activated.
- Staging/Production promotion — **not authorized**.

### Replay assessment only (no implementation)

- Recovered authority: Feature 01 / Monogram-Free Entrance (`DECISIONS.md`) + Two Doors interim (`?replay=1`, Dec 12, 2026).
- Current Dev Replay = preserved former entrance scenes (black **PLANT YOUR FLAG**), not a finalized standalone Replay product page.
- Standalone Replay/Philosophy public treatment remains unresolved (title, slug, nav, typography, manifesto live copy). **Not a straightforward CSS correction — substantial outstanding creative + implementation once owner finalizes.** No Replay code changes in this assignment.

### Verification / deploy

- Development deploy with pre-backup under `/opt/cursor/artifacts/evening-refine-deploy-20261218T042222Z/`.
- Chrome desktop/tablet/mobile screenshots: `/opt/cursor/artifacts/evening-refine-20261218/`.
- WebKit Playwright automation crashed under Development challenge load in this pass; Chrome paced verification used. Owner Safari/WebKit device check recommended.
- Cloudflare Development challenge residual unchanged (separate hosting item).

### Evidence screenshots

- P.S. full-bleed: `chrome_ps_landing_fullbleed_desktop.png`
- P.S. work without highlighter: `chrome_ps_work_no_highlighter_desktop.png`
- RTN open: `chrome_rtn_open_{desktop,tablet,mobile}.png`
- Organic B strip: `chrome_organic_b_strip_desktop.png`
- Current Replay: `chrome_replay_current_desktop.png`

## Mail Room concealed-support checkpoint

**December 17, 2026.** Local implementation only. No Development deployment, commit, push, migration, or Terms activation. Schema 5 unchanged. Terms remain prod1. Prod5 remains parked.

- Recoverable copy of the prior local implementation: `/opt/cursor/artifacts/mail-room-pre-concealed-20261217T155603Z/`.
- Acrylic holder markup removed. Live envelopes stand on the desk with contact shadows that travel with each card.
- Landscape, tablet portrait, and mobile portrait plates are selected from viewport size and aspect ratio.
- Owner visual review remains outstanding.

## Two final targeted corrections (December 18, 2026)

**Owner-authorized Development corrections**, then repository reconcile to `development/v1`. No Staging/Production. No migrations. No redesign. Letter was **not** republished and no new live test submission was created.

### 1. Mail Room unpublish (optional empty reason)

| Item | Status |
|---|---|
| Root cause | Admin Unpublish UI treats reason as optional, but `noelclark_v1_mail_room_publication_unpublish()` refused `empty_reason`, so visibility stayed `approved` and the letter remained in the public feed. **Not** cache, seed duplicate, or routing. |
| Code fix | `inc/mail-room/publish.php` — empty reason defaults to `"Unpublished by administrator"`; live copy + publication history retained; availability **REMOVED**. |
| Stuck letter remediation | Temporary Dev one-shot unpublished slug `56d6648416b96b697b1dd71df5c466a5` / `DEVTEST-YEL-1210`; one-shot **removed** after success. |
| One-shot absence | **Absent from Git** (not tracked) and **absent from Development** (`inc/mail-room/` listing; HTTP 404 on former paths; `functions.php` has no require). |
| Owner verification | Letter gone from carousel / Explore / search / direct public letter URL (**Owner confirmed**). |
| Offline verification | **PASS** — `STATUS optional empty unpublish reason still unpublishes and keeps live copy`; admin unpublish keeps live copy; Published editorial history retained across unpublish/withdrawal; protective-hold / WITHDRAWN / REMOVED privacy asserts PASS; authorization / permission-ceiling / fail-closed asserts PASS. |
| Authenticated admin E2E | **Still outstanding** — offline suite does **not** substitute for authenticated wp-admin publish→unpublish→public-feed E2E. |

### 2. Open Journal centered reading column

| Item | Status |
|---|---|
| Root cause | After meta/brand labels were removed, residual grid/column constraints left the reading composition off-center. |
| Code fix | `assets/css/ps.css` — under `body.ps-highlights-public-off`, center title / essay-band / nav / icon-strip (`max-width: 42rem`); keep body/title/nav `text-align: start`. |
| Owner verification | Essay layout **Owner confirmed** centered on Development. |
| Preserved | Warm reading surface, editorial rule, lavender photograph, interactive pull quotes, Organic B, highlighter **disabled**. |

### Runtime parity (read-only SFTP, Dec 18)

| File | Local SHA-256 | Development SHA-256 |
|---|---|---|
| `assets/css/ps.css` | `31dca2529b5d6f2dcd644bb3d52858c553e701db8b46e712c713c92eb670d4b4` | **MATCH** |
| `inc/mail-room/publish.php` | `51b5bd19331595959e87058217b0a55bfbcc5485463f125684126c899bf87125` | **MATCH** |

Deploy stamp (prior): `two-fixes-deploy-20261218T060044Z`.

### Offline suite note

`tests/mail-room-publication/run-offline-checks.php` on this tip: focused unpublish/privacy/authorization asserts **PASS**. Full suite still reports **2 pre-existing unrelated FAILs** (`PREVIEW/PUBLIC PHP FNV pickStable matches mail-room.js algorithm`; `CREATIVE approved-letters.css checksum preserved`) — **not** introduced by these corrections; **not** treated as blockers for this reconcile.
