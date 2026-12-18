# Decisions

## Permanent Design Principles

The visitor should not remember how new writing appeared. They should remember that it appeared.

Narrative pacing should be described in human experience terms whenever practical. Technical translation may occur later without redefining the creative decision.

Environmental storytelling should be discovered, not introduced.

Objects should feel noticed rather than placed.

The visitor should feel they uncovered something that was quietly waiting for them.

### Presence Before Notice

Important narrative elements should exist compositionally before the visitor consciously notices them.

The environment should already feel complete before an individual narrative beat becomes the visitor's focus.

The experience reveals attention rather than creating objects for attention.

Meaning changes.

The room does not.

### Writing Leads

Writing remains the primary voice.

Reading belongs to the visitor.

Environmental storytelling supports the writing rather than interrupting it.

The experience may choreograph atmosphere, focus, and space.

It must never choreograph the act of reading.

### Memory Field and Journal

**Status:** Retired from mandatory Feature 01 Version 1.0 progression (approved governing decision).

These terms remain defined for archival reference and possible reuse elsewhere. They must not gate Manifesto or control Feature 01 progression.

**Memory Field** — historically: the environment. One stable perceptual room entered after the Crossing.

**Journal** — historically: the voice within that environment.

When these concepts appear in older treatments, storyboards, prototypes, or assets, they are archival unless explicitly re-approved for a future feature.

### Browser Silence

The browser must never become narratively visible during Feature 01 transitions.

The visitor should not perceive document growth, layout reflow, scrollbar movement, or other mechanics as part of the story.

The room remains perceptually stable.

### Legible Intentionality

**Status:** Permanent project-wide design principle (approved).

NoelClark.com may be unconventional, cinematic, experimental, and visually unexpected, but creative behavior must remain legibly intentional. A visitor may wonder what an experience means; they should not have to wonder whether the website is malfunctioning.

Detailed design authority: `DESIGN_SYSTEM.md` — Legible Intentionality.

### Borrowed Land Lifts Away

Permanent implementation principle. Engineering must preserve this in all future revisions.

Borrowed land lifts away instead of a replacement environment appearing.

During social interface surrender, only the social-media **interface** dissolves — not the writing. The Manifesto grows out of what remains.

Engineering must not use scene-load transitions, framed image presentations, or a newly loaded environment as the primary social-to-Manifesto mechanism.

The borrowed veil lifts. The writing settles into clarity. The Manifesto does not arrive as a separate destination.

---

# Feature 01 — Arrival

Feature 01 landing architecture is governed by **`NOELCLARK_PRODUCT_MODEL.md` §14**, as synchronized in **`PROJECT_CONSTITUTION.md`** `# Amendment Process`.

Historical creative reference for Feature 01 remains in `FEATURE_01_TREATMENT.md` where not superseded by later authority.

Sequential Arrival — timed sentence delivery, staged reading beats, and site-controlled narrative presentation — is permanently superseded.

---

## Feature 01 Version 1.0 Visitor Spine

**Status:** Governing landing architecture — **`NOELCLARK_PRODUCT_MODEL.md` §14** (see **`PROJECT_CONSTITUTION.md`** `# Amendment Process`)

The current Version 1.0 landing spine is:

1. **PLANT YOUR FLAG** — opening black field / white typography
2. **Social-media remembered-world experience**
3. **Manifesto** — concludes with **“I'm planting my flag.”** (displayed as **I'M PLANTING MY FLAG.**)
4. **ENTER NOELCLARK.COM** — visitor-controlled accessible action → **NoelClark.com Homepage**

There is **no** second/closing **PLANT YOUR FLAG** after the entrance. Mail Room and P.S. are Homepage choices, not mandatory landing chapters.

### Monogram-Free Entrance (Version 1.0)

**Status:** Approved after visual QA; implemented in commit `97cab27` ("Remove monogram from entrance").

- The entrance is intentionally **monogram-free**: **I'M PLANTING MY FLAG.** followed by **ENTER NOELCLARK.COM**.
- No entrance monogram is present, required, or pending. Monogram image assets may remain in the repository but are not part of the entrance.
- The separate black monogram used elsewhere on the site (`assets/images/black-monogram-nc.png`, Homepage hero) remains valid.
- The approved entrance animation, timing, purple interaction effect, ENTER behavior, and Homepage handoff are preserved.
- Homepage entry/session behavior: returning Home within the same browsing session restores the Homepage directly instead of replaying PLANT YOUR FLAG (commit `bd84cec`).
- Every monogram-threshold decision below (final colorful NC monogram as the clickable threshold; the permanent watercolor-monogram asset rule) is **superseded by this decision** and preserved as history.
- **Authority note:** `NOELCLARK_PRODUCT_MODEL.md` §14 (APPROVED — LOCKED) still describes the final colorful NC monogram as the clickable threshold; that locked text has not been amended.

### HISTORICAL — SUPERSEDED BY THE MONOGRAM-FREE ENTRANCE

The prior Product Model §14 spine ended:

4. **Final colorful NC monogram** — `assets/images/nc-monogram-watercolor.png`; Story Ring is **not** the monogram threshold
5. **Visitor clicks the monogram** → **NoelClark.com Homepage**

### HISTORICAL — SUPERSEDED BY `NOELCLARK_PRODUCT_MODEL.md` §14

The following earlier mandatory visitor spine is preserved for audit reference only. It does **not** govern current Version 1.0 landing architecture:

1. **PLANT YOUR FLAG** — opening black field / white typography
2. **Borrowed Land**
3. **Static Social Post**
4. **Crossing** — social interface surrender / fade; leads **directly** into Manifesto
5. **Manifesto** — concludes with **“I'm planting my flag.”** (no separate perceptible room before Portal)
6. **Portal** — NC watercolor monogram threshold (`assets/images/nc-monogram-watercolor.png`); Story Ring is **not** Portal
7. **Emergence** — Geography of Curiosity; night → day → full illumination → entirely white field
8. **Closing PLANT YOUR FLAG** — black typography on white field; **distinct** from opening PLANT YOUR FLAG
9. **Wander** — free exploration of NoelClark.com; does not automatically require another cinematic scene

**Retired from mandatory progression** (archival; may not gate Manifesto):

Memory Field · Journal · Wayback Memory · Typewriter · Memory Cascade · Expanding Room · separate Planting My Flag state

Associated creative material, lines, assets, and prototypes may be retained, reused elsewhere, or removed after review. They must not control Feature 01 progression.

---

## Static Social Post

The social post begins in deliberately familiar borrowed language.

The opening line is:

“There was a time when the internet felt like wandering into someone’s world...”

The glowing circle surrounding the profile photograph is the invitation.

The visitor may accept the invitation or continue reading.

Two approved progression paths exist from the Static Social Post:

1. **Visitor activation** — intentional activation of the invitation begins Crossing immediately.
2. **Idle continuation** — if the visitor does not activate the invitation, Crossing may begin automatically after an approved observation/read interval that preserves time to encounter and read the Social Post while maintaining cinematic forward movement.

Visitor activation always takes precedence. Only one Crossing may begin. Any pending idle continuation must be cancelled once Crossing begins. The exact observation/read interval is **unresolved** and is not locked by this decision.

Nobody misses the complete first-time journey.

---

## Crossing

The Crossing begins when the Static Social Post exit path is satisfied — through intentional visitor activation of the invitation or approved idle continuation.

The social interface surrenders and fades — not the writing.

The visitor is carried directly into the Manifesto.

The glow surrounding the profile photograph completes its role as invitation. It is not Portal.

Crossing engineering: the borrowed social interface dissolves. The Manifesto remains. See **Borrowed Land Lifts Away**.

---

## Memory Field

**Status:** Retired from mandatory Feature 01 Version 1.0 progression.

The following is archival reference only. It must not gate Manifesto or control Feature 01 progression.

The environment after the Crossing was historically remembered NoelClark.com — not present-day NoelClark.com.

The remembered environment was to remain perceptually stable while the visitor read and discovered memory.

Memory Field engineering (archival): full-bleed remembered environment beneath a borrowed veil. See **Borrowed Land Lifts Away** for the current social-to-Manifesto principle.

---

## Journal

**Status:** Retired from mandatory Feature 01 Version 1.0 progression.

The following is archival reference only.

The Journal was historically the voice within remembered NoelClark.com.

Approved opening lines (archival — may be reused elsewhere):

1. “There was a time when the internet felt like wandering into someone’s world...”
2. “NoelClark.com has been my home on the internet since 2010.”
3. “It was just me and my open journal...”

Line 1 may appear on the Static Social Post. The full three-line Journal sequence is not mandatory before Manifesto.

---

## Wayback Memory

**Status:** Retired from mandatory Feature 01 Version 1.0 progression.

The following is archival reference only.

The first Wayback memory asset remains approved for possible reuse:

`assets/images/wayback-01.jpg`

Approved alt text:

“An early NoelClark.com homepage screen from 2012 declaring purpose to honor late father's life and help others.”

Wayback photographs are memory objects — not gallery images, hero images, or decorative illustrations.

---

## Typewriter and Memory Cascade

**Status:** Retired from mandatory Feature 01 Version 1.0 progression.

The following is archival reference only.

The typewriter treatment was reserved for:

“One day I’m writing about grief...”

Memory Cascade imagery (including deer and seemingly unrelated coexistence in remembered-home context) was archival creative material.

**Deer and natural coexistence in the Geography of Curiosity** historically belonged to Emergence in the superseded architecture — not to mandatory pre-Manifesto progression. **Geography of Curiosity** remains a preserved project concept; its **Version 1.0 placement is UNRESOLVED**.

---

## Expansion

**Status:** Retired from mandatory Feature 01 Version 1.0 progression.

Environmental expansion within the remembered environment was archival creative material. It does not control Feature 01 progression.

---

## Manifesto

The Manifesto begins when the social interface surrenders and fades.

It is one continuous editorial composition through the Manifesto conclusion.

The Static Social Post bridge sentence carries the opening line with ellipsis. The revealed declaration continues from the second thought and must not duplicate that opening line in markup.

The Manifesto concludes with the approved locked copy in `MANIFESTO_TREATMENT.md` — Approved Copy (Locked).

The concluding declaration is:

"We learned to build on borrowed land."

"And borrowed land isn't where I want to build everything that matters to me."

"I'm planting my flag."

There is no separate mandatory perceptible visitor room between Manifesto and the entrance (ENTER NOELCLARK.COM).

The period at the end remains punctuation only — not Portal.

See `MANIFESTO_TREATMENT.md` for presentation authority.

---

## Planting My Flag

**Status:** Absorbed into Manifesto conclusion — not a separate mandatory Feature 01 state.

The approved locked copy is in `MANIFESTO_TREATMENT.md` — Approved Copy (Locked).

The concluding declaration is:

"We learned to build on borrowed land."

"And borrowed land isn't where I want to build everything that matters to me."

"I'm planting my flag."

is the **concluding declaration of the Manifesto experience**.

The period remains approved manifesto punctuation.

**Current architecture:** **ENTER NOELCLARK.COM** after the Manifesto is the visitor's actionable threshold directly into the NoelClark.com Homepage — not from the period. See **Monogram-Free Entrance (Version 1.0)**.

**HISTORICAL — SUPERSEDED BY THE MONOGRAM-FREE ENTRANCE:** The final colorful NC monogram after the Manifesto was the visitor's actionable threshold directly into the NoelClark.com Homepage — not from the period.

**HISTORICAL — SUPERSEDED BY `NOELCLARK_PRODUCT_MODEL.md` §14:** Portal passage beginning from the watercolor NC monogram after the Manifesto — not from the period. **Closing PLANT YOUR FLAG** (black typography on the Emergence white field) as a **distinct** invitation from the opening PLANT YOUR FLAG. See **Emergence** (historical).

---

## Portal

**Current architecture:** The entrance is monogram-free — see **Monogram-Free Entrance (Version 1.0)**.

**HISTORICAL — SUPERSEDED BY THE MONOGRAM-FREE ENTRANCE:**

**Former architecture (monogram threshold):** After the Manifesto, the visitor encounters the final colorful NC monogram — Noel's signature. The visitor **clicks** the monogram to enter the NoelClark.com Homepage.

**Former asset rule:** `assets/images/nc-monogram-watercolor.png` — exact file only; no recreation or substitution. (The asset remains in the repository; it is not part of the entrance.)

**Superseded for Portal entry:** The circular form as Portal interaction target and Feature 01 — Portal Flag Decisions below. Story Ring remains part of the continuous social world; it is not the Portal symbol.

### HISTORICAL — SUPERSEDED BY `NOELCLARK_PRODUCT_MODEL.md` §14

The following Portal-as-mandatory-passage material is preserved for audit reference only:

Portal is passage.

It follows the approved Manifesto in the continuous scroll.

The visitor finishes reading the manifesto and encounters the watercolor NC monogram — Noel's signature. **The signature is the Portal symbol.** Portal begins from this mark.

The visitor does not enter present-day NoelClark.com before this passage.

## Feature 01 - Portal Flag Decisions (historical — superseded for Portal entry)

The flag is a real physical object, not merely metaphor, logo, or graphic symbolism.
The flag is a white flag carrying Noèl's existing maker's mark/monogram.
The maker's mark represents continuity with the place that already existed; the flag itself represents the new 2026 decision to consciously claim that place.
The flag is beautifully made and newly raised, not weathered, distressed, antique, or artificially aged.
The declaration does not transform into the flag. The words remain words; the flag remains an object. Their relationship is consequence, not transformation.
The flag is already planted, upright, and flying for the first time when the visitor notices it. The visitor does not witness its planting.
The base of the flagpole is intentionally not shown. The physical ground is intentionally left undefined.
The approved flag appearance is a white moving flag bearing the black maker's mark, mounted on a smooth dark natural-wood pole with refined brass hardware, without distressed or antique treatment.
When attention finds the flag, the remembered world becomes quiet and indistinct, remaining as atmosphere rather than resolving into another identifiable scene.
The flag does not receive a new environment. The visitor's attention changes; the world does not manufacture a new destination around it.
10. The flag does not receive a new scene or destination. The remembered world remains present but relinquishes attention, softening into atmosphere rather than becoming another identifiable environment.
---

## Emergence

**HISTORICAL — SUPERSEDED BY `NOELCLARK_PRODUCT_MODEL.md` §14**

Emergence is **not** a mandatory current Version 1.0 landing stage. The following material is preserved for audit reference only.

**Geography of Curiosity** remains a preserved project concept. Its **Version 1.0 placement is UNRESOLVED**. Emergence does not currently govern Geography placement.

Emergence is arrival into the Geography of Curiosity.

Portal and Emergence are distinct.

**Portal = passage.**

**Emergence = arrival.**

Emergence begins when the world beyond Portal first becomes perceptible.

It owns first light, first perception of the Geography, bounded exploration, meaningful interaction, broadened awareness, the progression from darkness through dawn into daylight, full illumination, the white arrival field, and **PLANT YOUR FLAG** as invitation.

Emergence does not create the Geography as the visitor progresses.

The Geography already exists beyond what the visitor can presently perceive.

Awareness broadens perception of that existing world.

The visitor should feel that they arrived somewhere that existed before they could see it.

---

## Wander

**HISTORICAL — SUPERSEDED BY `NOELCLARK_PRODUCT_MODEL.md` §14**

Wander as the mandatory immediate destination after Feature 01 / Emergence / closing PLANT YOUR FLAG is superseded. The current immediate destination after the visitor selects **ENTER NOELCLARK.COM** is the **NoelClark.com Homepage**.

The following material is preserved for audit reference only:

Wander begins after Feature 01 Arrival completes — after Emergence and the closing PLANT YOUR FLAG handoff.

The visitor is free to explore NoelClark.com.

Wander does not automatically require another cinematic scene.

The website has finished leading.

Navigation's emotional role belongs to Wander even though navigation is physically available from initial arrival onward.

**Note:** Navigation **presence** (upper-right, from initial arrival onward) is governed by `PORTAL_TREATMENT.md` Part Two and the Continuous Experience Architecture decision below.

---

## Continuous Experience Architecture (Version 1.0)

**Status:** Governing continuous-experience mechanics through the entrance (ENTER NOELCLARK.COM) — landing sequence per **`NOELCLARK_PRODUCT_MODEL.md` §14** as modified by the **Monogram-Free Entrance (Version 1.0)** decision
**Scope:** Flow and sequence through the entrance; approved visuals remain intact unless separately amended

This section records the approved Version 1.0 Continuous Experience architecture through the entrance. It supersedes any earlier mandatory Memory Field → Journal → … → Manifesto progression.

### Current visitor spine (through Homepage threshold)

```
PLANT YOUR FLAG
  ↓
Social-media remembered-world experience
  ↓
Manifesto (concludes with “I'm planting my flag.”)
  ↓
ENTER NOELCLARK.COM
  ↓
NoelClark.com Homepage
```

**Crossing** is the approved social-interface-surrender transition into Manifesto, as defined in the dedicated **Crossing** section below.

There are no page transitions anywhere in this sequence through the entrance.

**HISTORICAL — SUPERSEDED BY THE MONOGRAM-FREE ENTRANCE:** The prior spine placed "Final colorful NC monogram → Visitor clicks monogram" between the Manifesto and the Homepage.

### HISTORICAL — SUPERSEDED BY `NOELCLARK_PRODUCT_MODEL.md` §14

The following earlier mandatory continuation is preserved for audit reference only:

```
PLANT YOUR FLAG
  ↓
Borrowed Land
  ↓
Static Social Post
  ↓
Crossing (social interface surrender / fade)
  ↓
Manifesto (concludes with “I'm planting my flag.”)
  ↓
Portal (NC watercolor monogram)
  ↓
Emergence / Geography of Curiosity (night → day → white field)
  ↓
Closing PLANT YOUR FLAG (black on white — distinct from opening)
  ↓
Wander
```

### Production baseline — Manifesto

The current approved Manifesto presentation is the production baseline.

Preserve exactly:

- typography, font, font sizes
- spacing, margins
- manifesto copy
- black background
- hierarchy, composition, pacing
- approved visual appearance

### Continuous scroll — no page transitions

Hero, remembered social world, Manifesto, and the entrance (ENTER NOELCLARK.COM) belong to **one continuous scrolling experience** through the landing sequence without perceptible layout resets.

### Story Ring

The Story Ring is part of the continuous social world. It is the invitation — **not** Portal.

The social world continues naturally until the visitor activates the invitation or approved idle continuation begins Crossing.

### Transition into the Manifesto

Initiated after intentional visitor activation of the invitation or approved idle continuation from the Static Social Post. Both paths use the same authoritative Crossing entry. Exact idle interval: **unresolved**.

When triggered:

- The social-media **interface** begins dissolving — not the words
- Avatars, notifications, reactions, buttons, cards, interface chrome, floating UI dissolve
- The social world quietly dies
- The Manifesto remains
- The visitor realizes the words were always the point

In Version 1.0 the social interface offers only Like and Save (Comments removed). The dissolve and Crossing behavior are unchanged, including the existing Like and Save fade timings.

#### V1 social interactions and infrastructure (permanent)

- Like and Save are the only homepage social interactions in V1. Comments are completely removed from V1.
- Like and Save are global, cumulative WordPress-backed totals (`wp_options`, via the existing `noelclark/v1/social` REST implementation).
- Each reaction may succeed at most once per page visit. One successful Like adds exactly 1 to Likes; one successful Save adds exactly 1 to Saves. There is no Unlike or Unsave.
- After a successful Like, further Like clicks during that page visit do nothing and send no additional request; the same applies to Save. A request already in flight also blocks further clicks on that reaction.
- After success the Like heart stays red and the Save bookmark stays gold for that page visit.
- A failed request rolls back and may be retried. A genuine reload or new page visit resets eligibility. Back/forward cache restoration may preserve the existing in-memory page-visit state.
- No cookies, localStorage, sessionStorage, visitor IDs, IP tracking, fingerprinting, or other persistent visitor identity for reaction eligibility.
- Approved animation, pacing, Like/Save dissolve timings, and Crossing behavior remain unchanged.
- Production WP Engine has a platform-level cache exclusion for `/wp-json/noelclark/v1/social`, required so live global totals are not served stale (verified 2026-10-12/13: `cache-control: no-store`, `x-pass-why: custom-path`, `cf-cache-status: BYPASS`). This exclusion is Production-specific. Removing it is a regression risk.

### Final NC monogram (HISTORICAL — SUPERSEDED BY THE MONOGRAM-FREE ENTRANCE)

The entrance is now monogram-free; see **Monogram-Free Entrance (Version 1.0)**. The following former decision is preserved for audit reference only.

**Asset:** `assets/images/nc-monogram-watercolor.png`

- Use this exact uploaded asset
- Do not recreate, redraw, restyle, or substitute

The visitor finishes reading the Manifesto. The **final object they encounter** in the landing sequence is the watercolor NC monogram — Noel's signature. The visitor **clicks** the monogram to enter the NoelClark.com Homepage.

The period after “I'm planting my flag.” remains punctuation only.

**HISTORICAL — SUPERSEDED BY `NOELCLARK_PRODUCT_MODEL.md` §14:** In the superseded architecture, **the signature became the Portal.** Portal began from this mark. See **Portal** (historical).

### Emergence and closing PLANT YOUR FLAG

**HISTORICAL — SUPERSEDED BY `NOELCLARK_PRODUCT_MODEL.md` §14**

The following material is preserved for audit reference only. There is **no** second/closing **PLANT YOUR FLAG** after the entrance in the current Version 1.0 landing sequence.

Emergence first reveals the Geography of Curiosity after Portal passage.

Emergence progresses from night through dawn into daylight and full illumination until the scene completes into an **entirely white field**.

**Closing PLANT YOUR FLAG** appears in black typography on that white field. It is **distinct** from the opening PLANT YOUR FLAG.

See `EMERGENCE_TREATMENT.md` for historical creative reference.

### Navigation (unchanged from Part Two)

Navigation is globally available from initial arrival onward.

Upper-right. Subtle. No attention-seeking animation, glow, pulse, or visual competition. Visitors may leave at any time.

Feature 01 states do not own navigation visibility.

### Do not change (unless required for this flow)

Do not redesign Hero, Story Ring, Manifesto, or the entrance (ENTER NOELCLARK.COM). Do not change spacing, typography, colors, or approved composition unless separately approved.

---

## Permanent Architectural Order

The following relationships are resolved for Version 1.0 landing through the Homepage threshold:

* Social interface surrender leads **directly** into Manifesto.
* **“I'm planting my flag.”** is the Manifesto conclusion — not a separate mandatory room or state.
* Manifesto precedes the entrance (ENTER NOELCLARK.COM).
* The entrance is monogram-free; the visitor selects **ENTER NOELCLARK.COM** to enter the NoelClark.com Homepage.
* The Story Ring is **not** the entrance threshold.
* The period is punctuation only — **not** Portal.
* Hero → social world → Manifesto → entrance is one continuous scroll through the landing sequence — no page transitions.
* There is **no** second/closing **PLANT YOUR FLAG** after the entrance in the current Version 1.0 landing sequence.
* *Historical — superseded by the monogram-free entrance:* Manifesto preceded the final colorful NC monogram; the watercolor NC monogram (`assets/images/nc-monogram-watercolor.png`) was the final landing signature, clicked to enter the Homepage.
* Navigation is globally available from initial arrival onward (per `PORTAL_TREATMENT.md` Part Two).
* Memory Field, Journal, Wayback Memory, Typewriter, Memory Cascade, Expanding Room, and separate Planting My Flag state are **retired from mandatory Feature 01 progression** (archival only).

**HISTORICAL — SUPERSEDED BY `NOELCLARK_PRODUCT_MODEL.md` §14**

The following post-Manifesto relationships belonged to the superseded mandatory continuation only:

* Manifesto preceded Portal.
* The watercolor NC monogram was the Portal symbol.
* Portal was passage; Emergence was arrival into the Geography of Curiosity.
* Deer and natural coexistence belonged to Emergence / Geography — not mandatory pre-Manifesto progression.
* Emergence: night → day → entirely white field → closing PLANT YOUR FLAG.
* Opening PLANT YOUR FLAG and closing PLANT YOUR FLAG were **distinct**.
* Wander followed Arrival; it did not automatically require another cinematic scene.
* Hero → social world → Manifesto → Portal → Emergence → closing PLANT YOUR FLAG → Wander was one continuous scroll — no page transitions.


---

## Mail Room private editorial Themes (December 11, 2026)

**Status:** Owner-approved administrative product decisions; Development owner-verified.

Private editorial Themes are administrative labels for organizing correspondence. They describe letters and experiences — not people.

### Boundaries

- Themes are **private editorial metadata only**. They must never appear as public tags, feeds, REST fields, or visitor-facing UI.
- Theme storage is **feature-scoped** and independent of the main Mail Room schema version. Main schema remains **4** unless separately authorized.
- Active Submission Terms remain **prod1**. Prod5 remains parked pending legal review. Schema-5 work remains parked.
- All sharing permissions (RED / YELLOW / GREEN) may receive Themes.

### Letter-detail administrative hierarchy

Owner-approved order for the private letter-detail screen:

1. Original correspondence and essential permission context.
2. Active editorial workspace (including Themes and private notes).
3. Letter-specific information and history.
4. Collapsible Sharing reference (collapsed by default).

Do not reopen this hierarchy without new owner authorization. This is not a visitor-facing redesign.

### Themes management interface

Owner-approved / owner-verified management list: **Theme · Letters · Manage**.

When **Edit** is expanded:

1. **New Name:** standard-height input + **Save**.
2. **Combine** — `Combine [source] With:` destination dropdown; named confirmation; **Combine** / **Cancel**.

Combining uses transactional soft consolidation: destination remains active; source is soft-merged; letter associations are preserved; no letters are deleted.

### Deferred

The minor administrative preview **white-arrow** defect remains deferred cosmetic/UX polish — **not** a launch blocker. The separately verified preview scroll unlock must be preserved. Do not reopen approved Themes hierarchy or management decisions without new owner authorization.

### Verification boundaries

Owner browser verification on Development covers create/assign/persist/inbox filter/management/combine. Offline suites cover syntax/static/contract only. Neither claims exhaustive private free-text search coverage nor comprehensive WP/MySQL database-integrity proof.

## Two Doors direct homepage entrance (December 12, 2026)

**Status:** Owner-approved entrance direction; **Development runtime deployed**; **owner browser verification complete** (all five checks passed; homepage appearance and functionality approved on Development). Stamp `two-doors-entrance-dev-deploy-20261212T100856Z`. Interim `?replay=1` preservation of former sequence. **Repository reconciliation prepared** (entrance-only inclusion; publication drift excluded from commit scope). **No commit/push yet.** No Staging/Production.

**Terminology:** “Two Doors of Curiosity” is **internal engineering/authority terminology** only. It must not appear in public headings, navigation, metadata, taglines, or explanatory copy. Public Homepage wording from this decision is superseded by **Homepage creative redesign (December 18, 2026)**; the direct-entrance architecture remains.

### Owner-approved entrance direction

- NoelClark.com opens **directly** to the existing homepage for first-time and returning visitors.
- No mandatory Plant Your Flag, social-media presentation, manifesto, ENTER action, splash, or cinematic gateway precedes the Homepage.
- The Mail Room and Personal Seal, P.S. remain the two primary destinations.
- Home returns to the beginning of the Homepage (clean `/`; `/#home-doors` remains compatible).
- Homepage remains available without JavaScript; approved composition preserved.
- The former Plant Your Flag experience becomes independently accessible once its separate creative/architectural treatment is finalized.

### Interim technical implementation (not permanent nav)

- Former scenes 01–02 remain in `front-page.php` and are reachable only via temporary `?replay=1` (and existing Replay presentation links that use it).
- Replay is **not** approved as permanent public navigation and is **non-indexable** (`noindex`) as an alternate of the root URL.
- No new standalone route, title, or nav destination was created.
- Existing Like and Save totals / REST semantics preserved (no reset).
- Development HTML cache isolation verified (`private` / non-cacheable page responses; home vs replay body classes correct both request orders).
- **Production cache isolation remains outstanding** (no Production deploy; no cache configuration changes).

### Unresolved standalone creative decisions

- Public title, URL/slug, and navigation placement for the optional experience.
- Typography, vocabulary, animation, and final visual treatment (including black/handwritten “IS HUMAN.” exploration).
- When to implement the December 11, 2026 manifesto as live copy.
- Do **not** promote exploratory creative summaries to approved project authority.

### December 11, 2026 manifesto — approved copy, not implemented

Preserve exactly (including punctuation and the P.S. closing) for future authorized implementation:

What’s funny about life is how connected we all are. And yet, as connected as we’ve become through advancements in technology, connection sometimes feels more elusive than ever. We are socially connected through platforms filled with bots and algorithms curating our experiences.

The power of connection is in our hands, and it’s always been there. In the smile of a stranger, in the random encounter that changes your whole day, in the words of a hopeful young person written centuries ago…

We are all experiences of each other. We experience life individually, yet we are part of one another’s experiences. We don’t even have to meet to recognize something of ourselves in one another. There is recognition across lives, across cultures, across time.

P.S. Curiosity is human. Explore frequently. You never know when you may see yourself in someone else.

### Historical / superseded

Mandatory Flag → social → manifesto → ENTER → Homepage as the **required public entrance** is superseded. Retain audit references in Product Model §14 historical notes and prior handoff docs without treating them as current entrance requirements.

---

## Mail Room / site SEO metadata foundation (December 12, 2026)

**Status:** Owner-approved editorial descriptions + automation default; **Development runtime deployed and verified** (foundation stamp `seo-foundation-dev-deploy-20261212T092522Z`; canonical/`og:url` refinement stamp `seo-canonical-og-dev-deploy-20261212T093936Z`). Offline suite **120 PASS**; Dev runtime checks **16 PASS**. **Repository reconciliation prepared** (SEO-only inclusion; no commit/push in this assignment). No Staging/Production deploy. No Production indexing activation.

**Entrance note:** See **Two Doors direct homepage entrance (December 12, 2026)** above. Root document/social title is **NoelClark.com** (no duplicated site name); homepage description unchanged.

### Website-wide automated metadata architecture

Theme-owned generator in `inc/seo.php`, required from `functions.php`. Legacy per-page title/description emitters removed from `inc/enqueue.php` so one module owns:

- Document titles (approved parts; WP Engine tagline stripped)
- Meta descriptions
- Canonical URLs (`home_url()` / permalinks — environment-specific, never hard-coded Production hosts)
- Open Graph + Twitter card tags
- Person + WebSite JSON-LD (not Organization)
- Nonproduction indexing / sitemap guards
- Jetpack Open Graph suppression via `jetpack_enable_open_graph → false` (plugin remains installed)

**Automation is the default** for future eligible public content. The owner is not required to write routine per-work SEO fields. Public P.S. catalog summaries and safe image fallbacks are used. Protected, private editorial, member-only, and unpublished material must never feed public metadata, image fallbacks, or structured data.

### Owner-approved destination descriptions (Dec 12, 2026)

Use these strings exactly for search and social description fields:

- **Homepage:** A living investigation of being human through curiosity, correspondence and creative work by Noèl Clark.
- **The Mail Room:** Explore correspondence from the past and present. Discover the experiences, thoughts and observations that connect us across lives and time.
- **Personal Seal, P.S.:** The writing, music and art of Noèl Clark, connected by curiosity and the experiences of being human.
- **Writing:** Essays, letters and reflections by Noèl Clark.
- **Music:** Original music by Noèl Clark.
- **Art:** Visual art, photography and film by Noèl Clark.
- **About Noèl Clark:** Multidisciplinary artist and creator of NoelClark.com, exploring the human experience through correspondence, writing, music and art.

Previously approved descriptions **preserved** unchanged:

- **John Clark:** John Clark — journalist, educator, father, and one of the smartest people Noèl Clark has ever known.
- **Return to Nature:** Return to Nature by Noèl Clark — a journey through traumatic loss and chronic illness, and the empowering magic of nature.
- **Contact:** General inquiries for Noèl Clark and NoelClark.com — press, collaborations, speaking, rights, and website questions.

### Public creative works

Eligible individual public P.S. works receive independent canonical URLs, automatic descriptions/images from the public catalog (with monogram fallback), and sitemap eligibility when public. Members-only catalog entries are noindex and sitemap-excluded (offline fixture verified; no live members public route on Dev as of Dec 12).

### Mail Room and private correspondence

Mail Room SEO is **page-level** only. `?letter=` deep links keep canonical `/mail-room/`, share the Mail Room description, and do not expose letter body, private notes, themes, association tokens, or protected identities through metadata.

### Homepage canonical and P.S. medium Open Graph

- Homepage emits exactly one `<link rel="canonical">` via theme `home_url('/')` (core `rel_canonical` suppressed on the front-page experience only).
- P.S. medium query URLs: **search canonical = `/ps/`** (out of XML sitemap); **`og:url` = stable `/ps/?medium=writing|music|art`** via environment `home_url()`. Invalid medium values and tracking parameters are excluded from Open Graph identity.

### Development verification (Dec 12, 2026)

| Layer | Result |
|---|---|
| Offline SEO suite | **120 PASS / 0 FAIL** |
| Dev runtime (Basic Auth HTML/HTTP) | **16 PASS** including homepage canonical, medium canonical/`og:url` separation, approved copy, work canonicals, auth/robots/sitemap, Mail Room letter privacy |
| Protected / members boundaries | **Offline fixtures** (+ Dev 404 for `/ps/lavender-nostalgia/`); not a live members-page HTTP meta proof |
| External social-platform previews | **Not tested** |
| Production Jetpack coexistence | Coded filter only — **outstanding** on Production |
| Production indexing activation | **Requires separate launch authorization** |

### Deferred enhancements

- Individual letter search-engine discovery and sharing previews (pending owner approval; post-V1 proposal).
- Dedicated landscape social-sharing asset.

### Repository reconciliation note

Proposed SEO commit isolates SEO-only deltas from `f72a37e`. Development runtime `functions.php` / `enqueue.php` also contain **pre-existing publication** requires/localize not present at the repository baseline; that drift is **documented and excluded** from the SEO commit scope.

## Mail Room approved room and 21-scene rotation (December 16, 2026)

**Status:** Implemented locally from the recovered approved assets. Not deployed. Commit and push withheld pending owner visual review.

- `TMR_Approved.jpg` is the creative authority for the Mail Room environment.
- The active rotation is the 21 approved scenes: contact-sheet photographs 04, 05, 07, 08, 11, 12, 14, 15, 23, 24, 30, 31, 32, and 33, plus the seven newly approved photographs.
- The other 20 original scenery files remain in the repository and stay disabled.
- A previously saved scenery option cannot re-enable an excluded scene.
- Season tags describe photographs and do not restrict visitor rotation.
- Snowy city sunrise is the initial review scene.
- Contemporary C1 Caveat recipient treatment remains retired. Former C1 letters use the C3 Playfair Display treatment.

## Mail Room concealed supports (December 17, 2026)

**Status:** Owner-approved display direction. Implemented locally only. Not deployed. Commit and push withheld pending owner visual review. Schema 5 unchanged. Terms remain prod1. Prod5 remains parked.

- Concealed supports supersede the acrylic holder on every screen size. The December 16 acrylic-holder decision remains the historical record of that earlier approval.
- Correspondence stands on the desk. No visible holder, divider, lip, rail, groove, bracket, or stand is rendered.
- Desktop continues to use the corrected integrated landscape room. Tablet and mobile portrait use the dedicated concealed-support plates.
- Approved envelope geometry, typography, stamps, scenery rotation, letter opening, and discovery controls are unchanged in authority.
- `docs/MAIL_ROOM_PORTRAIT_ASSET_SPEC.md` remains the earlier portrait production specification. Its acrylic-holder requirements are superseded by this decision.

## Homepage creative redesign (December 18, 2026)

**Status:** Owner-directed. Implemented locally and deployed to Development only. Commit and push withheld pending owner review.

**Versioned authority:** `docs/homepage-creative-authority-2026-12-18/` (`homepage-reference.png`, supplied room artwork, and README).

- The Homepage follows the supplied editorial composition from `homepage-reference.png`.
- Homepage artwork uses the supplied `mail-room-homepage.png` and `personal-seal-homepage.png` without regeneration or reinterpretation.
- Both room images and their entry links are actionable and equal in visual importance.
- Oversized NC monogram, paint splash, “A NEW KIND OF FOLLOW.”, “TWO DOORS. TWO KINDS OF CURIOSITY.”, superseded room descriptions, and “Sealed with a P.S.” are removed from the Homepage.
- Established brand fonts, colors, navigation, destinations strip, footer, routing, access controls, Mail Room / P.S. interiors, and Philosophy / former entrance (`?replay=1`) remain unchanged.
- Earlier Homepage-specific visual/copy requirements that conflict with this package are superseded. Historical records remain for audit.

### Homepage copy and tablet navigation refinement (same authority day)

**Status:** Owner-directed refinement after Development screenshot review. Development-only. No commit/push.

- Opening copy is exactly: “People in their own words.” / “P.S. There's art, too.” as two distinct lines, with the second as a visual postscript.
- Mail Room blurb: “A curated collection of historical and contemporary correspondence.”
- Personal Seal blurb: “Art has always been a response to and reflection of the human experience. P.S. is my response and reflection.” (Supersedes the longer “draws inspiration from correspondence…” wording from the same-day refinement.)
- The earlier December 18 long curated opening statement and the interim room blurbs from that package are superseded.
- Opening typography stays conversational within existing brand fonts; it must not overwhelm the room entries.
- Homepage header uses the compact MENU treatment when the full desktop link row cannot fit comfortably (tablet / mid widths), instead of wrapping Replay/Membership awkwardly. Mail Room page chrome is unchanged.
- Transient Development HTTP 429 after Homepage→Mail Room was investigated: Cloudflare challenge mitigation on Development, amplified by a temporary cache-busted retry helper.
- Owner-authorized frontend fix: remove that retry helper; lazy-hydrate offscreen postage; keep shared asset caching. Artwork unchanged. Remaining Cloudflare challenges on Development are a hosting-review item, not a further theme retry layer.

## Evening visual refinements before private sharing (December 18, 2026)

**Status:** Owner-directed. Implemented locally and deployed to Development only. Commit and push withheld. No Staging/Production. Homepage and Mail Room creative/optimization assignments not reopened.

### P.S. public highlighter — temporary public off

- Public-facing highlighter control and visitor highlighting/notes UI are **temporarily disabled** via `noelclark_v1_ps_highlights_public_ui_enabled()` returning `false`.
- Existing code, stored highlights, notes, database records, REST routes, and administrative functionality remain intact. Re-enable by returning the gate to `true` (and redeploying if needed).
- Normal browser text selection, interactive pull quotes, and the P.S. supplemental icon strip are not part of this disablement.

### P.S. landing full-bleed discovery/content

- The black discovery and content listing section under the P.S. hero extends **edge to edge** (no white side gutters) through the listing until the shared footer.
- Internal content margins and readable measures remain on the inner layout. Hero artwork, category navigation, search, Explore, alternating listings, typography, brand colors, and shared white header/footer are preserved. Not a redesign.

### P.S. essay header chrome removed (same evening)

- Writing essays no longer show the redundant pre-title lines **Personal Seal, P.S.** / **Writing** / **Noèl Clark**.
- Applies to the Open Journal template and the editor-hosted Writing Essay template. Essay titles begin the content. Site header navigation is unchanged.
- The thick editorial horizontal rule remains (rule-only strip). Underlying SEO/author/category classification is unchanged. P.S. landing category labels are unchanged.

### Open Journal writing styles must load when highlighter is off

- Temporary public highlighter deactivation must **not** skip Phase A writing fonts/CSS for Returning to the Open Journal.
- Writing chrome enqueue is independent of highlighter asset enqueue. Highlighter CSS/JS stay gated behind the public UI flag.

### Return to Nature opening typography and spacing

- “Life is a magical adventure.” must show the full word **magical** without clipping at desktop, tablet, and mobile.
- Excess vertical space between the opening composition and the colorful gateway blocks is reduced while preserving portrait, italic style, pink period, blocks, copy, and destinations.
- Does not alter the About page or restore its removed opening portrait.

### Organic B / Replay (same evening scope)

- Organic B: finish only if substantially complete; otherwise stop and report. Formal sign-off and owner device/auth save-reopen checks may remain. Temporary Organic B test page must not be deleted in this assignment.
- Replay: **assessment only**. Recover approved Feature 01 / Two Doors interim (`?replay=1`) authority; compare to current; report effort. Do not modify Replay until owner reviews. Preserve entry/session behavior, Philosophy experience, social counters, and replay routing.

## Organic B formal approval (December 18, 2026)

**Status:** Implemented on Development; offline suite **222 PASS**; **owner-verified**; **formally approved**. Temporary Development test page removed. Secured on GitHub `development/v1` in the December 18, 2026 V1 baseline consolidation. No Staging/Production. Do not reopen or redesign.

### Locked experience (preserve)

- Centered P.S. end-of-piece supplemental icon strip (Organic B).
- Approved icon treatments, curves, spacing, glow and lift interactions, and responsive behavior.
- Editable supplemental titles and URLs via existing WordPress authoring controls.
- Hide when no supplemental content is assigned.

### Owner verification completed

Owner confirmed all outstanding manual tests passed, including behaviors previously deferred to physical device and authenticated authoring (touch, authoring add/edit/remove, save/reopen, smaller icon combinations, empty assignment).

### Temporary test page

- Page “Organic B Dev Test — DELETE ME” (`/organic-b-dev-test-delete-me/`, former ID 41) was Development-only scaffolding and is **removed**.
- Reusable Organic B implementation, authoring functionality, and existing P.S. published content remain.

## V1 Development baseline consolidation (December 18, 2026)

**Status:** Owner-authorized. Accumulated approved V1 implementation and documentation committed and pushed to `origin/development/v1`. Not a feature activation, Staging/Production deploy, or `main` merge.

Secures Mail Room, Homepage/About, P.S./Return to Nature evening refinements, Organic B formal closure records, and authority documentation. Replay/Philosophy interim behavior preserved without redesign. Public highlighter remains temporarily disabled. Cloudflare Development residual and standalone Replay remain deferred.

## Opened-letter page counter and About portrait (December 17, 2026)

**Status:** Owner-directed. Implemented and Development-deployed; secured on `development/v1` in the December 18, 2026 consolidation.

- Opened Contemporary and Historical letters no longer show a visible page counter, including `01/01` and equivalent page counts. Continuous scrolling makes that indicator unnecessary.
- The date, decorative horizontal rule, approved typography, gradient accents, paper textures, letter content, and continuous scrolling remain. Spacing previously reserved for the counter is removed.
- Any earlier requirement to show a page count on an opened letter is superseded by this decision.
- The large portrait photograph at the beginning of the About page is removed. It is not replaced by another photograph, placeholder, or graphic.
- The empty portrait container and the spacing reserved for that photograph are removed so the remaining About content begins naturally. The roles line, biography, later photographs, and interactions remain.
- The original portrait image asset stays in the media library and theme files. It is no longer displayed on the About page.
- Any earlier requirement that the About page open with that portrait is superseded by this decision.

