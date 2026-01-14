<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $table = 'customers';
    protected $fillable = ['email','phone','name','birthdate','verification_code','is_verified'];
    protected $casts = ['is_verified' => 'boolean'];

    public function pointTransactions()
{
    return $this->hasMany(\App\Models\PointTransaction::class, 'customer_id');
}

}
