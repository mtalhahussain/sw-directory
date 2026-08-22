<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'title_en',
        'slug',
        'content',
        'content_en',
        'excerpt',
        'excerpt_en',
        'location',
        'sort_order',
        'meta_title',
        'meta_title_en',
        'meta_description',
        'meta_description_en',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'sort_order'   => 'integer',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function scopeInLocation($query, string $location)
    {
        return $query->where('location', $location)->orderBy('sort_order');
    }

    public function scopeFooter($query)
    {
        return $query->inLocation('footer');
    }

    // ── Translations ─────────────────────────────────────────────────────────

    public function localized(string $field): ?string
    {
        if (app()->getLocale() === 'en') {
            $translated = $this->{$field . '_en'} ?? null;

            if (! empty($translated)) {
                return $translated;
            }
        }

        return $this->{$field};
    }
}
