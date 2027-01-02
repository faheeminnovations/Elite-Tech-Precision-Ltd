<?php

namespace App\Console\Commands;

use App\Mail\ContractExpiryReminderMail;
use App\Mail\OverdueContractReminderMail;
use App\Mail\PPMReminderMail;
use App\Mail\ResponsePendingReminderMail;
use App\Mail\ServiceDueReminderMail;
use App\Models\Contract;
use App\Models\EmailNotificationSetting;
use App\Models\NotificationLog;
use App\Models\Response;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendEliteFlowReminders extends Command
{
    protected $signature = 'eliteflow:send-reminders {--dry-run : Preview reminders without sending emails}';

    protected $description = 'Unified automated reminder dispatcher using existing email_notification_settings and notification_logs.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $today = Carbon::today();
        $sent = 0;
        $skipped = 0;
        $failed = 0;

        $this->info('Running Elite Flow automated reminders (' . ($dryRun ? 'DRY RUN' : 'LIVE') . ')...');

        // 1. PPM Reminders (customer_ppm_reminder / internal_ppm_reminder)
        if (EmailNotificationSetting::isEnabled('customer_ppm_reminder') || EmailNotificationSetting::isEnabled('internal_ppm_reminder')) {
            Contract::with(['customer', 'site', 'region'])
                ->whereHas('customer')
                ->whereNotNull('next_ppm_due')
                ->whereDate('next_ppm_due', '<=', $today->copy()->addDays(30))
                ->where(function ($q) use ($today) {
                    $q->whereNull('last_email_sent')
                        ->orWhereDate('last_email_sent', '<', $today);
                })
                ->where(function ($q) use ($today) {
                    $q->whereNull('next_email_due')
                        ->orWhereDate('next_email_due', '<=', $today);
                })
                ->whereNotIn('status', ['cancelled', 'expired'])
                ->chunkById(500, function ($contracts) use ($dryRun, $today, &$sent, &$skipped, &$failed) {
                    foreach ($contracts as $contract) {
                        $recipient = $contract->customer_email ?: $contract->site?->email ?: $contract->customer?->email;
                        if (! $recipient) {
                            $skipped++;
                            continue;
                        }

                        if ($dryRun) {
                            $this->line("[DRY RUN] Would send PPM reminder to {$recipient} for Contract #{$contract->id} ({$contract->contract_ref})");
                            $sent++;
                            continue;
                        }

                        $log = NotificationLog::create([
                            'notifiable_type' => Contract::class,
                            'notifiable_id' => $contract->id,
                            'recipient_email' => $recipient,
                            'status' => NotificationLog::STATUS_PENDING,
                            'scheduled_for' => now(),
                        ]);

                        try {
                            $daysUntilDue = $contract->next_ppm_due ? (int) round(now()->startOfDay()->diffInDays($contract->next_ppm_due->startOfDay(), false)) : 0;
                            Mail::to($recipient)->send(new PPMReminderMail($contract, $contract->customer, $daysUntilDue, 'customer'));

                            // Also send internal copy to configured team/sales/info emails
                            foreach ($this->getInternalEmails() as $internalEmail) {
                                if (strcasecmp($internalEmail, $recipient) !== 0) {
                                    Mail::to($internalEmail)->send(new PPMReminderMail($contract, $contract->customer, $daysUntilDue, 'internal'));
                                }
                            }

                            $log->update(['status' => NotificationLog::STATUS_SENT, 'sent_at' => now()]);

                            $nextDue = $this->calculateNextEmailDue($contract->mailing_frequency, $today);
                            $contract->update([
                                'last_email_sent' => $today,
                                'next_email_due' => $nextDue,
                            ]);

                            // Ensure an awaiting response row exists linked via FKs
                            Response::updateOrCreate(
                                [
                                    'contract_id' => $contract->id,
                                    'ppm_due' => $contract->next_ppm_due,
                                    'response' => 'awaiting',
                                ],
                                [
                                    'region_id' => $contract->region_id,
                                    'customer_id' => $contract->customer_id,
                                    'site_id' => $contract->site_id,
                                    'contract_ref' => $contract->contract_ref,
                                    'job_ref' => $contract->job_ref,
                                    'customer_name' => $contract->customer_name,
                                    'site_name' => $contract->site_name,
                                    'reminder_sent' => $today,
                                ]
                            );

                            $sent++;
                        } catch (\Throwable $e) {
                            $log->update([
                                'status' => NotificationLog::STATUS_FAILED,
                                'error_message' => $e->getMessage(),
                            ]);
                            $failed++;
                        }
                    }
                });
        }

        // 2. Contract Expiry Reminders
        if (EmailNotificationSetting::isEnabled('contract_expiry_reminder')) {
            $expiring = Contract::with(['customer', 'site'])
                ->whereHas('customer')
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<=', $today->copy()->addDays(30))
                ->whereDate('expiry_date', '>=', $today)
                ->where(function ($q) use ($today) {
                    $q->whereNull('last_email_sent')
                        ->orWhereDate('last_email_sent', '<', $today);
                })
                ->whereNotIn('status', ['cancelled', 'expired'])
                ->get();

            foreach ($expiring as $contract) {
                $recipient = $contract->customer_email ?: $contract->site?->email ?: $contract->customer?->email;
                if (! $recipient) {
                    $skipped++;
                    continue;
                }
                if ($dryRun) {
                    $this->line("[DRY RUN] Would send expiry reminder to {$recipient} for Contract #{$contract->id}");
                    $sent++;
                    continue;
                }
                $this->sendAndLog($contract, $recipient, new ContractExpiryReminderMail($contract), $today, $sent, $failed);
            }
        }

        // 3. Overdue Contract Reminders
        if (EmailNotificationSetting::isEnabled('overdue_contract_reminder')) {
            $overdue = Contract::with(['customer', 'site'])
                ->whereHas('customer')
                ->whereNotNull('next_ppm_due')
                ->whereDate('next_ppm_due', '<', $today)
                ->where(function ($q) use ($today) {
                    $q->whereNull('last_email_sent')
                        ->orWhereDate('last_email_sent', '<', $today);
                })
                ->whereNotIn('status', ['cancelled', 'expired'])
                ->get();

            foreach ($overdue as $contract) {
                $recipient = $contract->customer_email ?: $contract->site?->email ?: $contract->customer?->email;
                if (! $recipient) {
                    $skipped++;
                    continue;
                }
                if ($dryRun) {
                    $this->line("[DRY RUN] Would send overdue reminder to {$recipient} for Contract #{$contract->id}");
                    $sent++;
                    continue;
                }
                $daysOverdue = $contract->next_ppm_due ? (int) $contract->next_ppm_due->diffInDays($today) : 0;
                $this->sendAndLog($contract, $recipient, new OverdueContractReminderMail($contract, $contract->customer, $daysOverdue), $today, $sent, $failed);
            }
        }

        // 4. Service Due Reminders
        if (EmailNotificationSetting::isEnabled('service_due_reminder')) {
            $services = Service::with(['customer', 'site', 'engineer'])
                ->whereHas('customer')
                ->whereNotNull('visit_date')
                ->whereDate('visit_date', '<=', $today->copy()->addDays(7))
                ->where('status', 'scheduled')
                ->where(function ($q) use ($today) {
                    $q->whereNull('last_email_sent')
                        ->orWhereDate('last_email_sent', '<', $today);
                })
                ->get();

            foreach ($services as $service) {
                $recipient = $service->engineer?->email ?: $service->site?->email ?: $service->customer?->email;
                if (! $recipient) {
                    $skipped++;
                    continue;
                }
                if ($dryRun) {
                    $this->line("[DRY RUN] Would send service due reminder to {$recipient} for Service #{$service->id}");
                    $sent++;
                    continue;
                }
                $this->sendAndLog($service, $recipient, new ServiceDueReminderMail($service), $today, $sent, $failed);
            }
        }

        // 5. Response Pending Reminders
        if (EmailNotificationSetting::isEnabled('response_pending_reminder')) {
            $pendingResponses = Response::with(['customer', 'site', 'contract'])
                ->where('response', 'awaiting')
                ->where(function ($q) use ($today) {
                    $q->whereNull('reminder_sent')
                        ->orWhereDate('reminder_sent', '<', $today->copy()->subDays(3));
                })
                ->get();

            foreach ($pendingResponses as $resp) {
                // Skip deleted customers or deleted contracts
                if (! $resp->customer || $resp->customer->trashed()) {
                    $skipped++;
                    continue;
                }
                if ($resp->contract && $resp->contract->trashed()) {
                    $skipped++;
                    continue;
                }
                // Skip outdated/rescheduled PPM due dates (only send for the latest schedule)
                if ($resp->contract && $resp->ppm_due && $resp->contract->next_ppm_due
                    && $resp->ppm_due->toDateString() !== $resp->contract->next_ppm_due->toDateString()) {
                    $skipped++;
                    continue;
                }

                $recipient = $resp->site?->email ?: $resp->customer?->email ?: $resp->contract?->customer_email;
                if (! $recipient) {
                    $skipped++;
                    continue;
                }
                if ($dryRun) {
                    $this->line("[DRY RUN] Would send response pending reminder to {$recipient} for Response #{$resp->id}");
                    $sent++;
                    continue;
                }
                $log = NotificationLog::create([
                    'notifiable_type' => Response::class,
                    'notifiable_id' => $resp->id,
                    'recipient_email' => $recipient,
                    'status' => NotificationLog::STATUS_PENDING,
                    'scheduled_for' => now(),
                ]);
                try {
                    Mail::to($recipient)->send(new ResponsePendingReminderMail($resp));

                    foreach ($this->getInternalEmails() as $internalEmail) {
                        if (strcasecmp($internalEmail, $recipient) !== 0) {
                            Mail::to($internalEmail)->send(new ResponsePendingReminderMail($resp));
                        }
                    }
                    $log->update(['status' => NotificationLog::STATUS_SENT, 'sent_at' => now()]);
                    $resp->update(['reminder_sent' => $today]);
                    $sent++;
                } catch (\Throwable $e) {
                    $log->update(['status' => NotificationLog::STATUS_FAILED, 'error_message' => $e->getMessage()]);
                    $failed++;
                }
            }
        }

        $this->info("Done. Sent: {$sent}, Skipped: {$skipped}, Failed: {$failed}");

        return self::SUCCESS;
    }

    private function sendAndLog($model, string $recipient, $mailable, Carbon $today, int &$sent, int &$failed): void
    {
        $log = NotificationLog::create([
            'notifiable_type' => get_class($model),
            'notifiable_id' => $model->id,
            'recipient_email' => $recipient,
            'status' => NotificationLog::STATUS_PENDING,
            'scheduled_for' => now(),
        ]);

        try {
            Mail::to($recipient)->send($mailable);

            // Also send copy to configured internal team/sales/info emails
            foreach ($this->getInternalEmails() as $internalEmail) {
                if (strcasecmp($internalEmail, $recipient) !== 0) {
                    Mail::to($internalEmail)->send(clone $mailable);
                }
            }

            $log->update(['status' => NotificationLog::STATUS_SENT, 'sent_at' => now()]);
            $model->update([
                'last_email_sent' => $today,
                'next_email_due' => $this->calculateNextEmailDue($model->mailing_frequency ?? null, $today),
            ]);
            $sent++;
        } catch (\Throwable $e) {
            $log->update(['status' => NotificationLog::STATUS_FAILED, 'error_message' => $e->getMessage()]);
            $failed++;
        }
    }

    private function getInternalEmails(): array
    {
        $combinedRaw = implode(',', array_filter([
            (string) config('app.internal_reminder_email', ''),
            (string) config('app.mail_notification_address', ''),
        ]));

        $emails = [];
        foreach (explode(',', $combinedRaw) as $rawEmail) {
            $email = trim($rawEmail);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && !in_array(strtolower($email), array_map('strtolower', $emails), true)) {
                $emails[] = $email;
            }
        }

        return $emails;
    }

    private function calculateNextEmailDue(?string $frequency, Carbon $from): Carbon
    {
        return match ($frequency) {
            'daily' => $from->copy()->addDay(),
            'weekly' => $from->copy()->addWeek(),
            'monthly' => $from->copy()->addMonth(),
            'quarterly' => $from->copy()->addMonths(3),
            'yearly' => $from->copy()->addYear(),
            default => $from->copy()->addDays(7),
        };
    }
}
