<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{    
    protected $table = 'wallet_transactions';
    protected $fillable = [
        'company_id',
        'type',
        'amount',
        'module',
        'opening_balance',
        'closing_balance',
        'reference_id',
        'remark',
    ];

    public function order()
{
    return $this->belongsTo(Order::class);
}

}
