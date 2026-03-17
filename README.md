# SW Directory

A minimal Swedish company directory — inspired by [allabolag.se](https://www.allabolag.se). Built with Laravel 12 + Blade + MySQL.

---

## Features

**Public**
- `/foretag` — Browse & search companies
- `/foretag/{slug}` — Company detail page
- `/sida/{slug}` — Static content pages

**Admin Panel** (`/admin`)
- Dashboard with stats
- Companies — full CRUD, soft delete, restore, toggle active, premium/highlighted flags, logo & gallery images
- Pages — CMS for static pages
- Import Logs — view history of bulk data imports

---

## Models

| Model | Description |
|---|---|
| `Company` | Core company data — org number, address, industry, financials snapshot, board members, SEO fields |
| `CompanyFinancial` | Yearly financials per company — revenue, profit, assets, equity ratios |
| `CompanyImage` | Gallery images with sort order |
| `ImportLog` | Tracks bulk JSON import jobs with status & error details |
| `Page` | Static CMS pages |

---

## Setup

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
npm install && npm run build
php artisan storage:link
```

---

## Data Import

Client data is in JSON format (scraped from allabolag.se). Import command *(to be built)*:

```bash
php artisan import:companies /path/to/file.json
```

**Transformations applied during import:**
- Swedish status → English (`Aktiv` → `active`, `Likviderad` → `dissolved` etc.)
- Date format: DD/MM/YYYY → Y-m-d
- Registered address parsed into street, postal code, city
- SNI codes split — primary stored in `industry_code`, all stored in `sni_codes` JSON
- Management/Roles text parsed into structured `board_members` JSON
- Slug auto-generated from company name + org number
- Upsert on `org_number` — safe to re-run

**Pending client confirmation:**
- [ ] Org numbers unmasked in full file?
- [ ] Date format DD/MM/YYYY confirmed?
- [ ] County field has actual Län names?
- [ ] Financial fields populated for most records?
- [ ] Total record count?

---

## Migration: Columns To Add

A migration needs to be created to add:
- `source_url` — original allabolag.se URL
- `sni_codes` — JSON, all SNI codes
- `auditors` — JSON
