# AGENTS.md — Web Starter

Instructions for AI coding agents (Codex and others) working in this repository. People: read `README.md` first.

## What this is

A starter template for small client websites: plain HTML, CSS and vanilla JavaScript plus a small PHP layer. No WordPress, no database, no build step. Everything is written in English. It is used by a web agency for sites that rarely change; WordPress jobs are handled separately and nothing here applies to them.

The online store is optional (`config/products.php`, `pages/store.php`, `product.php`, `checkout.php`, `php/lib/store/`; guide: `docs/2026-12-15_Store-Guide.md`). Cart and checkout work: orders are saved and emailed, buyers follow them on `pages/track-order.php`, and the shop changes a status on the private `pages/admin-orders.php` page (or `php tools/order-status.php`). Paid by bank transfer or cash on delivery. Card payment is NOT built: it needs a payment company per client. The store has four connector slots (orders, payments, notifications, catalog) chosen in `config/products.php` > `connectors`, one file each in `php/lib/connectors/`; a card company is a new Payments connector. Never promise it as included.

## Skill

The full workflow (discovery, settings, design, content, mail, launch, checklist) is the skill at `.agents/skills/web-starter-agency/SKILL.md`. Use it when starting a client site, editing the starter or following the launch steps. The master copy of the skill is `.claude/skills/web-starter-agency/SKILL.md` (the Claude skill); the Codex copy must say the same thing. When a rule changes, update `.claude/skills/web-starter-agency/SKILL.md` first, then the Codex copy.

## Run and check

- Run locally: `php -S localhost:8000 tools/dev-router.php`
- Heading order check: `php tools/check-headings.php` (pages) and `php tools/check-headings.php templates` (static copies). It must print "All pages pass".
- Syntax check: `php -l` on every changed `.php` file, and `node --check js/main.js` after changing JavaScript.

## Structure

- `pages/*.php`: one file per page. `templates/*.html`: static design copies of the pages (keep them in step with `pages/`).
- `partials/` and `config/site.php`: header, footer, menu and settings. Edit them there, never per page.
- `css/`: `tokens.css` (all raw values), `base.css`, `layout.css`, `components.css`, `sections.css`. `js/main.js`: all behavior.
- `docs/`: Conventions, Patterns catalog, Name Index, Checklist, Media specs, Hosting profiles, Changelog.
- Private folders that a web server must refuse: `config`, `pages`, `partials`, `storage`, `php/lib`, `php/vendor`, `php/bootstrap.php`.

## Rules that matter

1. **Read before editing:** `docs/2026-11-12_Conventions.md` (section 21 PHP stage, 22 newer patterns, 23 names and order, 24 heading levels) and `docs/2026-11-12_Patterns.md`.
2. **CSS:** raw values (colors, sizes, fonts) only in `css/tokens.css`. Components use color roles, never raw colors. Dark bands re-value the roles (`section--dark`); never set colors inside a dark section.
3. **Structure:** every section is a Section holding a Column (the full-bleed Split screen is the one documented exception). Layout helpers: `.grid`, `.halves`, `.stack`, `.thirds`. Use `id` only for anchors; JavaScript hooks use `data-js`.
4. **Names:** every section, component and page has one name in `docs/2026-11-21_Name-Index.md` (for example "Hero giant type", "Split screen"). Use the name in requests, comments and notes. Never rename a structure that is in use; if unavoidable, keep the old name under "Also called". The heading placeholder inside each section is its name in brackets (`[Bento grid]`).
5. **A new structure is finished** only with a Name Index row, a row in `docs/2026-11-12_Patterns.md`, a block in `pages/patterns.php` (and `templates/patterns.html`), image sizes in `docs/2026-11-12_Media-Specs.md` if it has photos, and a Checklist line if it needs a check.
6. **Order:** every list in the template is A to Z (menus for a client's real site keep the visitor's order, Home first).
7. **Headings:** one `h1` per page; `h2` for section headings; `h3` for items inside a section; never skip a level. Choose the level for meaning and style it with a class.
8. **Accessibility:** contrast 4.5:1 for normal text and 3:1 for large text; keep focus outlines; motion must respect `prefers-reduced-motion`; anything that moves needs a pause button; every `img` has `alt`.
9. **Numbers:** never write a statistic, price, date or achievement without a checked source. Use `[NUMBER NEEDED]` for a gap.
10. **Legal pages** are structure only, not legal advice.
11. **Never commit** client content, `config/site.local.php` or `storage/*` (except `.htaccess` and `.gitkeep`).
12. **File names** in `docs/` and the project root: `YYYY-MM-DD_Descriptive Name.ext`, with no version words (`v2`, `final`, `new`, `copy`). Move replaced files to an `_archive/` folder instead of deleting them.

## After every template change

1. Test locally (open the changed pages; check at 390, 768 and 1440 px wide for overflow; check the dark theme if colors changed).
2. Run the checks in "Run and check".
3. Add a dated entry to `docs/2026-12-01_Changelog.md` (newest on top; what changed, and the commit hash).
4. Commit and push to `main`.
5. The agency also keeps a copy of the template on the owner's computer and a hosted preview. Tell the owner to refresh both; do not try to update them yourself.

## When something is unclear

Ask the owner one short question instead of guessing, unless the answer is quick to redo. The owner prefers short, direct answers with an example, and a better approach when there is one.
