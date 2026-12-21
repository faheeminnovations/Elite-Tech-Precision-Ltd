<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\Region;
use Illuminate\Http\JsonResponse;

class HierarchyApiController extends Controller
{
    public function customersByRegion(Region $region): JsonResponse
    {
        $customers = Customer::where('primary_region_id', $region->id)
            ->orderBy('name')
            ->get(['id', 'name', 'primary_region_id', 'region', 'email', 'phone']);

        return response()->json($customers);
    }

    public function sitesByCustomer(Customer $customer): JsonResponse
    {
        $sites = $customer->customerSites()
            ->with('region:id,name')
            ->orderBy('site_name')
            ->get(['id', 'customer_id', 'region_id', 'site_name', 'area', 'address', 'contact_person', 'contact_number', 'email', 'status']);

        return response()->json($sites);
    }

    public function doorsBySite(CustomerSite $site): JsonResponse
    {
        $doors = $site->doors()
            ->orderBy('door_name')
            ->get(['id', 'customer_site_id', 'door_name', 'location_details', 'door_type', 'status']);

        return response()->json($doors);
    }

    public function contractsBySite(CustomerSite $site): JsonResponse
    {
        $contracts = $site->contracts()
            ->with('doors:id,door_name')
            ->orderByDesc('created_at')
            ->get(['id', 'customer_id', 'site_id', 'region_id', 'contract_ref', 'job_ref', 'status', 'start_date', 'expiry_date', 'next_ppm_due']);

        return response()->json($contracts);
    }
}
