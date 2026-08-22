<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Import extends Model
{
    use HasFactory;

    protected $fillable = [
        'file_path',
        'original_filename',
        'status',
        'total_rows',
        'processed_rows',
        'success_rows',
        'failed_rows',
        'duplicate_rows',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'total_rows'     => 'integer',
        'processed_rows' => 'integer',
        'success_rows'   => 'integer',
        'failed_rows'    => 'integer',
        'duplicate_rows' => 'integer',
        'started_at'     => 'datetime',
        'completed_at'   => 'datetime',
    ];

    public function markProcessing(): void
    {
        $this->update(['status' => 'processing', 'started_at' => now()]);
    }

    public function markCompleted(): void
    {
        $this->update(['status' => 'completed', 'completed_at' => now()]);
    }

    public function markFailed(string $message): void
    {
        // mediumtext cap is 16 777 215 bytes; truncate defensively
        $message = mb_substr($message, 0, 16_000_000);

        $this->update([
            'status'        => 'failed',
            'error_message' => $message,
            'completed_at'  => now(),
        ]);
    }

    public function incrementProcessed(int $success, int $failed, int $duplicates = 0): void
    {
        $this->increment('processed_rows', $success + $failed + $duplicates);
        $this->increment('success_rows', $success);
        if ($failed > 0) {
            $this->increment('failed_rows', $failed);
        }
        if ($duplicates > 0) {
            $this->increment('duplicate_rows', $duplicates);
        }
    }

    public function getProgressPercentageAttribute(): int
    {
        if ($this->total_rows === 0) {
            return 0;
        }
        return (int) round(($this->processed_rows / $this->total_rows) * 100);
    }

    public function getDurationAttribute(): ?string
    {
        if (! $this->started_at || ! $this->completed_at) {
            return null;
        }
        $seconds = $this->completed_at->diffInSeconds($this->started_at);
        return $seconds < 60 ? "{$seconds}s" : floor($seconds / 60) . 'm ' . ($seconds % 60) . 's';
    }
}
