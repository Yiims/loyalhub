<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalSetting extends Model
{
    protected $table = 'portal_settings';
    protected $fillable = [
        'merchant_id', 'home_cover_image_url', 'banner_image_url',
    ];

    public function merchant()
    {
        return $this->belongsTo(\App\Models\Merchant::class, 'merchant_id');
    }
}
