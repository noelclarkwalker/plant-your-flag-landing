# Mail Room portrait artwork specifications

Status: historical engineering specification. The December 17, 2026 concealed-support decision supersedes the acrylic-holder requirements below. The supplied portrait plates replace this production brief for local implementation.

Status at the time of writing: engineering specification for ChatGPT artwork production.  
Do not treat these diagrams as finished room art.  
The three compositions are one room: same architecture, materials, furniture, lighting, décor, and typography.

Landscape desktop continues to use the approved integrated plate `integrated-room.webp` at **1750 × 899**. Portrait production starts only after owner and ChatGPT review of this specification.

## Shared identity

Every composition must preserve:

- illuminated physical sign, gold picture light, brick wall
- industrial window with transparent panes
- trailing greenery, purple flowers, brass vase, stacked books
- walnut desk
- acrylic holder as a separate transparent layer, not baked into the room plate
- approved envelope design: 1.55:1, sender, recipient, stamp, postmark
- the existing 21 approved scenery images

Do not generate a second scenery library. Scenery stays behind the window opening of whichever room plate is active.

## Composition selection

Select by CSS viewport width, height, and aspect ratio. Do not use device brand or model. Recalculate on resize and orientation change. Browser zoom changes the CSS viewport and must reselect if the range changes.

| Composition | Use when | Master |
| --- | --- | --- |
| Landscape | `width / height >= 1.20` and `width >= 1024` | Existing 1750 × 899 plate |
| Tablet portrait | `height > width` and `700 <= width <= 1199` | 1800 × 2400 |
| Mobile portrait | `height > width` and `width <= 699` | 1290 × 2796 |

Intermediate cases:

- Landscape phone, `width / height >= 1.20` and `width < 1024`: use the landscape plate, keep the full sign, and allow right-window crop only within the landscape tolerance below.
- Near-square viewports, `1.00 <= width / height < 1.20`: use tablet portrait if `width < 1024`, otherwise landscape.
- At 200% browser zoom, follow the resulting CSS viewport, not the physical screen.

Load only the active room plate, the matching holder asset, and the one selected scenery image.

## Landscape reference measurements

These are the approved landscape plate coordinates, in artwork pixels:

- Plate: 1750 × 899
- Window opening: x 674–1749, y 0–626. Panes are transparent through to the right edge.
- Desk contact line for the holder base: y 748
- Holder asset: 2163 × 727. Opaque acrylic ends at y 596. The remaining lower pixels are transparent padding and must not be treated as the physical base.

Desktop runtime keeps scenery, plate, holder, and envelopes in this one coordinate system. The discovery band sits below the desk and is not part of the plate.

## Tablet portrait

Diagram: `tablet-portrait-placement.png`

### Master and delivery

- PNG master: **1800 × 2400**, aspect **3:4**
- Runtime WebP: 1800 × 2400, plus a 1200 × 1600 derivative if file size requires it
- Color: sRGB
- Do not bake scenery, envelopes, header, or discovery controls into the plate

### Expected viewports

- CSS width 700–1199, portrait
- Typical review sizes: 768 × 1024, 820 × 1180, 834 × 1194, 1024 × 1366

### Window

- Opening occupies the right side of the plate
- Target opening: x 48–96% of master width, y 8–58% of master height
- Every pane interior must be alpha 0
- Mullions and outer frame stay opaque
- Scenery must show continuously through every transparent pane, including the rightmost visible panes
- Window must remain a meaningful opening, not a narrow slit. Visible window width after viewport crop: at least 34% of the viewport

### Signage and safe areas

- Complete words THE / MAIL / ROOM fully inside the plate
- Target sign block: x 5–51%, y 16–50%
- Picture light fully visible above the sign
- Keep a 4% inset from the left and top plate edges
- Header overlay occupies the top 8% of the viewport. No essential sign letter may sit only in that band
- Minimum rendered sign cap height at 820 CSS px width: 42 px

### Desk, holder, envelopes

- Desk surface contact line: y 72% of master height
- Desk front edge ends at y 90% of master height, immediately above the discovery band
- Holder is a separate asset, recommended **1600 × 540**, same acrylic language as the landscape holder
- Holder placement: x 6–94%, base on the desk contact line, no visible gap
- Holder art must include the physical base at the bottom of the opaque pixels. Do not add empty transparent padding below the base
- Two full envelopes, each 1.55:1
- Target envelope width: 34% of master width
- Envelope faces, including long historical names, must remain unobstructed by the front lip except for the intended lower seating edge
- Flowers, vase, and books remain visible at the left of the holder

### Header and discovery

- Header safe area: top 8% of the viewport, transparent overlay
- Discovery band: bottom 10% of the viewport, dark band beneath the desk
- Discovery must not overlay the wooden surface
- Minimum discovery label size: 14 px

### Cropping and scaling

- Scale proportionally only
- Permitted viewport crop: up to 4% from any plate edge
- Do not crop the sign, picture light, or holder base
- No stretch, squeeze, or non-uniform scale
- Empty margin beyond the plate: none on the sides; the discovery band is outside the plate

## Mobile portrait

Diagram: `mobile-portrait-placement.png`

### Master and delivery

- PNG master: **1290 × 2796**, aspect **1290:2796** (about 9:19.5)
- Runtime WebP: 1290 × 2796, plus an 860 × 1864 derivative if needed
- Color: sRGB
- Do not bake scenery, envelopes, header, or discovery controls into the plate

### Expected viewports

- CSS width 320–699, portrait
- Typical review sizes: 390 × 844, 393 × 852, 430 × 932

### Window

- Target opening: x 42–96% of master width, y 8–42% of master height
- Pane interiors alpha 0; frames opaque
- Visible window after crop: at least 28% of viewport width and 22% of the room area height
- Same 21 scenery images, cover-fitted into the opening only

### Signage and safe areas

- Complete sign fully readable
- Target sign block: x 6–94%, y 12–40%
- Picture light fully visible
- 5% inset from left and right plate edges
- Header/menu safe area: top 7% of the viewport
- Minimum rendered sign cap height at 390 CSS px width: 36 px

### Desk, holder, envelopes

- Desk contact line: y 70% of master height
- Desk front edge: y 88% of master height
- Separate holder asset, recommended **1200 × 620**, proportioned for one primary bay
- Holder placement: x 4–96%, base on the desk, no visible gap
- One full 1.55:1 envelope and a visible peek of the next envelope
- Target full-envelope width: 62% of master width
- Peek width: 18–24% of master width
- Envelope face remains comfortably readable; recipient name must not clip
- Flowers and books may sit left of the holder and must remain identifiable

### Header and discovery

- Header/menu safe area: top 7%
- Discovery band: bottom 12% of the viewport, beneath the desk
- Controls must remain tappable, minimum 44 × 44 px
- Era labels may scroll horizontally inside the band; the page itself must not scroll horizontally

### Cropping and scaling

- Scale proportionally only
- Permitted viewport crop: up to 3% from the left or right, up to 4% from the top
- Do not crop the sign, picture light, full envelope, or holder base
- The peek envelope may be cropped on the right
- No stretch or squeeze

## Required files from artwork production

For each portrait composition, deliver:

1. `*-room-master.png` — full plate, window panes alpha 0, no scenery, no envelopes, no holder
2. `*-room.webp` — runtime plate with the same transparency
3. `*-holder-master.png` — acrylic holder, transparent surround, physical base at the opaque bottom edge
4. `*-holder.webp` — runtime holder with alpha
5. A marked proof showing window opening, sign bounds, desk contact line, and holder base

Transparency rules:

- Window panes: alpha 0, including anti-aliased pane edges that must not leave an opaque black fill
- Outside the holder silhouette: alpha 0
- No matte, no baked black window fill, no white fringe

Layer order at runtime, back to front:

1. Selected scenery, clipped to the window opening
2. Room plate
3. Holder rear
4. Envelopes
5. Holder front lip
6. Transparent header
7. Discovery band below the desk

## Runtime constraints for the later implementation

- Keep letter opening, browsing, filtering, search, submission, editorial, publication, revision, and privacy behavior unchanged
- Keep keyboard, touch, and focus behavior
- Keep Schema 5, Terms prod1, and parked Prod5 unchanged
- Portrait assets are not part of the current local desktop correction

## Review diagrams

- Tablet portrait: `/opt/cursor/artifacts/mail-room-desktop-phase1/specs/tablet-portrait-placement.png`
- Mobile portrait: `/opt/cursor/artifacts/mail-room-desktop-phase1/specs/mobile-portrait-placement.png`
