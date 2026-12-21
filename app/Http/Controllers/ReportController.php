<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\Door;
use App\Models\Region;
use App\Models\Response;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $regionId = $request->input('region_id');
        $customerId = $request->input('customer_id');

        $regions = Region::withCount(['customers', 'customerSites', 'contracts', 'services'])
            ->orderBy('name')
            ->get();
        $customers = Customer::orderBy('name')->get();

        $customerQuery = Customer::with(['primaryRegion', 'customerSites.doors', 'contracts', 'services', 'responses']);
        $siteQuery = CustomerSite::with(['region', 'customer', 'doors', 'contracts']);
        $doorQuery = Door::with(['customerSite.region', 'customerSite.customer']);
        $contractQuery = Contract::with(['region', 'customer', 'site', 'doors']);

        if ($regionId) {
            $customerQuery->where('primary_region_id', $regionId);
            $siteQuery->where('region_id', $regionId);
            $doorQuery->whereHas('customerSite', fn ($q) => $q->where('region_id', $regionId));
            $contractQuery->where('region_id', $regionId);
        }

        if ($customerId) {
            $customerQuery->where('id', $customerId);
            $siteQuery->where('customer_id', $customerId);
            $doorQuery->whereHas('customerSite', fn ($q) => $q->where('customer_id', $customerId));
            $contractQuery->where('customer_id', $customerId);
        }

        $filteredCustomers = $customerQuery->orderBy('name')->get();
        $filteredSites = $siteQuery->orderBy('site_name')->get();
        $filteredDoors = $doorQuery->orderBy('door_name')->get();
        $filteredContracts = $contractQuery->latest()->get();

        $summary = [
            'customers' => $filteredCustomers->count(),
            'sites' => $filteredSites->count(),
            'doors' => $filteredDoors->count(),
            'contracts' => $filteredContracts->count(),
            'services' => Service::when($regionId, fn ($q) => $q->where('region_id', $regionId))
                ->when($customerId, fn ($q) => $q->where('customer_id', $customerId))
                ->count(),
            'pending_responses' => Response::where('response', 'awaiting')
                ->when($regionId, fn ($q) => $q->where('region_id', $regionId))
                ->when($customerId, fn ($q) => $q->where('customer_id', $customerId))
                ->count(),
        ];

        $doorTypes = $filteredDoors
            ->groupBy(fn ($d) => $d->door_type ?: 'Unspecified')
            ->map->count()
            ->sortDesc();

        $selectedRegion = $regionId ? $regions->firstWhere('id', (int) $regionId) : null;

        return view('reports', compact(
            'regions',
            'customers',
            'regionId',
            'customerId',
            'selectedRegion',
            'summary',
            'filteredCustomers',
            'filteredDoors',
            'filteredContracts',
            'doorTypes'
        ));
    }
}
