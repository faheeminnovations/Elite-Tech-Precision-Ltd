<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\Door;
use App\Models\NotificationLog;
use App\Models\Region;
use App\Models\Response;
use App\Models\Service;
use App\Services\AreaScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, AreaScheduleService $scheduleService): View
    {
        $today = Carbon::today();
        $in30Days = $today->copy()->addDays(30);

        $selectedRegion = $request->integer('region_id') ?: null;
        $selectedStatus = $request->string('status')->toString() ?: 'all';
        $regions = Region::orderBy('name')->get(['id', 'name']);

        $liveContracts = Contract::whereHas('customer')
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->when($selectedRegion, fn ($q) => $q->where('region_id', $selectedRegion));
        $liveServices = Service::whereHas('customer')
            ->when($selectedRegion, fn ($q) => $q->where('region_id', $selectedRegion));
        $liveResponses = Response::whereHas('customer')
            ->when($selectedRegion, fn ($q) => $q->where('region_id', $selectedRegion));

        $totalCustomers = Customer::when($selectedRegion, fn ($q) => $q->where('region_id', $selectedRegion))->count();
        $totalSites = CustomerSite::whereHas('customer')
            ->when($selectedRegion, fn ($q) => $q->where('region_id', $selectedRegion))
            ->count();
        $totalDoors = Door::whereHas('customerSite.customer')
            ->when($selectedRegion, fn ($q) => $q->whereHas('customerSite', fn ($sq) => $sq->where('region_id', $selectedRegion)))
            ->count();
        $totalContracts = (clone $liveContracts)->count();
        $totalServices = (clone $liveServices)->count();

        $overduePpms = (clone $liveContracts)
            ->whereNotNull('next_ppm_due')
            ->whereDate('next_ppm_due', '<', $today)
            ->count();

        $upcomingPpms = (clone $liveContracts)
            ->whereNotNull('next_ppm_due')
            ->whereDate('next_ppm_due', '>=', $today)
            ->whereDate('next_ppm_due', '<=', $in30Days)
            ->count();

        $expiringContracts = (clone $liveContracts)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $in30Days)
            ->count();

        $noContract = Customer::whereDoesntHave('contracts')->count();

        $pipelineScheduled = $totalContracts;
        $pipelineReminderSent = NotificationLog::where('status', NotificationLog::STATUS_SENT)->count();
        $pipelineAccepted = (clone $liveResponses)->whereIn('response', ['accepted', 'approved'])->count();
        $pipelineOverdue = $overduePpms;
        $pipelineCompletedYtd = (clone $liveServices)->where('status', 'completed')->count();

        $upcomingContracts = Contract::with(['customer', 'site', 'region'])
            ->whereHas('customer')
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->whereNotNull('next_ppm_due')
            ->when($selectedRegion, fn ($q) => $q->where('region_id', $selectedRegion))
            ->when($selectedStatus === 'overdue', fn ($q) => $q->whereDate('next_ppm_due', '<', $today))
            ->when($selectedStatus === 'due_30', fn ($q) => $q->whereDate('next_ppm_due', '>=', $today)->whereDate('next_ppm_due', '<=', $in30Days))
            ->when($selectedStatus === 'expiring', fn ($q) => $q->whereNotNull('expiry_date')->whereDate('expiry_date', '>=', $today)->whereDate('expiry_date', '<=', $in30Days))
            ->orderBy('next_ppm_due')
            ->limit(8)
            ->get();

        $recentResponses = Response::with(['customer', 'site'])
            ->whereHas('customer')
            ->latest()
            ->limit(5)
            ->get();

        $recentServices = Service::with(['customer', 'site', 'engineer'])
            ->whereHas('customer')
            ->latest('visit_date')
            ->limit(5)
            ->get();

        $reminderSent = $pipelineReminderSent;
        $reminderPending = NotificationLog::where('status', NotificationLog::STATUS_PENDING)->count();
        $reminderResponded = (clone $liveResponses)->where('response', '!=', 'awaiting')->count();

        // Top Regions chart data
        $regionStats = Region::withCount([
            'customerSites as sites_count' => fn ($q) => $q->whereHas('customer'),
            'contracts as contracts_count' => fn ($q) => $q->whereHas('customer')->whereNotIn('status', ['cancelled', 'expired']),
        ])
            ->having('sites_count', '>', 0)
            ->orHaving('contracts_count', '>', 0)
            ->orderByDesc('contracts_count')
            ->orderByDesc('sites_count')
            ->limit(8)
            ->get();

        $areaSchedule = $scheduleService->upcomingSchedule(3);
        $areaSummary = $areaSchedule->groupBy('area')->map(fn ($items, $area) => [
            'area' => $area,
            'ppm_count' => $items->sum('ppm_count'),
        ])->sortBy('area')->values();

        $chainCustomers = Customer::where('category', 'chain')->count();
        $newCustomers = Customer::where('category', 'new')->count();

        return view('dashboard', compact(
            'upcomingPpms',
            'overduePpms',
            'expiringContracts',
            'noContract',
            'totalCustomers',
            'totalSites',
            'totalDoors',
            'totalContracts',
            'totalServices',
            'pipelineScheduled',
            'pipelineReminderSent',
            'pipelineAccepted',
            'pipelineOverdue',
            'pipelineCompletedYtd',
            'upcomingContracts',
            'recentResponses',
            'regions',
            'selectedRegion',
            'selectedStatus',
            'recentServices',
            'reminderSent',
            'reminderPending',
            'reminderResponded',
            'regionStats',
            'areaSchedule',
            'areaSummary',
            'chainCustomers',
            'newCustomers',
        ));
    }
}
