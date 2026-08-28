<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    public const HOMEPAGE_CACHE_TTL = 86400;

    /**
     * Recompute and force-refresh the homepage dropdown/count caches.
     *
     * These queries scan the full companies table (800K+ rows) and take
     * 15-25s cold — fine here since imports already run as a long background
     * job, but never acceptable on a user-facing request. Call this right
     * after an import completes so the cache is always warm before the next
     * page view, instead of leaving Cache::remember() to eat the cold cost
     * on whichever visitor happens to hit it after the TTL expires.
     */
    public static function refreshHomepageCaches(): void
    {
        Cache::put('companies:counties', static::active()->distinct()->orderBy('county')->pluck('county')->filter()->values(), self::HOMEPAGE_CACHE_TTL);

        Cache::put('companies:industries', static::active()->select('sni_code', 'industry_classification')->distinct()
            ->orderBy('industry_classification')
            ->pluck('industry_classification', 'sni_code')->filter()->unique(), self::HOMEPAGE_CACHE_TTL);

        Cache::put('companies:active-count', static::active()->count(), self::HOMEPAGE_CACHE_TTL);
    }

    protected static function boot(): void
    {
        parent::boot();

        static::saving(function (Company $company) {
            if (blank($company->slug)) {
                $company->slug = static::generateSlug(
                    $company->company_name ?? '',
                    $company->organization_number ?? '',
                    $company->getKey()
                );
            }
        });

        // Homepage premium spotlight samples from a cached id pool (see
        // CompanyController@index) — bust it whenever premium/badge/featured
        // or status changes, so toggling a company's display flags in the
        // admin panel shows up immediately instead of waiting out the cache TTL.
        static::saved(function (Company $company) {
            if ($company->wasChanged(['is_premium', 'premium_badge', 'is_highlighted', 'status'])) {
                Cache::forget('companies:premium-ids');
            }
        });

        static::deleted(function () {
            Cache::forget('companies:premium-ids');
        });
    }

    protected $fillable = [
        'slug',
        'company_name',
        'organization_number',
        'legal_form',
        'registration_date',
        'status',

        // Premium / display
        'is_premium',
        'premium_badge',
        'is_highlighted',
        'priority_order',
        'google_place_id',
        'logo_path',
        'description',
        'extended_description',

        // Address
        'address_geography',
        'registered_address',
        'street_address',
        'postal_code',
        'postal_code_formatted',
        'city',
        'county',
        'phone',
        'website_url',
        'email',
        'latitude',
        'longitude',

        // Industry
        'industry_classification',
        'sni_code',
        'sni_description',
        'industry_description',
        'business_activity',
        'client_types',
        'service_areas',

        // Management
        'management_roles',
        'board_members',
        'ceo',
        'company_signatories',
        'auditors',
    ];

    protected $casts = [
        'registration_date' => 'date',
        'board_members'     => 'array',
        'is_premium'        => 'boolean',
        'premium_badge'     => 'boolean',
        'is_highlighted'    => 'boolean',
        'priority_order'    => 'integer',
        'latitude'          => 'decimal:7',
        'longitude'         => 'decimal:7',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getRouteKey(): mixed
    {
        return $this->slug ?: $this->getKey();
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        if ($field !== null) {
            return $this->where($field, $value)->first();
        }

        return $this
            ->where('slug', $value)
            ->orWhere('id', $value)
            ->first();
    }

    public function resolveSoftDeletableRouteBinding($value, $field = null): ?self
    {
        if ($field !== null) {
            return $this->withTrashed()->where($field, $value)->first();
        }

        return $this->withTrashed()
            ->where('slug', $value)
            ->orWhere('id', $value)
            ->first();
    }

    public function financials()
    {
        return $this->hasMany(CompanyFinancial::class)->orderBy('period_start', 'desc');
    }

    public function images()
    {
        return $this->hasMany(CompanyImage::class)->orderBy('sort_order');
    }

    public function openingHours()
    {
        return $this->hasMany(CompanyOpeningHour::class)->orderBy('day_of_week');
    }

    public function socials()
    {
        return $this->hasMany(CompanySocial::class);
    }

    public function faqs()
    {
        return $this->hasMany(CompanyFaq::class)->orderBy('sort_order');
    }

    public function certifications()
    {
        return $this->hasMany(CompanyCertification::class)->orderBy('sort_order');
    }

    public function services()
    {
        return $this->hasMany(CompanyService::class)->orderBy('sort_order');
    }

    public function leads()
    {
        return $this->hasMany(CompanyLead::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeGeocoded($query)
    {
        return $query->whereNotNull('latitude')->whereNotNull('longitude');
    }

    public function scopePrioritised($query)
    {
        return $query
            ->orderByDesc('is_premium')
            ->orderBy('priority_order')
            ->orderBy('company_name');
    }

    public function getFullAddressAttribute(): string
    {
        $parts = collect([
            $this->street_address,
            trim(($this->postal_code_formatted ?? $this->postal_code) . ' ' . $this->city),
            $this->county,
        ])->filter();

        // Fall back to registered_address when structured fields are all empty
        if ($parts->isEmpty() && $this->registered_address) {
            return $this->registered_address;
        }

        return $parts->implode(', ');
    }

    public function getTodayOpeningHourAttribute(): ?CompanyOpeningHour
    {
        $todayIndex = (int) now()->format('N') - 1;

        return $this->openingHours->firstWhere('day_of_week', $todayIndex);
    }

    public function getClientTypesListAttribute(): array
    {
        return $this->splitCommaList($this->client_types);
    }

    public function getServiceAreasListAttribute(): array
    {
        return $this->splitCommaList($this->service_areas);
    }

    private function splitCommaList(?string $value): array
    {
        if (blank($value)) {
            return [];
        }

        return collect(explode(',', $value))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->values()
            ->all();
    }

    public static function generateSlug(string $name, string $orgNumber, ?int $exceptId = null): string
    {
        $base = Str::slug(trim($name) ?: 'company');
        $base = $base !== '' ? $base : 'company';

        $orgDigits = preg_replace('/\D/', '', $orgNumber ?? '');
        $slug      = $base;
        $i         = 1;

        if ($orgDigits !== '') {
            $slug = $base . '-' . $orgDigits;
        }

        while (self::query()->where('slug', $slug)->when($exceptId !== null, fn ($q) => $q->where('id', '!=', $exceptId))->exists()) {
            if ($orgDigits !== '') {
                $slug = $base . '-' . $orgDigits . '-' . $i;
            } else {
                $slug = $base . '-' . $i;
            }
            $i++;
        }

        return $slug;
    }

    public function getImagesCountAttribute(): int
    {
        return $this->images()->count();
    }
}

