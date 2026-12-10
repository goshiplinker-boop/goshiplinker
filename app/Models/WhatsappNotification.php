<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappNotification extends Model
{
    protected $fillable = [
        'company_id',
        'order_id',
        'shipment_id',
        'template_id',
        'mobile',
        'customer_name',
        'message',
        'payload',
        'provider',
        'provider_message_id',
        'status',
        'failure_reason',
        'retry_count',
        'priority',
        'schedule_at',
        'sent_at',
        'delivered_at',
        'price',
        'read_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'schedule_at' => 'datetime',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
    ];

    public function template()
    {
        return $this->belongsTo(WhatsappTemplate::class, 'template_id');
    }
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
