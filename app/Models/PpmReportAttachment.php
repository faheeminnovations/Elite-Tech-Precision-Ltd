<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpmReportAttachment extends Model
{
    protected $fillable = [
        'ppm_report_id',
        'file_path',
        'file_name',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(PpmReport::class, 'ppm_report_id');
    }
}
