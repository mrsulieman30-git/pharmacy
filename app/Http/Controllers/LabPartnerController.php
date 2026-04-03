<?php

namespace App\Http\Controllers;

use App\Models\LabPartner;
use App\Models\User;
use App\Models\Bill;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Service;
use App\Models\LabOrder;
use App\Models\LabResult;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LabPartnerController extends Controller
{
    // =========================================================================
    //  ADMIN SECTION
    // =========================================================================

    /**
     * Display a listing of Lab Partners (Admin).
     */
    public function index(): Response
    {
        return Inertia::render('Admin/LabPartners/Index', [
            'partners' => LabPartner::with('user')->latest()->paginate(10),
        ]);
    }

    /**
     * Store a new Lab Partner (Admin).
     * Fix #2: Generates a random password instead of hardcoded 'lab123456'.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|unique:users,email',
            'discount_percentage' => 'required|numeric|min:0|max:100',
            'credit_limit' => 'required|numeric|min:0',
            'billing_cycle' => 'required|string|in:Daily,Weekly,Monthly',
        ]);

        // Generate a secure random password instead of hardcoded default
        $generatedPassword = Str::random(10);

        DB::transaction(function () use ($validated, $generatedPassword) {
            // Create User Account for Portal Access
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($generatedPassword),
                'role' => 'external_lab',
                'speciality' => 'External Lab'
            ]);

            // Create Lab Partner Profile
            LabPartner::create([
                'name' => $validated['name'],
                'contact_person' => $validated['contact_person'],
                'phone' => $validated['phone'],
                'email' => $validated['email'],
                'discount_percentage' => $validated['discount_percentage'],
                'credit_limit' => $validated['credit_limit'],
                'billing_cycle' => $validated['billing_cycle'],
                'user_id' => $user->id
            ]);
        });

        return redirect()->route('lab-partners.index')->with('success',
            "Lab Partner created. Portal Password: {$generatedPassword} — Please share this securely."
        );
    }

    /**
     * Show Lab Partner details and recent transactions (Admin).
     */
    public function show(LabPartner $labPartner): Response
    {
        $recentBills = Bill::where('lab_partner_id', $labPartner->id)
            ->with(['items.service', 'patient'])
            ->latest()
            ->take(20)
            ->get();

        // Fetch payment history for this partner's bills
        $recentPayments = Payment::whereHas('bill', function ($q) use ($labPartner) {
                $q->where('lab_partner_id', $labPartner->id);
            })
            ->with('bill.patient')
            ->latest()
            ->take(20)
            ->get();

        return Inertia::render('Admin/LabPartners/Show', [
            'partner' => $labPartner,
            'recentBills' => $recentBills,
            'recentPayments' => $recentPayments,
            'stats' => [
                'total_due' => $labPartner->current_due,
                'is_over_limit' => $labPartner->current_due >= $labPartner->credit_limit
            ]
        ]);
    }

    /**
     * Fix #7: Edit form for a Lab Partner (Admin).
     */
    public function edit(LabPartner $labPartner): Response
    {
        return Inertia::render('Admin/LabPartners/Edit', [
            'partner' => $labPartner->load('user'),
        ]);
    }

    /**
     * Fix #7: Update a Lab Partner (Admin).
     */
    public function update(Request $request, LabPartner $labPartner)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|unique:users,email,' . ($labPartner->user_id ?? 'NULL'),
            'discount_percentage' => 'required|numeric|min:0|max:100',
            'credit_limit' => 'required|numeric|min:0',
            'billing_cycle' => 'required|string|in:Daily,Weekly,Monthly',
            'is_active' => 'boolean',
        ]);

        DB::transaction(function () use ($validated, $labPartner) {
            $labPartner->update($validated);

            // Sync email to the linked user account
            if ($labPartner->user) {
                $labPartner->user->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                ]);
            }
        });

        return redirect()->route('lab-partners.show', $labPartner)
            ->with('success', 'Lab Partner updated successfully.');
    }

    /**
     * Fix #7: Deactivate/Reactivate a Lab Partner (Admin).
     */
    public function destroy(LabPartner $labPartner)
    {
        // Soft-deactivate instead of hard delete to preserve billing history
        $labPartner->update(['is_active' => !$labPartner->is_active]);

        $status = $labPartner->is_active ? 'reactivated' : 'deactivated';

        return redirect()->route('lab-partners.index')
            ->with('success', "Lab Partner {$status} successfully.");
    }

    /**
     * Record Bulk Payment for a Lab Partner (Admin).
     * Fix #8: Creates Payment records for audit trail.
     */
    public function recordPayment(Request $request, LabPartner $labPartner)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'method' => 'nullable|string|max:50',
            'reference' => 'nullable|string|max:255',
        ]);
        $amount = $validated['amount'];

        DB::transaction(function () use ($labPartner, $amount, $validated) {
            // Find all unpaid or partial bills for this partner, oldest first
            $bills = Bill::where('lab_partner_id', $labPartner->id)
                ->whereIn('status', ['Unpaid', 'Partial'])
                ->orderBy('created_at', 'asc')
                ->get();

            $remainingPayment = $amount;

            foreach ($bills as $bill) {
                if ($remainingPayment <= 0) break;

                $due = $bill->balance_due;
                $pay = min($due, $remainingPayment);

                // Fix #8: Create auditable Payment record
                Payment::create([
                    'bill_id' => $bill->id,
                    'amount' => $pay,
                    'method' => $validated['method'] ?? 'Cash',
                    'department' => 'Laboratory',
                    'transaction_ref' => $validated['reference'] ?? 'PARTNER-' . now()->format('YmdHis'),
                    'recorded_by' => auth()->id(),
                ]);

                $bill->paid_amount += $pay;
                $bill->recalculateTotals();

                $remainingPayment -= $pay;
            }
        });

        return redirect()->back()->with('success', 'Payment recorded and distributed across outstanding bills.');
    }

    // =========================================================================
    //  PORTAL SECTION (External Lab Access)
    // =========================================================================

    /**
     * Get the authenticated partner or abort.
     * Fix #11: Enforces is_active check.
     */
    private function resolvePartner(): LabPartner
    {
        $user = Auth::user();
        if ($user->role !== 'external_lab') abort(403, 'Unauthorized');

        return LabPartner::where('user_id', $user->id)
            ->where('is_active', true)
            ->firstOrFail();
    }

    /**
     * Lab Partner Portal Dashboard.
     * Fix #6: Uses direct bill->lab_order relationship instead of time-window hack.
     */
    public function portalDashboard(): Response
    {
        $partner = $this->resolvePartner();

        $bills = Bill::where('lab_partner_id', $partner->id)
            ->with([
                'patient',
                'items.service',
                'labOrder', // Fix #6: Direct relationship
            ])
            ->latest()
            ->paginate(15);

        // Determine if results are ready via the direct relationship
        $bills->getCollection()->transform(function($bill) {
            $bill->is_ready = false;

            if ($bill->labOrder) {
                $bill->is_ready = LabResult::where('lab_order_id', $bill->labOrder->id)
                    ->whereNotNull('verified_at')
                    ->exists();
            }

            return $bill;
        });

        return Inertia::render('Lab/Partner/Dashboard', [
            'partner' => $partner,
            'bills' => $bills,
            'alert' => ($partner->current_due >= $partner->credit_limit)
                ? 'Credit Limit Reached. You cannot submit new requests until payment is made.'
                : null
        ]);
    }

    /**
     * Show Order Creation Form (Portal).
     */
    public function createOrder(): Response
    {
        $partner = $this->resolvePartner();

        // Block access if credit limit exceeded
        if ($partner->current_due >= $partner->credit_limit) {
            return Inertia::render('Lab/Partner/Blocked', [
                'message' => 'Credit Limit Exceeded. Please contact finance.'
            ]);
        }

        return Inertia::render('Lab/Partner/CreateOrder', [
            'partner' => $partner,
            'services' => Service::where('department', 'Laboratory')
                ->where('status', 'active')
                ->get(['id', 'name', 'price']) // Only send needed fields
        ]);
    }

    /**
     * Store Order from Portal.
     * Fix #3: Credit check inside transaction with lock.
     * Fix #5: Improved patient matching.
     * Fix #6: Direct Bill-LabOrder FK.
     * Fix #9: UHID with lock.
     * Fix #17: Re-fetch prices at submission time.
     */
    public function storeOrder(Request $request)
    {
        $user = Auth::user();

        // Validate role first
        if ($user->role !== 'external_lab') abort(403, 'Unauthorized');

        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'gender' => 'required|in:Male,Female',
            'date_of_birth' => 'required|date',
            'phone' => 'nullable|string|max:20',
            'service_ids' => 'required|array|min:1',
            'service_ids.*' => 'exists:services,id'
        ]);

        // SECURITY FIX: Wrap in try-catch to redact PHI from error logs
        try {
            $result = DB::transaction(function () use ($validated, $user) {

                // Fix #3: Lock the partner row to prevent race conditions on credit limit
                $partner = LabPartner::where('user_id', $user->id)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Fix #17: Re-fetch current prices from DB (not from client-side cache)
                $services = Service::whereIn('id', $validated['service_ids'])
                    ->where('department', 'Laboratory')
                    ->where('status', 'active')
                    ->get();

                if ($services->count() !== count($validated['service_ids'])) {
                    throw ValidationException::withMessages([
                        'service_ids' => 'One or more selected tests are no longer available.'
                    ]);
                }

                // Calculate cost with fresh prices
                $totalBasePrice = $services->sum('price');
                $discountAmount = $totalBasePrice * ($partner->discount_percentage / 100);
                $estimatedTotal = $totalBasePrice - $discountAmount;

                // Fix #3: Credit check INSIDE transaction with locked row
                $currentDue = (float) Bill::where('lab_partner_id', $partner->id)
                    ->whereIn('status', ['Unpaid', 'Partial'])
                    ->selectRaw('COALESCE(SUM(total_amount - insurance_amount - discount_amount - paid_amount), 0) as due')
                    ->value('due');

                if (($currentDue + $estimatedTotal) > $partner->credit_limit) {
                    throw ValidationException::withMessages([
                        'service_ids' => "Order value (\${$estimatedTotal}) exceeds remaining credit limit."
                    ]);
                }

                // Fix #5: Better patient matching — try phone first, then name+DOB
                $patient = null;

                if (!empty($validated['phone'])) {
                    $patient = Patient::where('primary_phone', $validated['phone'])->first();
                }

                if (!$patient) {
                    $patient = Patient::where('first_name', $validated['first_name'])
                        ->where('last_name', $validated['last_name'])
                        ->where('date_of_birth', $validated['date_of_birth'])
                        ->first();
                }

                if (!$patient) {
                    // Fix #9: UHID generation with lock to prevent duplicates
                    $setting = Setting::where('key', 'last_uhid_numeric')->lockForUpdate()->first();
                    $nextUhid = ($setting?->value ?? 0) + 1;

                    $patient = Patient::create([
                        'first_name' => $validated['first_name'],
                        'last_name' => $validated['last_name'],
                        'date_of_birth' => $validated['date_of_birth'],
                        'gender' => $validated['gender'],
                        'primary_phone' => $validated['phone'] ?? $partner->phone,
                        'primary_phone_country_code' => '+252',
                        'uhid' => 'P' . str_pad($nextUhid, 5, '0', STR_PAD_LEFT),
                        'created_by_user_id' => $user->id
                    ]);

                    Setting::updateOrCreate(
                        ['key' => 'last_uhid_numeric'],
                        ['value' => $nextUhid]
                    );
                }

                // Create Order
                $order = Order::create([
                    'patient_id' => $patient->id,
                    'lab_partner_id' => $partner->id,
                    'status' => 'Pending',
                    'notes' => 'Referral from ' . $partner->name
                ]);

                // Create Lab Accession
                $labOrder = LabOrder::create([
                    'patient_id' => $patient->id,
                    'order_id' => $order->id,
                    'lab_ref' => LabOrder::generateLabRef()
                ]);

                // Create Bill with direct lab_order_id link (Fix #6)
                $bill = Bill::create([
                    'patient_id' => $patient->id,
                    'lab_partner_id' => $partner->id,
                    'lab_order_id' => $labOrder->id, // Fix #6: Direct FK
                    'status' => 'Unpaid',
                    'created_by_user_id' => $user->id
                ]);

                // Add Services
                foreach ($services as $service) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'service_id' => $service->id,
                        'status' => 'Pending',
                        'price' => $service->price,
                        'quantity' => 1
                    ]);

                    $bill->addService($service, 1);
                }

                return $partner;
            });

            return redirect()->route('lab-partner.portal')->with('success', 'Referral Order submitted successfully.');

        } catch (ValidationException $e) {
            throw $e; // Re-throw validation exceptions as-is
        } catch (\Exception $e) {
            // REDACT PHI: Exclude patient data from logs
            $safeLogData = [
                'user_id' => $user->id,
                'requested_service_count' => count($validated['service_ids'] ?? []),
                'error_message' => $e->getMessage(),
            ];

            Log::error('Lab Partner Portal Order Failed (PHI Redacted)', $safeLogData);

            return back()->withErrors(['error' => 'An unexpected error occurred while processing the order. Support has been notified securely.']);
        }
    }
}
