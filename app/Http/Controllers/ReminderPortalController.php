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

        $already = $this->recordResponseAndUpdateSchedule($contract, $data['response'], $data['notes'] ?? null);
        if ($already) {
            return back()->with('success', 'Your response was already recorded and cannot be changed online.');
        }

        return back()->with('success', 'Thank you! Your response has been recorded and the schedule has been updated.');
    }

    public function respondDirect(Request $request, Contract $contract, string $action): RedirectResponse
    {
        if (! in_array($action, ['approved', 'reschedule', 'declined'], true)) {
            abort(404);
        }

        $already = $this->recordResponseAndUpdateSchedule($contract, $action, 'Selected directly from email link');
        if ($already) {
            return redirect()
                ->route('portal.reminder.show', ['contract' => $contract->id])
                ->with('success', 'Your response was already recorded and cannot be changed online.');
        }

        return redirect()
            ->route('portal.reminder.show', ['contract' => $contract->id])
            ->with('success', match ($action) {
                'approved' => 'Thank you! You have accepted the PPM Schedule. Our team has been notified.',
                'declined' => 'You have declined the PPM Schedule. Our service department has been notified.',
                'reschedule' => 'Your reschedule / contact request has been recorded. Our service department will contact you shortly.',
            });
    }

    private function recordResponseAndUpdateSchedule(Contract $contract, string $responseValue, ?string $notes = null): bool
    {
        // Lock response: if a non-awaiting response already exists for this contract/ppm_due, do not allow changing it
        $locked = Response::where('contract_id', $contract->id)
            ->where('response', '!=', 'awaiting')
            ->when($contract->next_ppm_due, fn ($q) => $q->whereDate('ppm_due', $contract->next_ppm_due))
            ->exists();

        if ($locked) {
            return true;
        }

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

        // Automatically update schedule status on the contract
        $contract->update([
            'status' => $responseValue === 'declined' ? 'inactive' : 'active',
        ]);

        $label = match ($responseValue) {
            'approved' => 'Accepted PPM Schedule',
            'declined' => 'Declined PPM Schedule',
            'reschedule' => 'Requested Reschedule / Contact Service Department',
            default => ucfirst($responseValue),
        };

        // Send branded HTML confirmation email with logo to internal service email
        try {
            $internalEmail = config('app.internal_reminder_email', 'elitetech.irl@gmail.com');
            $internalEmails = array_filter(array_map('trim', explode(',', $internalEmail)));
            foreach ($internalEmails as $email) {
                Mail::send('emails.customer-response-confirmation', [
                    'contract' => $contract,
                    'responseValue' => $responseValue,
                    'label' => $label,
                    'notes' => $notes,
                    'audience' => 'internal',
                ], function ($message) use ($email, $contract, $label) {
                    $message->to($email)
                        ->subject("Customer Response ({$label}) — {$contract->contract_ref}");
                });
            }

            // Also send confirmation copy to the customer
            $customerEmail = $contract->customer_email ?: $contract->site?->email ?: $contract->customer?->email;
            if ($customerEmail) {
                Mail::send('emails.customer-response-confirmation', [
                    'contract' => $contract,
                    'responseValue' => $responseValue,
                    'label' => $label,
                    'notes' => $notes,
                    'audience' => 'customer',
                ], function ($message) use ($customerEmail, $contract, $label) {
                    $message->to($customerEmail)
                        ->subject("Confirmation: {$label} — {$contract->contract_ref}");
                });
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to send customer response confirmation email', [
                'contract_id' => $contract->id,
                'error' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
