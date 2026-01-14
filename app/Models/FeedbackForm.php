<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class FeedbackForm extends Model {
    protected $table = 'feedback_forms';
    protected $guarded = [];
    public function merchant(){ return $this->belongsTo(Merchant::class,'merchant_id'); }
}
