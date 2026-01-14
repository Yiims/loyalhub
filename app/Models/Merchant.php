<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Merchant extends Authenticatable
{
    protected $table = 'merchants';
    protected $fillable = ['name','email','password','user_role','business_address','industry'];
    protected $hidden = ['password'];

    public function customers()
{
    return $this->belongsToMany(\App\Models\Customer::class, 'merchant_customer', 'merchant_id', 'customer_id')
                ->withTimestamps();
}
public function pointTransactions()
{
    return $this->hasMany(\App\Models\PointTransaction::class, 'merchant_id');
}
public function pointRule()
{
    return $this->hasOne(\App\Models\PointRule::class, 'merchant_id');
}


}
