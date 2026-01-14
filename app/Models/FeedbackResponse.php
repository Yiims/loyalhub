<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class FeedbackResponse extends Model {
    protected $table = 'feedback_responses';
    protected $guarded = [];
    public function customer(){ return $this->belongsTo(Customer::class,'customer_id'); }
}
