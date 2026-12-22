<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class NotificationLog extends Model
{
    protected $attributes = ['subject' => ''];
    protected $fillable = [
        'notifiable_type',
        'notifiable_id',
        'recipient_email', 'subject',
        'status',
        'error_message',
        'sent_at',
        'scheduled_for',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'scheduled_for' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';

    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }
}
