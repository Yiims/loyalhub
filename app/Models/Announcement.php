<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = [
    'merchant_id','title','body','image_url','action_type','action_value','is_active','published_at','sort_order'
];


    protected $casts = [
        'is_active' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function merchant()
    {
        return $this->belongsTo(\App\Models\Merchant::class);
    }
}
