<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContractRequest;
use App\Mail\ContractStatusMail;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\Region;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ContractController extends Controller
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'status', 'area', 'frequency', 'date_from', 'date_to']);

        $contracts = Contract::query()
            ->whereHas('customer')
            ->filter($filters)
            ->orderBy('next_ppm_due')
            ->paginate(30)
            ->withQueryString()
            ->onEachSide(1);

        $liveBase = fn () => Contract::whereHas('customer');
        $statusTabs = [
            'all' => ['label' => 'All', 'count' => $liveBase()->count()],
            'active' => ['label' => 'Active', 'count' => $liveBase()->where('status', 'active')->count()],
            'expiring' => ['label' => 'Expiring', 'count' => $liveBase()->where('status', 'expiring')->count()],
            'expired' => ['label' => 'Expired', 'count' => $liveBase()->where('status', 'expired')->count()],
            'cancelled' => ['label' => 'Cancelled', 'count' => $liveBase()->where('status', 'cancelled')->count()],
            'overdue' => ['label' => 'Overdue', 'count' => $liveBase()->where('status', 'overdue')->count()],
        ];

        $areas = Contract::query()
            ->whereHas('customer')
            ->whereNotNull('area')
            ->distinct()
            ->orderBy('area')
            ->pluck('area');

        return view('contracts.index', [
            'contracts' => $contracts,
            'filters' => $filters,
            'statusTabs' => $statusTabs,
            'frequencies' => Contract::FREQUENCIES,
            'areas' => $areas,
        ]);
    }

    public function quickAdd(Request $request)
    {
        try {
            $validated = $request->validate([
                'customer_id' => ['required', 'exists:customers,id'],
                'site_id' => ['nullable', 'exists:customer_sites,id'],
                'contract_ref' => ['required', 'string', 'max:255'],
                'frequency' => ['nullable', 'string', 'max:100'],
                'next_ppm_due' => ['nullable', 'date'],
            ]);

            $customer = \App\Models\Customer::findOrFail($validated['customer_id']);
            $site = ! empty($validated['site_id']) ? \App\Models\CustomerSite::find($validated['site_id']) : null;

            $contract = Contract::create([
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'site_id' => $site?->id,
                'site_name' => $site?->site_name,
                'region_id' => $site?->region_id ?? $customer->primary_region_id,
                'area' => $site?->area ?? $customer->region,
                'contract_ref' => $validated['contract_ref'],
                'job_ref' => $validated['contract_ref'],
                'frequency' => ($validated['frequency'] ?? null) ?: 'Custom Date',
                'next_ppm_due' => $validated['next_ppm_due'] ?? null,
                'status' => 'active',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Contract added successfully.',
                'contract' => [
                    'id' => $contract->id,
                    'contract_ref' => $contract->contract_ref,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function create(): View
    {
        $customers = Customer::with(['customerSites', 'customerSites.doors'])->orderBy('name')->get();
        
        // Pre-process customer sites with doors for JavaScript
        $customerSitesData = $customers->mapWithKeys(function ($customer) {
            return [
                $customer->id => $customer->customerSites->map(function ($site) {
                    return [
                        'id' => $site->id,
                        'name' => $site->site_name,
                        'region_id' => $site->region_id,
                        'doors' => $site->doors ? $site->doors->map(function ($door) {
                            return [
                                'id' => $door->id,
                                'name' => $door->door_name
                            ];
                        })->toArray() : []
                    ];
                })->toArray()
            ];
        })->toArray();

        return view('contracts.create', [
            'customers' => $customers,
            'customerSitesData' => $customerSitesData,
            'regions' => Region::orderBy('name')->get(),
        ]);
    }

    public function store(ContractRequest $request)
    {
        $validated = $request->validated();
        $validated['area'] = $this->resolveArea($validated['customer_name'] ?? '', $validated['area'] ?? null);
        unset($validated['mailing_enabled']);

        // Set default values for fields that have database constraints but are optional in form
        $validated['frequency'] = $validated['frequency'] ?? '6 monthly';
        $validated['status'] = $validated['status'] ?? 'upcoming';

        // Calculate next email due date if mailing frequency is set but next_email_due is not provided
        if (!empty($validated['mailing_frequency']) && empty($validated['next_email_due'])) {
            $validated['next_email_due'] = $this->calculateNextEmailDate($validated['mailing_frequency']);
        }

        $contract = Contract::create($validated);

        // Send email notification for contract creation asynchronously
        $currentUser = auth()->user();
        dispatch(function () use ($contract, $currentUser) {
            $this->notificationService->sendContractCreated($contract, $currentUser);
        })->afterResponse();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Contract created successfully.',
                'redirect' => $request->input('return_to') === 'data-entry' ? route('data-entry') : route('contracts.index')
            ]);
        }

        return $this->redirectAfterSave($request, 'Contract created successfully.');
    }

    public function show(Contract $contract): View
    {
        return view('contracts.show', compact('contract'));
    }

    public function edit(Contract $contract): View
    {
        $customers = Customer::with(['customerSites', 'customerSites.doors'])->orderBy('name')->get();
        
        // Pre-process customer sites with doors for JavaScript
        $customerSitesData = $customers->mapWithKeys(function ($customer) {
            return [
                $customer->id => $customer->customerSites->map(function ($site) {
                    return [
                        'id' => $site->id,
                        'name' => $site->site_name,
                        'region_id' => $site->region_id,
                        'doors' => $site->doors ? $site->doors->map(function ($door) {
                            return [
                                'id' => $door->id,
                                'name' => $door->door_name
                            ];
                        })->toArray() : []
                    ];
                })->toArray()
            ];
        })->toArray();

        return view('contracts.edit', [
            'contract' => $contract,
            'customers' => $customers,
            'customerSitesData' => $customerSitesData,
            'regions' => Region::orderBy('name')->get(),
        ]);
    }

    public function update(ContractRequest $request, Contract $contract)
    {
        $validated = $request->validated();
        $validated['area'] = $this->resolveArea($validated['customer_name'] ?? $contract->customer_name ?? '', $validated['area'] ?? $contract->area);

        // Set default values for fields that have database constraints but are optional in form
        if (!isset($validated['frequency']) || $validated['frequency'] === '') {
            $validated['frequency'] = $contract->frequency ?? '6 monthly';
        }
        if (!isset($validated['status']) || $validated['status'] === '') {
            $validated['status'] = $contract->status ?? 'active';
        }

        // Remove non-column checkbox flag and sync mailing_frequency/next_email_due
        $hasMailingToggle = $request->has('mailing_enabled_present') || $request->has('mailing_enabled');
        unset($validated['mailing_enabled']);
        if ($hasMailingToggle && ! $request->boolean('mailing_enabled')) {
            $validated['mailing_frequency'] = null;
            $validated['next_email_due'] = null;
        } elseif (!empty($validated['mailing_frequency']) && $validated['mailing_frequency'] !== 'none') {
            if ($validated['mailing_frequency'] !== 'custom' && empty($validated['next_email_due'])) {
                $validated['next_email_due'] = $this->calculateNextEmailDate($validated['mailing_frequency']) ?? $contract->next_email_due;
            }
        } elseif (isset($validated['mailing_frequency']) && $validated['mailing_frequency'] === 'none') {
            $validated['mailing_frequency'] = null;
            $validated['next_email_due'] = null;
        }

        // Reset last_email_sent when reminder schedule or frequency is changed so the new schedule triggers immediately when due
        $freqChanged = array_key_exists('mailing_frequency', $validated) && $validated['mailing_frequency'] !== $contract->mailing_frequency;
        $dueChanged = array_key_exists('next_email_due', $validated) && (string) $validated['next_email_due'] !== (string) $contract->next_email_due;
        if (($freqChanged || $dueChanged) && !empty($validated['mailing_frequency'])) {
            $validated['last_email_sent'] = null;
        }

        $oldStatus = $contract->status;
        $newStatus = $validated['status'] ?? $contract->status;

        $contract->update($validated);

        // Send email notification asynchronously
        $currentUser = auth()->user();
        dispatch(function () use ($contract, $oldStatus, $newStatus, $currentUser) {
            if ($oldStatus !== $newStatus) {
                $this->notificationService->sendContractStatusChanged($contract, $oldStatus, $newStatus, $currentUser);
            } else {
                $this->notificationService->sendContractUpdated($contract, $currentUser);
            }
        })->afterResponse();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Contract updated successfully.',
                'redirect' => route('contracts.index')
            ]);
        }

        return back()->with('success', 'Contract updated successfully.');
    }

    public function destroy(Contract $contract): RedirectResponse
    {
        $contractData = (object) [
            'job_ref' => $contract->job_ref,
            'customer_name' => $contract->customer_name ?? 'Unknown',
            'status' => $contract->status
        ];

        $contract->delete();

        // Send email notification for contract deletion
        $this->notificationService->sendContractDeleted($contractData, auth()->user());

        return back()->with('success', 'Contract deleted successfully.');
    }

    private function redirectAfterSave(Request $request, string $message): RedirectResponse
    {
        if ($request->input('return_to') === 'data-entry') {
            return redirect()->route('data-entry')->with('success', $message);
        }

        return redirect()->route('contracts.index')->with('success', $message);
    }

    private function resolveArea(string $customerName, ?string $area = null): ?string
    {
        if ($area) {
            return $area;
        }

        return Customer::where('name', $customerName)->value('region');
    }

    private function calculateNextEmailDate(string $frequency): ?\Carbon\Carbon
    {
        return match($frequency) {
            'daily' => now()->addDay(),
            'weekly' => now()->addWeek(),
            'monthly' => now()->addMonth(),
            'quarterly' => now()->addMonths(3),
            'yearly' => now()->addYear(),
            default => null,
        };
    }
}
