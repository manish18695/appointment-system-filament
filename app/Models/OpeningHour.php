<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;

class OpeningHour extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'day_of_week',
        'open_time',
        'close_time',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /**
     * Human-readable day name.
     */
    protected function dayName(): Attribute
    {
        return Attribute::make(
            get: fn () => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$this->day_of_week] ?? 'Unknown',
        );
    }

    /**
     * Formatted time range, e.g. "09:00 – 17:00".
     */
    protected function timeRange(): Attribute
    {
        return Attribute::make(
            get: fn () => substr($this->open_time, 0, 5) . ' – ' . substr($this->close_time, 0, 5),
        );
    }
}
