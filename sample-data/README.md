# Sample data

Three made-up local businesses for trying the app end to end, without hunting for real data.
Each one exercises a different part of the pipeline, so together they cover every feature
the brief asks for: reading files and links, handling disagreeing sources, blocked social
sites, editing, regenerating a section and publishing.

| File | Used for |
|---|---|
| `1-sharma-salon.txt` | Pasted text with **two different phone numbers** |
| `2-kulhad-chai.txt` | Pasted text: contact details, hours, a short description |
| `2-kulhad-chai-price-list.csv` | A **price list file** to upload |
| `3-little-scholars.txt` | Pasted text for a business that will also get **photos** |

> **Shortcut:** the home page has **Salon**, **Cafe** and **Tuition centre** buttons that fill
> the form with this data in one click. You only need the files in this folder for uploads.

---

## Before you start

1. MySQL is running and `.env` has your `GEMINI_API_KEY` (see the main [README](../README.md)).
2. Start the app with `php artisan serve` and open http://localhost:8000.

**A note on the "Which one is yours?" screen.** These businesses are fictional, but the app
still searches the web for the name and city. If it finds real businesses with a similar name,
it stops and asks you to pick one, because it refuses to guess. For the samples, choose
**None of these**, so only the data you provided is used. This is the "several businesses
with the same name" edge case working as intended.

---

## 1. Sharma Salon, Mumbai: sources that disagree

**Fill in:** click **Salon**, or enter

- Business name: `Sharma Salon`
- City: `Mumbai`
- Social links: `https://instagram.com/sharmasalon_mumbai`
- Anything else: paste the contents of `1-sharma-salon.txt`

**What you should see**

- The text lists two numbers, `98200 11111` and `98200 22222`. On the facts page the
  **Phone** box is outlined in orange with *"Sources disagree, pick one"*.
- If you press **Confirm facts** without choosing, the app refuses and tells you which field
  is unresolved. It never picks a number for you.
- Services come through with their exact prices: Haircut Rs 300, Beard trim Rs 150,
  Bridal makeup from Rs 5000.
- Hover any fact to see the exact sentence it was taken from.

---

## 2. Kulhad Chai House, Pune: reading a file

**Fill in:** click **Cafe**, then **upload `2-kulhad-chai-price-list.csv`** in the files box.

- Business name: `Kulhad Chai House`
- City: `Pune`
- Social links: `https://instagram.com/kulhadchaihouse`
- Anything else: contents of `2-kulhad-chai.txt`
- Files: `2-kulhad-chai-price-list.csv`

**What you should see**

- The CSV shows up under **What we read** as its own source, marked *read*.
- Six menu items with prices (Masala Chai Rs 40 … Vada Pav Rs 20) come **from the file**,
  while phone, email and hours come from the pasted text. Each fact shows which source it
  came from.
- On the generated site, the Services section reads like a printed menu, and every price
  matches the CSV exactly.

---

## 3. Little Scholars Tuition Centre, Delhi: photos and a blocked site

**Fill in:** click **Tuition centre**, then **upload two or three photos** from your phone
(a classroom, a shopfront, anything: JPG or PNG).

- Business name: `Little Scholars Tuition Centre`
- City: `Delhi`
- Social links: `https://facebook.com/littlescholarsdelhi`
- Anything else: contents of `3-little-scholars.txt`

**What you should see**

- Facebook pages sit behind a login wall, so the Facebook source is usually marked
  **blocked**, with the reason. A box appears underneath so you can paste the page's text
  yourself. That's the "social sites that block scraping" edge case.
- The first photo becomes the hero image, and the rest form a gallery. The AI never uses
  stock photos; only your uploads appear.
- If a photo contains text (a notice board, a fee chart), Gemini reads it and any facts
  it finds appear for you to confirm.

---

## Try the golden rule yourself

Once a site is generated, open **Edit & publish** and:

1. **Invent something.** In the About section, add *"Serving the city for 25 years."* and
   press **Save**. A warning appears: the number *25* is not in your confirmed facts.
2. **Regenerate one section.** Type an instruction such as *"shorter and more formal"* next
   to a section and press **Regenerate**. Only that section changes, and its facts stay the same.
3. **Publish.** Pick a web address and a colour, press **Publish site**, and open the live
   link. Unpublish takes it down again.

---

## Suggested demo script (5 minutes)

The brief asks for a video that builds sites for **two real businesses**. A structure that
fits in five minutes:

| Time | What to show |
|---|---|
| 0:00 – 0:30 | The home page and the one rule: never invent facts |
| 0:30 – 2:15 | **Real business 1** (has its own website): paste the link, show *What we read*, confirm facts, generate, publish |
| 2:15 – 3:45 | **Real business 2** (common name, Instagram only): the *Which one is yours?* picker, a blocked Instagram source, pasting its text |
| 3:45 – 4:30 | Sharma Salon from this folder: the phone-number conflict, then adding a fake "25 years" claim and the warning |
| 4:30 – 5:00 | Both live URLs side by side, and the rows in MySQL |

**Picking the real businesses:** a local shop that has its own website reads best, because
websites can be fetched directly, while Instagram and Google Maps usually can't. For the
second, a business with a common name shows off disambiguation well.

---

## If something looks off

- **"Web search returned nothing"** — the free search fallback is rate-limited. Wait a
  minute and submit the form again, or set `BRAVE_SEARCH_API_KEY` in `.env`.
- **"Gemini error 429"** — the free Gemini quota is used up for now. Wait a minute or two.
- **A fact is missing** — add it yourself in *Add anything we missed* on the facts page.
  Anything you type there counts as confirmed.
