<?php

namespace App\Console\Commands;

use App\Models\Contract;
use App\Models\Response;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CheckNoResponseReminders extends Command
{
    protected $signature = 'emails:check-no-response';
    protected $description = 'Record no response and alert internal team when a customer has not responded within 3 days';

    public function handle(): int
    {
        $cutoff = Carbon::now()->subDays(3);
        $internalEmail = config('app.internal_reminder_email', 'elitetech.irl@gmail.com');

        $contracts = Contract::where('status', 'active')
            ->whereNotNull('last_email_sent')
            ->where('last_email_sent', '<=', $cutoff)
            ->get();

        $recorded = 0;

        foreach ($contracts as $contract) {
            $hasResponse = Response::where('contract_id', $contract->id)
                ->where('created_at', '>=', $contract->last_email_sent)
                ->exists();

            if ($hasResponse) {
                continue;
            }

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
                'response' => 'no_response',
                'responded_on' => now()->toDateString(),
                'response_time' => now()->format('H:i'),
                'notes' => 'Auto-recorded: Customer did not respond within 3 days.',
            ]);

            $recorded++;

            try {
                $body = "No Customer Response (3 Days Elapsed)\n\n"
                    . "Customer: {$contract->customer_name}\n"
                    . "Site: {$contract->site_name}\n"
                    . "Contract Ref: {$contract->contract_ref}\n"
                    . "PPM Due Date: " . (optional($contract->next_ppm_due)->format('d M Y') ?? '—') . "\n"
                    . "Last Email Sent: " . optional($contract->last_email_sent)->format('d M Y') . "\n"
                    . "Status: No Response Recorded Automatically\n";

                foreach (explode(',', $internalEmail) as $email) {
                    $email = trim($email);
                    if ($email) {
                        Mail::raw($body, function ($message) use ($email, $contract) {
                            $message->to($email)
                                ->subject("[PMP APP] No Response (3 Days) — {$contract->contract_ref}");
                        });
                    }
                }
            } catch (\Throwable $e) {
                Log::error('Failed to send 3-day no response email', [
                    'contract_id' => $contract->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("No-response check completed. Recorded: {$recorded}");

        return Command::SUCCESS;
    }
}
