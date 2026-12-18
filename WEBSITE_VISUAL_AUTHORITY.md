# WEBSITE VISUAL AUTHORITY

**Status:** APPROVED — LOCKED  
**Document:** `WEBSITE_VISUAL_AUTHORITY.md`  
**Purpose:** Governing visual authority for the approved Version 1 high-fidelity website design

---

## 1. AUTHORITY RELATIONSHIP

This document governs the approved high-fidelity visual composition and visual direction represented by the locked mockup.

It does **not** silently amend any higher or peer authority.

Authority hierarchy:

1. **`NOELCLARK_PRODUCT_MODEL.md`** governs **what the product is** — product architecture, rooms, routing, membership and access structure, correspondence and submission rules, landing product relationship, and product-level unresolved questions.

2. **`css/SITE_INTERACTION_LANGUAGE.md`** governs **universal interaction philosophy** — motion purpose, discovery behavior, curiosity-before-explanation, and site-wide experiential interaction language within the Product Model architecture.

3. **`DESIGN_SYSTEM.md`** governs **global brand and design-system principles and tokens**, although portions of that document still require later reconciliation with this authority.

4. **`WEBSITE_VISUAL_AUTHORITY.md`** governs the **approved high-fidelity visual composition and visual direction** represented by the locked mockup referenced in §2.

5. **Room-specific treatments** govern room-specific creative and experiential behavior where they do not conflict with higher authority.

6. **Engineering** must faithfully implement these authorities and may not invent new product or visual decisions.

If this document and a higher authority genuinely conflict, **record the conflict** rather than silently resolving it in implementation.

This document must not override, redefine, expand, or silently resolve anything governed or deliberately left unresolved by the Product Model or Site Interaction Language.

---

## 2. APPROVED MOCKUP REFERENCE

**Locked source image:**

`assets/design/noelclark-website-approved-v1.png`

This image is an **authority artifact**, not merely inspiration.

Rules for this artifact:

- It must **not** be cropped, recolored, regenerated, overwritten, or otherwise altered as a way of changing the approved design.
- If a future visual direction is explicitly approved, **preserve this v1 image** and add a separately versioned authority artifact unless the human owner explicitly directs otherwise.
- Implementation should reproduce the approved visual language and composition faithfully while allowing necessary responsive adaptation, accessibility, performance engineering, and implementation corrections.
- Responsive adaptation is **not** permission to redesign the experience.

This mockup governs visual composition and visual direction for:

1. NoelClark.com Homepage
2. The Mail Room browse/archive interface
3. Individual Mail Room correspondence detail

---

## 3. GLOBAL APPROVED VISUAL DIRECTION

The following global visual direction is **approved** for Version 1:

- Contemporary rather than vintage, antique, archival-museum, or period-room design.
- Bright white and black foundation.
- Controlled high-energy use of brand color as punctuation:
  - purple `#A21EFF`
  - pink `#FF2D78`
  - turquoise `#00BFBF`
  - yellow `#FFEE08`
- **Balgin** is the approved major display/headline voice.
- **Bebas Neue** is the approved subheading/label/emphasis voice.
- Exact readable body typeface remains an implementation/design-system decision unless already governed elsewhere.
- Large expressive NC monogram.
- Paint/ink gestures coexist with disciplined digital structure.
- Clean digital architecture + human marks + physical artifacts.
- Historical correspondence may visibly carry age.
- The NoelClark.com interface itself must remain contemporary.

**Governing principle:**

> **The age belongs to the artifact, not the interface.**

A historical letter may look historical.

NoelClark.com itself remains contemporary.

---

## 4. HOMEPAGE — APPROVED VISUAL COMPOSITION

**December 18, 2026 update:** Homepage composition and copy are now governed by `docs/homepage-creative-authority-2026-12-18/`. The monogram/paint-splash hero and superseded slogans listed historically below are no longer current Homepage requirements.

The earlier approved Homepage visual direction visible in the locked mockup included:

- **NOELCLARK.COM** identity at upper left.
- Primary navigation includes:
  - **THE MAIL ROOM**
  - **P.S.**
  - **ABOUT**
  - **JOHN CLARK**
  - **CONTACT**
- Membership/access is visible but secondary.
- Large editorial statement/display area.
- Two dominant primary destination doors:
  - **THE MAIL ROOM**
  - **PERSONAL SEAL, P.S.**
- The Mail Room is represented by concentrated purple field/envelope language.
- Personal Seal, P.S. is represented by concentrated hot-pink field/P.S. object language.
- The two doors are peers but do **not** need to be mechanically identical.
- A black anchoring footer/utility region completes the page.
- Overall page rhythm:
  - white editorial/hero field
  - → concentrated two-door destination field
  - → black anchoring footer/utility field
- The concentrated two-door destination field contains the peer Mail Room and Personal Seal, P.S. visual territories, including the approved purple and hot-pink language.

**Important:** The exact generated slogan/editorial copy visible in the mockup is **not** automatically approved merely because it appears in the image.

Exact Homepage visual composition details beyond this approved direction remain subject to faithful implementation of the mockup, responsive adaptation, and higher product/editorial authority where applicable.

---

## 5. MAIL ROOM BROWSE / ARCHIVE — APPROVED VISUAL DIRECTION

The approved Mail Room browse/archive visual direction includes:

- A **contemporary digital archive**, **not** a literal-room simulation.
- **THE MAIL ROOM** receives strong purple visual identity.
- Contemporary interface surrounds tactile correspondence artifacts.
- Historical artifacts may retain their actual age and material character.
- Contemporary correspondence must **not** be artificially aged.
- Browse/filter behavior is visually approved **in principle**.
- Exact filter taxonomy remains **unresolved**.
- Artifact-forward cards.
- Metadata is restrained and subordinate to the artifact.
- A visible **Write to Mail Room** affordance belongs in the experience.
- The archive should feel designed and alive without becoming a museum exhibit.

---

## 6. INDIVIDUAL CORRESPONDENCE DETAIL — APPROVED VISUAL DIRECTION

The approved correspondence-detail visual direction includes:

- The correspondence **artifact dominates**.
- Interface **recedes** around the artifact.
- Metadata is quiet and secondary.
- **Artifact-first, database-second.**
- A separate connection to Personal Seal, P.S. may appear when a real connection exists.
- **Zero connections is valid.**
- A **Write to Mail Room** affordance may remain available without becoming a conversion funnel.
- Historical source/archive/rights information required by the Product Model remains compatible with this visual direction.

---

## 7. APPROVED-VS-PLACEHOLDER BOUNDARY

The human owner approved the **visual design and composition** represented by the locked mockup.

The following elements visible in the generated mockup are **not** automatically locked merely because ImageGen rendered them:

- sample correspondence
- sample sender names
- sample dates
- sample locations
- generated handwriting
- exact homepage slogans/editorial copy
- exact room explanatory copy
- exact filter taxonomy
- exact number of archive cards
- **SAVE LETTER**
- exact connection counts
- exact membership wording
- social-media platform icons
- footer legal links
- generated photographic/artifact assets
- pagination behavior
- hover behavior
- responsive behavior
- exact pixel measurements

These remain subject to their governing product, editorial, and engineering decisions.

Do **not** treat generated placeholder content as factual NoelClark.com content.

Do **not** promote ImageGen placeholder content into product, editorial, or correspondence authority.

---

## 8. LANDING / HOMEPAGE HANDOFF

This visual authority applies to the NoelClark.com Homepage as the **immediate public entrance** (internal engineering name: Two Doors of Curiosity — not public copy).

Per the amended **`NOELCLARK_PRODUCT_MODEL.md`** §14 (December 12, 2026):

- The Homepage is the default root experience — not a post-landing destination.
- The Mail Room and Personal Seal, P.S. are **primary Homepage destinations**.
- They are **not** additional mandatory landing chapters.
- No mandatory introductory Flag / social / manifesto / ENTER sequence precedes the Homepage.
- The former landing sequence may persist as an optional separately accessible experience once its title, URL, and treatment are resolved; interim technical replay access is not permanent navigation.

Do **not** introduce Portal, Emergence, Geography of Curiosity, Wander, or another mandatory transition before the Homepage within the scope of this visual authority.

---

## 9. DELIBERATE NON-GOVERNANCE

This document does **not** decide:

- exact responsive breakpoints
- exact pixel dimensions
- exact animation timings
- exact hover behavior
- exact archive taxonomy
- exact membership copy
- exact homepage editorial copy
- exact body font if unresolved
- exact implementation technology
- new navigation destinations
- new rooms
- a third equal room
- new product features

Those matters remain governed or unresolved elsewhere.

---

## 10. DOCUMENT STATUS

## Homepage creative redesign (December 18, 2026)

Owner-directed Homepage creative authority is versioned at `docs/homepage-creative-authority-2026-12-18/`.

`homepage-reference.png` governs Homepage composition for this redesign. The supplied `mail-room-homepage.png` and `personal-seal-homepage.png` are the only Homepage room artworks for this assignment and must not be regenerated or reinterpreted.

Current Homepage public copy is the later same-day owner refinement recorded in that authority README: “People in their own words.” / “P.S. There's art, too.” and the refined Mail Room / Personal Seal blurbs. The longer curated opening statement from the initial December 18 package is superseded.

This authority supersedes earlier Homepage-specific requirements for the oversized NC monogram, paint splash hero, “A NEW KIND OF FOLLOW.”, “TWO DOORS. TWO KINDS OF CURIOSITY.”, superseded Homepage room descriptions, and “Sealed with a P.S.” Homepage tagline. Sections above that describe those earlier Homepage treatments remain historical. Mail Room interiors, Personal Seal interiors, and the Philosophy / former entrance experience are outside this Homepage redesign.

## Opened letters and About opening (December 17, 2026)

The owner directed two visual changes after iPhone testing of Development. These decisions supersede any earlier requirement to show a page counter on an opened letter, and any earlier requirement that the About page open with the large portrait of Noèl Clark.

Opened Contemporary and Historical letters do not show `01/01` or any equivalent page count. The date, decorative horizontal rule, approved typography, gradient accents, paper textures, letter content, and continuous scrolling remain.

The About page no longer begins with the large portrait photograph. The photograph is not replaced. The remaining About content, including the roles line, later photographs, and interactions, stays. The original image asset is retained and is not deleted.

## Mail Room environment note (December 16, 2026)

The later owner-approved Mail Room environment is `TMR_Approved.jpg`. That room reference governs the local stage implementation: industrial window and interchangeable scenery, dimensional Bebas Neue signage, gold picture light, brick wall, wooden desk, clear acrylic correspondence holder, flowers, books, and trailing greenery. Existing approved envelope typography, navigation, and correspondence behavior remain authoritative. Mock footer labels and mock envelopes in the reference are not public copy.

## Mail Room concealed supports (December 17, 2026)

The owner approved concealed envelope supports across desktop, tablet, and mobile. This display decision supersedes the acrylic holder, including the December 16 holder language above and the earlier portrait holder specification. The December 16 record remains historical.

Envelopes stand on the walnut desk with subtle contact shadows. Visible acrylic, dividers, lips, rails, grooves, brackets, and stands are removed. The approved landscape room remains the desktop plate. Tablet portrait uses `tablet-room.webp` (1161 × 1355). Mobile portrait uses `mobile-room.webp` (919 × 1711). Comparison mock envelopes, typography, stamps, and navigation are illustrative only and do not replace approved runtime envelope designs. Discovery controls remain in the dark band beneath the desk.

## Evening visual refinements (December 18, 2026)

Owner-directed Development refinements before private sharing. Not a Homepage or Mail Room redesign.

- **P.S. landing:** Under the existing hero, the black discovery and content listing field is full viewport width (no white side gutters) until the shared footer. Inner content margins and readable measures remain. Hero, category navigation, search, Explore, alternating listings, typography, brand colors, and shared white header/footer are preserved.
- **P.S. public highlighter:** The floating public highlighter and visitor notes UI are temporarily off for private sharing. The feature is not deleted; stored data and admin remain. Reversible. Open Journal Phase A writing styles (warm reading surface, title hierarchy, editorial rule, lavender crop) must continue to load while the highlighter is off.
- **P.S. essay visible labels:** Individual works do not show the redundant pre-title lines Personal Seal, P.S. / Writing / Noèl Clark. Landing discovery category labels remain.
- **Return to Nature:** “magical” in “Life is a magical adventure.” must remain fully visible; excess space above the colorful gateway blocks is tightened. Portrait, pink period, blocks, copy, and destinations stay. About’s removed opening portrait is not restored.
- **Replay:** Interim `?replay=1` / Feature 01 preservation remains; standalone Replay creative is not finalized in this document. No Replay visual change without separate owner approval.

## Organic B P.S. supplemental strip (December 18, 2026)

Organic B is **formally approved** for Development: implemented, automatically tested, owner-verified. The centered end-of-piece supplemental icon strip — including approved icon treatments, curves, spacing, glow and lift interactions, responsive behavior, and editable supplemental titles/URLs — is **LOCKED**. Do not reopen or redesign without explicit owner authorization. The temporary Development test page is removed; production/staging promotion is a separate decision. Repository baseline for this locked work is GitHub branch `development/v1` (December 18, 2026 consolidation).

This document is currently:

**APPROVED — LOCKED**

It represents the human-approved Version 1 visual direction for the NoelClark.com Homepage, Mail Room browse/archive interface, and individual Mail Room correspondence detail.

It requires **explicit human approval** to supersede.

Preservation of the locked mockup artifact at `assets/design/noelclark-website-approved-v1.png` is part of this authority.
