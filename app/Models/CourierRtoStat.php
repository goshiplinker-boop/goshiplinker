<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class CourierRtoStat extends Model
{
    protected $fillable = [
        'company_id',
        'courier_id',
        'pincode',
        'total_shipments',
        'delivered_shipments',
        'rto_shipments',
        'delivery_rate',
        'rto_rate',
    ];

    protected $casts = [
        'delivery_rate' => 'float',
        'rto_rate' => 'float',
    ];

    public function courier()
    {
        return $this->belongsTo(
            Courier::class,
            'courier_id'
        );
    }

    public function scopeCompany(
        Builder $query,
        int $companyId
    ): Builder {
        return $query->where('company_id', $companyId);
    }
}