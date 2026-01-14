<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Reward extends Model
{
    protected $table = 'rewards';
    protected $fillable = [
        'merchant_id',
        'title',
        'description',
        'terms',          
        'cost_in_points',
        'type',
        'valid_from',
        'valid_to',
        'image_url',
        'single_redemption'
    ];
public function redemptions()
{
    return $this->hasMany(\App\Models\Redemption::class, 'reward_id');
}

}
