<?php

namespace App\Jobs;

use App\Models\Contract;
use App\Models\Service;
use App\Models\Customer;
use App\Models\NotificationLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Mail\ContractMailingNotification;
use App\Mail\ServiceMailingNotification;
use App\Mail\CustomerMailingNotification;
use Carbon\Carbon;

class SendMailingNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $notifiable;
    protected $type;

    public function __construct($notifiable, string $type)
    {
        $this->notifiable = $notifiable;
        $this->type = $type;
    }

    public function handle()
    {
        $recipientEmail = null;
        $mailClass = null;

        if ($this->type === 'customer' && $this->notifiable instanceof Customer) {
            $recipientEmail = $this->notifiable->email;
            $mailClass = CustomerMailingNotification::class;
        } elseif ($this->type === 'contract' && $this->notifiable instanceof Contract) {
            $recipientEmail = $this->notifiable->customer_email ?? $this->notifiable->customer?->email;
            $mailClass = ContractMailingNotification::class;
        } elseif ($this->type === 'service' && $this->notifiable instanceof Service) {
            $recipientEmail = $this->notifiable->customer_email ?? $this->notifiable->customer?->email;
            $mailClass = ServiceMailingNotification::class;
        }

        if (!$recipientEmail) {
            // Skip logging null recipient_email (column is NOT NULL) to avoid crashing the cron every minute
            \Illuminate\Support\Facades\Log::warning('Skipping mailing notification: no recipient email found', [
                'type' => $this->type,
                'notifiable_id' => $this->notifiable->id,
            ]);
            return;
        }

        // Prevent duplicate notification for the exact same scheduled time while allowing newly rescheduled times to send
        $existingLog = NotificationLog::where('notifiable_type', get_class($this->notifiable))
            ->where('notifiable_id', $this->notifiable->id)
            ->where('status', 'sent')
            ->when($this->notifiable->next_email_due, function ($q, $scheduledFor) {
                $q->where('scheduled_for', $scheduledFor);
            }, function ($q) {
                $q->where('sent_at', '>=', Carbon::now()->subHours(24));
            })
            ->first();

        if ($existingLog) {
            return;
        }

        try {
            $mailer = Mail::to($recipientEmail);

            // CC both internal reminder inbox AND configured reminder/sales emails (supports comma-separated lists)
            $combinedRaw = implode(',', array_filter([
                (string) config('app.internal_reminder_email', ''),
                (string) config('app.mail_notification_address', ''),
            ]));
            $ccEmails = [];
            foreach (explode(',', $combinedRaw) as $rawEmail) {
                $email = trim($rawEmail);
                if (
                    $email !== ''
                    && filter_var($email, FILTER_VALIDATE_EMAIL)
                    && strcasecmp($email, $recipientEmail) !== 0
                    && !in_array(strtolower($email), array_map('strtolower', $ccEmails), true)
                ) {
                    $ccEmails[] = $email;
                }
            }

            if (!empty($ccEmails)) {
                $mailer->cc($ccEmails);
            }

            $mailer->send(new $mailClass($this->notifiable));

            // Update last_email_sent and calculate next_email_due (keep custom date/time visible in Edit instead of clearing to null)
            $this->notifiable->update([
                'last_email_sent' => Carbon::now(),
                'next_email_due' => $this->notifiable->mailing_frequency === 'custom'
                    ? $this->notifiable->next_email_due
                    : $this->calculateNextEmailDue($this->notifiable->mailing_frequency),
            ]);

            $this->logNotification('sent', null);
        } catch (\Exception $e) {
            $this->logNotification('failed', $e->getMessage());
            throw $e;
        }
    }

    protected function calculateNextEmailDue(?string $frequency): ?Carbon
    {
        if (!$frequency) {
            return null;
        }

        return match($frequency) {
            'daily' => Carbon::now()->addDay(),
            'weekly' => Carbon::now()->addWeek(),
            'monthly' => Carbon::now()->addMonth(),
            'quarterly' => Carbon::now()->addMonths(3),
            'yearly' => Carbon::now()->addYear(),
            default => null,
        };
    }

    protected function logNotification(string $status, ?string $errorMessage = null): void
    {
        $recipientEmail = null;
        if ($this->type === 'customer') {
            $recipientEmail = $this->notifiable->email;
        } else {
            $recipientEmail = $this->notifiable->customer_email ?? $this->notifiable->customer?->email;
        }

        NotificationLog::create([
            'notifiable_type' => get_class($this->notifiable),
            'notifiable_id' => $this->notifiable->id,
            'recipient_email' => $recipientEmail,
            'status' => $status,
            'error_message' => $errorMessage,
            'sent_at' => $status === 'sent' ? Carbon::now() : null,
            'scheduled_for' => $this->notifiable->next_email_due,
        ]);
    }
}
