<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpmReport extends Model
{
    protected $fillable = [
        'customer_id',
        'site_id',
        'contract_id',
        'completed_date',
        'completed_time',
        'engineer_name',
        'status',
        'summary',
        'operative_name',
        'operative_signature',
        'customer_signer_name',
        'customer_signature',
        'attachment_path',
        'attachment_name',
        'created_by',
    ];

    protected $casts = [
        'completed_date' => 'date',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(CustomerSite::class, 'site_id')->withTrashed();
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments()
    {
        return $this->hasMany(PpmReportAttachment::class, 'ppm_report_id');
    }
}
