<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
class CustomerRtoStat extends Model
{
    protected $fillable = [
        'company_id',
        'phone_number',
        'total_shipments',
        'delivered_shipments',
        'rto_shipments',
        'ndr_shipments',
        'delivery_rate',
        'rto_rate',
        'ndr_rate',
    ];

    protected $casts = [
        'delivery_rate' => 'float',
        'rto_rate' => 'float',
        'ndr_rate' => 'float',
    ];

    public function scopeCompany(
        Builder $query,
        int $companyId
    ): Builder {
        return $query->where('company_id', $companyId);
    }

    public function scopeHighRisk(
        Builder $query
    ): Builder {
        return $query->where('rto_rate', '>=', 30);
    }
}
