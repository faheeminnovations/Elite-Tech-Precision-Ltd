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
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(AreaScheduleService $scheduleService): View
    {
        $today = Carbon::today();
        $in30Days = $today->copy()->addDays(30);

        $metrics = Cache::remember('dashboard_metrics_v1_' . $today->toDateString(), 300, function () use ($today, $in30Days) {
            $liveContracts = Contract::whereHas('customer')->whereNotIn('status', ['cancelled', 'expired']);
            $liveServices = Service::whereHas('customer');
            $liveResponses = Response::whereHas('customer');

            $totalContracts = (clone $liveContracts)->count();
            $overduePpms = (clone $liveContracts)
                ->whereNotNull('next_ppm_due')
                ->whereDate('next_ppm_due', '<', $today)
                ->count();

            $pipelineReminderSent = NotificationLog::where('status', NotificationLog::STATUS_SENT)->count();

            return [
                'totalCustomers' => Customer::count(),
                'totalSites' => CustomerSite::whereHas('customer')->count(),
                'totalDoors' => Door::whereHas('customerSite.customer')->count(),
                'totalContracts' => $totalContracts,
                'totalServices' => (clone $liveServices)->count(),
                'overduePpms' => $overduePpms,
                'upcomingPpms' => (clone $liveContracts)
                    ->whereNotNull('next_ppm_due')
                    ->whereDate('next_ppm_due', '>=', $today)
                    ->whereDate('next_ppm_due', '<=', $in30Days)
                    ->count(),
                'expiringContracts' => (clone $liveContracts)
                    ->whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '>=', $today)
                    ->whereDate('expiry_date', '<=', $in30Days)
                    ->count(),
                'noContract' => Customer::whereDoesntHave('contracts')->count(),
                'pipelineScheduled' => $totalContracts,
                'pipelineReminderSent' => $pipelineReminderSent,
                'pipelineAccepted' => (clone $liveResponses)->whereIn('response', ['accepted', 'approved'])->count(),
                'pipelineOverdue' => $overduePpms,
                'pipelineCompletedYtd' => (clone $liveServices)->where('status', 'completed')->count(),
                'reminderSent' => $pipelineReminderSent,
                'reminderPending' => NotificationLog::where('status', NotificationLog::STATUS_PENDING)->count(),
                'reminderResponded' => (clone $liveResponses)->where('response', '!=', 'awaiting')->count(),
                'chainCustomers' => Customer::where('category', 'chain')->count(),
                'newCustomers' => Customer::where('category', 'new')->count(),
            ];
        });

        extract($metrics);

        $upcomingContracts = Contract::with(['customer', 'site', 'region'])
            ->whereHas('customer')
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->whereNotNull('next_ppm_due')
            ->orderBy('next_ppm_due')
            ->limit(6)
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

        // Top Regions chart data (cached for 5 minutes)
        $regionStats = Cache::remember('dashboard_regions_v1', 300, function () {
            return Region::withCount([
                'customerSites as sites_count' => fn ($q) => $q->whereHas('customer'),
                'contracts as contracts_count' => fn ($q) => $q->whereHas('customer')->whereNotIn('status', ['cancelled', 'expired']),
            ])
                ->having('sites_count', '>', 0)
                ->orHaving('contracts_count', '>', 0)
                ->orderByDesc('contracts_count')
                ->orderByDesc('sites_count')
                ->limit(8)
                ->get();
        });

        $areaSchedule = $scheduleService->upcomingSchedule(3);
        $areaSummary = $areaSchedule->groupBy('area')->map(fn ($items, $area) => [
            'area' => $area,
            'ppm_count' => $items->sum('ppm_count'),
        ])->sortBy('area')->values();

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
