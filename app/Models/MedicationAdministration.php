<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * MedicationAdministration
 *
 * Represents a prescribed medication instance for an admission (the "order" or
 * administration plan). Contains basic drug info and links to doses / users.
 */
class MedicationAdministration extends Model
{
    use HasFactory;

    // --- Status constants (use these instead of magic strings in your code) ---
    public const STATUS_PENDING_PHARMACY = 'Pending Pharmacy';
    public const STATUS_SCHEDULED        = 'Scheduled';
    public const STATUS_ACTIVE           = 'Active';
    public const STATUS_GIVEN            = 'Given';
    public const STATUS_COMPLETED        = 'Completed';
    public const STATUS_MISSED           = 'Missed';
    public const STATUS_HELD             = 'Held';
    public const STATUS_DISCONTINUED     = 'Discontinued';

    public const STATUSES = [
        self::STATUS_PENDING_PHARMACY,
        self::STATUS_SCHEDULED,
        self::STATUS_ACTIVE,
        self::STATUS_GIVEN,
        self::STATUS_COMPLETED,
        self::STATUS_MISSED,
        self::STATUS_HELD,
        self::STATUS_DISCONTINUED,
    ];

    /**
     * Mass assignable attributes.
     *
     * Note: prefer using `administered_at` in new migrations (Laravel convention).
     * The accessor/mutator below maps `administered_time` to `administered_at`
     * for backwards compatibility.
     *
     * @var array<int,string>
     */
    protected $fillable = [
        'admission_id',
        'order_item_id',

        // Drug details
        'drug_name',
        'dose',
        'frequency',        // e.g. "q8h"
        'duration_days',

        // Timing & status
        'scheduled_time',
        'administered_at',  // canonical timestamp column
        'status',           // use constants above

        // Personnel
        'ordered_by_user_id',
        'administered_by_user_id',

        // Misc
        'notes',
    ];

    /**
     * Attribute casting.
     *
     * @var array<string,string>
     */
    protected $casts = [
        'scheduled_time'   => 'datetime',
        'administered_at'  => 'datetime',
    ];

    // -----------------------
    // Relationships
    // -----------------------

    /**
     * Admission this medication belongs to.
     */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    /**
     * Order item (pharmacy request) for the medication.
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * Ordered-by user (physician).
     */
    public function orderer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by_user_id');
    }

    /**
     * Administrator (nurse/doctor who administered the dose).
     */
    public function administrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'administered_by_user_id');
    }

    /**
     * Individual dose records (if you track each administration separately).
     */
    public function doses(): HasMany
    {
        return $this->hasMany(MedicationDose::class);
    }

    // -----------------------
    // Accessors / Mutators
    // -----------------------

    /**
     * Backwards-compatible accessor: returns administered_time alias for administered_at.
     *
     * Usage: $model->administered_time
     */
    public function getAdministeredTimeAttribute()
    {
        return $this->getAttribute('administered_at');
    }

    /**
     * Backwards-compatible mutator: allow setting administered_time which writes to administered_at.
     *
     * Usage: $model->administered_time = now();
     */
    public function setAdministeredTimeAttribute($value): void
    {
        $this->attributes['administered_at'] = $value;
    }

    // -----------------------
    // Helpers
    // -----------------------

    /**
     * Quick check if this administration is in a completed/given state.
     */
    public function isGiven(): bool
    {
        return $this->status === self::STATUS_GIVEN || $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Mark administration as given and optionally set administrator and timestamp.
     *
     * @param int|null $adminUserId
     * @param \DateTime|string|null $at
     * @return $this
     */
    public function markGiven(?int $adminUserId = null, $at = null)
    {
        $this->status = self::STATUS_GIVEN;
        if ($adminUserId !== null) {
            $this->administered_by_user_id = $adminUserId;
        }
        $this->administered_at = $at ?? now();
        return $this;
    }
    public function orderedBy()
{
    return $this->belongsTo(User::class, 'ordered_by_user_id');
}
}
