# Mail Room — Historical Postage Metadata Audit

Date: 2026-12-08 (America/New_York)
Scope: Local registry audit only. No database writes. No correspondence content changes.
Runtime rule (unchanged): historical stamps require both a known `postalOrigin` and a parseable year at/after that origin’s adhesive introduction. Missing either → intentional uncertain-stampless fallback.

Adhesive introduction years used by runtime:
- GB / UK: 1840 (Penny Black)
- US: 1847
- FR: 1849
- DE: 1872

Registry observation (updated 8 Dec 2026, America/New_York):
Originally all 17 historical-paper artifacts lacked `postalOrigin`. Owner-authorized local registry metadata was applied ONLY for high-confidence published US mailed letters in the Letters of a Woman Homesteader series (3 artifacts). Medium-confidence proposals were NOT applied. Decorative stamps are presentation-only and are not authentic historical postal artifacts.

Legend for proposed treatment:
- KEEP STAMPLESS — do not add stamp metadata
- PROPOSED STAMPED — owner may authorize `postalOrigin` (+ optional `year`) later
- Confidence: high / medium / low
- No invented facts; nationality/birthplace alone is never used as postal origin

---

## 1. keats-brawne-1819-07-03
- Correspondence date: 3 July 1819
- Documented postal origin: Britain (correspondence written in England during the Keats–Brawne period)
- Known mailing context: Personal correspondence within Britain; pre-adhesive postal system
- Adhesive postage eligibility: No (GB adhesive postage from 6 May 1840)
- Supporting source: Standard Keats correspondence chronology; UK adhesive postage introduction (Penny Black, 1840)
- Current runtime: uncertain-stampless (missing postalOrigin)
- Proposed treatment: KEEP STAMPLESS — set postalOrigin=GB only if desired for documentation; year 1819 remains pre-adhesive → still stampless
- Reason: Pre-adhesive British correspondence

## 2. keats-brawne-letter-xxxvii
- Correspondence date: 1820
- Documented postal origin: Britain
- Known mailing context: Keats–Brawne correspondence; British inland letter culture
- Adhesive postage eligibility: No (pre-1840)
- Supporting source: Keats letter editions placing Letter XXXVII in 1820; UK adhesive introduction 1840
- Current runtime: uncertain-stampless
- Proposed treatment: KEEP STAMPLESS (optional postalOrigin=GB for clarity; still pre-adhesive)
- Reason: Pre-adhesive British correspondence

## 3. beethoven-immortal-beloved-1812-07-06a
- Correspondence date: 6 July 1812
- Documented postal origin: Written during Beethoven’s July 1812 stay associated with Teplitz (Teplice); Habsburg/Austrian sphere — not mapped in current adhesive table (no AT code)
- Known mailing context: Personal letter; exact cover/postage practice not established in registry
- Adhesive postage eligibility: No under current table (Austrian adhesive stamps begin 1850; also no AT origin key)
- Supporting source: Beethoven Immortal Beloved scholarship (July 1812 Teplitz context); Austrian first adhesive issues 1850
- Current runtime: uncertain-stampless
- Proposed treatment: KEEP STAMPLESS
- Reason: Pre-adhesive Central European correspondence; do not invent GB/US/FR/DE origin

## 4. beethoven-immortal-beloved-1812-07-06b
- Same as §3 (second sheet / companion of 6 July 1812)
- Proposed treatment: KEEP STAMPLESS

## 5. beethoven-immortal-beloved-1812-07-07
- Correspondence date: 7 July 1812
- Same Teplitz / pre-adhesive context as §3
- Proposed treatment: KEEP STAMPLESS

## 6. beethoven-ries
- Correspondence date: Undated
- Documented postal origin: Not established in registry
- Known mailing context: Uncertain (undated; no cover metadata)
- Adhesive postage eligibility: Cannot be determined
- Supporting source: Registry date field is “Undated”; no postal cover documentation in theme data
- Current runtime: uncertain-stampless (no year parse + no postalOrigin)
- Proposed treatment: KEEP STAMPLESS
- Reason: Uncertain historical correspondence — intentional stampless fallback

## 7. napoleon-josephine-1796-01
- Correspondence date: 1796
- Documented postal origin: Written during the Italian campaign period; French Revolutionary/Napoleonic military correspondence channels
- Known mailing context: Often courier/military transmission rather than civilian adhesive postal covers (adhesive FR stamps begin 1849)
- Adhesive postage eligibility: No
- Supporting source: Published Napoleon–Joséphine letters of 1796; France adhesive postage from 1849
- Current runtime: uncertain-stampless
- Proposed treatment: KEEP STAMPLESS (optional postalOrigin=FR for documentation; still pre-adhesive)
- Reason: Pre-adhesive; likely non-adhesive transmission

## 8. chesterfield-son-1747-02-24
- Correspondence date: 24 Feb 1747
- Documented postal origin: Britain (Lord Chesterfield letters to his son)
- Known mailing context: 18th-century British correspondence; pre-adhesive
- Adhesive postage eligibility: No
- Supporting source: Chesterfield Letters; UK adhesive introduction 1840
- Current runtime: uncertain-stampless
- Proposed treatment: KEEP STAMPLESS
- Reason: Pre-adhesive British correspondence

## 9. ballou-sarah-1861-07-14
- Correspondence date: 14 Jul 1861
- Documented postal origin: Written from Camp Clark near Washington, D.C. (Union camp)
- Known mailing context: Widely published Civil War letter; many museum/education accounts state the letter was found among Ballou’s effects after his death at First Bull Run rather than confirmed as a conventionally mailed, stamp-canceled cover
- Adhesive postage eligibility: Chronologically post-US-1847, but mailing-with-adhesive-stamp is not reliably established
- Supporting source: Common Civil War public-history accounts of the Ballou letter’s discovery among personal effects; US adhesive postage from 1847
- Current runtime: uncertain-stampless
- Proposed treatment: KEEP STAMPLESS (do not assume adhesive stamp solely because date > 1847)
- Reason: Uncertain mailing/cover evidence despite post-adhesive date

## 10. jourdon-anderson-1865
- Correspondence date: 7 Aug 1865
- Documented postal origin: Dayton, Ohio (letter addressed to former enslaver in Tennessee); frequently described as a letter sent from Dayton
- Known mailing context: Published in 1865 newspapers as correspondence from Jourdon Anderson in Dayton
- Adhesive postage eligibility: Chronologically eligible for US adhesive postage IF treated as a mailed US letter
- Supporting source: 1865 newspaper publication history of the Anderson letter; US adhesive postage from 1847
- Current runtime: uncertain-stampless (no postalOrigin)
- Proposed treatment: PROPOSED STAMPED — postalOrigin=US, year=1865 — confidence: medium
- Reason: Post-adhesive US date with published mailing-from-Dayton context; cover/stamp type still not artifact-proven
- Owner decision required before registry write

## 11. lincoln-reverdy-johnson-1862-07-26
- Correspondence date: 26 July 1862
- Documented postal origin: Presidential correspondence from Washington context
- Known mailing context: Official/executive correspondence; 19th-century US officials often used franking privilege rather than personal adhesive stamps
- Adhesive postage eligibility: Not safely assumed
- Supporting source: Nature of Lincoln presidential letters; US franking practice for officials
- Current runtime: uncertain-stampless
- Proposed treatment: KEEP STAMPLESS
- Reason: Official franking / adhesive cover not confirmed

## 12. spotswood-rice-children-1864
- Correspondence date: 3 Sept 1864
- Documented postal origin: Benton Barracks, St. Louis, Missouri (Union military context)
- Known mailing context: Letters survive via Freedmen’s Bureau / National Archives transmission and copying; intended as mailed correspondence; original adhesive cover not documented in theme registry
- Adhesive postage eligibility: Chronologically post-US-1847; cover stamp use not proven here
- Supporting source: National Archives / Freedmen and Southern Society Project presentation of Spotswood Rice letters
- Current runtime: uncertain-stampless
- Proposed treatment: PROPOSED STAMPED — postalOrigin=US, year=1864 — confidence: medium (mailing intent documented; adhesive cover not proven)
- Owner decision required before registry write
- Alternate conservative choice: KEEP STAMPLESS until cover evidence is attached

## 13. spotswood-rice-diggs-1864
- Same date/origin/context family as §12 (letter to Kittey Diggs)
- Proposed treatment: same as §12 (paired decision)

## 14. douglass-tubman-1868
- Correspondence date: 29 Aug 1868
- Documented postal origin: Not proven from theme registry alone; commonly circulated as US correspondence associated with Douglass
- Known mailing context: Letter text is widely republished; original postal cover/cancellation not established in this registry
- Adhesive postage eligibility: Chronologically post-US-1847 IF US mailing is accepted; cover not proven
- Supporting source: Published letter text dated 1868; US adhesive postage from 1847. Transmission/cover provenance should be confirmed by owner before stamping.
- Current runtime: uncertain-stampless
- Proposed treatment: KEEP STAMPLESS pending owner confirmation of mailing cover
  - Optional later: PROPOSED STAMPED postalOrigin=US, year=1868 — confidence: low–medium
- Reason: Do not invent postal origin; date alone is insufficient

## 15. elinore-rupert-coney-1909-05-24
- Correspondence date: 24 May 1909
- Documented postal origin: Wyoming homestead correspondence in the Letters of a Woman Homesteader corpus, written to Mrs. Coney
- Known mailing context: Published personal letters from Elinore Pruitt (Rupert/Stewart) to a friend; early-20th-century US mail
- Adhesive postage eligibility: Yes, chronologically (US post-1847), with high confidence of ordinary US mailed letters in this published series
- Supporting source: Elinore Pruitt Stewart, Letters of a Woman Homesteader (1914) and related letter dating
- Current runtime: APPLIED — postalOrigin=US, year=1909 (decorative stamp via stable selection)
- Treatment: STAMPED (high confidence) — authorized 8 Dec 2026 local registry only

## 16. elinore-stewart-coney-1910-04-05
- Correspondence date: 5 Apr 1910
- Same corpus/context as §15
- Current runtime: APPLIED — postalOrigin=US, year=1910
- Treatment: STAMPED (high confidence) — authorized 8 Dec 2026 local registry only

## 17. jerrine-rupert-coney-1913-02-26
- Correspondence date: 26 February 1913
- Documented postal origin: Same published homestead correspondence circle (Jerrine Rupert to Mrs. Coney)
- Known mailing context: Early-20th-century US personal mail within the published letter collection
- Adhesive postage eligibility: Yes chronologically if accepted as mailed US letter
- Supporting source: Same Letters of a Woman Homesteader publication context
- Current runtime: APPLIED — postalOrigin=US, year=1913
- Treatment: STAMPED (high confidence) — authorized 8 Dec 2026 local registry only

---

## Summary — owner review outcome (8 Dec 2026)

APPLIED locally to theme registry `mail-room-data.js` (high confidence only; decorative stamps):
| id | postalOrigin | year | source |
|----|--------------|------|--------|
| elinore-rupert-coney-1909-05-24 | US | 1909 | Elinore Pruitt Stewart, Letters of a Woman Homesteader (1914) — published US mailed correspondence to Mrs. Coney |
| elinore-stewart-coney-1910-04-05 | US | 1910 | Same published series |
| jerrine-rupert-coney-1913-02-26 | US | 1913 | Same published series (Jerrine Rupert to Mrs. Coney) |

NOT applied (medium confidence insufficient / cover evidence insufficient):
| id | reason retained stampless |
|----|---------------------------|
| jourdon-anderson-1865 | Medium confidence; newspaper publication ≠ proven adhesive cover |
| spotswood-rice-children-1864 | Medium confidence; Freedmen’s Bureau transmission/copying ≠ proven adhesive cover |
| spotswood-rice-diggs-1864 | Same as above |

KEEP STAMPLESS (unchanged):
- Pre-adhesive: Keats ×2, Beethoven Immortal Beloved ×3, Napoleon, Chesterfield
- beethoven-ries (undated / uncertain)
- ballou-sarah-1861-07-14 (mailing/cover uncertain)
- lincoln-reverdy-johnson-1862-07-26 (official / franking uncertainty)
- douglass-tubman-1868 (cover confirmation pending)

No database records modified. Correspondence text, credited names, displayed dates, and publication permissions unchanged.
