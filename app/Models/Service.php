<?php

namespace App\Models;

use App\Models\Concerns\HasListingFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Service extends Model
{
    use HasListingFilters;

    public const STATUSES = [
        'scheduled' => 'Scheduled',
        'in-progress' => 'In Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    public const SERVICE_TYPES = [
        'PPM' => 'PPM',
        'Repair' => 'Repair',
        'Installation' => 'Installation',
        'Service Call' => 'Service Call',
        'Inspection' => 'Inspection',
    ];

    public const MAILING_FREQUENCIES = [
        'daily' => 'Daily',
        'weekly' => 'Weekly',
        'monthly' => 'Monthly',
        'quarterly' => 'Quarterly',
        'yearly' => 'Yearly',
    ];

    protected $fillable = [
        'job_ref',
        'customer_name',
        'area',
        'service_type',
        'engineer_name',
        'engineer_id',
        'visit_date',
        'status',
        'site_installation',
        'address',
        'job_details',
        'work_completed',
        'job_notes',
        'recommendations',
        'remedial_required',
        'remedial_details',
        'next_ppm_due',
        'created_by',
        'updated_by',
        'mailing_frequency',
        'last_email_sent',
        'next_email_due',
        'region_id',
        'customer_id',
        'site_id',
        'door_id',
        'contract_id',
    ];

    protected $attributes = [
        'remedial_required' => 'no',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'next_ppm_due' => 'date',
        'last_email_sent' => 'date',
        'next_email_due' => 'date',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(CustomerSite::class, 'site_id')->withTrashed();
    }

    public function door(): BelongsTo
    {
        return $this->belongsTo(Door::class)->withTrashed();
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class)->withTrashed();
    }

    protected static function booted(): void
    {
        static::saving(function (Service $service) {
            if ($service->site_id) {
                $site = CustomerSite::withTrashed()->with(['customer' => fn ($q) => $q->withTrashed(), 'region'])->find($service->site_id);
                if ($site) {
                    $service->region_id = $site->region_id;
                    $service->customer_id = $site->customer_id;
                    $service->site_installation = $site->site_name;
                    $service->area = $site->area ?: ($site->region?->name ?? $service->area);
                    if ($site->customer) {
                        $service->customer_name = $site->customer->name;
                    }
                }
            } elseif ($service->customer_id) {
                $customer = Customer::withTrashed()->with('primaryRegion')->find($service->customer_id);
                if ($customer) {
                    $service->customer_name = $customer->name;
                    $service->region_id = $service->region_id ?: $customer->primary_region_id;
                    $service->area = $service->area ?: ($customer->primaryRegion?->name ?? $customer->region);
                }
            }
        });
    }

    public function notificationLogs()
    {
        return $this->morphMany(NotificationLog::class, 'notifiable');
    }

    public function engineer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'engineer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $this->applySearch($query, $filters['search'] ?? null, [
            'job_ref',
            'customer_name',
            'site_installation',
            'address',
            'engineer_name',
            'job_details',
            'job_notes',
        ]);

        $this->applyExactFilter($query, 'status', $filters['status'] ?? null);
        $this->applyExactFilter($query, 'service_type', $filters['service_type'] ?? null);
        $this->applyExactFilter($query, 'area', $filters['area'] ?? null);
        $this->applyDateRange($query, 'visit_date', $filters['date_from'] ?? null, $filters['date_to'] ?? null);

        if (! empty($filters['engineer_id'])) {
            $query->where('engineer_id', $filters['engineer_id']);
        } elseif (! empty($filters['engineer'])) {
            $query->where('engineer_name', $filters['engineer']);
        }

        return $query;
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }
}
