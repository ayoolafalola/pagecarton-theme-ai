# PageCarton AI Theme Engine

A provider-independent PHP engine where AI creates structured theme data and operations, while deterministic code validates, renders, and compiles the final PageCarton theme.

## What is implemented

- Canonical `ThemeState` with pages, navigation, design tokens, assets, and content references
- Component registry and editor/export renderers for hero, text, CTA, and PageCarton collections
- Validated `replace`, `update`, `add`, `remove`, and `move` operations with atomic batches
- Theme and PageCarton validation, including widget and post-type registries
- Deterministic compiler output: pages, `template.html`, `pagesettings`, CSS, and JavaScript
- Standalone directory and ZIP export
- Semantic PageCarton adapter: generic collections contain no raw widget syntax
- Exact registries for known widgets, widget parameters/variables, and standard post types
- PageCarton template anchor, default layout, post viewers, pagination datasets, and route settings
- Registered frontend dependencies with carousel conflict prevention
- Structured PageCarton validation codes for widgets, variables, post types, assets, paths, templates, and settings
- Alphabetically sorted flattened export records with `name`, `kind`, `content_type`, and `content`
- Modular PageCarton AI context selected by component intent
- OpenAI Responses API client using strict Structured Outputs, with injectable transport
- Atomic JSON persistence and durable version events with undo/redo
- Safe asset import, MIME allow-listing, hashes, ZIP inclusion, and base64 export records
- Application service coordinating validation, persistence, operations, history, and export
- Compact context selection, provider-neutral AI client contract, generator, and editor
- In-memory version history with undo and redo

## Run

The engine itself has no runtime dependencies. Development tools (PHPUnit, php-cs-fixer, PHPStan, Prettier) are installed with Composer and npm:

```bash
composer install
npm install
php examples/phase1.php
```

## Develop

| Task | Command |
| --- | --- |
| Run tests | `composer test` |
| Format PHP | `composer format` |
| Check PHP formatting | `composer format:check` |
| Static analysis (PHPStan level 5) | `composer analyse` |
| Format editor JS/HTML | `npm run format` |

Tests live in `tests/Unit` and `tests/Integration`, with shared fixtures in `tests/Support/Fixtures.php`. GitHub Actions runs the tests on PHP 8.1 to 8.4 and checks formatting and static analysis on every push and pull request. Existing PHPStan findings are listed in `phpstan-baseline.neon`; new code must not add to it.

The Composer format scripts set `PHP_CS_FIXER_IGNORE_ENV=1` so php-cs-fixer also runs on PHP versions newer than it officially supports.

## Visual editor

```bash
php -S 127.0.0.1:8080 -t public public/index.php
```

Open `http://127.0.0.1:8080` and choose **Create theme**. You can build a multi-page starter manually without an API key, or use **Create with AI** when OpenAI is configured. The new theme is saved immediately and opened in the live preview. Click a rendered section to select its stable component ID, edit its heading, apply natural-language changes, undo/redo, or download the compiled PageCarton ZIP. Runtime theme data is stored under the ignored `var/` directory.

`php examples/seed-editor.php` remains available when you want the sample Acme theme.

To enable natural-language editing and AI site creation, set server-side environment variables before starting PHP:

```bash
export OPENAI_API_KEY="your-key"
export OPENAI_MODEL="gpt-4o-mini"
php -S 127.0.0.1:8080 -t public public/index.php
```

The key stays server-side and is never stored in Theme State, returned to the browser, or included in exported files. `POST /api/themes/{id}/ai-create` creates a validated site, while `POST /api/themes/{id}/ai-edit` creates and persists one atomic operation batch.

## PageCarton installation verification

Validate an exported archive on its own:

```bash
php bin/pagecarton-verify path/to/theme.zip
```

Also verify a running PageCarton installation and its documented widget catalog:

```bash
php bin/pagecarton-verify path/to/theme.zip http://localhost:8001
```

The command prints a structured JSON compatibility report and exits nonzero when any check fails. Theme upload remains an authenticated PageCarton Admin workflow because PageCarton does not document a stable programmatic upload endpoint.

With Composer installed, `composer test` is also available. Applications can implement `AIClientInterface` for any structured-output model provider; no AI dependency is required at runtime or after export.
