<?php

namespace App\Models;

use App\Models\Concerns\HasListingFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{
    use HasListingFilters, SoftDeletes;

    public const STATUSES = [
        'active' => 'Active',
        'expiring' => 'Expiring',
        'expired' => 'Expired',
        'cancelled' => 'Cancelled',
    ];

    public const LEGACY_STATUSES = [
        'upcoming' => 'Upcoming',
        'overdue' => 'Overdue',
    ];

    public const FREQUENCIES = [
        '3 Monthly' => '3 Monthly',
        '6 Monthly' => '6 Monthly',
        'Annual' => 'Annual',
        'Custom' => 'Custom',
    ];

    public const LEGACY_FREQUENCIES = [
        'Quarterly' => '3 Monthly',
        '6 monthly' => '6 Monthly',
    ];

    public const MAILING_FREQUENCIES = [
        'daily' => 'Daily',
        'weekly' => 'Weekly',
        'monthly' => 'Monthly',
        'quarterly' => 'Quarterly',
        'yearly' => 'Yearly',
    ];

    protected $fillable = [
        'contract_available',
        'customer_name',
        'job_ref',
        'area',
        'site_name',
        'contract_ref',
        'start_date',
        'expiry_date',
        'frequency',
        'last_ppm_date',
        'next_ppm_due',
        'contract_value',
        'customer_contact',
        'customer_email',
        'status',
        'notes',
        'mailing_frequency',
        'last_email_sent',
        'next_email_due',
        'region_id',
        'customer_id',
        'site_id',
        'door_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'expiry_date' => 'date',
        'last_ppm_date' => 'datetime',
        'next_ppm_due' => 'datetime',
        'last_email_sent' => 'datetime',
        'next_email_due' => 'datetime',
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

    public function doors(): BelongsToMany
    {
        return $this->belongsToMany(Door::class, 'contract_doors')->withTrashed()->withTimestamps();
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Contract $contract) {
            if ($contract->site_id) {
                $site = CustomerSite::withTrashed()->with(['customer' => fn ($q) => $q->withTrashed(), 'region'])->find($contract->site_id);
                if ($site) {
                    $contract->region_id = $site->region_id;
                    $contract->customer_id = $site->customer_id;
                    $contract->site_name = $site->site_name;
                    $contract->area = $site->area ?: ($site->region?->name ?? $contract->area);
                    if ($site->customer) {
                        $contract->customer_name = $site->customer->name;
                    }
                }
            } elseif ($contract->customer_id) {
                $customer = Customer::withTrashed()->with('primaryRegion')->find($contract->customer_id);
                if ($customer) {
                    $contract->customer_name = $customer->name;
                    $contract->region_id = $contract->region_id ?: $customer->primary_region_id;
                    $contract->area = $contract->area ?: ($customer->primaryRegion?->name ?? $customer->region);
                }
            }
        });
    }

    public function notificationLogs()
    {
        return $this->morphMany(NotificationLog::class, 'notifiable');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $this->applySearch($query, $filters['search'] ?? null, [
            'customer_name',
            'job_ref',
            'site_name',
            'contract_ref',
            'customer_contact',
            'customer_email',
            'notes',
        ]);

        $this->applyExactFilter($query, 'status', $filters['status'] ?? null);
        $this->applyExactFilter($query, 'area', $filters['area'] ?? null);
        $this->applyExactFilter($query, 'frequency', $filters['frequency'] ?? null);
        $this->applyDateRange($query, 'next_ppm_due', $filters['date_from'] ?? null, $filters['date_to'] ?? null);

        return $query;
    }
}
