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

        $record = Response::create([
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

        // Notify internal team about customer response
        $internalEmail = config('app.internal_reminder_email', 'elitetech.irl@gmail.com');
        $label = match ($data['response']) {
            'approved' => 'Accepted the Date',
            'reschedule' => 'Requested Reschedule',
            'declined' => 'Declined',
            default => ucfirst($data['response']),
        };

        try {
            $body = "Customer Response Received\n\n"
                . "Customer: {$contract->customer_name}\n"
                . "Site: {$contract->site_name}\n"
                . "Contract Ref: {$contract->contract_ref}\n"
                . "PPM Due Date: " . (optional($contract->next_ppm_due)->format('d M Y') ?? '—') . "\n"
                . "Response: {$label}\n"
                . "Notes: " . ($data['notes'] ?: '—') . "\n"
                . "Responded At: {$record->responded_on} {$record->response_time}\n";

            foreach (explode(',', $internalEmail) as $email) {
                $email = trim($email);
                if ($email) {
                    Mail::raw($body, function ($message) use ($email, $contract, $label) {
                        $message->to($email)
                            ->subject("[PMP APP] Customer Response: {$label} — {$contract->contract_ref}");
                    });
                }
            }
        } catch (\Throwable $e) {
            Log::error('Failed to send internal customer response email', [
                'contract_id' => $contract->id,
                'error' => $e->getMessage(),
            ]);
        }

        return back()->with('success', 'Thank you! Your response has been recorded.');
    }
}
