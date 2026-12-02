# PageCarton Theme Studio

Build PageCarton themes in a visual editor, with AI that proposes changes you review before they are saved.

The core rule: AI never writes HTML or PHP. It returns structured operations ("change this heading", "set the primary color"), which deterministic code validates, versions and compiles into a PageCarton theme or a standalone HTML5 site.

## Run the studio

Requirements: PHP 8.1+ with the `dom`, `fileinfo`, `zip` and (recommended) `pdo_sqlite` extensions. The built editor is committed, so Node is only needed to change it.

```bash
php -S 127.0.0.1:8080 -t public public/index.php
```

Open http://127.0.0.1:8080 and create a theme from a ready-made template, from a description (with AI configured), or from blank pages.

There are 16 ready-made templates across five categories: Ecommerce (Modern Marketplace, Luxe Boutique, Bold Retail, Fresh Market), Blog (Quiet Journal, Wanderlust, Kitchen Notes), Corporate (Summit Consulting, Apex Technologies, Atelier Architects), Personal (Creative Portfolio, Lens & Light, Developer Profile) and Sales / Landing Page (Product Launch, SaaS Starter, Table & Co). Each is a complete multi-page site with demo pictures and a navigation preset, and exports without further editing.

### Settings

All settings are environment variables read by the server:

| Variable | Purpose |
| --- | --- |
| `STUDIO_PASSWORD` or `STUDIO_PASSWORD_HASH` | Require a login. Without one, the studio only answers requests from the same machine. |
| `ANTHROPIC_API_KEY` | Use Claude for AI edits (default model `claude-opus-5-5`, override with `ANTHROPIC_MODEL`). Needs `composer require anthropic-ai/sdk guzzlehttp/guzzle`. |
| `OPENAI_API_KEY` | Use OpenAI instead (default `gpt-4o-mini`, override with `OPENAI_MODEL`). |
| `AI_PROVIDER` | `anthropic` or `openai` when both keys are set. |
| `STUDIO_STORAGE` | `sqlite` (default) or `json`. |

Keys stay on the server; they are never sent to the browser, stored in themes, or written to the AI log.

Data lives in `var/`. On first start with SQLite, existing JSON themes and their full history are copied into `var/studio.sqlite`; the JSON files are left in place as a backup.

## Using the editor

- **Canvas:** click a section to select it, click a headline to edit it in place, and use the hover toolbar to move, duplicate or delete.
- **Left rail:** the page's sections (drag to reorder), the section gallery, and adding pages.
- **Right panel:** the selected section's Content and Style fields, or the site's colors, fonts and spacing when nothing is selected. Changes save automatically.
- **Navigation:** click the header in the preview (or Site design → Navigation) to pick one of eight presets or set the layout, background, link style, sticky header, header button and phone menu yourself, with a live preview. The links are edited there too.
- **Demo pictures:** every image field has a Demo pictures button with 25 bundled stock photos, filterable by topic. Exports include only the pictures a theme uses.
- **Modern sections:** carousels and slideshows (arrows, dots, autoplay with pause, swipe and keyboard), metrics that count up, testimonials with star ratings, pricing plans with a highlighted plan, an FAQ that opens and closes, and a second button on heroes and calls to action. Shop themes show cart and checkout icons with the cart's item count in the header.
- **Shop:** product cards carry PageCarton's add-to-cart button and show sale prices (old price crossed out, a −% badge). The cart section lists each item with its quantity, price and a remove link, the order total, Empty cart and the checkout button; the Checkout page holds the same cart with PageCarton's checkout form under it. Shop pages have a search box (it filters the cards below as you type; Enter opens PageCarton's /search). Contact pages use PageCarton's contact form, so messages reach the site's inbox.
- **Items:** metrics, testimonials, pricing, features and slides can be written in the theme (Items in the right panel: add, reorder, duplicate, remove) or left to list PageCarton posts. Written items export as they are; PageCarton posts export as widgets.
- **Panels:** ◧ and ◨ in the top bar (or ⌘[ / ⌘] / ⌘\) hide the side panels to give the canvas more room.
- **AI assistant:** ask for a change in Edit, Restyle or Redesign-section mode. You get a proposal listing each change; untick any you don't want, preview them on the canvas, then accept, refine or discard. Nothing is saved until you accept.
- **Version history:** every version with who or what made it (you, a template, AI, a restore). View or restore any version.
- **Shortcuts:** ⌘K command palette, ⌘Z / ⇧⌘Z undo and redo, Delete removes the selected section, Esc deselects.

If the theme changes in another tab while you edit, the studio says so and offers to load the latest version instead of overwriting it.

## Architecture

| Layer | Where | What it does |
| --- | --- | --- |
| Editor | `editor/` (Preact + TypeScript, built by Vite into `public/app`) | Canvas, inspector, AI dock, history |
| HTTP | `src/Http` | Router, one controller per resource, login and CSRF checks, JSON errors with real status codes |
| Application | `src/Application` | `ThemeService` (validated, locked, versioned changes), `ProposalService`, operation policies |
| Core | `src/Theme`, `src/Operations`, `src/Validation`, `src/Components`, `src/PageCarton` | Theme state, operations, validators and registries, component schemas |
| Adapters | `src/AI`, `src/Persistence`, `src/Renderer`, `src/Assets` | AI clients, SQLite and JSON stores, PageCarton and HTML5 compilers, the content-addressed asset store |

`src/Http/Studio.php` wires everything together. The SQLite store keeps each version's operations plus a snapshot at least every 20 versions, and checks every rebuilt version against a stored hash.

## Develop

```bash
composer install
npm install
npm run dev          # editor with hot reload on http://127.0.0.1:5173 (run the PHP server on port 8765)
```

| Task | Command |
| --- | --- |
| PHP tests (unit, integration, API) | `composer test` |
| Browser tests (Playwright, scripted AI) | `npm run test:e2e` |
| Build the editor into `public/app` | `npm run build` |
| Format PHP / check | `composer format` / `composer format:check` |
| Format editor / check | `npm run format` / `npm run format:check` |
| Static analysis (PHPStan level 5) | `composer analyse` |

CI runs the PHP tests on 8.1 to 8.4, formatting and PHPStan, the editor build (and checks the committed build matches), the browser tests, and an install check of every template export. Set the repository variable `PAGECARTON_URL` to a test PageCarton site to also check each export against its widget catalog.

Existing PHPStan findings are listed in `phpstan-baseline.neon`; new code must not add to it.

## PageCarton installation verification

```bash
php bin/pagecarton-verify path/to/theme.zip                        # archive preflight
php bin/pagecarton-verify path/to/theme.zip http://localhost:8001  # plus a running PageCarton install
php bin/export-templates build/exports                             # one ZIP per ready-made template
```

The verifier prints a JSON report and exits nonzero when a check fails. Uploading a theme remains a PageCarton Admin task, because PageCarton has no documented upload API.
