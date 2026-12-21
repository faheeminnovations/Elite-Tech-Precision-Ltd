<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    protected $fillable = [
        'name',
    ];

    public function customerSites(): HasMany
    {
        return $this->hasMany(CustomerSite::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'primary_region_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }
}
