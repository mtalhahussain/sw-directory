<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Company extends Model
{
    use HasFactory, SoftDeletes;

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

    public function resolveRouteBinding($value, $field = null): ?self
    {
        return $this->withTrashed()->where($field ?? $this->getRouteKeyName(), $value)->first();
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

    public function reviews()
    {
        return $this->hasMany(CompanyReview::class);
    }

    public function leads()
    {
        return $this->hasMany(CompanyLead::class);
    }

    public function approvedReviews()
    {
        return $this->hasMany(CompanyReview::class)->where('is_approved', true);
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

    public function getAverageRatingAttribute(): ?float
    {
        $avg = $this->relationLoaded('approvedReviews')
            ? $this->approvedReviews->avg('rating')
            : $this->approvedReviews()->avg('rating');

        return $avg !== null ? round((float) $avg, 1) : null;
    }

    public function getReviewsCountAttribute(): int
    {
        return $this->relationLoaded('approvedReviews')
            ? $this->approvedReviews->count()
            : $this->approvedReviews()->count();
    }

    public function getTodayOpeningHourAttribute(): ?CompanyOpeningHour
    {
        $todayIndex = (int) now()->format('N') - 1;

        return $this->openingHours->firstWhere('day_of_week', $todayIndex);
    }

    public static function generateSlug(string $name, string $orgNumber): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i    = 1;

        while (self::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $orgNumber;
            if ($i > 1) {
                $slug .= '-' . $i;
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

