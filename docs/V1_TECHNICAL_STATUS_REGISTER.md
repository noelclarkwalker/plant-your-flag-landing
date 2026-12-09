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

Last register preparation: **December 9, 2026** (America/New_York).  
Evidence basis: Master Project Reconciliation; Project Stabilization;
Mail Room Security Cleanup; Consolidated V1 Development Baseline;
Organic B final reconciliation / Dev deploy / iPad hover confirmation;
Mail Room envelope/letter V4 Development acceptance + GitHub reconciliation.

---

## A. Current engineering baseline

| Item | Value |
|---|---|
| Repository | `noelclarkwalker/plant-your-flag-landing` |
| Designated baseline branch | `development/v1` |
| Prior documentation HEAD | `a9ee1aacb5905540549b8ff631e6b7562cf84763` |
| Prior Organic B runtime tip | `436a687fca87be432545481bf65e42c3a075979b` |
| Default branch | `main` (unchanged; **not** the V1 engineering baseline) |
| Dedicated engineering worktree | `/agent/repos/plant-your-flag-landing-v1` |

`development/v1` advances only under scoped authorization. Full ancestry
preserved (no squash/rebase/reconstruction of history).

**Not authorized by baseline creation alone:** merges, Staging/Production
promotion, default-branch change, or new feature work without scoped approval.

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

Organic B temporary test page (preserve until separately authorized cleanup):

- Title: Organic B Dev Test — DELETE ME  
- Page ID: 41  
- Path: `/organic-b-dev-test-delete-me/` (Development site; Page ID 41)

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
| Mail Room private admin | Implemented in code (`admin-inbox.php` et al.) | Present; hashes matched baseline for `admin-inbox.php` | wp-admin visual smoke **OUTSTANDING**; Handoff text stale vs code |
| Mail Room publication backend | Not implemented (seed `mail-room-data.js`) | Seed-driven WHAT ARRIVED | Deferred |
| P.S. Journey | Implemented | Present | Owner approval **UNKNOWN** beyond copy commits |
| Writing / Music / Art formats | Templates + browse registry present | Present | Collective room completion **UNKNOWN** |
| EGO/VULNERABILITY (Invisible Thread) | Page/assets present | Template present | Owner approval **UNKNOWN** |
| Interactive Pull Quotes Phase 1 | Implemented (block + PHP + tests) | Block + PHP present | Editor/owner verification **UNKNOWN**; no dedicated PR |
| Highlighter / visitor highlights / notes | Implemented | Present; matches sampled hashes | Live owner verification **UNKNOWN**; nonce/idempotency fixes in lineage |
| Organic B supplemental links | Implemented | Deployed + hash verified | See §F / Organic B block below |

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
| Offline suite | 222 PASS / 0 FAIL (at reconciliation) |
| Development deployment | Verified (CSS/JS/PHP hashes) |
| Repository reconciliation | Complete (`436a687` / PR #6 updated) |
| Formal implementation sign-off | **PENDING** |
| Temporary test-page cleanup | **PENDING** |
| Individual finger-interaction scenarios | Not separately confirmed |
| Live WP save/reopen for smaller icon combinations | Not separately verified |
| Prior HTTP 429 under heavy Dev testing | Risk remains |

### Other

| Checkpoint | Status |
|---|---|
| Private Mail Room wp-admin menu visual smoke | **OUTSTANDING** |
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

- Formal Organic B implementation sign-off process.  
- Organic B test-page cleanup (separate auth).  
- Trunk/integration strategy (`development/v1` → durable trunk / `main`).  
- Doc reconciliation for stale Handoff admin-UI wording.  
- Pull Quotes Phase 1 verification + PR housekeeping.  
- Highlights live verification pass.  
- Contact abuse-control beyond nonce/honeypot (authority open item).  
- Mail Room publication backend (later slice).  
- Crossing legacy vocabulary hygiene (Feature 01 notes).  
- Mail Room constrained-window responsive polish (see §H2) — **STOP** further
  responsive design work until separately authorized.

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
| Mail Room Dev↔repo reconciliation on `development/v1` | Dec 9, 2026 | See latest commit on branch |

---

## Organic B snapshot (locked)

| Axis | Status |
|---|---|
| Resting visual design | Owner approved / **LOCKED** |
| Native iPad trackpad hover | Owner confirmed working |
| Offline tests | 222 PASS / 0 FAIL |
| Deployed to Development | Verified |
| Repository reconciled | Complete |
| Integrated to `main` | No |
| Promoted Staging/Production | No |
| Formal implementation sign-off | Pending |
| Test-page cleanup | Pending |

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
