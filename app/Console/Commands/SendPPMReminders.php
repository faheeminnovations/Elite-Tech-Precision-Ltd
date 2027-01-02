<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use App\Models\Contract;
use App\Models\Customer;
use App\Mail\OverduePPMMail;
use App\Mail\PPMDueWithin30DaysMail;
use Carbon\Carbon;

class SendPPMReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'emails:send-ppm-reminders {--test : Send test email instead of actual reminders}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send PPM reminder emails for overdue and upcoming PPMs';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting PPM reminder check...');
        
        $today = Carbon::today();
        $thirtyDaysFromNow = Carbon::today()->addDays(31);
        
        // Query builders for overdue and upcoming PPMs (exclude soft-deleted customers)
        $overdueQuery = Contract::with('customer')
            ->whereHas('customer')
            ->where('next_ppm_due', '<', $today)
            ->where('status', 'active');

        $upcomingQuery = Contract::with('customer')
            ->whereHas('customer')
            ->where('next_ppm_due', '>=', $today)
            ->where('next_ppm_due', '<=', $thirtyDaysFromNow)
            ->where('status', 'active');

        $overdueCount = (clone $overdueQuery)->count();
        $upcomingCount = (clone $upcomingQuery)->count();

        $this->info("Found {$overdueCount} overdue PPMs");
        $this->info("Found {$upcomingCount} PPMs due within 30 days");

        if ($this->option('test')) {
            $this->info('Test mode: Sending test email to support@devfaheem.com');

            // Send test email
            Mail::raw("PPM Reminder Test\n\nOverdue PPMs: {$overdueCount}\nUpcoming PPMs: {$upcomingCount}\n\nTest completed at: " . now()->format('Y-m-d H:i:s'), function ($message) {
                $message->to('support@devfaheem.com')
                    ->subject('PPM App PPM Reminder Test')
                    ->from(config('mail.from.address'), config('mail.from.name'));
            });

            $this->info('✓ Test email sent successfully!');
            return 0;
        }

        $combinedInternal = implode(',', array_filter([
            (string) config('app.internal_reminder_email', 'elitetech.irl@gmail.com'),
            (string) config('app.mail_notification_address', ''),
        ]));
        $internalEmails = array_values(array_unique(array_filter(array_map('trim', explode(',', $combinedInternal)))));

        // Send overdue PPM reminders in memory-safe chunks
        $overdueQuery->chunkById(500, function ($contracts) use ($today, $internalEmails) {
            foreach ($contracts as $contract) {
                $customer = $contract->customer;
                if (! $customer) {
                    continue;
                }
                $overdueDays = (int) round($today->startOfDay()->diffInDays($contract->next_ppm_due->startOfDay(), false));

                // Send internal reminder
                try {
                    foreach ($internalEmails as $email) {
                        Mail::to(trim($email))->send(new OverduePPMMail($contract, $customer, $overdueDays, 'internal'));
                    }
                    $this->info("✓ Sent overdue PPM reminder for {$contract->job_ref} to internal");
                } catch (\Exception $e) {
                    $this->error("✗ Failed to send overdue PPM reminder for {$contract->job_ref}: {$e->getMessage()}");
                }

                // Send customer reminder if email exists
                if ($customer && $customer->email) {
                    try {
                        Mail::to($customer->email)->send(new OverduePPMMail($contract, $customer, $overdueDays, 'customer'));
                        $this->info("✓ Sent overdue PPM reminder for {$contract->job_ref} to customer");
                    } catch (\Exception $e) {
                        $this->error("✗ Failed to send customer overdue PPM reminder for {$contract->job_ref}: {$e->getMessage()}");
                    }
                }
            }
        });

        // Send upcoming PPM reminders in memory-safe chunks
        $upcomingQuery->chunkById(500, function ($contracts) use ($today, $internalEmails, $upcomingCount) {
            foreach ($contracts as $contract) {
                $customer = $contract->customer;
                if (! $customer) {
                    continue;
                }
                $daysUntilDue = (int) round($today->startOfDay()->diffInDays($contract->next_ppm_due->startOfDay(), false));

                // Send internal reminder
                try {
                    foreach ($internalEmails as $email) {
                        Mail::to(trim($email))->send(new PPMDueWithin30DaysMail($contract, $customer, $daysUntilDue, 'internal', $upcomingCount));
                    }
                    $this->info("✓ Sent upcoming PPM reminder for {$contract->job_ref} to internal");
                } catch (\Exception $e) {
                    $this->error("✗ Failed to send upcoming PPM reminder for {$contract->job_ref}: {$e->getMessage()}");
                }

                // Send customer reminder if email exists
                if ($customer && $customer->email) {
                    try {
                        Mail::to($customer->email)->send(new PPMDueWithin30DaysMail($contract, $customer, $daysUntilDue, 'customer', $upcomingCount));
                        $this->info("✓ Sent upcoming PPM reminder for {$contract->job_ref} to customer");
                    } catch (\Exception $e) {
                        $this->error("✗ Failed to send customer upcoming PPM reminder for {$contract->job_ref}: {$e->getMessage()}");
                    }
                }
            }
        });
        
        $this->info('PPM reminder check completed successfully!');
        
        return 0;
    }
}