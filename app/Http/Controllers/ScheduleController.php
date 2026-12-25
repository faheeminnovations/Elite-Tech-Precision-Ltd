<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\Region;
use App\Models\Response;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $regionId = $request->input('region_id');
        $customerId = $request->input('customer_id');
        $type = $request->input('type', 'all');
        $status = $request->input('status');
        $dueDate = $request->input('due_date');
        $reminderStatus = $request->input('reminder_status');

        $regions = Region::orderBy('name')->get();
        $customers = Customer::orderBy('name')->get();

        $contracts = collect();
        $services = collect();
        $responses = collect();

        if (in_array($type, ['all', 'ppm', 'overdue'], true)) {
            $q = Contract::with(['region', 'customer', 'site', 'doors'])
                ->whereHas('customer')
                ->whereNotIn('status', ['cancelled', 'expired']);
            if ($regionId) {
                $q->where('region_id', $regionId);
            }
            if ($customerId) {
                $q->where('customer_id', $customerId);
            }
            if ($status) {
                $q->where('status', $status);
            }
            if ($dueDate) {
                $q->whereDate('next_ppm_due', $dueDate);
            }
            if ($reminderStatus === 'enabled') {
                $q->whereNotNull('mailing_frequency')->where('mailing_frequency', '!=', 'none');
            } elseif ($reminderStatus === 'disabled') {
                $q->where(function ($sub) {
                    $sub->whereNull('mailing_frequency')->orWhere('mailing_frequency', 'none');
                });
            }
            if ($type === 'overdue') {
                $q->whereNotNull('next_ppm_due')->whereDate('next_ppm_due', '<', now()->toDateString());
            }
            $contracts = $q->orderBy('next_ppm_due')->limit(50)->get();
        }

        if (in_array($type, ['all', 'visit'], true) && empty($reminderStatus)) {
            $q = Service::with(['region', 'customer', 'site', 'engineer'])
                ->whereHas('customer');
            if ($regionId) {
                $q->where('region_id', $regionId);
            }
            if ($customerId) {
                $q->where('customer_id', $customerId);
            }
            if ($status) {
                $q->where('status', $status);
            }
            if ($dueDate) {
                $q->whereDate('visit_date', $dueDate);
            }
            $services = $q->orderBy('visit_date')->limit(50)->get();
        }

        if (in_array($type, ['all', 'response'], true) && empty($reminderStatus)) {
            $q = Response::with(['region', 'customer', 'site', 'contract'])
                ->whereHas('customer');
            if ($regionId) {
                $q->where('region_id', $regionId);
            }
            if ($customerId) {
                $q->where('customer_id', $customerId);
            }
            if ($dueDate) {
                $q->whereDate('ppm_due', $dueDate);
            }
            if ($type === 'response') {
                $q->where('response', 'awaiting');
            }
            $responses = $q->latest()->limit(50)->get();
        }

        return view('schedule.index', compact(
            'regions',
            'customers',
            'contracts',
            'services',
            'responses',
            'regionId',
            'customerId',
            'type',
            'status',
            'dueDate',
            'reminderStatus'
        ));
    }

    public function toggleContractStatus(Contract $contract)
    {
        $newStatus = $contract->status === 'active' ? 'inactive' : 'active';
        $contract->update(['status' => $newStatus]);

        return back()->with('success', "Contract {$contract->contract_ref} status changed to " . ucfirst($newStatus) . '.');
    }
}
