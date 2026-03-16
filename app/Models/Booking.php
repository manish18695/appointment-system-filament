<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'booking_reference',
        'name',
        'email',
        'slot_start_time',
        'slot_end_time',
        'status',
        'notes',
    ];

    protected $casts = [
        'slot_start_time' => 'datetime',
        'slot_end_time'   => 'datetime',
    ];

    // ─── Boot ─────────────────────────────────────────────────────────────────

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Booking $booking) {
            if (empty($booking->booking_reference)) {
                $booking->booking_reference = 'BK-' . strtoupper(Str::random(6));
            }
        });
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withoutGlobalScopes();
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /**
     * Formatted slot time for display: "Mon, 15 Oct 2025 · 09:00 – 09:30".
     */
    protected function formattedSlotTime(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->slot_start_time->format('D, d M Y') . ' · '
                . $this->slot_start_time->format('H:i') . ' – '
                . $this->slot_end_time->format('H:i'),
        );
    }

    /**
     * Booking status badge label with colour hint.
     */
    protected function statusDisplay(): Attribute
    {
        return Attribute::make(
            get: fn () => match ($this->status) {
                'confirmed'  => 'Confirmed',
                'cancelled'  => 'Cancelled',
                'completed'  => 'Completed',
                default      => ucfirst($this->status),
            },
        );
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeForSlot($query, int $serviceId, string $slotStartTime)
    {
        return $query->where('service_id', $serviceId)
                     ->where('slot_start_time', $slotStartTime)
                     ->where('status', 'confirmed');
    }
}
