<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;
use App\Models\Reward;
use App\Models\Merchant;
use App\Models\Redemption;

class CusRewardController extends Controller
{
    /**
     * Display the rewards marketplace for the currently selected merchant.
     *
     * Expected session values:
     *  - current_merchant_id : the merchant currently selected by customer
     *  - customer_id         : the logged-in customer id
     *
     * View returned: customer.rewards.index (match the Blade provided earlier)
     *
     * NOTE: adjust table/column names if your schema uses different names.
     */
    public function index(Request $request)
    {
        // ensure merchant selection exists
        $merchantId = session('current_merchant_id');
        if (empty($merchantId)) {
            // redirect to merchant selection if not chosen
            return redirect()->route('customer.selectMerchant.form');
        }

        $customerId = session('customer_id') ?? null;

        // 1) Get customer points directly from merchant_customer table
        $customerPoints = 0;

        if ($customerId && $merchantId) {
            $record = DB::table('merchant_customer')
                ->where('merchant_id', $merchantId)
                ->where('customer_id', $customerId)
                ->first();

            if ($record && isset($record->point_balance)) {
                $customerPoints = (int) $record->point_balance;
            }
        }

        // 2) Load active rewards for this merchant (with expiry check)
        try {
            $query = Reward::query()
                ->where('merchant_id', $merchantId);

            // prefer columns commonly used
            if (in_array('is_active', Schema::getColumnListing((new Reward)->getTable()))) {
                $query->where('is_active', true);
            }

            // if column valid_to / expiry exists, ensure reward not expired
            if (in_array('valid_to', Schema::getColumnListing((new Reward)->getTable()))) {
                $query->where(function($q) {
                    $q->whereNull('valid_to')->orWhere('valid_to', '>=', Carbon::now());
                });
            } elseif (in_array('expiry_date', Schema::getColumnListing((new Reward)->getTable()))) {
                $query->where(function($q) {
                    $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', Carbon::now());
                });
            }

            // order default by cost (points) ascending
            if (in_array('cost_in_points', Schema::getColumnListing((new Reward)->getTable()))) {
                $query->orderBy('cost_in_points', 'asc');
            } elseif (in_array('points_to_redeem', Schema::getColumnListing((new Reward)->getTable()))) {
                $query->orderBy('points_to_redeem', 'asc');
            } else {
                $query->orderByDesc('created_at');
            }

            $rewards = $query->get();
        } catch (\Exception $e) {
            Log::error('Unable to load rewards: ' . $e->getMessage());
            $rewards = collect();
        }

        // 3) Determine banner URL (merchant may have a banner field or fallback image)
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

        // 4) Return view with compacted data
        return view('customer.rewards.index', [
            'rewards' => $rewards,
            'customerPoints' => (int)$customerPoints,
            'bannerUrl' => $bannerUrl,
        ]);
    }
    public function show(Request $request, $id)
    {
        $merchantId = session('current_merchant_id') ?? session('merchant_id');
        $customerId = session('customer_id') ?? null;

        // get customer points
        $customerPoints = 0;
        if ($customerId && $merchantId) {
            $rec = DB::table('merchant_customer')->where('merchant_id', $merchantId)->where('customer_id', $customerId)->first();
            $customerPoints = $rec->point_balance ?? 0;
        }

        $reward = null;
        $redemption = null;
        $isRedemption = false;

        // 1) try reward
        try {
            $reward = Reward::find($id);
        } catch (\Exception $e) {
            Log::warning('Reward lookup failed: '.$e->getMessage());
            $reward = null;
        }

        // 2) if reward not found, try redemption
        if (!$reward) {
            try {
                $redemption = Redemption::with('reward')->find($id);
                if ($redemption) {
                    $isRedemption = true;
                    // if redemption has reward relation, use that reward for display
                    $reward = $redemption->reward ?? null;
                }
            } catch (\Exception $e) {
                Log::warning('Redemption lookup failed: '.$e->getMessage());
            }
        }

        if (!$reward && !$redemption) {
            // not found — show 404 or redirect back with message
            return redirect()->route('customer.rewards')->withErrors(['notfound' => 'Reward not found.']);
        }

        // derive image source and defaults (same logic you used elsewhere)
        $imgDefault = asset('images/default_voucher.png');
        $rewardImg = $reward->image_url ?? null;
        if ($rewardImg) {
            if (filter_var($rewardImg, FILTER_VALIDATE_URL)) $imgSrc = $rewardImg;
            elseif (\Illuminate\Support\Str::startsWith($rewardImg, ['storage/','uploads/','images/','/'])) $imgSrc = asset(ltrim($rewardImg,'/'));
            else $imgSrc = asset('storage/' . ltrim($rewardImg,'/'));
        } else {
            // fallback by type
            $imgDefault = (isset($reward->type) && strtolower($reward->type) === 'gift') ? asset('images/default_gift.png') : asset('images/default_voucher.png');
            $imgSrc = $imgDefault;
        }

        // cost & claimable
        $cost = (int) ($reward->cost_in_points ?? $reward->points ?? 0);
        $claimable = ($customerPoints >= $cost);

        // If this is a redemption record, include redemption-specific data for show view
        $redemptionStatus = null;
        if ($isRedemption && $redemption) {
            // standardize status
            $redemptionStatus = strtolower($redemption->status ?? '');
            if (!$redemptionStatus) {
                if (!empty($redemption->used_at)) $redemptionStatus = 'used';
                elseif (!empty($redemption->valid_to) && Carbon::parse($redemption->valid_to)->lt(Carbon::now())) $redemptionStatus = 'expired';
                else $redemptionStatus = 'active';
            }
        }

        // pass data to view (reuse your existing show.blade without change)
        return view('customer.rewards.show', [
            'reward' => $reward,
            'imgSrc' => $imgSrc,
            'imgDefault' => $imgDefault,
            'customerPoints' => $customerPoints,
            'claimable' => $claimable,
            'cost' => $cost,
            'isRedemption' => $isRedemption,
            'redemption' => $redemption,
            'redemptionStatus' => $redemptionStatus,
        ]);
        
    }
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
