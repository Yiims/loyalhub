<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Customer;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class CustomerAuthController extends Controller
{
    public function showSendOtp(){ return view('customer.send_otp'); }
    
    public function sendOtp(Request $r){
        // -----------------------------
    // Capture referral context from URL
    // -----------------------------
    if ($r->query('m') && $r->query('ref')) {
        session()->put('referral.merchant_id', (int) $r->query('m'));
        session()->put('referral.referrer_phone', $r->query('ref'));
    }

    $r->validate(['email'=>'required|email']);
    $email = $r->email;

    // <-- new: remember if a record already existed BEFORE we create one
    $preExisting = \App\Models\Customer::where('email', $email)->exists();
    session()->put('pre_existing_customer', $preExisting);

    $customer = Customer::firstOrCreate(['email'=>$email], ['is_verified'=>false]);

    // generate 6-digit code
    $code = str_pad(rand(0,999999),6,'0',STR_PAD_LEFT);
    $customer->verification_code = $code;
    $customer->is_verified = false;
    $customer->save();

    // send via log mailer
    Mail::raw("Your LoyalHub OTP code is: {$code}", function($m) use ($email){
        $m->to($email)->subject("LoyalHub OTP Code");
    });

    return redirect()->route('customer.verify.form')->with('email',$email);
}


    public function showVerifyForm(){ return view('customer.verify'); }

    public function verify(Request $r){
        $r->validate(['email'=>'required|email','code'=>'required']);
        $customer = Customer::where('email',$r->email)->first();

        if(!$customer) return back()->withErrors(['Email not found']);

        if($customer->verification_code === $r->code){
            $customer->is_verified = true;
            $customer->verification_code = null;
            $customer->save();

            session()->put('customer_id', $customer->id);
            // -----------------------------
            // Attach referral referee (customer) AFTER verification
            // -----------------------------
            if (session()->has('referral')) {
                session()->put('referral.referee_id', $customer->id);
            }

            // <-- new: only trigger modal if email was NOT pre-existing
            $preExisting = session()->pull('pre_existing_customer', false); // read+remove
            if (! $preExisting) {
                session()->put('email', $customer->email);    // store verified email
                session()->flash('after_verification', true); // flag to show modal
            }

            return redirect()->route('customer.selectMerchant.form');
        }


        return back()->withErrors(['Invalid code']);
    }

    public function logout(){
        session()->forget('customer_id');
        session()->forget('current_merchant_id');
        session()->forget('referral');
        return redirect('/customer/login');
    }   
}
