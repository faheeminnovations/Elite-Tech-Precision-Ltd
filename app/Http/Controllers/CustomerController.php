<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Mail\StatusUpdateMail;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\Region;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class CustomerController extends Controller
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'status', 'category', 'region']);

        $customers = Customer::query()
            ->filter($filters)
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->onEachSide(1);

        $regions = Customer::query()
            ->whereNotNull('region')
            ->distinct()
            ->orderBy('region')
            ->pluck('region');

        return view('customers.index', [
            'customers' => $customers,
            'filters' => $filters,
            'regions' => $regions,
            'statuses' => Customer::STATUSES,
            'categories' => Customer::CATEGORIES,
        ]);
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(CustomerRequest $request)
    {
        $validated = $request->validated();

        // Get or create region
        $region = null;
        if (!empty($validated['region'])) {
            $region = Region::firstOrCreate(
                ['name' => $validated['region']],
                ['name' => $validated['region']]
            );
            $validated['primary_region_id'] = $region->id;
        }

        // Auto-calculate next_email_due if mailing_frequency set and next_email_due not provided
        if (isset($validated['mailing_frequency']) && !empty($validated['mailing_frequency'])) {
            if (!isset($validated['next_email_due']) || empty($validated['next_email_due'])) {
                $validated['next_email_due'] = $this->calculateNextEmailDue($validated['mailing_frequency']);
            }
        }

        $customer = Customer::create($validated);

        // Send email notification for customer creation asynchronously
        $currentUser = auth()->user();
        dispatch(function () use ($customer, $currentUser) {
            $this->notificationService->sendCustomerCreated($customer, $currentUser);
        })->afterResponse();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Customer added successfully.',
                'redirect' => route('customers.index')
            ]);
        }

        return redirect()->route('customers.index')->with('success', 'Customer added successfully.');
    }

    public function quickCreate(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'region' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'category' => ['nullable', 'string', 'in:new,chain'],
            'sites' => ['nullable', 'array'],
            'sites.*.name' => ['required', 'string', 'max:255'],
            'sites.*.region_id' => ['required', 'exists:regions,id'],
        ]);

        // Get or create region from legacy field
        $region = null;
        if (!empty($validated['region'])) {
            $region = Region::firstOrCreate(
                ['name' => $validated['region']],
                ['name' => $validated['region']]
            );
        }

        // Remove sites from validated data before creating customer
        $sitesData = $validated['sites'] ?? [];
        unset($validated['sites']);

        $customer = Customer::create($validated);

        // Create customer sites from the sites array
        if (!empty($sitesData)) {
            foreach ($sitesData as $siteData) {
                CustomerSite::create([
                    'customer_id' => $customer->id,
                    'region_id' => $siteData['region_id'],
                    'site_name' => $siteData['name'],
                    'address' => $customer->address ?? null,
                    'status' => 'active',
                ]);
            }
        }

        // Load customer sites for response
        $customer->load('customerSites');

        // Send email notification for customer creation asynchronously
        $currentUser = auth()->user();
        dispatch(function () use ($customer, $currentUser) {
            $this->notificationService->sendCustomerCreated($customer, $currentUser);
        })->afterResponse();

        return response()->json([
            'success' => true,
            'message' => 'Customer added successfully.',
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'region' => $customer->region,
                'sites' => $customer->customerSites->toArray(),
            ],
        ]);
    }

    public function show($customer): View|RedirectResponse
    {
        $customer = Customer::find($customer);
        if (! $customer) {
            return redirect()->route('customers.index')
                ->with('error', 'This customer does not exist or has been deleted.');
        }

        return view('customers.show', compact('customer'));
    }

    public function edit($customer): View|RedirectResponse
    {
        $customer = Customer::find($customer);
        if (! $customer) {
            return redirect()->route('customers.index')
                ->with('error', 'This customer does not exist or has been deleted.');
        }

        return view('customers.edit', compact('customer'));
    }

    public function update(CustomerRequest $request, Customer $customer)
    {
        $validated = $request->validated();

        // Get or create region
        $region = null;
        if (!empty($validated['region'])) {
            $region = Region::firstOrCreate(
                ['name' => $validated['region']],
                ['name' => $validated['region']]
            );
            $validated['primary_region_id'] = $region->id;
        }

        // Auto-calculate next_email_due if mailing_frequency changed and next_email_due not provided
        if (isset($validated['mailing_frequency']) && $validated['mailing_frequency'] !== $customer->mailing_frequency) {
            if (!isset($validated['next_email_due']) || empty($validated['next_email_due'])) {
                $validated['next_email_due'] = $this->calculateNextEmailDue($validated['mailing_frequency']);
            }
        }

        $oldStatus = $customer->status;
        $newStatus = $validated['status'] ?? $customer->status;

        $customer->update($validated);

        if ($customer->wasChanged('region')) {
            Contract::where('customer_name', $customer->name)->update(['area' => $customer->region]);
        }

        // Send email notification asynchronously
        $currentUser = auth()->user();
        dispatch(function () use ($customer, $oldStatus, $newStatus, $currentUser) {
            if ($oldStatus !== $newStatus) {
                $this->notificationService->sendCustomerStatusChanged($customer, $oldStatus, $newStatus, $currentUser);
            } else {
                $this->notificationService->sendCustomerUpdated($customer, $currentUser);
            }
        })->afterResponse();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Customer updated successfully.',
                'redirect' => route('customers.index')
            ]);
        }

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully.');
    }

    private function calculateNextEmailDue($frequency)
    {
        $today = now();
        
        switch($frequency) {
            case 'daily':
                return $today->addDay();
            case 'weekly':
                return $today->addWeek();
            case 'monthly':
                return $today->addMonth();
            case 'quarterly':
                return $today->addMonths(3);
            case 'yearly':
                return $today->addYear();
            default:
                return null;
        }
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customerData = (object) [
            'name' => $customer->name,
            'status' => $customer->status
        ];

        $customer->delete();

        // Send email notification for customer deletion
        $this->notificationService->sendCustomerDeleted($customerData, auth()->user());

        return redirect()->route('customers.index')->with('success', 'Customer deleted successfully.');
    }
}
