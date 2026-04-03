<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Patient extends Authenticatable
{
    use HasFactory, SoftDeletes;

    /**
     * Get the name of the password attribute for the patient.
     *
     * @return string
     */
    public function getAuthPasswordName()
    {
        return 'patient_portal_password_hash';
    }

    protected $fillable = [
        'uhid',
        'mrn',
        'external_ids',
        'first_name',
        'middle_name',
        'last_name',
        'preferred_name',
        'gender',
        'sex_at_birth',
        'pronouns',
        'date_of_birth',
        'marital_status',
        'blood_group',
        'nationality',
        'occupation',
        'primary_phone',
        'primary_phone_country_code',
        'secondary_phone',
        'email',
        'preferred_contact_method',
        'addresses',
        'next_of_kin',
        'allergies',
        'past_medical_history',
        'surgical_history',
        'family_history',
        'immunization_history',
        'consent_flags',
        'legal_flags',
        'photo_capture_path',
        'created_by_user_id',
        'updated_by_user_id',
        'patient_portal_password_hash',
        'is_pregnant',
        'pregnancy_details', // JSON field for { lmp, edd, detected_at, etc. }
        'is_deceased',
        'date_of_death',
        'cause_of_death'
    ];

    protected $casts = [
        'date_of_birth' => 'date:Y-m-d',
        'date_of_death' => 'datetime',
        'external_ids' => 'array',
        'primary_phone' => 'encrypted',
        'addresses' => 'array',
        'next_of_kin' => 'array',
        'allergies' => 'array',
        'past_medical_history' => 'array',
        'surgical_history' => 'array',
        'family_history' => 'array',
        'immunization_history' => 'array',
        'consent_flags' => 'array',
        'legal_flags' => 'array',
        'patient_portal_password_hash' => 'hashed',
        'is_pregnant' => 'boolean',
        'pregnancy_details' => 'array',
        'is_deceased' => 'boolean',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'full_name',
        'age',
        'photo_url',
        'age_display',
        'age_value',
        'age_in_days'
    ];

    // --- Relationships ---

    public function vitals(): HasMany
    {
        return $this->hasMany(Vital::class)->latest();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->latest();
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class)->latest();
    }

    public function currentAdmission(): HasOne
    {
        return $this->hasOne(Admission::class)->where('status', 'Admitted')->latest();
    }

    public function admissions(): HasMany
    {
        return $this->hasMany(Admission::class)->latest();
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function emergencyVisits(): HasMany
    {
        return $this->hasMany(EmergencyVisit::class)->latest();
    }

    public function insurancePolicies(): HasMany
    {
        return $this->hasMany(InsurancePolicy::class);
    }

    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class)->latest();
    }

    public function clinicalNotes(): HasMany
    {
        return $this->hasMany(ClinicalNote::class)->latest();
    }

    public function bloodRequests(): HasMany
    {
        return $this->hasMany(BloodTransfusionRequest::class)->latest();
    }

    // --- Accessors ---

    /**
     * Concatenated full name.
     */
    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->middle_name} {$this->last_name}");
    }

    /**
     * Returns age in a clean human-readable format without decimals.
     * Logic:
     * - < 31 days  → "X days"
     * - < 12 months → "X months"
     * - Otherwise   → "X years"
     *
     * @return string|null
     */
    public function getAgeAttribute(): ?string
    {
        // Retrieve the date via the cast to ensure it's a Carbon instance
        $dob = $this->date_of_birth;

        if (empty($dob)) {
            return null;
        }

        // Ensure $dob is Carbon (failsafe against raw string access)
        $birth = ($dob instanceof Carbon) ? $dob : Carbon::parse($dob);
        $now = Carbon::now();

        // Check days first (for newborns)
        $days = (int) $birth->diffInDays($now);

        if ($days < 31) {
            return $days . ' ' . ($days === 1 ? 'day' : 'days');
        }

        // Check months (for infants)
        $months = (int) $birth->diffInMonths($now);

        if ($months < 12) {
            return $months . ' ' . ($months === 1 ? 'month' : 'months');
        }

        // Default to years
        $years = (int) $birth->diffInYears($now);
        return $years . ' ' . ($years === 1 ? 'year' : 'years');
    }

    /**
     * Human-readable age display. Delegates to getAgeAttribute.
     *
     * @return string|null
     */
    public function getAgeDisplayAttribute(): ?string
    {
        return $this->age;
    }

    /**
     * Numeric age in whole years (integer).
     * Useful for comparisons (e.g. > 18)
     *
     * @return int|null
     */
    public function getAgeValueAttribute(): ?int
    {
        $dob = $this->date_of_birth;
        if (empty($dob)) return null;

        $birth = ($dob instanceof Carbon) ? $dob : Carbon::parse($dob);

        // Explicitly cast to integer to ensure no decimals
        return (int) $birth->diffInYears(Carbon::now());
    }

    /**
     * Age in days (integer) for precise comparisons in lab ranges (Newborns).
     *
     * @return int|null
     */
    public function getAgeInDaysAttribute(): ?int
    {
        $dob = $this->date_of_birth;
        if (empty($dob)) return null;

        $birth = ($dob instanceof Carbon) ? $dob : Carbon::parse($dob);

        // Explicitly cast to integer
        return (int) $birth->diffInDays(Carbon::now());
    }

    /**
     * Get the patient's photo URL.
     *
     * @return string
     */
    public function getPhotoUrlAttribute()
    {
        if ($this->photo_capture_path) {
            return asset('storage/' . $this->photo_capture_path);
        }

        // Default avatar
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->first_name . ' ' . $this->last_name) . '&color=7F9CF5&background=EBF4FF';
    }
}
