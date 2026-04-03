<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     * UPDATED: Added 'department' so you can assign Staff to specific units.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department', // <--- ADDED THIS
        'speciality',
        'photo_path',
        'consultation_fee',
        'employment_type',
        'compensation_type',
        'fixed_salary',
        'commission_percentage',
        'shift_rate',
        'salary_due_day',
        'currency',
        'linked_patient_id',
        'bio',
        'qualifications',
        'experience_years',
        'ai_summary'
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $appends = ['photo_url', 'initials'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'fixed_salary' => 'float',
            'commission_percentage' => 'float',
            'shift_rate' => 'float',
            'consultation_fee' => 'float',
        ];
    }

    // --- Accessors ---

    public function getPhotoUrlAttribute()
    {
        return $this->photo_path
            ? Storage::url($this->photo_path)
            : 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&color=7F9CF5&background=EBF4FF';
    }

    public function getInitialsAttribute()
    {
        $names = explode(' ', $this->name);
        return strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
    }

    // --- Relationships ---

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'clinician_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'doctor_id');
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    // --- Role & Permission System ---

    public function roleObject()
    {
        return $this->belongsTo(Role::class, 'role', 'name');
    }

    public function hasPermission($permissionSlug)
    {
        if ($this->role === 'Super Admin') return true;

        // Fetch role with permissions (cached ideally, but direct for now)
        $role = Role::where('name', $this->role)->first();
        if (!$role) return false;

        return $role->permissions()->where('slug', $permissionSlug)->exists();
    }

    // --- CLINICS ---
    public function clinics(): BelongsToMany
    {
        return $this->belongsToMany(Clinic::class, 'clinic_user');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class, 'linked_patient_id');
    }
}
