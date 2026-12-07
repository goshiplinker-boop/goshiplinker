<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyWhatsappAccount extends Model
{
    protected $fillable = [
        'company_id',
        'business_profile_id',
        'display_name',        
        'business_name',
        'email',
        'password',
        'token',
        'phone_number',  
        'timezone',
        'currency',   
        'company_size',
        'status',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
    public function whatsapp_pricing()
    {
        return $this->hasOne(
            WhatsappPricing::class,
            'company_id',
            'company_id'
        );
    }

}
