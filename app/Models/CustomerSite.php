<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerSite extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_id',
        'region_id',
        'site_name',
        'area',
        'address',
        'contact_person',
        'contact_number',
        'email',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function doors(): HasMany
    {
        return $this->hasMany(Door::class, 'customer_site_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class, 'site_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'site_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class, 'site_id');
    }
}
