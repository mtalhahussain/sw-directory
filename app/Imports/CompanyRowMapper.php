<?php

namespace App\Imports;

use App\Models\Company;
use App\Models\CompanyFinancial;
use App\Support\SwedishCountyResolver;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CompanyRowMapper
{
   
    public function mapRow(array $row): ?array
    {
        $companyName = $this->cleanStr($this->val($row, ['company_name', 'Company Name']));
        // Remove & character from company name (scraper artefact)
        if ($companyName !== null) {
            $companyName = trim(preg_replace('/\s*&\s*/', ' ', $companyName));
            // Strip leading non-letter/non-digit characters (e.g. ÷ from encoding corruption)
            $companyName = preg_replace('/^[^\p{L}\p{N}]+/u', '', $companyName);
            $companyName = $companyName === '' ? null : $companyName;
        }
        $orgNumber   = $this->normalizeOrgNumber(
            $this->val($row, ['organization_number', 'Organization number', 'org_number'])
        );

        // Skip entirely empty / header-repeat rows
        if ($companyName === null && $orgNumber === null) return null;
        
        // ── Address fields ────────────────────────────────────────────────────
        $rawGeo      = $this->cleanStr($this->val($row, ['address_geography', 'Address & geography']));
        // Column H in the client's Excel is "Registered Address" — use it as the street address
        // when no explicit Street Address column is present.
        $rawStreet   = $this->cleanStr($this->val($row, ['street_address', 'Street Address', 'Registered Address', 'Adress', 'Gatuadress', 'Besöksadress']));
        $rawPostal   = $this->cleanStr($this->val($row, ['postal_code', 'Postal Code', 'Postnummer']));
        $rawCity     = $this->cleanStr($this->val($row, ['city', 'City', 'Ort', 'Stad']));

        // Fall back to parsing Address & geography only when explicit columns are absent
        if ($rawStreet === null || $rawPostal === null || $rawCity === null) {
            $parsed    = $this->parseAddressGeography($rawGeo);
            $rawStreet = $rawStreet ?? $parsed['street'];
            $rawPostal = $rawPostal ?? $parsed['postal_code'];
            $rawCity   = $rawCity   ?? $parsed['city'];
        }

        [$postalCode, $postalFormatted] = $this->normalizePostalCode($rawPostal);

        // ── SNI ───────────────────────────────────────────────────────────────
        $rawSni = $this->cleanStr($this->val($row, ['sni_code', 'SNI codes (minimum 2-digit, preferably full 5-digit)']));
        [$sniCode, $sniDescription] = $this->parseSniCode($rawSni);

        // ── Board members ─────────────────────────────────────────────────────
        $boardRaw = $this->val($row, ['board_members', 'Board Members']);
        $boardJson = $this->parseBoardMembers($boardRaw);

        $now = now()->toDateTimeString();

        // ── Slug ─────────────────────────────────────────────────────────────
        $slugBase   = Str::slug($companyName ?? 'company');
        $orgDigits  = preg_replace('/\D/', '', $orgNumber ?? '');
        $slug       = $orgDigits ? $slugBase . '-' . $orgDigits : $slugBase;

        $company = [
            'slug'                    => $slug,
            'company_name'            => $companyName,
            'organization_number'     => $orgNumber,
            'legal_form'              => $this->cleanStr($this->val($row, ['legal_form', 'Legal form'])),
            'registration_date'       => $this->parseDate($this->val($row, ['registration_date', 'Registration Date'])),
            'status'                  => $this->mapStatus($this->val($row, ['status', 'Current Status', 'Current Status (active, liquidated, bankrupt, deregistered)'])),

            // Address
            'address_geography'       => $rawGeo,
            'registered_address'      => $this->cleanStr($this->val($row, ['registered_address', 'Registered Address'])),
            'street_address'          => $rawStreet,
            'postal_code'             => $postalCode,
            'postal_code_formatted'   => $postalFormatted,
            'city'                    => $rawCity,
            // The source file's own county column is unreliable (it carries the
            // country name "Sweden" for every row, not a län) — derive it from
            // the postal code instead. See SwedishCountyResolver.
            'county'                  => SwedishCountyResolver::resolve($postalCode),

            // Industry
            'industry_classification' => $this->cleanStr($this->val($row, ['industry_classification', 'Industry Classification'])),
            'sni_code'                => $sniCode,
            'sni_description'         => $sniDescription,
            'industry_description'    => $this->cleanStr($this->val($row, ['industry_description', 'Industry description'])),
            'business_activity'       => $this->cleanStr($this->val($row, ['business_activity', 'Primary and secondary business activity'])),

            // Management
            'management_roles'        => $this->cleanManagementRoles($this->val($row, ['management_roles', 'Management and Roles'])),
            'board_members'           => $boardJson,
            'ceo'                     => $this->cleanStr($this->val($row, ['ceo', 'CEO / Managing Director'])),
            'company_signatories'     => $this->cleanStr($this->val($row, ['company_signatories', 'Company signatories'])),
            'auditors'                => $this->cleanStr($this->val($row, ['auditors', 'Auditors'])),

            'created_at'              => $now,
            'updated_at'              => $now,
        ];

        $financial = [
            'period_start'        => $this->parseDate($this->val($row, ['financial_start_year', 'Latest Financial Start year', 'Latest Financial Year'])),
            'period_end'          => $this->parseDate($this->val($row, ['financial_end_year', 'Latest Financial End year'])),
            'net_revenue'         => $this->toInt($this->val($row, ['revenue', 'Revenue / Turnover'])),
            'net_profit'          => $this->toInt($this->val($row, ['net_result', 'Net result'])),
            'number_of_employees' => $this->toInt($this->val($row, ['employees', 'Number of employees'])),
            'total_equity'        => $this->toInt($this->val($row, ['equity', 'Equity'])),
        ];

        return ['company' => $company, 'financial' => $financial];
    }

    /**
     * Bulk-insert mapped rows with duplicate skipping.
     *
     * A row is a duplicate if the combination of:
     *   company_name + period_start + period_end
     * already exists in the database OR appears more than once in this chunk.
     *
     * @return array{inserted: int, duplicates: int}
     */
    public function bulkUpsert(array $rows): array
    {
        if (empty($rows)) {
            return ['inserted' => 0, 'duplicates' => 0];
        }

        $now            = now()->toDateTimeString();
        $duplicateCount = 0;

        // ── 1. Deduplicate within this chunk by composite key ─────────────────
        $seenKeys   = [];
        $uniqueRows = [];

        foreach ($rows as $row) {
            $name  = $row['company']['company_name'] ?? null;
            $start = $row['financial']['period_start'] ?? '';
            $end   = $row['financial']['period_end']   ?? '';

            if ($name === null) {
                $duplicateCount++;
                continue;
            }

            $key = $name . '|' . $start . '|' . $end;

            if (isset($seenKeys[$key])) {
                $duplicateCount++;
                continue;
            }

            $seenKeys[$key] = true;
            $uniqueRows[]   = $row;
        }

        if (empty($uniqueRows)) {
            return ['inserted' => 0, 'duplicates' => $duplicateCount];
        }

        // ── 2. Check DB for already-existing (company_name, period_start, period_end) ─
        $incomingNames = array_values(array_unique(array_filter(
            array_map(fn ($r) => $r['company']['company_name'] ?? null, $uniqueRows)
        )));

        $existingSet = CompanyFinancial::join('companies', 'companies.id', '=', 'company_financials.company_id')
            ->whereIn('companies.company_name', $incomingNames)
            ->select(['companies.company_name', 'company_financials.period_start', 'company_financials.period_end'])
            ->get()
            ->mapWithKeys(function ($r) {
                $s = $r->period_start ? $r->period_start->format('Y-m-d') : '';
                $e = $r->period_end   ? $r->period_end->format('Y-m-d')   : '';
                return [$r->company_name . '|' . $s . '|' . $e => true];
            })
            ->all();

        $newRows = [];
        foreach ($uniqueRows as $row) {
            $name  = $row['company']['company_name'] ?? null;
            $start = $row['financial']['period_start'] ?? '';
            $end   = $row['financial']['period_end']   ?? '';
            $key   = $name . '|' . $start . '|' . $end;

            if (isset($existingSet[$key])) {
                $duplicateCount++;
            } else {
                $newRows[] = $row;
            }
        }

        if (empty($newRows)) {
            return ['inserted' => 0, 'duplicates' => $duplicateCount];
        }

        // ── 3. Resolve company IDs — insert new companies, reuse existing ─────
        $newRowNames = array_values(array_unique(array_filter(
            array_map(fn ($r) => $r['company']['company_name'] ?? null, $newRows)
        )));

        $existingCompanyIds = Company::whereIn('company_name', $newRowNames)
            ->pluck('id', 'company_name')
            ->all();

        // Collect company data for names not yet in DB
        $companyInsertData = [];
        foreach ($newRows as $row) {
            $name = $row['company']['company_name'] ?? null;
            if ($name && ! isset($existingCompanyIds[$name]) && ! isset($companyInsertData[$name])) {
                $companyInsertData[$name] = $row['company'];
            }
        }

        if (! empty($companyInsertData)) {
            try {
                Company::insert(array_values($companyInsertData));
            } catch (\Throwable $e) {
                Log::error('bulkUpsert: Company::insert failed', [
                    'error' => $e->getMessage(),
                    'count' => count($companyInsertData),
                ]);
                throw $e;
            }
        }

        // Re-fetch all IDs (existing + freshly inserted)
        $companyIdMap = Company::whereIn('company_name', $newRowNames)
            ->pluck('id', 'company_name')
            ->all();

        if (empty($companyIdMap)) {
            Log::error('bulkUpsert: companyIdMap empty after insert', [
                'newRowNames_count'     => count($newRowNames),
                'companyInsertData'     => count($companyInsertData),
                'first_name'            => $newRowNames[0] ?? 'none',
            ]);
        }

        // ── 4. Build and insert financial records ─────────────────────────────
        $financialsToInsert = [];
        $insertedCount      = 0;

        foreach ($newRows as $row) {
            $name      = $row['company']['company_name'] ?? null;
            $companyId = $companyIdMap[$name] ?? null;

            if (! $companyId) {
                $duplicateCount++;
                continue;
            }

            $financialsToInsert[] = array_merge(
                ['company_id' => $companyId],
                $row['financial'],
                ['created_at' => $now, 'updated_at' => $now]
            );
            $insertedCount++;
        }

        if (! empty($financialsToInsert)) {
            try {
                CompanyFinancial::insert($financialsToInsert);
            } catch (\Throwable $e) {
                Log::error('bulkUpsert: CompanyFinancial::insert failed', [
                    'error' => $e->getMessage(),
                    'count' => count($financialsToInsert),
                ]);
                throw $e;
            }
        }

        return [
            'inserted'   => $insertedCount,
            'duplicates' => $duplicateCount,
        ];
    }

    // =========================================================================
    // Cleaning helpers
    // =========================================================================

    /**
     * Strip invisible / problematic Unicode characters from a string.
     *
     * Removes:
     *  - ASCII control chars (0x00-0x08, 0x0B, 0x0C, 0x0E-0x1F, 0x7F)
     *  - C1 control block (0x80-0x9F)
     *  - Zero-width / directional markers: U+200B-U+200F, U+2028, U+2029, U+FEFF
     *  - Soft hyphen U+00AD
     * Normalises:
     *  - Non-breaking space U+00A0 → regular space
     *  - Runs of spaces (not newlines) collapsed to single space per line
     */
    private function stripSpecialChars(string $value): string
    {
        // Decode HTML entities first (scraped data may contain &amp; &lt; &gt; etc.)
        $v = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Replace non-breaking space with regular space
        $v = str_replace("\xc2\xa0", ' ', $v);

        // Remove zero-width, directional, BOM, soft-hyphen characters
        $v = preg_replace('/[\x{200B}-\x{200F}\x{2028}\x{2029}\x{FEFF}\x{00AD}]/u', '', $v);

        // Remove ASCII control characters (keep \t, \n, \r for multiline fields)
        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v);

        // Remove C1 control block (U+0080–U+009F)
        $v = preg_replace('/[\x{0080}-\x{009F}]/u', '', $v);

        // Collapse multiple spaces (not newlines) on each line to a single space
        $v = preg_replace('/[ \t]+/', ' ', $v);

        return $v;
    }

    /**
     * Trim, strip special chars, and return null if empty.
     *
     * After removing invisible/control characters, also strips leading and
     * trailing punctuation junk ( . , / - + ) ( * _ = ~ # @ ! ? ; : | \ ` ' " )
     * so values like "---Company Name---" or "...City..." are cleaned up.
     * Characters in the MIDDLE of a value are preserved (e.g. "559045-9185").
     */
    private function cleanStr(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $v = trim($this->stripSpecialChars($value));

        // Strip leading / trailing punctuation junk (but not letters, digits, brackets that
        // might be part of Swedish company names like "AB (publ)")
        $v = trim($v, " \t\n\r\0\x0B.,/-+)(*_=~#@!?;:|\\`'\"");

        // Trim once more in case stripping punctuation exposed more whitespace
        $v = trim($v);

        return $v === '' ? null : $v;
    }

    /**
     * Normalize organization number: remove spaces, keep dashes.
     * E.g. "559045 - 9185" or "559045  9185" → "559045-9185"
     */
    private function normalizeOrgNumber(?string $value): ?string
    {
        $v = $this->cleanStr($value);
        if ($v === null) {
            return null;
        }
        // Remove all whitespace
        $v = preg_replace('/\s+/', '', $v);
        // Ensure exactly one dash between the two parts if a dash is present
        // Format: NNNNNN-NNNN  or  NNNNNNNN (no dash) — leave as-is after stripping spaces
        return $v;
    }

    /**
     * Normalize postal code.
     * Returns [stripped, formatted]  e.g.  ["72591", "725 91"]
     */
    private function normalizePostalCode(?string $value): array
    {
        $v = $this->cleanStr($value);
        if ($v === null) {
            return [null, null];
        }
        $stripped = preg_replace('/\s+/', '', $v);          // "72591"
        // Re-format as "NNN NN" if exactly 5 digits
        $formatted = (preg_match('/^\d{5}$/', $stripped))
            ? substr($stripped, 0, 3) . ' ' . substr($stripped, 3)
            : $v;                                            // keep original if unexpected format
        return [$stripped, $formatted];
    }

    /**
     * Parse "Uddstigen 7, 725 91 Västerås" into street / postal_code / city.
     * Returns array with keys street, postal_code, city (all nullable).
     */
    private function parseAddressGeography(?string $value): array
    {
        $blank = ['street' => null, 'postal_code' => null, 'city' => null];
        $v     = $this->cleanStr($value);
        if ($v === null) {
            return $blank;
        }

        // Pattern: "<street>, <NNN NN|NNNNN> <city>"
        if (preg_match('/^(.+?),\s*(\d{3}\s?\d{2})\s+(.+)$/', $v, $m)) {
            [$stripped] = $this->normalizePostalCode(trim($m[2]));
            return [
                'street'      => trim($m[1]),
                'postal_code' => $stripped,
                'city'        => trim($m[3]),
            ];
        }

        return $blank;
    }

    /**
     * Split "86221 Specialistläkarverksamhet inom öppenvård" into
     * ["86221", "Specialistläkarverksamhet inom öppenvård"].
     */
    private function parseSniCode(?string $value): array
    {
        $v = $this->cleanStr($value);
        if ($v === null) {
            return [null, null];
        }
        if (preg_match('/^(\d+)\s+(.+)$/', $v, $m)) {
            return [$m[1], trim($m[2])];
        }
        // Value is code only (no description)
        if (preg_match('/^\d+$/', $v)) {
            return [$v, null];
        }
        // Value is description text only (no leading code)
        return [null, $v];
    }

    /**
     * Convert multiline board members text into a JSON-encoded array.
     * Each non-empty line becomes one element.
     */
    private function parseBoardMembers(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $v = trim($this->stripSpecialChars($value));
        if ($v === '') {
            return null;
        }
        $lines = array_values(
            array_filter(
                array_map(fn ($l) => trim($this->stripSpecialChars($l)), preg_split('/[\r\n]+/', $v)),
                fn ($l) => $l !== ''
            )
        );
        return count($lines) > 0 ? json_encode($lines, JSON_UNESCAPED_UNICODE) : null;
    }

    /**
     * Collapse runs of whitespace in management_roles multiline text.
     */
    private function cleanManagementRoles(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $v = trim($this->stripSpecialChars($value));
        if ($v === '') {
            return null;
        }
        // Sanitize and normalise each line: strip special chars, collapse spaces, trim
        $lines = array_map(
            fn ($l) => trim($this->stripSpecialChars($l)),
            preg_split('/[\r\n]+/', $v)
        );
        return implode("\n", array_filter($lines, fn ($l) => $l !== '')) ?: null;
    }

    /**
     * Convert a numeric string to integer, or return null.
     * Strips thousands separators (space / comma / period used as separator).
     */
    private function toInt(?string $value): ?int
    {
        $v = $this->cleanStr($value);
        if ($v === null) {
            return null;
        }
        // Remove spaces, non-breaking spaces, and common thousands separators
        // but preserve a leading minus sign
        $v = preg_replace('/[\s\xc2\xa0,]/u', '', $v);   // spaces + nbsp + commas
        // Remove periods used as thousands sep (e.g. "1.234") but keep decimal dot
        // Heuristic: if only one period and ≤2 digits after it → decimal; else thousands sep
        if (preg_match('/^-?\d+\.\d{1,2}$/', $v)) {
            // Looks like a decimal — round to int
            return (int) round((float) $v);
        }
        $v = str_replace('.', '', $v);  // remove remaining periods (thousands seps)
        return is_numeric($v) ? (int) $v : null;
    }

    // =========================================================================
    // Lookup helpers
    // =========================================================================

    /**
     * Fuzzy column lookup: tries exact key first, then normalised key.
     */
    private function val(array $row, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
                $v = $row[$key];
                // OpenSpout returns date cells as DateTimeImmutable — format directly
                if ($v instanceof \DateTimeInterface) {
                    return $v->format('Y-m-d');
                }
                return (string) $v;
            }
            $normalised = $this->normaliseKey($key);
            foreach ($row as $rowKey => $value) {
                if ($this->normaliseKey((string) $rowKey) === $normalised) {
                    if ($value === null || $value === '') return null;
                    if ($value instanceof \DateTimeInterface) {
                        return $value->format('Y-m-d');
                    }
                    $v = (string) $value;
                    return $v !== '' ? $v : null;
                }
            }
        }
        return null;
    }

    private function normaliseKey(string $key): string
    {
        return strtolower(preg_replace('/[^a-z0-9]+/i', '_', $key));
    }

    private function parseDate(?string $value): ?string
    {
        $v = $this->cleanStr($value);
        if ($v === null) {
            return null;
        }
        // Already YYYY-MM-DD
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return $v;
        }
        // DD/MM/YYYY
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $v, $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }
        // DD-MM-YYYY
        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $v, $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }
        // YYYY/MM/DD
        if (preg_match('/^(\d{4})\/(\d{2})\/(\d{2})$/', $v, $m)) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }
        // Excel serial (integer) — guard for CSV edge case
        if (ctype_digit($v) && (int) $v > 40_000) {
            $date = \DateTime::createFromFormat('U', (string) (((int) $v - 25569) * 86400));
            return $date ? $date->format('Y-m-d') : null;
        }
        // Year only: YYYY (e.g. "2022") — treat as Jan 1 of that year
        if (preg_match('/^\d{4}$/', $v)) {
            return $v . '-01-01';
        }
        return null;
    }

    private function mapStatus(?string $value): string
    {
        return match (strtolower(trim((string) $value))) {
            'aktiv'         => 'active',
            'active'        => 'active',
            'likviderad'    => 'dissolved',
            'dissolved'     => 'dissolved',
            'liquidated'    => 'dissolved',
            'konkurs'       => 'bankrupt',
            'bankrupt'      => 'bankrupt',
            'avregistrerad' => 'deregistered',
            'deregistered'  => 'deregistered',
            default         => 'active',
        };
    }
}
