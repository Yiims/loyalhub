<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Referral extends Model
{
    protected $fillable = [
        'merchant_id','referrer_id','referee_id','status','trigger','completed_at'
    ];

    public function referrer() { return $this->belongsTo(Customer::class, 'referrer_id'); }
    public function referee()  { return $this->belongsTo(Customer::class, 'referee_id');  }
    public function merchant() { return $this->belongsTo(Merchant::class, 'merchant_id'); }
}
