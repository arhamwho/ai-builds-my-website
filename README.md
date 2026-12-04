# AI Builds My Website

A business owner shares what they have (name + city, social links, Google listing, PDFs, price lists, photos).
The app reads it, searches the web, asks about anything it is unsure of, and generates a website the owner can edit,
regenerate section by section, and publish to a public URL. Everything is stored in MySQL.

**Golden rule: never invent facts.** See [DECISIONS.md](DECISIONS.md) for how that is enforced.

## Flow

1. **Intake** - name, city, links, files, pasted text.
2. **Disambiguate** - if several businesses share the name, the user picks one (no guessing).
3. **Research** - fetch links, parse PDFs/CSV, OCR images and scanned PDFs (Gemini vision), Google-grounded web search.
4. **Facts review** - every extracted fact has a verbatim quote from its source. Conflicts (two phone numbers) force the user to choose. Blocked sources (Instagram/Facebook/Google) are flagged and the user can paste the text instead.
5. **Generate** - Gemini writes copy using only confirmed facts; a guard flags any number/email/URL not in the facts.
6. **Edit / regenerate / publish** - edit any section, regenerate one section (with an optional style instruction), pick a colour and a URL, publish at `/s/{slug}`.

## Setup

Requires PHP 8.3+, Composer, MySQL 8.

```bash
composer install
cp .env.example .env
php artisan key:generate

# create the database, then set DB_* in .env if your MySQL user/password differ
mysql -uroot -e "CREATE DATABASE ai_website_builder CHARACTER SET utf8mb4"

# get a free key at https://aistudio.google.com/apikey and put it in .env
#   GEMINI_API_KEY=...
php artisan migrate
php artisan storage:link
php artisan serve
```

Open http://localhost:8000. No API keys are committed; `.env` is git-ignored.

The model is configurable via `GEMINI_MODEL` (default `gemini-3.5-flash-lite`; older models such as `gemini-2.5-flash` are closed to new keys).

### Web search

1. If Gemini's Google-Search grounding is available on your key, it is used first.
2. Otherwise (the free tier currently has no grounding quota) the app falls back to a keyless Brave Search page fetch. This is best-effort and Brave throttles bursts: if it returns nothing the UI says so and you can retry in a minute.
3. For reliable search set `BRAVE_SEARCH_API_KEY` (official Brave Search API); it is used before the keyless fallback.

## Tests

```bash
php artisan test
```

Tests use a fake Gemini client (no key or network needed) and cover the fact guard, quote verification,
same-name disambiguation, conflicting-source resolution, and generate -> edit -> publish -> unpublish.

## Where things live

| | |
|---|---|
| `app/Services/Researcher.php` | orchestrates candidates, fetching, search, extraction |
| `app/Services/WebFetcher.php` | safe fetch (SSRF guard), block / login-wall detection |
| `app/Services/Extractor.php` | AI fact extraction + verbatim-quote verification |
| `app/Services/SiteGenerator.php` | copy generation from confirmed facts, per-section regenerate |
| `app/Services/FactGuard.php` | rejects numbers / emails / URLs not present in confirmed facts |
| `app/Http/Controllers/*` | project/review, editor/publish, public site |

Tables: `projects`, `sources`, `facts`, `sections`.

## Notes

- A project's private URL (`/p/{ulid}`) is its edit link - there are no accounts. Keep it private.
- Generation runs inside the web request (can take up to ~1 minute). Use `php artisan serve` or any PHP server with a long enough timeout.
