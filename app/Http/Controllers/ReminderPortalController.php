<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ReminderPortalController extends Controller
{
    public function show(Contract $contract): View
    {
        $contract->loadMissing(['region', 'customer', 'site', 'doors']);

        $latestResponse = Response::where('contract_id', $contract->id)
            ->latest()
            ->first();

        return view('portal.reminder', compact('contract', 'latestResponse'));
    }

    public function respond(Request $request, Contract $contract): RedirectResponse
    {
        $data = $request->validate([
            'response' => ['required', 'in:approved,reschedule,declined'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        Response::create([
            'region_id' => $contract->region_id,
            'customer_id' => $contract->customer_id,
            'site_id' => $contract->site_id,
            'contract_id' => $contract->id,
            'contract_ref' => $contract->contract_ref,
            'job_ref' => $contract->job_ref,
            'customer_name' => $contract->customer_name,
            'site_name' => $contract->site_name,
            'ppm_due' => $contract->next_ppm_due,
            'response' => $data['response'],
            'responded_on' => now()->toDateString(),
            'response_time' => now()->format('H:i'),
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', 'Thank you! Your response has been recorded.');
    }
}
