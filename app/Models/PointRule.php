<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PointRule extends Model
{
    protected $table = 'point_rules';

    protected $primaryKey = 'merchant_id';
    public $incrementing = false;
    protected $keyType = 'int';

    public $timestamps = true; // now that updated_at exists

    protected $fillable = [
        'merchant_id',
        'spending_min',
        'points_per_unit',
    ];

    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }
}
