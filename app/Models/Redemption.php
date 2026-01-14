<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Redemption extends Model
{
    use HasFactory;

    // Table name (if not following Laravel's plural convention)
    protected $table = 'redemptions';

    // Fields that can be mass-assigned
    protected $fillable = [
        'merchant_id',
        'customer_id',
        'reward_id',
        'status',
        'used_at',
        'valid_from',
        'valid_to',
        'created_at',
        'updated_at',
    ];
    protected $casts = [
        'used_at' => 'datetime',
    ];
    // Automatically cast these to Carbon instances
    protected $dates = [
        'used_at',
        'valid_from',
        'valid_to',
        'created_at',
        'updated_at',
    ];

    /**
     * Relationship: Redemption belongs to a Reward
     */
    public function reward()
    {
        return $this->belongsTo(\App\Models\Reward::class, 'reward_id');
    }

    /**
     * Relationship: Redemption belongs to a Customer
     * (Assuming you have a Customer model)
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Relationship: Redemption belongs to a Merchant
     * (Assuming you have a Merchant model)
     */
    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    /**
     * Determine reward status dynamically (active / used / expired)
     */
    public function getComputedStatusAttribute()
    {
        if (!empty($this->status)) {
            return strtolower($this->status);
        }

        if ($this->used_at) {
            return 'used';
        }

        if ($this->valid_to && Carbon::parse($this->valid_to)->isPast()) {
            return 'expired';
        }

        return 'active';
    }
}
