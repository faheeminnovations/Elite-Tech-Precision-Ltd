<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\Door;
use App\Models\NotificationLog;
use App\Models\Region;
use App\Models\Response;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class QuickEntryController extends Controller
{
    public function create(Request $request): View
    {
        $regions = Region::orderBy('name')->get();
        $customers = Customer::with('primaryRegion:id,name')->orderBy('name')->get();
        $engineers = User::engineers()->active()->orderBy('name')->get();
        $selectedCustomerId = $request->integer('customer_id') ?: null;

        return view('quick-entry.create', compact('regions', 'customers', 'engineers', 'selectedCustomerId'));
    }

    public function storeRegion(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:regions,name'],
        ]);

        $region = Region::create(['name' => trim($data['name'])]);

        return response()->json($region, 201);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'action_type' => ['required', 'in:contract,service,response'],
            'region_id' => ['nullable', 'exists:regions,id'],
            'new_region_name' => ['nullable', 'string', 'max:150'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'new_customer_name' => ['nullable', 'string', 'max:255'],
            'new_customer_phone' => ['nullable', 'string', 'max:100'],
            'new_customer_email' => [
                'nullable',
                'email',
                'max:255',
                \Illuminate\Validation\Rule::when(
                    $request->filled('new_customer_name'),
                    \Illuminate\Validation\Rule::unique('customers', 'email')->whereNull('deleted_at')
                ),
            ],
            'site_id' => ['nullable', 'exists:customer_sites,id'],
            'new_site_name' => ['nullable', 'string', 'max:255'],
            'new_site_area' => ['nullable', 'string', 'max:150'],
            'new_site_address' => ['nullable', 'string', 'max:500'],
            'new_site_contact_person' => ['nullable', 'string', 'max:255'],
            'new_site_contact_number' => ['nullable', 'string', 'max:100'],
            'door_ids' => ['nullable', 'array'],
            'door_ids.*' => ['integer', 'exists:doors,id'],
            'new_doors' => ['nullable', 'array'],
            'new_doors.*.door_name' => ['nullable', 'string', 'max:255'],
            'new_doors.*.location_details' => ['nullable', 'string', 'max:500'],
            'new_doors.*.door_type' => ['nullable', 'string', 'max:100'],
            // Contract fields
            'contract_ref' => ['nullable', 'string', 'max:150'],
            'start_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'frequency' => ['nullable', 'string', 'max:100'],
            'next_ppm_due' => ['nullable', 'date'],
            'mailing_enabled' => ['nullable', 'boolean'],
            'mailing_frequency' => ['nullable', 'string', 'in:none,daily,weekly,monthly,quarterly,yearly,custom'],
            'custom_ppm_date' => ['nullable', 'date'],
            'custom_reminder_date' => ['nullable', 'date'],
            // Service fields
            'job_ref' => ['nullable', 'string', 'max:150'],
            'service_type' => ['nullable', 'string', 'max:100'],
            'engineer_id' => ['nullable', 'exists:users,id'],
            'visit_date' => ['nullable', 'date'],
            'job_details' => ['nullable', 'string'],
            // Response fields
            'response_status' => ['nullable', 'in:awaiting,approved,reschedule,declined,completed'],
            'responded_on' => ['nullable', 'date'],
            'response_time' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        if (! $request->filled('region_id') && ! $request->filled('new_region_name')) {
            return back()->withErrors(['region_id' => 'Please select a Region or enter a new Region name.'])->withInput();
        }
        if (! $request->filled('customer_id') && ! $request->filled('new_customer_name')) {
            return back()->withErrors(['customer_id' => 'Please select a Customer or enter a new Customer name.'])->withInput();
        }
        if (! $request->filled('site_id') && ! $request->filled('new_site_name')) {
            return back()->withErrors(['site_id' => 'Please select a Site or enter a new Site name.'])->withInput();
        }

        $result = DB::transaction(function () use ($request) {
            // 1. Region
            if ($request->filled('new_region_name')) {
                $region = Region::firstOrCreate(['name' => trim($request->input('new_region_name'))]);
            } else {
                $region = Region::findOrFail($request->input('region_id'));
            }

            // 2. Customer
            if ($request->filled('new_customer_name')) {
                $customer = Customer::create([
                    'name' => trim($request->input('new_customer_name')),
                    'phone' => $request->input('new_customer_phone'),
                    'email' => $request->input('new_customer_email'),
                    'primary_region_id' => $region->id,
                    'region' => $region->name,
                    'status' => 'active',
                ]);
            } else {
                $customer = Customer::findOrFail($request->input('customer_id'));
            }

            // 3. Site (reuse if same site_name already exists for this customer)
            if ($request->filled('new_site_name')) {
                $siteName = trim($request->input('new_site_name'));
                $site = CustomerSite::withTrashed()
                    ->where('customer_id', $customer->id)
                    ->where('site_name', $siteName)
                    ->first();

                if ($site) {
                    if ($site->trashed()) {
                        $site->restore();
                    }
                    $site->fill(array_filter([
                        'region_id' => $region->id,
                        'area' => $request->input('new_site_area') ?: $site->area ?: $region->name,
                        'address' => $request->input('new_site_address') ?: $site->address,
                        'contact_person' => $request->input('new_site_contact_person') ?: $site->contact_person,
                        'contact_number' => $request->input('new_site_contact_number') ?: $site->contact_number,
                    ], fn ($v) => ! is_null($v) && $v !== ''));
                    $site->save();
                } else {
                    $site = CustomerSite::create([
                        'customer_id' => $customer->id,
                        'region_id' => $region->id,
                        'site_name' => $siteName,
                        'area' => $request->input('new_site_area') ?: $region->name,
                        'address' => $request->input('new_site_address'),
                        'contact_person' => $request->input('new_site_contact_person'),
                        'contact_number' => $request->input('new_site_contact_number'),
                        'email' => $customer->email,
                        'status' => 'active',
                    ]);
                }
            } else {
                $site = CustomerSite::findOrFail($request->input('site_id'));
            }

            // 4. Doors (existing checked + new inline repeater rows)
            $doorIds = array_values(array_filter((array) $request->input('door_ids', [])));
            foreach ((array) $request->input('new_doors', []) as $doorRow) {
                $doorName = trim((string) ($doorRow['door_name'] ?? ''));
                if ($doorName === '') {
                    continue;
                }
                $door = Door::create([
                    'customer_site_id' => $site->id,
                    'door_name' => $doorName,
                    'location_details' => $doorRow['location_details'] ?? null,
                    'door_type' => $doorRow['door_type'] ?? null,
                    'status' => 'active',
                ]);
                $doorIds[] = $door->id;
            }
            $doorIds = array_values(array_unique($doorIds));
            $firstDoorId = $doorIds[0] ?? null;

            $actionType = $request->input('action_type');
            $summary = '';

            if ($actionType === 'contract') {
                $startDate = $request->input('start_date');
                $frequency = $request->input('frequency', '6 Monthly');
                $nextPpmDue = $request->input('next_ppm_due') ?: $request->input('custom_ppm_date');

                if (! $nextPpmDue && $startDate) {
                    $base = Carbon::parse($startDate);
                    $nextPpmDue = match (strtolower($frequency)) {
                        '3 monthly', 'quarterly' => $base->addMonths(3)->toDateString(),
                        '6 monthly' => $base->addMonths(6)->toDateString(),
                        'annual', 'yearly' => $base->addYear()->toDateString(),
                        default => $base->addMonths(6)->toDateString(),
                    };
                }

                $mailingEnabled = $request->boolean('mailing_enabled');
                $mailingFreq = $mailingEnabled ? ($request->input('mailing_frequency') ?: 'monthly') : null;
                if ($mailingFreq === 'none') {
                    $mailingFreq = null;
                }

                $nextEmailDue = $request->input('custom_reminder_date');
                if ($mailingFreq && ! $nextEmailDue) {
                    $nextEmailDue = match ($mailingFreq) {
                        'daily' => now()->addDay(),
                        'weekly' => now()->addWeek(),
                        'monthly' => now()->addMonth(),
                        'quarterly' => now()->addMonths(3),
                        'yearly' => now()->addYear(),
                        default => null,
                    };
                }

                $contract = Contract::create([
                    'region_id' => $region->id,
                    'customer_id' => $customer->id,
                    'site_id' => $site->id,
                    'door_id' => $firstDoorId,
                    'customer_name' => $customer->name,
                    'site_name' => $site->site_name,
                    'area' => $site->area ?: $region->name,
                    'contract_ref' => $request->input('contract_ref') ?: 'CNT-' . strtoupper(substr(uniqid(), -6)),
                    'job_ref' => $request->input('job_ref'),
                    'start_date' => $startDate,
                    'expiry_date' => $request->input('expiry_date'),
                    'frequency' => $frequency,
                    'next_ppm_due' => $nextPpmDue,
                    'mailing_frequency' => $mailingFreq,
                    'next_email_due' => $nextEmailDue,
                    'status' => 'active',
                    'customer_contact' => $site->contact_person ?: $customer->phone,
                    'customer_email' => $site->email ?: $customer->email,
                    'notes' => $request->input('notes'),
                ]);

                if (! empty($doorIds)) {
                    $contract->doors()->sync($doorIds);
                }

                $summary = "Quick Entry created Contract {$contract->contract_ref} for {$customer->name} ({$site->site_name}) with " . count($doorIds) . " door(s).";
            } elseif ($actionType === 'service') {
                $engineer = $request->filled('engineer_id') ? User::find($request->input('engineer_id')) : null;
                $service = Service::create([
                    'region_id' => $region->id,
                    'customer_id' => $customer->id,
                    'site_id' => $site->id,
                    'door_id' => $firstDoorId,
                    'customer_name' => $customer->name,
                    'site_installation' => $site->site_name,
                    'area' => $site->area ?: $region->name,
                    'address' => $site->address,
                    'job_ref' => $request->input('job_ref') ?: 'JOB-' . strtoupper(substr(uniqid(), -6)),
                    'service_type' => $request->input('service_type', 'PPM'),
                    'engineer_id' => $engineer?->id,
                    'engineer_name' => $engineer?->name,
                    'visit_date' => $request->input('visit_date'),
                    'job_details' => $request->input('job_details'),
                    'job_notes' => $request->input('notes'),
                    'status' => 'scheduled',
                    'created_by' => auth()->id(),
                ]);

                $summary = "Quick Entry scheduled Service {$service->job_ref} for {$customer->name} ({$site->site_name}).";
            } else {
                $response = Response::create([
                    'region_id' => $region->id,
                    'customer_id' => $customer->id,
                    'site_id' => $site->id,
                    'customer_name' => $customer->name,
                    'site_name' => $site->site_name,
                    'contract_ref' => $request->input('contract_ref'),
                    'job_ref' => $request->input('job_ref'),
                    'response' => $request->input('response_status', 'awaiting'),
                    'responded_on' => $request->input('responded_on') ?: now()->toDateString(),
                    'response_time' => $request->input('response_time'),
                    'notes' => $request->input('notes'),
                ]);

                $summary = "Quick Entry logged Response ({$response->response}) for {$customer->name} ({$site->site_name}).";
            }

            if (class_exists(ActivityLog::class)) {
                ActivityLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'quick_entry',
                    'description' => $summary,
                ]);
            }

            return [
                'customer' => $customer,
                'site' => $site,
                'region' => $region,
                'action_type' => $actionType,
                'contract' => $contract ?? null,
                'service' => $service ?? null,
                'response_record' => $response ?? null,
                'summary' => $summary,
            ];
        });

        // Immediately send branded notification email to Customer & Office/Sales (logged in notification_logs)
        $this->sendQuickEntryEmails($result);

        return redirect()
            ->route('customers.show', $result['customer'])
            ->with('success', $result['summary']);
    }

    private function sendQuickEntryEmails(array $result): void
    {
        $customer = $result['customer'];
        $site = $result['site'];
        $region = $result['region'];
        $actionType = $result['action_type'];
        $contract = $result['contract'];
        $service = $result['service'];

        $customerEmail = $site->email ?: $customer->email;
        $officeEmailsRaw = env('MAIL_NOTIFICATION_ADDRESS', 'elitetech.irl@gmail.com');
        $officeEmails = array_filter(array_map('trim', explode(',', (string) $officeEmailsRaw)));

        $recipients = array_values(array_unique(array_filter(array_merge([$customerEmail], $officeEmails))));
        if (empty($recipients)) {
            return;
        }

        $portalUrl = $contract
            ? URL::temporarySignedRoute('portal.reminder.show', now()->addDays(30), ['contract' => $contract->id])
            : null;

        $details = [
            'Customer' => $customer->name,
            'Region / County' => $region->name,
            'Site / Branch' => $site->site_name,
        ];

        if ($actionType === 'contract' && $contract) {
            $badge = 'Contract & PPM Confirmation';
            $title = "Contract {$contract->contract_ref}";
            $intro = 'A new maintenance contract and PPM schedule has been registered for your site.';
            $details['Contract Ref'] = $contract->contract_ref;
            $details['Frequency'] = $contract->frequency ?: '—';
            $details['Next PPM Due'] = optional($contract->next_ppm_due)->format('d M Y') ?? '—';
            $notifiable = $contract;
        } elseif ($actionType === 'service' && $service) {
            $badge = 'Engineer Visit Scheduled';
            $title = "Job {$service->job_ref}";
            $intro = 'An engineer visit has been scheduled for your site.';
            $details['Job Ref'] = $service->job_ref;
            $details['Service Type'] = $service->service_type;
            $details['Engineer'] = $service->engineer_name ?: 'To be assigned';
            $details['Visit Date'] = optional($service->visit_date)->format('d M Y') ?? '—';
            $notifiable = $service;
        } else {
            $badge = 'Customer Response Logged';
            $title = 'Response Update';
            $intro = 'A customer response has been recorded in PMP APP.';
            $notifiable = $result['response_record'] ?? $customer;
        }

        foreach ($recipients as $to) {
            $log = NotificationLog::create([
                'notifiable_type' => get_class($notifiable),
                'notifiable_id' => $notifiable->id,
                'recipient_email' => $to, 'subject' => "[PMP APP] {$badge} — {$title}",
                'status' => NotificationLog::STATUS_PENDING,
                'scheduled_for' => now(),
            ]);

            dispatch(function () use ($log, $to, $badge, $title, $intro, $details) {
                try {
                    Mail::send('emails.reminder-preview', compact('badge', 'title', 'intro', 'details'), function ($message) use ($to, $badge, $title) {
                        $message->to($to)->subject("[PMP APP] {$badge} — {$title}");
                    });
                    $log->update(['status' => NotificationLog::STATUS_SENT, 'sent_at' => now()]);
                } catch (\Throwable $e) {
                    $log->update(['status' => NotificationLog::STATUS_FAILED, 'error_message' => $e->getMessage()]);
                }
            })->afterResponse();
        }
    }
}
