<?php

namespace App\Models;

use App\Models\Concerns\HasListingFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Response extends Model
{
    use HasListingFilters;

    public const RESPONSE_TYPES = [
        'accepted' => 'Accepted',
        'declined' => 'Declined',
        'no_response' => 'No Response',
    ];

    public const LEGACY_RESPONSE_TYPES = [
        'awaiting' => 'No Response',
    ];

    protected $fillable = [
        'region_id',
        'customer_id',
        'site_id',
        'contract_id',
        'service_id',
        'ppm_reference',
        'contract_ref',
        'job_ref',
        'customer_name',
        'site_name',
        'ppm_due',
        'reminder_sent',
        'response',
        'responded_on',
        'response_time',
        'notes',
        'internal_notification_sent',
    ];

    protected $casts = [
        'ppm_due' => 'date',
        'reminder_sent' => 'date',
        'responded_on' => 'date',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(CustomerSite::class, 'site_id')->withTrashed();
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class)->withTrashed();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Response $response) {
            if ($response->contract_id && ! $response->site_id) {
                $contract = Contract::withTrashed()->find($response->contract_id);
                if ($contract) {
                    $response->site_id = $contract->site_id;
                    $response->customer_id = $response->customer_id ?: $contract->customer_id;
                    $response->region_id = $response->region_id ?: $contract->region_id;
                    $response->contract_ref = $response->contract_ref ?: $contract->contract_ref;
                    $response->job_ref = $response->job_ref ?: $contract->job_ref;
                }
            }

            if ($response->site_id) {
                $site = CustomerSite::withTrashed()->with(['customer' => fn ($q) => $q->withTrashed(), 'region'])->find($response->site_id);
                if ($site) {
                    $response->region_id = $site->region_id;
                    $response->customer_id = $site->customer_id;
                    $response->site_name = $site->site_name;
                    if ($site->customer) {
                        $response->customer_name = $site->customer->name;
                    }
                }
            } elseif ($response->customer_id) {
                $customer = Customer::withTrashed()->find($response->customer_id);
                if ($customer) {
                    $response->customer_name = $customer->name;
                    $response->region_id = $response->region_id ?: $customer->primary_region_id;
                }
            }
        });
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $this->applySearch($query, $filters['search'] ?? null, [
            'ppm_reference',
            'contract_ref',
            'job_ref',
            'customer_name',
            'site_name',
            'notes',
        ]);

        $this->applyExactFilter($query, 'response', $filters['response'] ?? null);
        $this->applyDateRange($query, 'ppm_due', $filters['date_from'] ?? null, $filters['date_to'] ?? null);

        return $query;
    }
}
