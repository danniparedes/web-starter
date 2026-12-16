# Changelog

Newest entry on top. One block per work session. Every change to the template adds an entry here (Conventions section 23). Names are the ones in `docs/2026-11-21_Name-Index.md`; old names stay listed there under "Also called".

## 2026-12-16

### Changed
- **Discovery and the client site procedure have one home: the design-architecture repo.** The questionnaire and brief guide were already there (copies here in `_archive/`). README, Launch Guide step 0 and both skill copies now also point to its `docs/2026-12-15_Client-Site-Procedure.md`, the whole job in order.

## 2026-12-15

### Added
- **Choice cards** (commit e95e3a8). Two to four cards that help the visitor pick a path: photo, short title, optional sentence, one button. Found missing while building a client's Home page (the "which one is for me?" row). Markup in `pages/patterns.php` and `templates/patterns.html`; styles `.choice-card` in `css/components.css`; token `--choice-card-min`. Name Index, Patterns, Checklist and Media Specs updated. No new JavaScript.

- **Table** and **Contact form** as sections in the Patterns catalog (`#table`, `#form`). Both existed only inside client-style pages (Key dates on Admissions, the form inside Contact split), so the layout tools had no block to copy. The Name Index kind changed from Component to Section; markup is unchanged (commit 62d62ab).

### Changed
- **Features grid** has an optional button under the cards (`pages/index.php`, `templates/index.html`). Delete the `<p>` if the section needs no button.

## 2026-12-10

### Moved
- **Discovery files moved to the design-architecture repo** (commit 983b352): `2026-11-13_01_Client-Questionnaire_EN.md` and `2026-11-13_02_Design-From-Questionnaire.md` now live in `danniparedes/design-architecture`, folder `discovery/`, where the design step starts. The copies here are in `_archive/`. README, Launch Guide step 0, Conventions and both skill copies point there.

### Added
- **Hero split, Model card, Color gallery, Mobile action bar** (commit e8e899b). Four sections first drawn for a client job, rebuilt here as generic patterns with bracket placeholders. Markup in `pages/patterns.php` and `templates/patterns.html`; Hero split in `css/sections.css`; Model card (`.model-card`), Color gallery (`.swatch`, `.tabs--swatches`) and Mobile action bar (`.action-bar`) in `css/components.css`; new tokens `--swatch-1..4`, `--model-card-min`, `--swatch-size`, `--action-bar-room`, `--action-bar-demo-max`. Color gallery reuses `initTabs` (no new JavaScript). Name Index, Patterns, Checklist, Media Specs and both skill copies updated.

### Changed
- **The skill's text now lives in this repo** (commit 8780299): `.claude/skills/web-starter-agency/SKILL.md` is the master copy of the Claude skill; `.agents/skills/web-starter-agency/SKILL.md` stays the Codex copy and follows it. AGENTS.md and README updated.
- Both copies point to the `design-architecture` skill's section catalog (`docs/2026-12-10_Section-Catalog.md` in `danniparedes/design-architecture`), which lists every Name Index name and whether it has a wireframe component.

## 2026-12-01

### Added
- **Accordion horizontal, Accordion vertical, Tabs horizontal, Tabs vertical** (commit 6dfe002). Vertical accordion uses `<details name="...">` (one open at a time, no JavaScript). Horizontal accordion and both tabs use `initAccordionRows` and `initTabs` in `js/main.js`; without JavaScript every panel shows.
- **Eight editorial layouts** (commit 52db470): Split screen, Masonry, Asymmetric editorial, Zigzag rows, Magazine grid, Logo marquee, Sticky scroll story, Overlap cards. Markup in `pages/patterns.php`, styles in `css/components.css` (block "Editorial layouts"), sizes in `css/tokens.css`, `initMarquee` in `js/main.js`. Image sizes added to `docs/2026-11-12_Media-Specs.md`.
- **Heading checker** `tools/check-headings.php` (commit fdd4df2): exactly one `h1`, the first heading is the `h1`, no skipped level. Run `php tools/check-headings.php` (pages) and `php tools/check-headings.php templates` (static copies).
- **AGENTS.md and a Codex copy of the skill** (`.agents/skills/web-starter-agency/SKILL.md`). Codex reads `AGENTS.md` from the repo root and skills from `.agents/skills`. The Claude skill and the Codex copy must say the same thing: change both when a rule changes.

### Renamed (old name kept under "Also called")
- Image + text -> **Split image left**
- Text + image -> **Split image right**
- Hero image -> **Hero full bleed**
- Class names did not change (`section--image-text`, `section--text-image`, `section--hero-image`).

### New alternate names (the name did not change)
- About me = Sticky split
- Tall tiles = Card carousel
- Gallery viewer = Photo grid

### Rules changed
- The heading placeholder inside every section is now its Name Index name in brackets, for example `[Bento grid]` (commit f99efb1). Name Index rule 4, Conventions section 23, Good-Practices.
- Heading levels: Conventions section 24 and a new Checklist item.
- Conventions section 22: new bullets for the eight layouts (Split screen is the one full-bleed exception to the Section + Column rule; the Logo marquee needs its Pause button).
- Name Index and Patterns tables re-sorted A to Z; Contents list in the catalog rebuilt A to Z.

### Fixed
- Tabs: all panels showed after JavaScript ran, because the panel's `display` beat the `hidden` attribute. Added `.tabs__panel[hidden]`.
- Split screen: the photo placeholder is tinted so it no longer looks like an empty half.
- Sticky scroll story: steps no longer touch each other when the photo is taller than the step.

### Open
- Launch Guide steps 6, 7 and 8 still have to be run on a real host.
