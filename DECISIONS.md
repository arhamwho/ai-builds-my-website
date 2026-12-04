# DECISIONS

## Key choices

**1. "Never invent facts" is enforced in code, not just in the prompt.**
- *Extraction*: the model must return a verbatim `quote` for each fact. We check the quote really exists in the source text; phone numbers must match the quote digit for digit, emails must appear in it. Unsupported facts are dropped.
- *User confirmation*: nothing reaches the website until the user confirms it on the facts screen. The generator only sees confirmed facts.
- *Generation guard*: after the AI writes copy, `FactGuard` checks that every number, email and URL in it exists in the confirmed facts. One automatic retry; if it still fails the section is kept but shown with a visible "not found in your facts" warning.
- *Contact details* (phone, email, address, hours, gallery) are rendered directly from confirmed facts / uploaded images. The AI never writes them. Images are only the user's own uploads - no stock photos.
- AI web-search results are summarised by a model, so facts from them are labelled "AI search - verify" and are unchecked by default.

**2. Edge cases**
- *Several businesses with the same name*: a grounded search returns candidates; if more than one, the flow stops and asks the user to choose (or "none of these"). Skipped when the user gives a Google listing link.
- *Sources that disagree*: facts are normalised (digits-only phones, lower-case emails) and compared. A conflicting single-value field (phone, email, address, hours) blocks submission until the user picks one, types another, or leaves it out. Matching values from two sources are merged and shown as corroborated.
- *Blocked scraping*: 401/403/429/999 responses, login walls (Instagram, Facebook...) and JS-only pages (Google Maps) are detected and shown as "blocked" with the reason. Only public preview text (og tags) is used. The user can paste the text from that page and we extract facts from it.
- *Scanned PDFs / photos of price lists*: Gemini vision transcribes them.
- *Prompt injection / SSRF*: source text is treated as data in the prompt; fetching refuses private and reserved IPs; generated text is escaped in Blade.

**3. Search**: Gemini Google-Search grounding when available, otherwise real search-result snippets (Brave) that Gemini reads as plain text. Using real snippets means extracted quotes are verifiable against genuine text. Search-derived facts are always labelled "verify". The keyless scraper is fragile by nature (rate limits), so an official API key is supported and the UI degrades to "use what you gave us" with a clear message.

**4. Stack**: Laravel + MySQL, server-rendered Blade + Tailwind via CDN (no build step), Gemini via plain HTTP (free key, no extra SDK). Synchronous pipeline inside the request with a loading overlay: simplest thing that works in a day.

**5. No accounts.** Each project gets an unguessable ULID edit link. Fast to build and use; see "what's next" for the proper version.

**6. Publishing** = set a slug and `published` status; the page is rendered live from MySQL at `/s/{slug}`. Unpublish is one click.

## What I cut (one-day scope)

- User accounts / auth, and rate limiting. Anyone with the edit link can edit.
- Queued jobs and progress streaming (the request blocks up to ~1 min).
- Version history / undo for sections (regenerate overwrites; edit by hand to restore).
- Real Google Places API and the Instagram/Facebook APIs (need keys / approval). We rely on public pages, grounded search and user-pasted text.
- XLSX parsing (CSV, TXT, PDF and images work).
- Drag-and-drop section ordering, multiple page templates, custom domains, image captions/selection.
- Verifying claims that are not numbers/links (e.g. an adjective that overstates). The prompt forbids superlatives but the guard does not detect them.
- Fuzzy matching of near-duplicate values ("9am-5pm" vs "9 to 5").

## What's next

1. Move research and generation to queued jobs with live progress.
2. Accounts + per-user project list; custom domains / subdomains.
3. Google Places API for authoritative address/phone/hours/reviews; official social APIs.
4. Section version history and side-by-side regenerate.
5. A second-pass LLM "claim checker" that maps every sentence to the facts it uses (fact IDs), to catch non-numeric claims.
6. More templates, image selection and captions, SEO/Open Graph metadata, analytics.
