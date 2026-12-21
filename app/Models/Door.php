<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Door extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_site_id',
        'door_name',
        'location_details',
        'door_type',
        'notes',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public function customerSite(): BelongsTo
    {
        return $this->belongsTo(CustomerSite::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function contracts(): BelongsToMany
    {
        return $this->belongsToMany(Contract::class, 'contract_doors')->withTimestamps();
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'door_id');
    }
}
