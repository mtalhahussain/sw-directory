<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyOpeningHour extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'day_of_week', 'open_time', 'close_time', 'is_closed'];

    protected $casts = [
        'day_of_week' => 'integer',
        'is_closed'   => 'boolean',
    ];

    // open_time/close_time are deliberately NOT cast to Carbon/datetime: the
    // underlying column is a plain TIME, and Eloquent's datetime cast writes
    // back using the full date format by default, which fights a TIME column.
    // They stay as plain "HH:MM:SS" (or null) strings; the view formats them
    // with substr(), not ->format().

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
