<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use App\Models\Patient;
use App\Models\Vital;
use App\Models\LabResult;
use App\Models\RadiologyReport;
use App\Models\User;
use App\Models\Appointment;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'action',
        'auditable_id',
        'auditable_type',
        'old_values',
        'new_values',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    protected $appends = ['human_readable_changes', 'subject_name', 'auditable_url'];

    /**
     * Resolve a friendly name for the model being audited.
     */
    public function getSubjectNameAttribute(): string
    {
        try {
            $auditable = $this->auditable;
            if (!$auditable) return "Record #{$this->auditable_id}";

            if ($auditable instanceof Patient) return $auditable->full_name;
            if ($auditable instanceof Vital) return "Vitals for " . ($auditable->patient?->full_name ?? 'Unknown Patient');
            if ($auditable instanceof LabResult) {
                $testName = $auditable->test?->test_name ?? 'Lab Test';
                return "{$testName} result for " . ($auditable->labOrder?->patient?->full_name ?? 'Unknown');
            }
            if ($auditable instanceof RadiologyReport) return "Radiology Report ({$auditable->test_name}) for " . ($auditable->patient?->full_name ?? 'Unknown');
            if ($auditable instanceof User) return $auditable->name;
            if ($auditable instanceof Appointment) return "Appointment for " . ($auditable->patient?->full_name ?? 'Unknown');
            if ($auditable instanceof EmergencyVisit) return "ER Visit for " . ($auditable->patient?->full_name ?? 'Unknown');

            return isset($auditable->name) ? $auditable->name : (isset($auditable->title) ? $auditable->title : "Record #{$this->auditable_id}");
        } catch (\Exception $e) { return "Record #{$this->auditable_id}"; }
    }

    /**
     * Generate a URL to the specific resource.
     */
    public function getAuditableUrlAttribute(): ?string
    {
        try {
            $id = $this->auditable_id;
            $type = $this->auditable_type;

            return match ($type) {
                Patient::class => route('patients.show', $id),
                EmergencyVisit::class => route('emergency.show', $id),
                Appointment::class => route('appointments.show', $id),
                User::class => route('users.show', $id),
                LabOrder::class => route('lab.orders.show', $id),
                RadiologyReport::class => route('radiology.reports.show', $id),
                default => null,
            };
        } catch (\Exception $e) { return null; }
    }

    public function getHumanReadableChangesAttribute()
    {
        $userName = $this->user?->name ?? 'System';
        $auditableType = $this->auditable_type ? str_replace(['App\\Models\\', 'Model'], '', $this->auditable_type) : 'Record';
        $subject = $this->subject_name;

        $dictionary = [
            'result_value' => 'test result',
            'bp_systolic' => 'Systolic BP',
            'bp_diastolic' => 'Diastolic BP',
            'temperature_celsius' => 'Body Temperature',
            'oxygen_saturation' => 'O2 Saturation',
            'status' => 'Status',
            'assigned_doctor_id' => 'Attending Physician',
            'insurance_provider_id' => 'Insurance Carrier',
            'uhid' => 'System ID (UHID)',
            'full_name' => 'Complete Name',
            'gender' => 'Sex',
            'test_name' => 'Diagnostic Test',
        ];

        if ($this->action === 'created') {
            $details = [];
            $news = $this->new_values ?? [];
            // Pick some identifying fields for the creation log
            foreach (['full_name', 'name', 'uhid', 'test_name', 'type', 'gender', 'amount'] as $key) {
                if (isset($news[$key])) {
                    $label = $dictionary[$key] ?? ucfirst(str_replace('_', ' ', $key));
                    $details[] = "{$label}: **{$news[$key]}**";
                }
            }
            $detailStr = !empty($details) ? " (" . implode(", ", $details) . ")" : "";
            return "{$userName} registered/created a new **{$auditableType}**: {$subject}{$detailStr}.";
        }

        if ($this->action === 'deleted') {
            return "{$userName} removed/deleted the **{$auditableType}**: {$subject}.";
        }

        if ($this->action === 'updated') {
            $changes = [];
            $news = $this->new_values ?? [];
            $olds = $this->old_values ?? [];

            foreach ($news as $key => $newValue) {
                if (in_array($key, ['updated_at', 'id', 'created_at', 'deleted_at'])) continue;
                $label = $dictionary[$key] ?? str_replace('_', ' ', ucfirst($key));
                $oldValue = $olds[$key] ?? 'None';
                if (is_bool($newValue)) $newValue = $newValue ? 'Yes' : 'No';
                if (is_bool($oldValue)) $oldValue = $oldValue ? 'Yes' : 'No';
                $changes[] = "changed **{$label}** from `{$oldValue}` to `{$newValue}`";
            }
            if (empty($changes)) return "{$userName} updated background metadata for **{$subject}**.";
            return "{$userName} updated **{$subject}**: " . implode(", ", $changes) . ".";
        }

        return "{$userName} performed '{$this->action}' on {$subject}.";
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}
