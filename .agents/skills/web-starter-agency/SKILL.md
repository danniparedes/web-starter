---
name: web-starter-agency
description: Use for the agency's PHP/HTML starter template (never WordPress): start a client site, edit the starter, or follow its launch workflow.
---

# Web Starter (agency)

This is the Codex copy of the skill. The master copy is `.claude/skills/web-starter-agency/SKILL.md` in this repository (also saved as the Claude skill with the same name). When a rule changes, change `.claude/skills/web-starter-agency/SKILL.md` first, then this copy.

**Scope: this skill is only for the PHP/HTML starter template. It is not for WordPress sites; WordPress jobs are handled separately and nothing here applies to them.** Use the starter for sites that rarely change, where the agency makes the edits under a maintenance plan. A client who wants to edit the site often themselves is a WordPress job.

Standard starter for client sites: plain HTML/CSS/vanilla JS plus a small PHP layer. No WordPress, no database, no build step. Everything stays in English. The online store is NOT included until it is built (`pages/store.php` is design only).

## Where the template lives

This repository (`danniparedes/web-starter`, branch `main`) is the source of truth. Copy the template to a new client folder and work there. Never edit the original for one client. Template changes: edit and test here, then commit and push; never commit client content, `config/site.local.php` or `storage/*` (except `.htaccess` and `.gitkeep`).

Read these before working (A to Z):
- `2026-11-12_Media-Guide.md`
- `2026-11-13_01_Client-Questionnaire_EN.md`
- `2026-11-13_02_Design-From-Questionnaire.md`
- `2026-11-13_Launch-Guide.md` (step 0 to 10)
- `docs/2026-11-12_Checklist.md` (tick before delivery)
- `docs/2026-11-12_Conventions.md` (rules; section 21 = PHP stage, 22 = newer patterns, 23 = names and order, 24 = heading levels)
- `docs/2026-11-12_Media-Specs.md`
- `docs/2026-11-12_Patterns.md`
- `docs/2026-11-13_Hosting-Profiles.md` (Apache, LiteSpeed, nginx, IIS)
- `docs/2026-11-21_Name-Index.md` (the name of every section, component and page)
- `docs/2026-12-01_Changelog.md` (what changed and when)
- `README.md` (structure, how to run)

Do not rebuild the template from memory.

## Workflow

0. **Discovery.** Send the questionnaire, hold the call, write the one-page brand brief, get written approval. No design before approval.
1. **Settings** in `config/site.php`: name, logo, company, social, WhatsApp (digits only), menu, features, `seo.site_url`, `seo.indexable` = false while building, `legal`, `analytics` IDs (empty if the client has none). Put `favicon.png` (512), `apple-touch-icon.png` (180) and `share.jpg` (1200 x 630) in `assets/img/`.
2. **Design** from the brief: colors and fonts in `css/tokens.css`; check contrast (4.5:1 normal text, 3:1 large text, WCAG 1.4.3) before the client sees it.
3. **Content** in `pages/*.php`: replace every `[bracket]`, including the section-name heading placeholders. Prices, dates, fees and achievements only with a document from the client.
4. **Mail** in `config/site.local.php` (never commit it): driver `log` while testing, `mail` or `phpmailer` live.
5. **Run locally:** `php -S localhost:8000 tools/dev-router.php`.
6. **Upload, then test on the real host:** private folders refused (Launch Guide Step 6, eight URLs), page addresses and robots/sitemap (Step 7), every form with real email (Step 8). Follow the host profile for the server type.
7. **Last checks** (Step 9): `debug` false, `seo.indexable` true, WhatsApp link preview, cookie banner (Reject loads nothing, Accept loads tools, footer "Cookie settings" reopens it), remove the Library menu group and `pages/patterns.php`, `forms.php`, `store.php` unless the client wants them.
8. **Checklist** (includes `php tools/check-headings.php`), then deliver. Offer a maintenance plan.

## Layouts available (see docs/2026-11-12_Patterns.md)

Beyond the home-page sections: Hero full bleed (big type over one photo, no video), Hero split (text and two buttons beside one photo), Model card (photo, name, price, three figures, two buttons), Color gallery (color swatches that switch the photos), Mobile action bar (two actions fixed to the foot of the screen on phones), Accordion (horizontal, vertical), Tabs (horizontal, vertical), eight editorial layouts (Split screen, Masonry, Asymmetric editorial, Zigzag rows, Magazine grid, Logo marquee, Sticky scroll story, Overlap cards), hero + logo bar, project cards + project detail page, about-me with offerings, bento grid, school program cards, and Floating proof cards in five layouts (base, mirrored, spotlight, stair, tall: one class on `.float-cluster`; cards stay separate with a gap, over a centered pale panel smaller than the group, very round corners). Example pages `projects`, `project`, `about-me`, `programs` sit in the Library menu group (remove them before launch unless the client wants them). Layouts are built from our own tokens; never copy a specific design or theme. Photos come from the client or are licensed; sizes are in `docs/2026-11-12_Media-Specs.md`.

## Rules that matter

- Talk in names: every section, component and page has one name in `docs/2026-11-21_Name-Index.md`. Use the name with the owner, in comments and in notes. Before inventing a structure, check the Name Index and the Patterns catalog. Renamed structures keep their old name under "Also called" (Image + text = Split image left, Text + image = Split image right, Hero image = Hero full bleed).
- A new structure is finished only with a name in the Name Index, a row in `docs/2026-11-12_Patterns.md`, a block in the Patterns catalog and a Checklist line if it needs a check.
- Every list in the template is A to Z (Library menu, All-pages index, Patterns contents and blocks, doc tables). A client's real menu keeps the visitor's order, Home first.
- Wireframes come from the `design-architecture` skill (repo `danniparedes/design-architecture`), which uses the same names. Its `docs/2026-12-10_Section-Catalog.md` lists every Name Index name and whether it has a wireframe component. After adding or changing a section here, re-import it there.
- Every template change adds a dated entry (newest on top, with the commit hash) to `docs/2026-12-01_Changelog.md`.
- Heading order: one `h1` per page (Page banner on inner pages, Hero on Home), `h2` for every section heading, `h3` for items inside a section, never skip a level. Pick the level for meaning and style it with a class. Run `php tools/check-headings.php` (and `templates`) before delivery.
- The heading placeholder in each section is the section's Name Index name in brackets (`[Bento grid]`); replace it with the real heading.
- Floating proof cards: no overlap between cards, backdrop smaller than the group, no number without a source (use `[NUMBER NEEDED]`).
- Header, footer, menu and settings are edited in `partials/` and `config/site.php`, not per page.
- Keep `'routing' => 'query'` unless the host passed the Step 7 test; then `'pretty'` is optional.
- Private folders (`config`, `pages`, `partials`, `storage`, `php/lib`, `php/vendor`, `php/bootstrap.php`) must be refused. On servers that ignore `.htaccess` use the nginx block in the hosting doc.
- Legal pages are structure only, not legal advice: the client or their lawyer confirms the text. Consent wording varies by country.
- Never state a number, price or statistic without a checked source. Use `[NUMBER NEEDED]` for gaps.
- Tell the client plain-English reasons for technical choices; keep explanations short and give a step list.
- A feature not built (store checkout, blog from a database, admin area) is offered as a separate paid project, never promised as included.

## Not tested yet (check on the first real client, then record the result)

Apache rewrite rules and `.htaccess` blocking on a real host, nginx and IIS settings, real email delivery, PHPMailer, real Google/Meta data collection.
