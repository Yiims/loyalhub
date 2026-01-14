<?php
namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReferralController extends Controller
{
    public function index(Request $request)
    {
        $customerId = session('customer_id');
        $merchantId = session('current_merchant_id');

        if (!$customerId) return redirect()->route('customer.login');
        if (!$merchantId)  return redirect()->route('customer.selectMerchant.form');

        // Current customer
        $customer = DB::table('customers')->where('id', $customerId)->first();

        // Settings (merchant-scoped)
        $settings = DB::table('referral_settings')->where('merchant_id', $merchantId)->first();

        // ---- Normalize settings with safe defaults ----
        $trigger          = $settings->trigger               ?? 'on_join';           // 'on_join' | 'on_first_purchase'
        $referrerType     = $settings->referrer_reward_type  ?? 'points';            // 'points' | 'reward'
        $refereeType      = $settings->referee_reward_type   ?? 'points';
        $referrerPoints   = (int)($settings->referrer_points ?? 0);
        $refereePoints    = (int)($settings->referee_points  ?? 0);
        $referrerRewardId = $settings->referrer_reward_id    ?? null;
        $refereeRewardId  = $settings->referee_reward_id     ?? null;

        // Read reward titles if type=reward
        $referrerRewardTitle = null;
        if ($referrerType === 'reward' && $referrerRewardId) {
            $referrerRewardTitle = optional(
                DB::table('rewards')
                    ->where('merchant_id', $merchantId)
                    ->where('id', $referrerRewardId)
                    ->first()
            )->title;
        }

        $refereeRewardTitle = null;
        if ($refereeType === 'reward' && $refereeRewardId) {
            $refereeRewardTitle = optional(
                DB::table('rewards')
                    ->where('merchant_id', $merchantId)
                    ->where('id', $refereeRewardId)
                    ->first()
            )->title;
        }

        // ---- Build friendly texts ----
        $conditionText = $trigger === 'on_first_purchase'
            ? 'makes their first purchase'
            : 'signs up and joins this merchant';

        $referrerEarnText = $referrerType === 'reward'
            ? ($referrerRewardTitle ?: 'Reward')
            : ($referrerPoints > 0 ? ($referrerPoints . ' points') : '0 points');

        $refereeEarnText = $refereeType === 'reward'
            ? ($refereeRewardTitle ?: 'Reward')
            : ($refereePoints > 0 ? ($refereePoints . ' points') : '0 points');

        // ---- Successful referrals list (merchant-scoped) ----
        $success = DB::table('referrals as r')
            ->leftJoin('customers as c', 'c.id', '=', 'r.referee_id')
            ->select('r.*', 'c.name as referee_name', 'c.phone as referee_phone')
            ->where('r.merchant_id', $merchantId)
            ->where('r.referrer_id', $customerId)
            ->where('r.status', 'completed')
            ->orderByDesc('r.completed_at')
            ->get();

        // ---- Referral link with ?ref=phone ----
        $refPhone = $customer->phone ?? '';
        $refLink = url('/customer/select-merchant?m=' . $merchantId . '&ref=' . urlencode($refPhone));


        // ---- Banner (from portal_settings) with fallback ----
        $bannerUrl = DB::table('portal_settings')
            ->where('merchant_id', $merchantId)
            ->value('banner_image_url');

        if ($bannerUrl && !preg_match('~^https?://~', $bannerUrl)) {
            $bannerUrl = asset($bannerUrl);
        }
        if (!$bannerUrl) {
            $bannerUrl = asset('images/default_banner.jpg');
        }

        return view('customer.referral', [
            'settings'          => $settings,
            'success'           => $success,
            'refLink'           => $refLink,
            'refPhone'          => $refPhone,
            'bannerUrl'         => $bannerUrl,
            // Friendly display strings:
            'conditionText'     => $conditionText,
            'referrerEarnText'  => $referrerEarnText, // e.g., "50 points" or "Free Coffee Voucher"
            'refereeEarnText'   => $refereeEarnText,  // e.g., "30 points" or "Welcome Gift"
        ]);
    }
}
