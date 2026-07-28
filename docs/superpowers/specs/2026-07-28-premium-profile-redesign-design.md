# Premium Profile Redesign — Design

Sub-project 3 of 4 in the Phase 2 redesign for Företagskatalogen.se (Search & Data
Foundation and Admin Panel Additions are done; Homepage + Free Profile + Mobile is
the remaining sub-project 4, not covered here). This sub-project covers only the
**Premium** company profile's public-facing template — the free/basic profile stays
exactly as it is today.

## Background

Client feedback (Phase 2 brief): Premium profiles should feel like the company's own
mini-website, not a directory listing — explicitly named as "one of the platform's
biggest selling points." The client provided two reference mockups
(`public/images/reference-images/premium.jpeg` and `free.jpeg`) showing a rich,
hero-led Premium template versus a minimal free template with upsell banners. Today,
both tiers render from the same single view
(`resources/views/companies/show.blade.php`) with no visual distinction beyond a
small badge — none of the mockup's hero image, CTA row, map, opening hours,
socials, services, certifications, or FAQ sections exist on the public page today,
even though the admin-side data for six of those (opening hours, socials, services,
certifications, reviews, FAQ) already exists from the Admin Panel Additions
sub-project.

This spec covers the Premium template only. The free template is intentionally left
untouched — it's sub-project 4's job once this sub-project establishes how the two
diverge.

## Scope Decisions

A few mockup elements needed explicit scoping decisions, made during brainstorming:

- **Service-area map polygon + "Verksamhetsområde" served-cities list**: dropped
  entirely. The mockup's shaded service-area blob requires the full Google Maps
  JavaScript API (polygon overlays) rather than the free iframe Embed API, and the
  served-cities list needs a new, unrelated data model. Replaced with a plain
  address + pin map (Embed API only).
- **"Vi hjälper" client-type checklist** (Privatpersoner/Företag/BRF/Fastighetsbolag
  in the mockup): dropped. No existing data source, and building an 8th
  per-company content type for a single checklist wasn't judged worth the scope.
- **USP feature strip** (4 icon badges under the hero): kept, but as **fixed,
  hardcoded content** identical across every Premium profile (translatable via lang
  files) — not a per-company content type.
- **Hero image**: reuses the existing `CompanyImage` model with a new `type='hero'`
  value (no migration needed — `type` is already a plain string column used today
  for `'gallery'`). The admin company form gains a single-image "hero" upload field
  alongside the existing gallery uploader.
- **Verified checkmark** next to the company name: reuses the existing
  `premium_badge` flag. No new field.
- **Google Maps**: the Embed API (a plain iframe URL), not the JS SDK — needs one
  API key with "Maps Embed API" enabled, stored as `GOOGLE_MAPS_EMBED_API_KEY` in
  `.env`. Shows a plain pin at the company's address; no custom overlays.
- **Contact/quote-request CTA**: this is the one genuinely new feature (see below) —
  everything else on the page is either presentation of already-existing data or
  static content.

## New Feature: Lead Capture

The mockup's "Kontakta oss" button and "Behöver du hjälp? Fyll i formuläret..." card
imply a real lead-capture form, not just a `mailto:` link. New pieces:

- **`CompanyLead` model** (`company_id`, `name`, `contact` [phone or email, free
  text], `message`, timestamps). Migration creates `company_leads`, FK to
  `companies` with cascade delete, matching the pattern of the six content-type
  tables from the Admin Panel Additions sub-project.
- **Public submission endpoint**: `POST /foretag/{slug}/leads`, throttled (mirrors
  the existing public review-submission route's `throttle:5,1`), validates `name`
  (required), `contact` (required), `message` (required), creates the `CompanyLead`
  row unconditionally, then — only if `$company->email` is present — sends a
  `CompanyLeadReceived` Mailable to that address with the submitted details. If the
  company has no email on file, the lead is still saved and the visitor still sees
  the normal success confirmation; no email is sent, and this is not treated as an
  error.
- **First Mailable in this codebase.** `.env`'s `MAIL_MAILER` is currently `log`, so
  in local/dev the email lands in `storage/logs/laravel.log` like any other Laravel
  mail until real SMTP is configured for production — that's an infra/deployment
  concern, not something this spec's code needs to handle differently. Sent
  **synchronously** (`Mail::to(...)->send(...)`, not `ShouldQueue`) — the app does
  have queue infrastructure configured (`QUEUE_CONNECTION=database`, used by the
  existing import job), but a low-volume contact form shouldn't gain a dependency
  on a queue worker being actively running; a single synchronous mail send per
  submission is cheap enough not to need it.
- **Admin leads view**: a new top-level admin page (`/admin/leads`, mirroring the
  existing `/admin/reviews` moderation queue's shape — list, no per-row action
  needed since there's no approve/reject workflow, just visibility) showing company
  name, submitter name/contact, message, and date, paginated.

## Page Structure

The Premium template (`resources/views/companies/show-premium.blade.php` — a
distinct file from the existing `show.blade.php`, selected by the controller based
on `$company->is_premium`; see Routing below) is structured top to bottom:

### Hero band (full-width, dark background)

Logo, company name + verified checkmark (`premium_badge`), short
tagline/industry line, star rating + review count (existing `average_rating`/
`reviews_count` accessors), a meta row (location, "Öppet idag HH:MM–HH:MM" computed
from today's `CompanyOpeningHour` row, verified label), the company's
`description`, hero background photo (`CompanyImage` where `type='hero'`, falls
back to a plain dark background with no photo if none uploaded), and the CTA row:
"Kontakta oss" (scrolls to the lead-capture form), "Ring {phone}" (`tel:` link,
shown only if `$company->phone` is set), "Besök hemsida" (external link, shown only
if `$company->website_url` is set).

### USP strip

Four fixed badges (icon + short label), hardcoded and identical on every Premium
page, added to `lang/en/companies.php` / `lang/sv/companies.php`.

### Left column (`col-lg-8`)

1. **Om företaget** — existing `description`/`extended_description`, same content
   as today's view, restyled.
2. **Våra tjänster** — `$company->services` (existing `CompanyService` model),
   grid of icon + title + description cards. No "read more" detail page — full
   description shown inline (or truncated with `Str::limit`, matching the existing
   FAQ-answer-truncation convention from the admin show page).
3. **Lead-capture card** ("Behöver du hjälp? Fyll i formuläret...") — the new
   `CompanyLead` submission form (name, contact, message fields).
4. **Omdömen** — existing reviews section, moved here from its current position at
   the bottom of the page (content/logic unchanged, purely repositioned).
5. **Hitta hit** — address text + a plain pin-only Google Maps Embed iframe
   (`https://www.google.com/maps/embed/v1/place?key={key}&q={address}`), plus a
   "Visa större karta" link to Google Maps proper. No service-area polygon, no
   served-cities list (see Scope Decisions).

### Right column (`col-lg-4`)

1. **Kontaktuppgifter** — existing contact list (address/phone/email/website/
   industry/registered date), **plus** two new blocks using already-existing data:
   an "Öppet idag" expandable row showing the full week's `CompanyOpeningHour`
   entries, and a row of social icon links from `CompanySocial` (only platforms
   with a non-null `url`).
2. **Certifieringar & försäkringar** — `$company->certifications` (existing
   `CompanyCertification` model), icon + title list.
3. **Bilder från våra arbeten** — existing gallery (`CompanyImage` where
   `type='gallery'`), moved here from the left column to match the mockup.
   Capped preview grid (e.g. first 6) with a "Se fler bilder" toggle/link if more
   exist — no lightbox/modal viewer, just an expand-in-place toggle, to keep this
   within the JS-free Bootstrap conventions already used elsewhere in the app.
4. **Vanliga frågor** — `$company->faqs` (existing `CompanyFaq` model), Bootstrap
   accordion.

## Routing / Template Selection

`CompanyController::show` currently always returns `companies.show`. It changes to:

```php
return view($company->is_premium ? 'companies.show-premium' : 'companies.show', compact('company'));
```

The free template (`companies.show`) is untouched by this sub-project — same file,
same content, same route. Only Premium companies (`is_premium = true`) see the new
template. `is_premium` is the same flag already used for search ranking (Search
Tier Rework sub-project) and the admin panel's premium badge — no new "which
template" flag needed.

## Testing Plan

- **`CompanyLead`**: model/factory/migration test (mirrors `CompanyReview`'s
  pattern from Admin Panel Additions).
- **Public lead submission**: feature test asserting a valid submission creates a
  `CompanyLead` row, asserting an email is sent when the company has an
  email (`Mail::fake()` + `Mail::assertSent(CompanyLeadReceived::class)`), and
  asserting no mail is sent (but the row still saves) when the company's email is
  null. Validation-failure tests for missing `name`/`contact`/`message`.
- **Admin leads view**: feature test — guest redirected to login, authenticated
  admin sees submitted leads listed.
- **Template selection**: feature test asserting a premium company's show page
  renders `companies.show-premium` content (e.g. asserts the hero CTA row appears)
  and a non-premium company's show page does not.
- **Premium page rendering**: feature tests asserting each existing-data section
  (services, certifications, gallery, FAQ, opening hours, socials) renders when
  data exists and is omitted/shows an empty-state when it doesn't — following the
  same per-section pattern already used in the admin show-page tests from Admin
  Panel Additions.
- **Hero image admin upload**: feature test extending the existing admin company
  update test — uploading a hero image creates a `CompanyImage` with
  `type='hero'`; re-uploading replaces (not duplicates) the existing hero image
  (upsert semantics, since a company has at most one hero image, unlike gallery
  images which are a list).

## Non-Goals (explicitly out of scope, restated for clarity)

- Free/basic profile redesign (sub-project 4).
- Homepage redesign (sub-project 4).
- Service-area map polygon or served-cities list.
- Per-company USP/feature customization.
- Gallery lightbox/modal viewer.
- Real SMTP configuration for production email delivery (infra, not app code).
