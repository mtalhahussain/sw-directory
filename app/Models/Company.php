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
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function financials()
    {
        return $this->hasMany(CompanyFinancial::class)->orderBy('period_start', 'desc');
    }

    public function images()
    {
        return $this->hasMany(CompanyImage::class)->orderBy('sort_order');
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Order by: is_premium DESC → priority_order ASC → company_name ASC
     */
    public function scopePrioritised($query)
    {
        return $query
            ->orderByDesc('is_premium')
            ->orderBy('priority_order')
            ->orderBy('company_name');
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    public function getFullAddressAttribute(): string
    {
        return collect([
            $this->street_address,
            trim(($this->postal_code_formatted ?? $this->postal_code) . ' ' . $this->city),
            $this->county,
        ])->filter()->implode(', ');
    }

    // ── Slug helper (kept for compatibility) ─────────────────────────────────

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
}

