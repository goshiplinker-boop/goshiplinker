<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class RtoRecommendation extends Model
{
    protected $fillable = [
        'company_id',
        'order_id',
        'risk_score',
        'address_score',
        'address_quality',
        'delivery_probability',
        'grade',
        'risk_level',
        'recommended_action',
        'recommended_courier_id',
        'factors',
        'generated_at',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
        'factors' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(
            Order::class,
            'order_id'
        );
    }

    public function scopeCompany(
        Builder $query,
        int $companyId
    ): Builder {
        return $query->where('company_id', $companyId);
    }

    public function recommendedCourier()
    {
        return $this->belongsTo(
            Courier::class,
            'recommended_courier_id'
        );
    }
}