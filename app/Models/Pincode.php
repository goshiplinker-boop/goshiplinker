<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pincode extends Model
{
    protected $table = 'pincodes';

    protected $fillable = [
        'pincode',
        'city',
        'district',
        'state_code',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    /**
     * Scope: Active pincodes only
     */
    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }
}
