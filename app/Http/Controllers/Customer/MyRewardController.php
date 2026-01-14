<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Redemption; // optional if you have model
use App\Models\Reward;     // optional
use App\Models\Merchant;   // optional
use Illuminate\Support\Facades\Log;

class MyRewardController extends Controller
{
    /**
     * Show customer's redeemed rewards (My Rewards)
     */
    public function index(Request $request)
{
    $merchantId = session('current_merchant_id') ?? session('merchant_id') ?? null;
    $customerId = session('customer_id') ?? null;

    if (!$customerId) {
        return redirect()->route('customer.login');
    }
    if (!$merchantId) {
        return redirect()->route('customer.selectMerchant.form');
    }

    // 1) Customer's points from pivot (scoped)
    $customerPoints = 0;
    try {
        $mc = DB::table('merchant_customer')
            ->where('merchant_id', $merchantId)
            ->where('customer_id', $customerId)
            ->first();

        if ($mc && isset($mc->point_balance)) {
            $customerPoints = (int)$mc->point_balance;
        }
    } catch (\Exception $e) {
        Log::warning('Failed to read merchant_customer: '.$e->getMessage());
    }

    // 2) Load redemptions (scoped)
    try {
        if (class_exists(\App\Models\Redemption::class)) {
            $redemptions = \App\Models\Redemption::with('reward')
                ->where('merchant_id', $merchantId)
                ->where('customer_id', $customerId)
                ->orderByDesc('created_at')
                ->get();
        } else {
            $redemptions = DB::table('redemptions as r')
                ->leftJoin('rewards as rw', 'rw.id', '=', 'r.reward_id')
                ->select(
                    'r.*',
                    'rw.title as reward_title',
                    'rw.description as reward_description',
                    'rw.image_url as reward_image_url',
                    'rw.valid_to as reward_valid_to',
                    'rw.single_redemption as reward_single_redemption'
                )
                ->where('r.merchant_id', $merchantId)
                ->where('r.customer_id', $customerId)
                ->orderByDesc('r.created_at')
                ->get();
        }
    } catch (\Exception $e) {
        Log::error('Unable to load redemptions: ' . $e->getMessage());
        $redemptions = collect();
    }

    // 3) Banner URL: prefer portal_settings.banner_image_url (merchant-scoped)
    $bannerUrl = null;
    try {
        $raw = DB::table('portal_settings')
            ->where('merchant_id', $merchantId)
            ->value('banner_image_url'); // e.g. "storage/portal/5/xyz.jpg" or full URL

        $bannerUrl = self::resolveImageUrl($raw) ?? asset('images/default_banner.jpg');
    } catch (\Exception $e) {
        Log::warning('Unable to read portal_settings: '.$e->getMessage());
        $bannerUrl = asset('images/default_banner.jpg');
    }

    // 4) View
    return view('customer.my_rewards', [
        'redemptions'    => $redemptions,
        'customerPoints' => (int)$customerPoints,
        'bannerUrl'      => $bannerUrl,
    ]);
}

/**
 * Normalize image path/URL:
 * - If full URL (http/https/data), return as-is
 * - If null/empty, return null
 * - Else treat as local path and wrap with asset()
 */
private static function resolveImageUrl(?string $path): ?string
{
    if (!$path) return null;
    if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
        return $path;
    }
    // ensure no leading slash issues
    return asset(ltrim($path, '/'));
}

}
