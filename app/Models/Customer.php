<?php

namespace App\Models;

use App\Models\Concerns\HasListingFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, HasListingFilters, SoftDeletes;

    public const CATEGORIES = [
        'chain' => 'Chain Customer',
        'new' => 'New Customer',
    ];

    public const AREAS = [
        'Dublin',
        'Cork',
        'Galway',
        'Limerick',
        'Waterford',
        'Kilkenny',
        'Wexford',
        'Carlow',
        'Kildare',
        'Meath',
        'Wicklow',
        'Laois',
        'Offaly',
        'Westmeath',
        'Longford',
        'Louth',
        'Cavan',
        'Monaghan',
        'Donegal',
        'Sligo',
        'Leitrim',
        'Roscommon',
        'Mayo',
        'Clare',
        'Tipperary',
        'Kerry',
    ];

    public const STATUSES = [
        'active' => 'Active',
        'nocontract' => 'No Contract',
        'upcoming' => 'Upcoming',
        'overdue' => 'Overdue',
        'expiring' => 'Expiring',
        'new' => 'New',
        'previous' => 'Previous',
        'updated' => 'Updated',
    ];

    public const MAILING_FREQUENCIES = [
        'daily' => 'Daily',
        'weekly' => 'Weekly',
        'monthly' => 'Monthly',
        'quarterly' => 'Quarterly',
        'yearly' => 'Yearly',
    ];

    protected $fillable = [
        'name',
        'job_ref',
        'job_details',
        'completion_date',
        'address',
        'phone',
        'email',
        'job_notes',
        'status',
        'category',
        'region',
        'primary_region_id',
        'sites',
        'mailing_frequency',
        'last_email_sent',
        'next_email_due',
    ];

    protected $casts = [
        'completion_date' => 'date',
        'sites' => 'array',
        'last_email_sent' => 'date',
        'next_email_due' => 'date',
    ];

    public function primaryRegion()
    {
        return $this->belongsTo(Region::class, 'primary_region_id');
    }

    public function customerSites()
    {
        return $this->hasMany(CustomerSite::class);
    }

    public function doors()
    {
        return $this->hasManyThrough(Door::class, CustomerSite::class);
    }

    public function contracts()
    {
        return $this->hasMany(Contract::class);
    }

    public function services()
    {
        return $this->hasMany(Service::class);
    }

    public function responses()
    {
        return $this->hasMany(Response::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Customer $customer) {
            if ($customer->primary_region_id && (empty($customer->region) || $customer->isDirty('primary_region_id'))) {
                $region = Region::find($customer->primary_region_id);
                if ($region) {
                    $customer->region = $region->name;
                }
            }
        });
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $this->applySearch($query, $filters['search'] ?? null, [
            'name',
            'job_ref',
            'email',
            'phone',
            'address',
            'job_details',
            'job_notes',
        ]);

        $this->applyExactFilter($query, 'status', $filters['status'] ?? null);
        $this->applyExactFilter($query, 'category', $filters['category'] ?? null);
        $this->applyExactFilter($query, 'region', $filters['region'] ?? null);

        return $query;
    }
}
