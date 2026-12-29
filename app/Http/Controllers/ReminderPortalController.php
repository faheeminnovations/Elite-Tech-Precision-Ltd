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

        $this->recordResponseAndUpdateSchedule($contract, $data['response'], $data['notes'] ?? null);

        return back()->with('success', 'Thank you! Your response has been recorded and the schedule has been updated.');
    }

    public function respondDirect(Request $request, Contract $contract, string $action): RedirectResponse
    {
        if (! in_array($action, ['approved', 'reschedule', 'declined'], true)) {
            abort(404);
        }

        $this->recordResponseAndUpdateSchedule($contract, $action, 'Selected directly from email link');

        return redirect()
            ->to(\Illuminate\Support\Facades\URL::temporarySignedRoute('portal.reminder.show', now()->addDays(30), ['contract' => $contract->id]))
            ->with('success', match ($action) {
                'approved' => 'Thank you! You have accepted the PPM Schedule. Our team has been notified.',
                'declined' => 'You have declined the PPM Schedule. Our service department has been notified.',
                'reschedule' => 'Your reschedule / contact request has been recorded. Our service department will contact you shortly.',
            });
    }

    private function recordResponseAndUpdateSchedule(Contract $contract, string $responseValue, ?string $notes = null): void
    {
        // Automatically update existing awaiting response for this contract, or create a new one
        $existing = Response::where('contract_id', $contract->id)
            ->where('response', 'awaiting')
            ->latest()
            ->first();

        $payload = [
            'region_id' => $contract->region_id,
            'customer_id' => $contract->customer_id,
            'site_id' => $contract->site_id,
            'contract_id' => $contract->id,
            'contract_ref' => $contract->contract_ref,
            'job_ref' => $contract->job_ref,
            'customer_name' => $contract->customer_name,
            'site_name' => $contract->site_name,
            'ppm_due' => $contract->next_ppm_due,
            'response' => $responseValue,
            'responded_on' => now()->toDateString(),
            'response_time' => now()->format('H:i'),
            'notes' => $notes,
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            Response::create($payload);
        }

        // Automatically update schedule status/metadata on the contract
        $contract->update([
            'status' => $responseValue === 'declined' ? 'inactive' : 'active',
        ]);

        // Notify internal service email about the customer's response
        try {
            $internalEmail = config('app.internal_reminder_email', 'elitetech.irl@gmail.com');
            $internalEmails = array_filter(array_map('trim', explode(',', $internalEmail)));
            $label = match ($responseValue) {
                'approved' => 'Accepted PPM Schedule',
                'declined' => 'Declined PPM Schedule',
                'reschedule' => 'Requested Reschedule / Contact Service Department',
                default => ucfirst($responseValue),
            };
            $body = "Customer Response Received\n\n"
                . "Contract Ref: {$contract->contract_ref}\n"
                . "Customer: {$contract->customer_name}\n"
                . "Site: {$contract->site_name}\n"
                . "Next PPM Due: " . (optional($contract->next_ppm_due)->format('d M Y') ?? 'N/A') . "\n"
                . "Response: {$label}\n"
                . ($notes ? "Notes: {$notes}\n" : '')
                . "Date: " . now()->format('d M Y H:i');

            foreach ($internalEmails as $email) {
                Mail::raw($body, function ($message) use ($email, $contract, $label) {
                    $message->to($email)
                        ->subject("Customer Response ({$label}) — {$contract->contract_ref}");
                });
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to notify service email of customer response', [
                'contract_id' => $contract->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
