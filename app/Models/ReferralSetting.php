<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralSetting extends Model
{
    protected $fillable = [
        'merchant_id',
        'referrer_reward_type','referrer_points','referrer_reward_id',
        'referee_reward_type','referee_points','referee_reward_id',
        'trigger'
    ];

    public function merchant() { return $this->belongsTo(Merchant::class,'merchant_id'); }
}
