<?php
namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Merchant;
use App\Models\ReferralSetting;
use Illuminate\Support\Facades\DB;

class ReferralController extends Controller
{
    public function index(Merchant $merchant, Request $request)
    {
        $sessionMerchant = session('merchant_id') ?? session('current_merchant_id');
        if (!$sessionMerchant || (int)$sessionMerchant !== (int)$merchant->id) abort(403);

        $settings = ReferralSetting::firstOrCreate(['merchant_id'=>$merchant->id], [
            'referrer_reward_type' => 'points',
            'referrer_points' => 0,
            'referee_reward_type' => 'points',
            'referee_points' => 0,
            'trigger' => 'on_join'
        ]);

        // Filter & list referrals (simple table)
        $referrals = DB::table('referrals as r')
            ->leftJoin('customers as a','a.id','=','r.referrer_id')
            ->leftJoin('customers as b','b.id','=','r.referee_id')
            ->select('r.*','a.phone as referrer_phone','a.name as referrer_name','b.phone as referee_phone','b.name as referee_name')
            ->where('r.merchant_id',$merchant->id)
            ->orderByDesc('r.created_at')
            ->paginate(20);

        // Rewards list to choose from when reward_type = 'reward'
        $rewards = DB::table('rewards')->where('merchant_id',$merchant->id)->orderBy('title')->get();

        return view('merchant.referral.index', compact('merchant','settings','referrals','rewards'));
    }

    public function saveSettings(Merchant $merchant, Request $request)
    {
        $sessionMerchant = session('merchant_id') ?? session('current_merchant_id');
        if (!$sessionMerchant || (int)$sessionMerchant !== (int)$merchant->id) abort(403);

        $data = $request->validate([
            'referrer_reward_type' => 'required|in:points,reward',
            'referrer_points'      => 'nullable|integer|min:0',
            'referrer_reward_id'   => 'nullable|integer',
            'referee_reward_type'  => 'required|in:points,reward',
            'referee_points'       => 'nullable|integer|min:0',
            'referee_reward_id'    => 'nullable|integer',
            'trigger'              => 'required|in:on_join,on_first_purchase',
        ]);

        ReferralSetting::updateOrCreate(
            ['merchant_id'=>$merchant->id],
            $data
        );

        return back()->with('success','Referral settings saved.');
    }

    // Optional manual mark complete (if needed)
    public function markComplete(Merchant $merchant, Request $request)
    {
        $request->validate(['referral_id'=>'required|integer']);
        DB::table('referrals')->where('merchant_id',$merchant->id)->where('id',$request->referral_id)
            ->update(['status'=>'completed','completed_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Referral marked as completed.');
    }
}
