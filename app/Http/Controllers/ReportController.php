<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\Door;
use App\Models\PpmReport;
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
        $ppmStatus = $request->input('ppm_status');
        $today = now()->toDateString();
        $thirtyDaysOut = now()->addDays(30)->toDateString();

        $regions = Region::withCount(['customers', 'customerSites', 'contracts', 'services'])
            ->orderBy('name')
            ->get();
        $customers = Customer::orderBy('name')->get();

        $customerQuery = Customer::with(['primaryRegion', 'customerSites.doors', 'contracts', 'services', 'responses']);
        $siteQuery = CustomerSite::with(['region', 'customer', 'doors', 'contracts']);
        $doorQuery = Door::with(['customerSite.region', 'customerSite.customer']);
        $contractQuery = Contract::with(['region', 'customer', 'site', 'doors'])
            ->whereHas('customer');
        $serviceQuery = Service::with(['region', 'customer', 'site', 'engineer'])
            ->whereHas('customer');

        if ($regionId) {
            $customerQuery->where('primary_region_id', $regionId);
            $siteQuery->where('region_id', $regionId);
            $doorQuery->whereHas('customerSite', fn ($q) => $q->where('region_id', $regionId));
            $contractQuery->where('region_id', $regionId);
            $serviceQuery->where('region_id', $regionId);
        }

        if ($customerId) {
            $customerQuery->where('id', $customerId);
            $siteQuery->where('customer_id', $customerId);
            $doorQuery->whereHas('customerSite', fn ($q) => $q->where('customer_id', $customerId));
            $contractQuery->where('customer_id', $customerId);
            $serviceQuery->where('customer_id', $customerId);
        }

        // Apply PPM status filter
        $filteredContracts = match ($ppmStatus) {
            'due' => (clone $contractQuery)
                ->whereNotIn('status', ['cancelled', 'expired', 'completed'])
                ->whereNotNull('next_ppm_due')
                ->whereDate('next_ppm_due', '>=', $today)
                ->whereDate('next_ppm_due', '<=', $thirtyDaysOut)
                ->orderBy('next_ppm_due')
                ->get(),
            'overdue' => (clone $contractQuery)
                ->whereNotIn('status', ['cancelled', 'expired', 'completed'])
                ->whereNotNull('next_ppm_due')
                ->whereDate('next_ppm_due', '<', $today)
                ->orderBy('next_ppm_due')
                ->get(),
            'completed' => (clone $contractQuery)
                ->where('status', 'completed')
                ->latest()
                ->get(),
            default => (clone $contractQuery)->latest()->get(),
        };

        $ppmReportQuery = PpmReport::with(['customer', 'site', 'contract', 'site.region'])
            ->whereHas('customer')
            ->when($regionId, fn ($q) => $q->whereHas('site', fn ($s) => $s->where('region_id', $regionId)))
            ->when($customerId, fn ($q) => $q->where('customer_id', $customerId));

        $filteredPpmReports = match ($ppmStatus) {
            'completed' => (clone $ppmReportQuery)->where('status', 'completed')->latest('completed_date')->get(),
            'attended_not_completed' => (clone $ppmReportQuery)->where('status', 'attended_not_completed')->latest('completed_date')->get(),
            default => (clone $ppmReportQuery)->latest('completed_date')->get(),
        };

        $filteredServices = match ($ppmStatus) {
            'completed' => (clone $serviceQuery)->where('status', 'completed')->latest('visit_date')->get(),
            'attended_not_completed' => (clone $serviceQuery)->where('status', 'in-progress')->latest('visit_date')->get(),
            default => (clone $serviceQuery)->latest('visit_date')->get(),
        };

        // Countywise PPMs breakdown
        $countywiseStats = Region::orderBy('name')->get()->map(function ($region) use ($customerId, $today, $thirtyDaysOut) {
            $cBase = Contract::whereHas('customer')->where('region_id', $region->id)
                ->when($customerId, fn ($q) => $q->where('customer_id', $customerId));
            $sBase = Service::whereHas('customer')->where('region_id', $region->id)
                ->when($customerId, fn ($q) => $q->where('customer_id', $customerId));

            return [
                'region' => $region,
                'due' => (clone $cBase)->whereNotIn('status', ['cancelled', 'expired', 'completed'])
                    ->whereNotNull('next_ppm_due')
                    ->whereDate('next_ppm_due', '>=', $today)
                    ->whereDate('next_ppm_due', '<=', $thirtyDaysOut)->count(),
                'overdue' => (clone $cBase)->whereNotIn('status', ['cancelled', 'expired', 'completed'])
                    ->whereNotNull('next_ppm_due')
                    ->whereDate('next_ppm_due', '<', $today)->count(),
                'completed' => (clone $sBase)->where('status', 'completed')->count()
                    + (clone $cBase)->where('status', 'completed')->count(),
                'attended_not_completed' => (clone $sBase)->where('status', 'in-progress')->count(),
                'total_ppms' => (clone $cBase)->count(),
            ];
        })->filter(fn ($row) => ! $regionId || $row['region']->id == $regionId)
          ->filter(fn ($row) => $row['total_ppms'] > 0 || $row['completed'] > 0 || $row['attended_not_completed'] > 0)
          ->values();

        $filteredCustomers = $customerQuery->orderBy('name')->get();
        $filteredSites = $siteQuery->orderBy('site_name')->get();
        $filteredDoors = $doorQuery->orderBy('door_name')->get();

        $summary = [
            'customers' => $filteredCustomers->count(),
            'sites' => $filteredSites->count(),
            'doors' => $filteredDoors->count(),
            'contracts' => $filteredContracts->count(),
            'services' => $filteredServices->count(),
            'pending_responses' => Response::whereHas('customer')
                ->where('response', 'awaiting')
                ->when($regionId, fn ($q) => $q->where('region_id', $regionId))
                ->when($customerId, fn ($q) => $q->where('customer_id', $customerId))
                ->count(),
            'due' => (clone $contractQuery)->whereNotIn('status', ['cancelled', 'expired', 'completed'])
                ->whereNotNull('next_ppm_due')
                ->whereDate('next_ppm_due', '>=', $today)
                ->whereDate('next_ppm_due', '<=', $thirtyDaysOut)->count(),
            'overdue' => (clone $contractQuery)->whereNotIn('status', ['cancelled', 'expired', 'completed'])
                ->whereNotNull('next_ppm_due')
                ->whereDate('next_ppm_due', '<', $today)->count(),
            'completed' => (clone $serviceQuery)->where('status', 'completed')->count()
                + (clone $contractQuery)->where('status', 'completed')->count()
                + (clone $ppmReportQuery)->where('status', 'completed')->count(),
            'attended_not_completed' => (clone $serviceQuery)->where('status', 'in-progress')->count()
                + (clone $ppmReportQuery)->where('status', 'attended_not_completed')->count(),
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
            'ppmStatus',
            'selectedRegion',
            'summary',
            'filteredCustomers',
            'filteredDoors',
            'filteredContracts',
            'filteredServices',
            'filteredPpmReports',
            'countywiseStats',
            'doorTypes'
        ));
    }
}
