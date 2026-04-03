<?php
// File purpose: Manages Blood Bank Inventory, Transfusions, and Donor Workflows | Agent role: lab_domain_expert | Date: 2026-02-20 | Changelog: // changes: added Virtual Fridge grouping matrix, proactive expiration tracking, and enhanced stock alerts.

namespace App\Http\Controllers;

use App\Models\BloodDonor;
use App\Models\BloodBag;
use App\Models\BloodTransfusionRequest;
use App\Models\BloodCrossMatch;
use App\Models\Patient;
use App\Models\LabResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class BloodBankController extends Controller
{
    /**
     * Display the Blood Bank Dashboard.
     * Includes Inventory Stats, Requests Queue, and Donor Management.
     */
    public function index()
    {
        // 1. Inventory Stats & Expiration Tracking
        $totalBags = BloodBag::where('status', 'Available')->where('is_safe', true)->where('is_screened', true)->count();
        $expiringBags = BloodBag::where('status', 'Available')
            ->where('is_safe', true)
            ->where('is_screened', true)
            ->whereDate('expires_at', '<=', Carbon::now()->addDays(5))
            ->count();

        // 2. Transfusion Workflow Queue (Pending & In-Progress)
        $transfusionRequests = BloodTransfusionRequest::with(['patient', 'requester', 'crossMatches.bag'])
            ->whereIn('status', ['Pending', 'Cross-Matching', 'Ready', 'Rejected/Failed'])
            ->latest()
            ->get();

        // 3. Raw Inventory List (Sorted by Expiry - FEFO)
        $inventory = BloodBag::orderBy('expires_at', 'asc')
            ->get();

        // 4. Virtual Fridge Grouping (Matrix Data)
        $inventorySummary = BloodBag::where('status', 'Available')
            ->where('is_safe', true)
            ->where('is_screened', true)
            ->select('blood_group', DB::raw('count(*) as total'))
            ->groupBy('blood_group')
            ->pluck('total', 'blood_group')
            ->toArray();

        $groups = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
        $virtualFridge = [];
        foreach ($groups as $group) {
            $virtualFridge[$group] = $inventorySummary[$group] ?? 0;
        }

        // 5. Donors List
        $donors = BloodDonor::with('patient')->latest()->get();

        // 6. Low Stock Alerts
        $lowStockAlerts = $this->checkLowStock($virtualFridge);

        return Inertia::render('BloodBank/Index', [
            'bloodBags' => $inventory,
            'virtualFridge' => $virtualFridge,
            'donors' => $donors,
            'transfusionRequests' => $transfusionRequests,
            'lowStockAlerts' => $lowStockAlerts,
            'stats' => [
                'bags' => $totalBags,
                'expiring_soon' => $expiringBags,
                'donors' => BloodDonor::count(),
                'expired' => BloodBag::where('status', 'Discarded')->count(),
                'requests_pending' => BloodTransfusionRequest::where('status', 'Pending')->count(),
                'quarantine' => BloodBag::where('status', 'Quarantine')->count(),
            ]
        ]);
    }

    private function checkLowStock($virtualFridge)
    {
        $alerts = [];
        foreach ($virtualFridge as $group => $count) {
            if ($count < 2) {
                $alerts[] = "$group ($count left)";
            }
        }
        return $alerts;
    }

    /**
     * Register a new Blood Donor with Fuzzy Matching & Safety Checks.
     */
    public function storeDonor(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:18|max:65',
            'gender' => 'required|in:Male,Female',
            'blood_group' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'contact_no' => 'required|string|max:20',
            'last_donation_date' => 'nullable|date',
            'weight' => 'nullable|numeric|min:50', // Minimum 50kg for donation
            'height' => 'nullable|numeric',
            'medical_history' => 'nullable|array', // e.g., ["Normal", "No recent travel"]
            'force_register' => 'nullable|boolean' // Flag from frontend if they acknowledged the warning
        ]);

        // 1. Check Donation Interval Rule (< 1 month = Block, 1-3 months = Warn)
        if (!empty($validated['last_donation_date'])) {
            $daysSinceDonation = Carbon::parse($validated['last_donation_date'])->diffInDays(now());
            $monthsSinceDonation = $daysSinceDonation / 30.44;

            if ($monthsSinceDonation < 1) {
                return back()->withErrors(['last_donation_date' => "Donor is blocked. Last donation was less than 1 month ago ({$daysSinceDonation} days)."]);
            }

            if ($monthsSinceDonation >= 1 && $monthsSinceDonation < 3 && empty($validated['force_register'])) {
                // Return a specific response that the frontend can catch to show the "Are you sure?" modal
                return back()->withErrors(['recent_donation_warning' => "This donor donated recently ({$daysSinceDonation} days ago). Do you still want to proceed?"]);
            }
        }

        // 2. Fuzzy Match Logic (Link to Patient Profile)
        // Check for exact phone match OR matching names (First + Last)
        $match = Patient::where('primary_phone', 'LIKE', "%{$validated['contact_no']}%")
            ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'LIKE', "%{$validated['name']}%")
            ->first();

        $linkedId = $match ? $match->id : null;
        $statusMessage = "Donor registered successfully.";

        if ($match) {
            $statusMessage .= " Linked to patient record: {$match->first_name} {$match->last_name}.";
        }

        BloodDonor::create([
            'full_name' => $validated['name'], // Mapping UI 'name' to DB 'full_name'
            'age' => $validated['age'],
            'gender' => $validated['gender'],
            'blood_group' => $validated['blood_group'],
            'contact_no' => $validated['contact_no'],
            'last_donation_date' => $validated['last_donation_date'],
            'linked_patient_id' => $linkedId,
            'status' => 'Eligible',
            'weight' => $validated['weight'] ?? null,
            'height' => $validated['height'] ?? null,
            'medical_history' => !empty($validated['medical_history']) ? json_encode($validated['medical_history']) : null,
        ]);

        return back()->with('success', $statusMessage);
    }

    /**
     * Store a newly collected Blood Bag with Auto-Screening.
     */
    public function storeBag(Request $request)
    {
        $validated = $request->validate([
            'donor_id' => 'nullable|exists:blood_donors,id',
            'blood_group' => 'required|string',
            'volume_ml' => 'required|numeric',
            'collection_date' => 'required|date',
            'expiry_date' => 'required|date',
            'type' => 'required|string', // Component Type
        ]);

        // Create Bag in Quarantine
        $bag = BloodBag::create([
            'bag_number' => 'BAG-' . strtoupper(uniqid()),
            'donor_id' => $validated['donor_id'],
            'blood_group' => $validated['blood_group'],
            'component_type' => $validated['type'],
            'volume_ml' => $validated['volume_ml'],
            'collected_at' => $validated['collection_date'],
            'expires_at' => $validated['expiry_date'],
            'status' => 'Quarantine', // Unsafe until checked
            'is_screened' => false,
            'is_safe' => false,
            'storage_location' => 'Main Fridge'
        ]);

        // AUTO-SCREENING: Check Lab Results if Donor is linked to a Patient
        $donor = BloodDonor::find($validated['donor_id']);

        if ($donor && $donor->linked_patient_id) {
            $this->runAutoScreening($bag, $donor->linked_patient_id);
        }

        return back()->with('success', 'Blood Bag added to Quarantine. Safety screening initiated.');
    }

    /**
     * Internal: Checks Patient Lab History for infectious diseases.
     */
    private function runAutoScreening(BloodBag $bag, $patientId)
    {
        // Keywords indicating unsafe blood
        $badKeywords = ['positive', 'reactive', 'detected', 'high', 'weak reactive'];

        // Fetch recent lab results (last 30 days)
        $results = LabResult::whereHas('orderItem.order', fn($q) => $q->where('patient_id', $patientId))
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->with('test') // Load test name
            ->get();

        $isUnsafe = false;
        $unsafeReason = "";

        foreach ($results as $res) {
            $val = strtolower($res->result_value);
            foreach ($badKeywords as $key) {
                if (str_contains($val, $key)) {
                    $isUnsafe = true;
                    // Use test name from relation or fallback
                    $testName = $res->test->name ?? 'Unknown Test';
                    $unsafeReason .= "{$testName}: {$res->result_value}. ";
                }
            }
        }

        if ($isUnsafe) {
            $bag->update([
                'status' => 'Discarded',
                'is_screened' => true,
                'is_safe' => false,
                'remarks' => "AUTO-DISQUALIFIED: " . $unsafeReason
            ]);

            // Flag Donor
            $bag->donor->update([
                'status' => 'Disqualified',
                'disqualification_reason' => $unsafeReason
            ]);
        } else {
            // If results exist but are clean
            // Per user request: DO NOT auto-verify. Must be manually verified by screening staff.
            // We just note that automated preliminary checks passed.
            if ($results->count() > 0) {
                $bag->update([
                    'is_screened' => false,
                    'is_safe' => false,
                    'status' => 'Quarantine',
                    'remarks' => 'Preliminary Auto-Screening: Clean. Awaiting manual verification.'
                ]);
            }
        }
    }

    /**
     * Complete Manual Screening & Verification of a Bag
     */
    public function verifyBag(Request $request, $id)
    {
        $validated = $request->validate([
            'is_safe' => 'required|boolean',
            'verified_blood_group' => 'required|string',
            'remarks' => 'nullable|string'
        ]);

        $bag = BloodBag::findOrFail($id);

        $status = $validated['is_safe'] ? 'Available' : 'Discarded';

        $bag->update([
            'is_screened' => true,
            'is_safe' => $validated['is_safe'],
            'blood_group' => $validated['verified_blood_group'], // Update if changed during grouping confirmation
            'status' => $status,
            'remarks' => $validated['remarks']
        ]);

        // If unsafe, disqualify the donor if known
        if (!$validated['is_safe'] && $bag->donor) {
            $bag->donor->update([
                'status' => 'Disqualified',
                'disqualification_reason' => $validated['remarks'] ?? 'Failed bag screening'
            ]);
        }

        $msg = $validated['is_safe'] ? 'Bag verified safe and added to available fridge.' : 'Bag marked unsafe and discarded.';
        return back()->with('success', $msg);
    }

    // --- TRANSFUSION WORKFLOW ---

    /**
     * 1. Doctor creates a Transfusion Request.
     */
    public function storeTransfusionRequest(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'units' => 'required|integer|min:1',
            'blood_group' => 'required|string',
            'component' => 'required|string',
            'urgency' => 'required|string',
            'indication' => 'nullable|string'
        ]);

        BloodTransfusionRequest::create([
            'patient_id' => $validated['patient_id'],
            'requested_by_user_id' => Auth::id(),
            'blood_group_requested' => $validated['blood_group'],
            'component_type' => $validated['component'],
            'units_required' => $validated['units'],
            'urgency' => $validated['urgency'],
            'indication' => $validated['indication'],
            'status' => 'Pending'
        ]);

        return back()->with('success', 'Transfusion Request sent to Blood Bank.');
    }

    /**
     * 2. Lab Tech assigns a Bag to a Request.
     */
    /**
     * Helper to check blood group compatibility (RBC/Whole Blood logic).
     */
    private function isBloodCompatible($donorGroup, $recipientGroup)
    {
        $compatibilityMatrix = [
            'O-'  => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'], // Universal donor
            'O+'  => ['O+', 'A+', 'B+', 'AB+'],
            'A-'  => ['A-', 'A+', 'AB-', 'AB+'],
            'A+'  => ['A+', 'AB+'],
            'B-'  => ['B-', 'B+', 'AB-', 'AB+'],
            'B+'  => ['B+', 'AB+'],
            'AB-' => ['AB-', 'AB+'],
            'AB+' => ['AB+'] // Universal recipient, but only gives to AB+
        ];

        // If not strictly defined, fail safe
        if (!isset($compatibilityMatrix[$donorGroup])) {
            return false;
        }

        return in_array($recipientGroup, $compatibilityMatrix[$donorGroup]);
    }

    /**
     * 2. Lab Tech assigns a Bag to a Request.
     */
    public function assignBag(Request $request, $requestId)
    {
        $request->validate(['bag_id' => 'required|exists:blood_bags,id']);

        $bag = BloodBag::find($request->bag_id);
        $req = BloodTransfusionRequest::findOrFail($requestId);

        // Advanced Compatibility Check considering Universal Donors/Recipients
        if ($req->blood_group_requested !== 'Any') {
            $isCompatible = $this->isBloodCompatible($bag->blood_group, $req->blood_group_requested);
            if (!$isCompatible) {
                 return back()->with('error', "FATAL: Highly Incompatible Blood Group! Donor: {$bag->blood_group} cannot donate to Recipient: {$req->blood_group_requested}");
            }
        }

        // Reserve Bag
        $bag->update([
            'status' => 'Reserved',
            'reserved_for_patient_id' => $req->patient_id
        ]);

        $req->update(['status' => 'Cross-Matching']);

        // Initialize Cross Match Record
        BloodCrossMatch::create([
            'transfusion_request_id' => $req->id,
            'blood_bag_id' => $bag->id,
            'compatibility_status' => 'Pending',
            'tested_by_user_id' => Auth::id()
        ]);

        return back()->with('success', 'Bag assigned. Cross-matching started.');
    }

    /**
     * 3. Lab Tech updates Cross-Match Result.
     */
    public function updateCrossMatch(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:Compatible,Incompatible',
            'notes' => 'nullable|string'
        ]);

        $match = BloodCrossMatch::with('transfusionRequest', 'bag')->findOrFail($id);

        $match->update([
            'compatibility_status' => $validated['status'],
            'notes' => $validated['notes']
        ]);

        if ($validated['status'] === 'Compatible') {
            // Ready for Issue
            $match->transfusionRequest->update(['status' => 'Ready']);
        } else {
            // Failed: Discard Bag (unsafe match) & Reset Request
            $match->bag->update(['status' => 'Discarded', 'remarks' => 'Failed Cross-match with Patient ' . $match->transfusionRequest->patient_id]);
            $match->transfusionRequest->update(['status' => 'Rejected/Failed']);
        }

        return back()->with('success', 'Cross-match result saved.');
    }

    /**
     * 4. Discharge / Issue Bag (Final Step).
     */
    public function dischargeBag(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string', // Transfusion, Expired, etc.
            'patient_name' => 'nullable|string',
            'notes' => 'nullable|string'
        ]);

        $bag = BloodBag::findOrFail($id);

        $newStatus = ($validated['reason'] === 'Transfusion') ? 'Transfused' : 'Discarded';

        $bag->update([
            'status' => $newStatus,
            'remarks' => $validated['notes'],
            'discharged_at' => now(),
            'discharged_by' => Auth::id()
        ]);

        // If this bag was reserved for a request, mark request as completed
        if ($bag->reserved_for_patient_id) {
            $req = BloodTransfusionRequest::where('patient_id', $bag->reserved_for_patient_id)
                ->where('status', 'Ready')
                ->first();

            if ($req) {
                $req->update(['status' => 'Completed']);
            }
        }

        return back()->with('success', "Bag discharged: {$newStatus}");
    }
}
