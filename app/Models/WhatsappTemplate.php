<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappTemplate extends Model
{
    protected $fillable = [
        'template_id',
        'company_id',
        'template_name',
        'template_code',
        'category',
        'language_code',
        'header_type',
        'header_text',
        'body',
        'footer_text',
        'buttons',
        'variables',
        'provider',
        'provider_status',
        'status',
    ];

    protected $casts = [
        'buttons' => 'array',
        'variables' => 'array',
    ];
    public function whatsapp_pricing()
    {
        return $this->belongsTo(WhatsappPricing::class, 'company_id', 'company_id');
    }
}
