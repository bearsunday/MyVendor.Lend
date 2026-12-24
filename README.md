# MyVendor.Lend

## Description

A personal record of things you lent and who you lent them to, so you remember to get them back.
One person uses it, without login. The list shows the loans not yet returned first, the oldest first, 20 to a page.
The stories and their rules are in [stories.md](stories.md).

**[Try it in your browser](https://bearsunday.github.io/MyVendor.Lend/play/)** — PHP compiled to WebAssembly runs the app, and the data stays in your browser. [Reset](https://bearsunday.github.io/MyVendor.Lend/play/?reset) puts the sample data back. The [site](https://bearsunday.github.io/MyVendor.Lend/) also has the Story Docs, the API docs and the ALPS diagram.

The pages are in Japanese or English. The [English site](https://bearsunday.github.io/MyVendor.Lend/en/) has the same in English, with its own [demo](https://bearsunday.github.io/MyVendor.Lend/en/play/).

## Setup

Requires PHP 8.5 or later and Composer.

```bash
composer install
composer sqlite:up    # var/db/lend.sqlite3 with sample loans
```

## Usage

```bash
composer serve        # http://127.0.0.1:8080/ on var/db/lend.sqlite3
composer serve:fake   # http://127.0.0.1:8081/ on the Fake data in var/fake, today fixed to 2026-12-15
composer tests        # coding standard, static analysis and the tests
```

`BEAR_CONTEXT=en-html-app composer serve` shows the pages in English.

`composer serve` sets `LEND_ALLOWED_ORIGIN`, which turns on the same-origin check of the page forms; set it to your origin when you serve the app elsewhere. `LEND_DB_DSN` chooses another database.

The browser demos are built from `app.phar` and `app-en.phar`: `composer sqlite:wasm`, `composer install --no-dev --no-scripts`, `composer compile:wasm`, then `npm ci && npm run smoke && npm run build` in `wasm/`. `.github/workflows/pages.yml` does this and publishes the site.

`composer run-script --list` shows the other commands.

## Documentation

| What | Where |
|---|---|
| Stories and rules | [stories.md](stories.md) |
| Flows, one per story | [Flows](https://bearsunday.github.io/MyVendor.Lend/tags.html), from `tags.html` |
| Vocabulary (ALPS) | [ALPS diagram](https://bearsunday.github.io/MyVendor.Lend/alps.html), drawn from [alps.json](alps.json) with `asd --label title alps.json` |
| How each rule is built | [kata.md](kata.md) |
| Wireframes | [Wireframes](https://bearsunday.github.io/MyVendor.Lend/mock/), from `mock/html/` |
| Words of the pages | `src/Provide/Representation/Messages.php` in English, `JapaneseMessages.php` in Japanese |
| English ALPS, flows and sample names | [en/alps.json](en/alps.json), `en/tags.html`, `var/fake/en/names.json`; `tests/Language/` checks them against the Japanese ones |
| Fake data and JSON Schemas | `var/fake/`, `var/json_schema/` (`composer fake`, `composer schema`) |
| Recorded runs of the stories | `tests/Story/golden/`; `composer story:accept` after reading `var/tmp/story-received/`. In English: `tests/Story/En/golden/`, `composer story:accept:en`, `var/tmp/story-received-en/` |
| Story Docs | [Story Docs](https://bearsunday.github.io/MyVendor.Lend/storydoc/); `composer story:docs` generates `docs/stories/` (run `./vendor/bin/story-screens` first for the screenshots) |

## Links

- [BEAR.Sunday](https://bearsunday.github.io/)
- [BEAR.Kata](https://github.com/bearsunday/BEAR.Kata) — implementation patterns with source and tests
- [Building an app from user stories](https://github.com/bearsunday/BEAR.Kata/blob/1.x/docs/ja/story-driven.md) (Japanese)
