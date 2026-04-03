<?php

namespace App\Http\Controllers;

use App\Models\InsuranceProvider;
use App\Models\Bill;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class InsuranceProviderController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/InsuranceProviders/Index', [
            'providers' => InsuranceProvider::latest()->paginate(10),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/InsuranceProviders/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:insurance_providers,name',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
        ]);

        InsuranceProvider::create($validated);

        return redirect()->route('insurance-providers.index')->with('success', 'Insurance provider created successfully.');
    }

    public function edit(InsuranceProvider $insuranceProvider): Response
    {
        return Inertia::render('Admin/InsuranceProviders/Edit', [
            'provider' => $insuranceProvider,
        ]);
    }

    public function update(Request $request, InsuranceProvider $insuranceProvider)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:insurance_providers,name,' . $insuranceProvider->id,
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
        ]);

        $insuranceProvider->update($validated);

        return redirect()->route('insurance-providers.index')->with('success', 'Insurance provider updated successfully.');
    }

    public function destroy(InsuranceProvider $insuranceProvider)
    {
        $insuranceProvider->delete();
        return redirect()->route('insurance-providers.index')->with('success', 'Insurance provider deleted successfully.');
    }

    /**
     * Display the Claims/Bills dashboard for a specific provider.
     */
    public function claims(Request $request, InsuranceProvider $provider): Response
    {
        $query = Bill::where('insurance_provider_id', $provider->id)
            // Load insurance policies to get the policy number for this specific provider
            ->with(['patient.insurancePolicies' => function($q) use ($provider) {
                $q->where('insurance_provider_id', $provider->id);
            }, 'items.service'])
            ->where('insurance_amount', '>', 0);

        // Date Filters
        if ($request->input('range')) {
            $range = $request->input('range');
            if ($range === 'week') $query->where('created_at', '>=', Carbon::now()->subWeek());
            if ($range === 'month') $query->where('created_at', '>=', Carbon::now()->subMonth());
            if ($range === 'custom' && $request->input('start') && $request->input('end')) {
                $query->whereBetween('created_at', [$request->input('start'), $request->input('end')]);
            }
        }

        // Search
        if ($request->input('search')) {
            $query->whereHas('patient', function($q) use ($request) {
                $q->where('first_name', 'like', "%{$request->search}%")
                  ->orWhere('uhid', 'like', "%{$request->search}%");
            });
        }

        $claims = $query->latest()->paginate(15)->withQueryString();

        // Flatten policy number into the response for easier UI handling
        $claims->getCollection()->transform(function ($bill) {
            $policy = $bill->patient->insurancePolicies->first();
            $bill->policy_number = $policy ? $policy->policy_number : 'N/A';
            return $bill;
        });

        return Inertia::render('Admin/InsuranceProviders/Claims', [
            'provider' => $provider,
            'claims' => $claims,
            'filters' => $request->all(),
            'total_due' => (float)$query->sum('insurance_amount') // Total for the filtered selection
        ]);
    }

    /**
     * Generate Printable Report
     */
    public function printClaimsReport(Request $request, InsuranceProvider $provider)
    {
        $query = Bill::where('insurance_provider_id', $provider->id)
            ->with(['patient.insurancePolicies' => function($q) use ($provider) {
                $q->where('insurance_provider_id', $provider->id);
            }, 'items.service'])
            ->where('insurance_amount', '>', 0);

        // Apply same filters
        if ($request->input('range')) {
            $range = $request->input('range');
            if ($range === 'week') $query->where('created_at', '>=', Carbon::now()->subWeek());
            if ($range === 'month') $query->where('created_at', '>=', Carbon::now()->subMonth());
            if ($range === 'custom' && $request->input('start') && $request->input('end')) {
                $query->whereBetween('created_at', [$request->input('start'), $request->input('end')]);
            }
        }

        $claims = $query->latest()->get();

        return view('reports.insurance_claims', [
            'provider' => $provider,
            'claims' => $claims,
            'range' => $request->input('range', 'All Time'),
            'date_generated' => now()
        ]);
    }
}
