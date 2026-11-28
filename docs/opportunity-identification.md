# Opportunity identification

This is the investigation asked for in issue #83. It sets out what Glacial Studio is for, how it can succeed or fail, and a ranked list of things to build or fix. Each item has an ID (for example `Q1`, `F3`) so you can ask for it in its own issue or PR.

Everything here comes from reading the repository as it stands on `master` (commit `85c6512`). Where a finding depends on production data or settings I can't see, it says so.

---

## 1. What the project is for

**Glacial Studio** (glacialstudio.co.uk) is the shop window for a one-person UK web studio run by Anders Learmonth. The site has three jobs:

1. **Win client work:** get small businesses and founders to send an enquiry for web development or consulting (from £999).
2. **Promote Glacial Studio's own products:** Better Planner (£2.99/month consumer habit tracker), Scribe MES (£8,999/year enterprise manufacturing system) and Candles (an online shop), plus BeeActive and Booker, which are switched off for now.
3. **Build trust:** a portfolio of past client sites, a founder story, a social-impact pledge (5% of profits to climate and conservation causes) and solid legal and privacy pages.

Behind the scenes it also gives the owner a small operations kit: a contact inbox at a tokenised admin URL, emails when messages arrive (with burst protection), cookieless counting of human visits, a daily stats API for Life OS, and Turnstile, honeypot and rate-limit spam protection.

### What success looks like

| # | Success criterion | How we could measure it |
|---|---|---|
| S1 | The right people find the site (UK small businesses, founders, manufacturers, consumers) | Search impressions and clicks; referrers |
| S2 | Visitors trust it enough to act | Time on page, scroll depth, Meet the Owner and portfolio views |
| S3 | Enquiries come in, and they're qualified (budget, timeline, project type) | Contact messages per week; share that are real leads |
| S4 | Product traffic goes out to each product site | Clicks on "Visit Site" for each product |
| S5 | It costs the owner little time (content changes, spam, admin) | Time from deciding a change to it going live; spam getting through |
| S6 | It stays fast, secure, accessible and legally sound | Core Web Vitals, accessibility checks, accurate policies |

### How it could fail

| # | Failure mode | What's in the code now |
|---|---|---|
| X1 | **Nobody finds it** | `public/robots.txt` blocks **every crawler except Googlebot** (`User-agent: * / Disallow: /`). That shuts out Bing, DuckDuckGo (which uses Bing), Yahoo, Ecosia, Apple and AI answer engines. There's no sitemap, no canonical tags, no Open Graph or Twitter cards, no structured data, and every page shares one meta description. |
| X2 | **The page is too slow and visitors leave** | The About section on the homepage loads `img/wedding-morning-tsp.png`, which is **8.7 MB**, and Meet the Owner loads it again. Only one image on the site is lazy-loaded. It pulls in all of Font Awesome from a CDN and 2 Google font families × 6–7 weights. |
| X3 | **The site contradicts itself and loses trust** | The hero says "Start Your Project" and "Get Started Today", but Contact says "**Currently Unavailable**: not taking on any new projects". Services say "our **team** of experts" while the About section is one founder speaking as "I". Portfolio cards show a placeholder "**Project Date**" label with no date. The section's component is called "testimonials" but there are no testimonials. Meet the Owner says "This page is a starting point… I'll keep adding more detail". |
| X4 | **The audience is muddled** | A £8,999/year enterprise MES sits beside a £2.99 habit app and a candle shop, with one CTA style for all. A manufacturing buyer and a consumer get the same pitch. |
| X5 | **Legal and privacy pages are wrong** | The Privacy Policy and Terms show "Last updated: {{ date() }}", so they **always show today's date**. The privacy policy mentions newsletters, job applications, phone numbers and analytics cookies, none of which exist. The cookie banner asks for consent to "optional analytics cookies" the site doesn't set. There's no company number, registered address or ICO registration shown (needed if the business is a limited company or registered with the ICO). |
| X6 | **No measurement, so no learning** | Only page visits are counted. There's nothing on referrers, CTA clicks, form starts or product click-outs, so we can't tell which change brings in work. |
| X7 | **Owner time is the bottleneck** | Products, services and portfolio live in the database but are only added through **migrations**, so every copy change needs a code change and a deploy. Two services have identical "Starting from £999" pricing and a pipe-delimited `features` field. |
| X8 | **Quiet breakage** | No GitHub workflow runs the tests on pull requests (`copilot-setup-steps.yml` only runs for Copilot's environment). The product image check uses a relative path, `file_exists('img/…')`, which depends on the PHP working directory. **Candles has no `candles.png`, so a live shop shows "Coming Soon".** |
| X9 | **Security of the admin link** | Admin access is a secret token in the URL path (`/admin/messages/{identifier}/{token}`). URLs end up in browser history, server and proxy logs, and in the `Referer` header of any link clicked from that page. |
| X10 | **The impact claim can't be checked** | "5% of profits donated since January 2025" has no named charities, totals or proof. It's a nice differentiator, but it's a risk under consumer-protection rules on green claims if it can't be backed up. |

---

## 2. Viewpoints and personas

Each persona below has: what they want → where the current site lets them down → what would fix it.

**P1. Small UK business owner who needs a website (main audience).** Wants proof of quality, a rough price, a clear process, and confidence a real person will reply.
- Let down by: "Currently Unavailable", one £999 price with no detail of what's included, portfolio cards with no links or outcomes, no reply confirmation.
- Fixed by: Q2, Q4, F1, F2, F3, F4, F6.

**P2. Startup founder with an idea (consulting or MVP).** Wants to know Anders can turn an idea into a product, and what a first engagement looks like.
- Let down by: the Consulting description is one line, and no product case studies show the idea-to-launch journey.
- Fixed by: F2, F3, F5 (Glacial's own products as proof).

**P3. Manufacturing operations or IT manager looking at Scribe MES.** Wants specs, integrations, security, deployment model, references, and a demo or call.
- Let down by: one card with three bullets and a price, then straight off to another site. No demo request, no trust signals.
- Fixed by: F5, F6, F11.

**P4. Consumer browsing Better Planner or Candles.** Wants to understand the product quickly and get to it.
- Let down by: Candles shows "Coming Soon" because its image is missing.
- Fixed by: Q5, F5.

**P5. Referral or returning client checking the studio is legitimate.** Wants consistent branding, a company footprint and up-to-date content.
- Let down by: the always-today policy dates, "team" vs "I", and a thin Meet the Owner page.
- Fixed by: Q3, Q4, Q6, F8.

**P6. Wider audience: recruiters, other developers, collaborators.** Wants to see craft and writing.
- Let down by: the blog link goes off-site and there's no content on this domain.
- Fixed by: F9.

**P7. The owner (Anders) running the site.** Wants to change content in minutes, sort leads and see what's working.
- Let down by: content is migration-only, there's no lead fields or pipeline beyond status, there's no funnel data, and the admin link is a URL token.
- Fixed by: F7, F10, S1, S2.

**P8. Search engines and AI assistants.** Want to crawl the site, understand the business entity and quote it accurately.
- Let down by: robots.txt shuts them out, with no sitemap, schema or Open Graph tags.
- Fixed by: Q1, F4.

---

## 3. Opportunities

**Value:** H = high, M = medium, L = low (effect on enquiries, trust or risk).
**Effort:** S ≈ under ½ day, M ≈ 1–2 days, L ≈ 3+ days.

### Tier 1: Quick wins (fix first: small effort, high leverage)

| ID | Opportunity | Value | Effort | Where | Notes |
|---|---|---|---|---|---|
| **Q1** | **Open the site to all search engines** and add a `sitemap.xml` | H | S | `public/robots.txt`, new route | Allow all agents, keep `Disallow: /archive` for the honeypot, and add `Sitemap:`. A small route can generate the sitemap from the named routes. |
| **Q2** | **Shrink and lazy-load images** | H | S | `public/img/wedding-morning-tsp.png` (8.7 MB), `⚡about`, `⚡meet-the-owner`, product and portfolio images | Convert to WebP/AVIF at display size (~150 KB). Add `loading="lazy"`, `decoding="async"`, `width`/`height`. Delete the unused images (`wedding-morning-tsp-noshadow.png`, `scribe2.png`, `hero-top/bottom.png`, `hero2.png`, `beeactive.jpg` if unused). |
| **Q3** | **Fixed "Last updated" dates on legal pages**, and make the privacy policy and cookie banner match what the site really does | H (legal) | S | `⚡privacy-policy`, `⚡terms-of-service`, cookie banner in `layouts/app.blade.php` | Put real dates in. Remove the newsletter, jobs, phone and analytics-cookie claims. The site only sets essential cookies (session, XSRF) and counts visits without cookies, so the consent banner can become a short notice, or go entirely. |
| **Q4** | **One voice and consistent copy**: pick "I" or "we", and remove "team of experts", "Project Date" and Meet the Owner's "starting point" text | H | S | `⚡services` seed data, `⚡testimonials`, `⚡meet-the-owner` | A solo studio is a selling point (direct contact, no account managers). Say it on purpose. |
| **Q5** | **Fix product image checks** and add the missing Candles image | M | S | `⚡products.blade.php` | Use `public_path('img/'.$product->img)` (or show "Live" based on `link` only), and add `candles.png`. Today a live shop shows "Coming Soon". |
| **Q6** | **Business footprint in the footer**: company number, registered office or ICO number if applicable, and a © line with the legal entity name | M | S | `⚡footer` | Needs facts from you. |
| **Q7** | **Run tests in CI on every PR** (Pest, Pint check, `npm run build`, `node --test` for the beacon) | M | S | `.github/workflows/tests.yml` | Catches breakage before deploy. The suite already passes (84 tests). |

### Tier 2: Conversion and trust (biggest effect on enquiries)

| ID | Opportunity | Value | Effort | Notes |
|---|---|---|---|---|
| **F1** | **An availability switch that changes the page around it** | H | S–M | A config or DB flag (`available`, `waitlist`, `limited`) that changes the hero CTA, the contact banner and the form intro together. When unavailable, turn the form into "**Join the waitlist / tell me about your project for <month>**" so leads aren't lost. Today the hero and contact section contradict each other. |
| **F2** | **A qualifying enquiry form** with optional fields: project type (website, web app, shop, consulting, MES demo, other), budget band, timeline, how they found us | H | M | Extends `ContactMessage` (migration) and the Livewire contact component. Shows these in the admin inbox and the notification email. The answers also feed into tracking (F10) and pricing pages. |
| **F3** | **Auto-reply confirmation email** to the person enquiring ("Thanks, I'll reply within N working days", with a summary of what they sent) | H | S | Reuse the observer and `defer`. Throttle it, and only send after Turnstile passes. Builds trust at the moment of commitment. |
| **F4** | **SEO and sharing metadata**: per-page `description`, canonical, Open Graph and Twitter cards with a branded image, and JSON-LD for `Organization`/`ProfessionalService` (and `Product` for each product) | H | M | `layouts/app.blade.php` plus a `$description` slot per page. Pairs with Q1. |
| **F5** | **Detail pages**: `/work/{slug}` case studies (problem → approach → result → live link → client quote) and `/products/{slug}` (screens, features, pricing, FAQ, CTA) | H | L | Turns thin cards into content that ranks and convinces. Scribe MES's page should have a "**Request a demo**" form (it can reuse the contact form via F2's project type). Needs `slug` columns and content from you. |
| **F6** | **Real testimonials** on case studies and the homepage (quote, name, company, optional photo) | H | M | A new `Testimonial` model, or columns on `past_works`. Needs quotes from clients. |
| **F7** | **"How I work" and pricing packages** (Discovery → Quote with timeframe → Build → Launch → Support), plus 2–3 packages with what's included and an FAQ (hosting, ownership, maintenance, payment terms) | H | M | Turns the founder's quote about "clear timeframes upfront" into a concrete promise. Replaces the identical "Starting from £999" cards. |
| **F8** | **A fuller Meet the Owner page**: real photo (optimised), background, skills and stack, certifications, LinkedIn and GitHub, availability | M | S | Mostly content. |
| **F9** | **Insights or blog on this domain**, or at least the latest posts from dregozone.com pulled from its feed | M | M–L | Long-term SEO and proof of expertise (P2, P6, P8). Start with 3–5 posts answering questions clients ask ("How much does a small business website cost in the UK?"). |
| **F10** | **Conversion tracking without cookies**: extend the existing beacon to record named events (`cta_click`, `form_start`, `form_submit`, `product_click:{slug}`) and the referrer domain, and add them to the stats API | H | M | Reuses `PageVisit` hashing and the bot filtering, so the privacy promise holds. Lets you measure S1–S4 and judge every item above. |
| **F11** | **Separate the audiences in navigation**: "For businesses" (services, work, process), "Software" (Scribe MES), "Apps" (Planner, Candles) | M | M | Fixes X4. It could be as simple as grouping the products section and giving Scribe MES its own CTA. |
| **F12** | **A booking link** (e.g. Cal.com or Calendly) next to the contact form, shown only when available (F1) | M | S | Some prospects would rather book a call than write a message. Needs your choice of tool. |
| **F13** | **Make the impact pledge checkable**: named charities, running total, yearly note or receipts. Otherwise soften the wording. | M | S | Fixes X10. |

### Tier 3: Owner operations, security and code health

| ID | Opportunity | Value | Effort | Notes |
|---|---|---|---|---|
| **S1** | **Proper admin login** (Laravel session auth with 2FA, or signed and expiring magic links) instead of the token in the URL path. Keep the API token, but take it as a `Bearer` header like the stats API. | M–H | M | Fixes X9. The inbox holds personal data under UK GDPR. |
| **S2** | **Edit content in the admin** (products, services, past works, testimonials, availability flag) | H for the owner | L | Removes the need for a migration and deploy for copy changes (X7). It builds on S1. A light Livewire CRUD fits the stack, with no new dependencies. |
| **S3** | **Lead pipeline in the inbox**: notes, follow-up date, filter by status or project type, reply-by-email link | M | M | It builds on the existing `STATUSES` and F2. |
| **S4** | **Data retention for contact messages** (e.g. prune closed messages after 24 months) with a scheduled command, and say so in the privacy policy | M | S | It mirrors the existing `visits:prune`. GDPR storage limitation. |
| **S5** | **Move queries out of Blade** into component methods or computed properties, add an `active()` scope, and cast `features` to an array (JSON) | L | S | Code health. Makes S2 easier. |
| **S6** | **Front-end weight**: subset or self-host fonts (fewer weights) and replace the full Font Awesome CDN with the handful of icons used (inline SVG or a subset) | M | M | Helps with X2 after Q2. Needs your OK if it changes dependencies. |
| **S7** | **Accessibility pass**: `aria-live`/reduced-motion for the rotating hero word and counters, contrast checks on `glacier-500` text, form labels and error links, focus order of the mobile menu | M | M | Also helps SEO and the public-sector or enterprise buyers of Scribe MES. |
| **S8** | **Remove or repurpose leftovers**: `/my-ip` route, the hourly `inspire` scheduled command, and the default Laravel `README.md` (replace it with a short project readme) | L | S | Less surface area. Keep `FormController`: it's the no-JS fallback for the contact form. It does duplicate the Livewire component's sanitising, which could move into one shared class. |

---

## 4. Suggested order

1. **Sprint 1, "be findable, fast and honest" (≈1–2 days):** Q1, Q2, Q3, Q4, Q5, Q7 (and Q6 once you've supplied the facts).
2. **Sprint 2, "stop losing leads" (≈2–3 days):** F1, F3, F2, F4, F10.
3. **Sprint 3, "earn trust" (needs your content):** F7, F8, F6, F13, then F5 (case studies first, then a Scribe MES page with a demo request).
4. **Sprint 4, "owner leverage":** S1 → S2 → S3, S4.
5. **Ongoing:** F9 content, S6/S7 polish, F11 once there's enough product content.

Each item above can become its own issue. Items in the same sprint that touch the same files (Q3/Q4, F1/F2/F3 in the contact component) are best grouped into one PR.

---

## 5. Things that need your input

- **Availability:** are you taking work (or a waitlist) now, and from when? This drives F1 and every CTA.
- **Positioning:** solo "I" or studio "we" (Q4)? Should Scribe MES be promoted more on its own (F11)?
- **Facts for the footer and legal pages:** legal entity, company number, ICO registration, real "last updated" dates (Q3, Q6).
- **Content:** client permission and quotes for testimonials, case-study outcomes, product screenshots, an owner photo (F5, F6, F8).
- **Impact pledge:** which charities and totals can be published (F13).
- **Tools:** a booking tool (F12), and whether new front-end or back-end dependencies are allowed (S1 2FA, S6).
