<?php
// File purpose: Manages external lab partner portal and API integrations | Agent role: data_privacy_agent | Date: 2026-02-20 | Changelog: // changes: added strict PHI redaction try-catch block to storeOrder to prevent patient data leakage into system logs on failure

namespace App\Http\Controllers;

use App\Models\LabPartner;
use App\Models\User;
use App\Models\Bill;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Service;
use App\Models\LabOrder;
use App\Models\LabResult;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LabPartnerController extends Controller
{
    // --- ADMIN SECTION ---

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
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|unique:users,email',
            'discount_percentage' => 'required|numeric|min:0|max:100',
            'credit_limit' => 'required|numeric',
            'billing_cycle' => 'required|string',
        ]);

        DB::transaction(function () use ($validated) {
            // Create User Account for Portal Access
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make('lab123456'), // Default password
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

        return redirect()->route('lab-partners.index')->with('success', 'Lab Partner created with Portal Access.');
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

        return Inertia::render('Admin/LabPartners/Show', [
            'partner' => $labPartner,
            'recentBills' => $recentBills,
            'stats' => [
                'total_due' => $labPartner->current_due,
                'is_over_limit' => $labPartner->current_due >= $labPartner->credit_limit
            ]
        ]);
    }

    /**
     * Record Bulk Payment for a Lab Partner (Admin).
     */
    public function recordPayment(Request $request, LabPartner $labPartner)
    {
        $validated = $request->validate(['amount' => 'required|numeric|min:1']);
        $amount = $validated['amount'];

        DB::transaction(function () use ($labPartner, $amount) {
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

                $bill->paid_amount += $pay;
                $bill->recalculateTotals(); // Updates status to Paid/Partial

                $remainingPayment -= $pay;
            }
        });

        return redirect()->back()->with('success', 'Payment recorded and distributed across outstanding bills.');
    }

    // --- PORTAL SECTION (External Access) ---

    /**
     * Lab Partner Portal Dashboard.
     */
    public function portalDashboard(): Response
    {
        $user = Auth::user();
        if ($user->role !== 'external_lab') abort(403);

        $partner = LabPartner::where('user_id', $user->id)->firstOrFail();

        $bills = Bill::where('lab_partner_id', $partner->id)
            ->with([
                'patient',
                'items.service',
            ])
            ->latest()
            ->paginate(15);

        // Determine if results are ready by checking the Patient's latest Lab Order
        $bills->getCollection()->transform(function($bill) {
            $bill->is_ready = false;

            // Find the Lab Order associated with this patient created around the same time
            $labOrder = LabOrder::where('patient_id', $bill->patient_id)
                ->whereBetween('created_at', [$bill->created_at->subMinutes(5), $bill->created_at->addMinutes(5)])
                ->latest()
                ->first();

            if ($labOrder) {
                // Check if results exist and are verified
                $hasVerifiedResults = LabResult::where('lab_order_id', $labOrder->id)
                    ->whereNotNull('verified_at')
                    ->exists();

                if ($hasVerifiedResults) {
                    $bill->is_ready = true;
                }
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
        $user = Auth::user();
        if ($user->role !== 'external_lab') abort(403);

        $partner = LabPartner::where('user_id', $user->id)->firstOrFail();

        // Block access if credit limit exceeded
        if ($partner->current_due >= $partner->credit_limit) {
            return Inertia::render('Lab/Partner/Blocked', [
                'message' => 'Credit Limit Exceeded. Please contact finance.'
            ]);
        }

        return Inertia::render('Lab/Partner/CreateOrder', [
            'partner' => $partner,
            'services' => Service::where('department', 'Laboratory')->where('status', 'active')->get()
        ]);
    }

    /**
     * Store Order from Portal.
     */
    public function storeOrder(Request $request)
    {
        $user = Auth::user();
        $partner = LabPartner::where('user_id', $user->id)->firstOrFail();

        $validated = $request->validate([
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'gender' => 'required|in:Male,Female',
            'date_of_birth' => 'required|date',
            'phone' => 'nullable|string',
            'service_ids' => 'required|array|min:1',
            'service_ids.*' => 'exists:services,id'
        ]);

        // 1. Calculate Estimated Cost to check Limit
        $services = Service::find($validated['service_ids']);
        $totalBasePrice = $services->sum('price');
        $discountAmount = $totalBasePrice * ($partner->discount_percentage / 100);
        $estimatedTotal = $totalBasePrice - $discountAmount;

        if (($partner->current_due + $estimatedTotal) > $partner->credit_limit) {
            throw ValidationException::withMessages([
                'service_ids' => "Order value ($estimatedTotal) exceeds remaining credit limit."
            ]);
        }

        // SECURITY FIX (Task 002): Wrap in try-catch to redact PHI from error logs
        try {
            DB::transaction(function () use ($validated, $partner, $services, $user) {

                // 2. Find or Create Patient
                $patient = Patient::firstOrCreate(
                    [
                        'first_name' => $validated['first_name'],
                        'last_name' => $validated['last_name'],
                        'date_of_birth' => $validated['date_of_birth']
                    ],
                    [
                        'gender' => $validated['gender'],
                        'primary_phone' => $validated['phone'] ?? $partner->phone,
                        'primary_phone_country_code' => '+252',
                        'uhid' => 'EXT-' . strtoupper(uniqid()),
                        'created_by_user_id' => $user->id
                    ]
                );

                // If new patient, update UHID properly
                if ($patient->wasRecentlyCreated) {
                     $lastUhIdNumeric = Setting::where('key', 'last_uhid_numeric')->value('value') ?? 0;
                     $patient->update(['uhid' => 'P' . str_pad($lastUhIdNumeric + 1, 5, '0', STR_PAD_LEFT)]);
                     Setting::updateOrCreate(['key' => 'last_uhid_numeric'], ['value' => $lastUhIdNumeric + 1]);
                }

                // 3. Create Order
                $order = Order::create([
                    'patient_id' => $patient->id,
                    'lab_partner_id' => $partner->id,
                    'status' => 'Pending',
                    'notes' => 'Referral from ' . $partner->name
                ]);

                // 4. Create Lab Accession
                $labOrder = LabOrder::create([
                    'patient_id' => $patient->id,
                    'order_id' => $order->id,
                    'lab_ref' => LabOrder::generateLabRef()
                ]);

                // 5. Create Bill
                $bill = Bill::create([
                    'patient_id' => $patient->id,
                    'lab_partner_id' => $partner->id,
                    'status' => 'Unpaid',
                    'created_by_user_id' => $user->id
                ]);

                // 6. Add Services (Triggers Bill logic)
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
            });

            return redirect()->route('lab-partner.portal')->with('success', 'Referral Order submitted successfully.');

        } catch (\Exception $e) {
            // REDACT PHI: We purposely exclude $validated['first_name'], ['last_name'], ['date_of_birth'], and ['phone']
            $safeLogData = [
                'lab_partner_id' => $partner->id,
                'user_id' => $user->id,
                'requested_service_count' => count($validated['service_ids'] ?? []),
                'error_message' => $e->getMessage(),
            ];

            Log::error('Lab Partner Portal Order Failed (PHI Redacted)', $safeLogData);

            return back()->withErrors(['error' => 'An unexpected error occurred while processing the order. Support has been notified securely.']);
        }
    }
}
