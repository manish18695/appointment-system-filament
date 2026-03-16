<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;

class ServiceBreak extends Model
{
    use HasFactory;

    protected $table = 'breaks';

    protected $fillable = [
        'service_id',
        'label',
        'day_of_week',
        'start_time',
        'end_time',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /**
     * Formatted break range, e.g. "Lunch Break: 12:00 – 13:00".
     */
    protected function formattedBreak(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->label . ': ' . substr($this->start_time, 0, 5) . ' – ' . substr($this->end_time, 0, 5),
        );
    }

    /**
     * Whether this break applies to a specific day or every day.
     */
    protected function appliesEveryDay(): Attribute
    {
        return Attribute::make(
            get: fn () => is_null($this->day_of_week),
        );
    }
}
