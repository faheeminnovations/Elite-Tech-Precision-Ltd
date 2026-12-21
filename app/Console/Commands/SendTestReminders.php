<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendTestReminders extends Command
{
    protected $signature = 'eliteflow:send-test-reminders {to=faheeminnovations@gmail.com}';

    protected $description = 'Send one branded test email for every reminder type EXCLUSIVELY to the specified test email.';

    public function handle(): int
    {
        $to = $this->argument('to');

        $reminders = [
            [
                'badge' => 'PPM Reminder (Customer)',
                'title' => 'Upcoming PPM Service Due',
                'intro' => 'This is a friendly reminder that your planned preventative maintenance (PPM) service is due soon.',
                'details' => [
                    'Customer' => 'Test Client Ireland Ltd',
                    'Region / County' => 'Dublin',
                    'Site / Branch' => 'Main Warehouse',
                    'Doors Covered' => 'Main Entrance, Loading Bay',
                    'Contract Ref' => 'CNT-TEST-001',
                    'Next PPM Due' => now()->addDays(14)->format('d M Y'),
                ],
            ],
            [
                'badge' => 'PPM Reminder (Internal)',
                'title' => 'Internal PPM Schedule Alert',
                'intro' => 'Internal notification for the office team regarding an upcoming PPM contract scheduled for action.',
                'details' => [
                    'Customer' => 'Test Client Ireland Ltd',
                    'Region / County' => 'Dublin',
                    'Site / Branch' => 'Main Warehouse',
                    'Contract Ref' => 'CNT-TEST-001',
                    'Frequency' => '6 Monthly',
                    'Due Date' => now()->addDays(14)->format('d M Y'),
                ],
            ],
            [
                'badge' => 'Contract Expiry Reminder',
                'title' => 'Contract Expiring Soon',
                'intro' => 'The following maintenance contract is approaching its expiry date and requires renewal review.',
                'details' => [
                    'Customer' => 'Test Client Ireland Ltd',
                    'Site / Branch' => 'Cork Branch',
                    'Contract Ref' => 'CNT-EXP-002',
                    'Expiry Date' => now()->addDays(21)->format('d M Y'),
                    'Status' => 'Expiring',
                ],
            ],
            [
                'badge' => 'Overdue Contract Reminder',
                'title' => 'Overdue PPM / Contract Action Required',
                'intro' => 'Urgent: the scheduled PPM date for the contract below has passed and requires immediate follow-up.',
                'details' => [
                    'Customer' => 'Test Client Ireland Ltd',
                    'Site / Branch' => 'Galway Depot',
                    'Contract Ref' => 'CNT-OVR-003',
                    'Overdue Since' => now()->subDays(10)->format('d M Y'),
                    'Status' => 'Overdue',
                ],
            ],
            [
                'badge' => 'Service Due Reminder',
                'title' => 'Scheduled Engineer Visit Reminder',
                'intro' => 'An engineer visit is scheduled and coming up shortly. Please ensure site access is ready.',
                'details' => [
                    'Customer' => 'Test Client Ireland Ltd',
                    'Job Ref' => 'JOB-TEST-101',
                    'Service Type' => 'PPM / Inspection',
                    'Assigned Engineer' => 'Demo Engineer',
                    'Visit Date' => now()->addDays(3)->format('d M Y'),
                ],
            ],
            [
                'badge' => 'Response Pending Reminder',
                'title' => 'Awaiting Customer Response',
                'intro' => 'We have not yet received a response regarding the upcoming maintenance appointment.',
                'details' => [
                    'Customer' => 'Test Client Ireland Ltd',
                    'Site / Branch' => 'Limerick Shop',
                    'Contract Ref' => 'CNT-TEST-001',
                    'Response Status' => 'Awaiting',
                    'Reminder Sent' => now()->format('d M Y'),
                ],
            ],
            [
                'badge' => 'Engineer Reminder',
                'title' => 'Daily Engineer Job Assignment',
                'intro' => 'You have upcoming scheduled door service tasks assigned in Elite Flow.',
                'details' => [
                    'Engineer' => 'Demo Engineer',
                    'Job Ref' => 'JOB-ENG-202',
                    'Region' => 'Dublin',
                    'Doors' => 'Roller Shutter #1, Roller Shutter #2',
                    'Scheduled Date' => now()->addDay()->format('d M Y'),
                ],
            ],
            [
                'badge' => 'No-Contract Reminder',
                'title' => 'Customer With No Active Contract',
                'intro' => 'This customer currently has no active maintenance contract on file. Consider reaching out for a renewal quote.',
                'details' => [
                    'Customer' => 'Prospective Client Ltd',
                    'Region' => 'Carlow',
                    'Status' => 'No Contract',
                    'Checked On' => now()->format('d M Y'),
                ],
            ],
        ];

        $this->info("Sending " . count($reminders) . " branded reminder previews exclusively to {$to}...");

        foreach ($reminders as $index => $item) {
            try {
                Mail::send('emails.reminder-preview', $item, function ($message) use ($to, $item) {
                    $message->to($to)
                        ->subject("[Elite Flow Test] {$item['badge']} — {$item['title']}");
                });
                $this->line('  [OK] Sent #' . ($index + 1) . ": {$item['badge']}");
            } catch (\Throwable $e) {
                $this->error('  [FAIL] #' . ($index + 1) . " ({$item['badge']}): " . $e->getMessage());
            }
        }

        $this->info('Done.');

        return self::SUCCESS;
    }
}
