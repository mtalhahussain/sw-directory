<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyFinancial extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'period_start',
        'period_end',
        'net_revenue',
        'gross_profit',
        'operating_profit',
        'profit_before_tax',
        'net_profit',
        'total_assets',
        'total_equity',
        'total_liabilities',
        'current_assets',
        'non_current_assets',
        'current_liabilities',
        'non_current_liabilities',
        'number_of_employees',
        'return_on_equity',
        'profit_margin',
        'equity_ratio',
        'data_source',
        'reported_date',
    ];

    protected $casts = [
        'period_start'         => 'date',
        'period_end'           => 'date',
        'net_revenue'          => 'integer',
        'gross_profit'         => 'integer',
        'operating_profit'     => 'integer',
        'profit_before_tax'    => 'integer',
        'net_profit'           => 'integer',
        'total_assets'         => 'integer',
        'total_equity'         => 'integer',
        'total_liabilities'    => 'integer',
        'current_assets'       => 'integer',
        'non_current_assets'   => 'integer',
        'current_liabilities'  => 'integer',
        'non_current_liabilities' => 'integer',
        'number_of_employees'  => 'integer',
        'return_on_equity'     => 'decimal:2',
        'profit_margin'        => 'decimal:2',
        'equity_ratio'         => 'decimal:2',
        'reported_date'        => 'date',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function getFormattedRevenueAttribute(): string
    {
        if ($this->net_revenue === null) {
            return '–';
        }

        return number_format($this->net_revenue, 0, ',', ' ') . ' kr';
    }
}
