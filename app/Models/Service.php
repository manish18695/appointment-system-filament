<?php

namespace App\Models;

use App\Models\Scopes\ActiveScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Casts\Attribute;

#[ScopedBy([ActiveScope::class])]
class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'duration',
        'price',
        'max_capacity',
        'buffer_time',
        'is_active',
    ];

    protected $casts = [
        'duration'     => 'integer',
        'price'        => 'decimal:2',
        'max_capacity' => 'integer',
        'buffer_time'  => 'integer',
        'is_active'    => 'boolean',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function openingHours(): HasMany
    {
        return $this->hasMany(OpeningHour::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(ServiceBreak::class);
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(Holiday::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /**
     * Formatted price with currency symbol.
     */
    protected function formattedPrice(): Attribute
    {
        return Attribute::make(
            get: fn () => '₹' . number_format((float) $this->price, 2),
        );
    }

    /**
     * Human-readable duration (e.g., "30 mins", "1 hr 15 mins").
     */
    protected function formattedDuration(): Attribute
    {
        return Attribute::make(
            get: function () {
                $hours = intdiv($this->duration, 60);
                $minutes = $this->duration % 60;

                if ($hours > 0 && $minutes > 0) {
                    return "{$hours} hr {$minutes} mins";
                } elseif ($hours > 0) {
                    return "{$hours} hr";
                }

                return "{$minutes} mins";
            }
        );
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    /**
     * Bypass the global ActiveScope when needed (e.g., in admin panel).
     */
    public function scopeWithInactive($query)
    {
        return $query->withoutGlobalScope(ActiveScope::class);
    }
}
