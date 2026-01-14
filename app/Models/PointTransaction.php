<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PointTransaction extends Model
{
    // your table name as provided
    protected $table = 'point_transactions';

    protected $fillable = [
        'merchant_id',
        'customer_id',
        'points',
        'type',           // 'earn' or 'redeem' (or similar)
        'source',         // e.g. reward id or description
        'spending_amount',
        'expiry_date',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'expiry_date' => 'date',
    ];

    public function customer()
    {
        return $this->belongsTo(\App\Models\Customer::class, 'customer_id');
    }

    public function merchant()
    {
        return $this->belongsTo(\App\Models\Merchant::class, 'merchant_id');
    }

    /**
     * Try to get a related reward if source contains reward id.
     * Adjust if your 'source' stores reward_id differently.
     */
    public function reward()
    {
        // assumes you have a Reward model and 'source' stores the reward id for redeem transactions
        return $this->belongsTo(\App\Models\Reward::class, 'source');
    }
}
