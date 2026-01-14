<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Redemption;
use Illuminate\Support\Str;
use Carbon\Carbon;

class RedemptionController extends Controller
{
    /**
     * Customer redeems a reward.
     * Expects: reward_id (POST)
     */
    public function redeem(Request $r)
    {
        $customer_id = session('customer_id');
        $merchant_id = session('current_merchant_id');

        if (!$customer_id) {
            return redirect()->route('customer.login')->withErrors(['Please login to redeem.']);
        }
        if (!$merchant_id) {
            return redirect()->route('customer.selectMerchant.form')->withErrors(['Please select a merchant first.']);
        }

        $r->validate([
            'reward_id' => 'required|integer|exists:rewards,id'
        ]);

        $reward_id = (int) $r->input('reward_id');

        // Load reward and ensure it's for this merchant
        $reward = DB::table('rewards')
            ->where('id', $reward_id)
            ->where('merchant_id', $merchant_id)
            ->first();

        if (!$reward) {
            return back()->withErrors(['redeem' => 'Reward not found for this merchant.']);
        }

        // Ensure reward is active (if you have is_active column)
        if (isset($reward->is_active) && !$reward->is_active) {
            return back()->withErrors(['redeem' => 'This reward is not active.']);
        }

        // Ensure reward not expired (support both valid_to or expiry_date column names)
        $now = Carbon::now();
        if (!empty($reward->valid_to)) {
            if ($now->greaterThan(Carbon::parse($reward->valid_to))) {
                return back()->withErrors(['redeem' => 'This reward has expired.']);
            }
        } elseif (!empty($reward->expiry_date)) {
            if ($now->greaterThan(Carbon::parse($reward->expiry_date))) {
                return back()->withErrors(['redeem' => 'This reward has expired.']);
            }
        }

        // 1) If single_redemption, ensure customer hasn't redeemed before
        if (!empty($reward->single_redemption)) {
            $already = DB::table('redemptions')
                ->where('merchant_id', $merchant_id)
                ->where('customer_id', $customer_id)
                ->where('reward_id', $reward_id)
                ->whereIn('status', ['active', 'used'])
                ->exists();

            if ($already) {
                return back()->withErrors(['redeem' => 'This reward can only be redeemed once per customer.']);
            }
        }

        $cost = (int) ($reward->cost_in_points ?? 0);

        // 3) Perform redemption inside transaction (insert redemption, insert redeem tx, decrement balance)
        try {
            $result = DB::transaction(function () use ($merchant_id, $customer_id, $reward, $cost, $reward_id) {

                // Re-check balance inside transaction and lock row for update
                $mcQuery = DB::table('merchant_customer')
                    ->where('merchant_id', $merchant_id)
                    ->where('customer_id', $customer_id);

                // Attempt to read with lock (MySQL InnoDB)
                $mcRecord = $mcQuery->lockForUpdate()->first();

                $balance = $mcRecord->point_balance ?? 0;

                if ((int)$balance < $cost) {
                    // throw an exception to rollback and handle gracefully
                    throw new \RuntimeException('Insufficient points');
                }

                // Generate a unique 6-digit validation code (try up to N times)
                $attempts = 0;
                $validationCode = null;
                while ($attempts < 6) {
                    $attempts++;
                    $candidate = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $exists = DB::table('redemptions')
                        ->where('merchant_id', $merchant_id)
                        ->where('validation_code', $candidate)
                        ->exists();
                    if (!$exists) {
                        $validationCode = $candidate;
                        break;
                    }
                }
                if (!$validationCode) {
                    // fallback: prefix timestamp
                    $validationCode = str_pad((int)(microtime(true) * 1000 % 1000000), 6, '0', STR_PAD_LEFT);
                }

                // Insert redemption (use column names exactly as in your table)
                $redemptionId = DB::table('redemptions')->insertGetId([
                    'merchant_id'     => $merchant_id,
                    'customer_id'     => $customer_id,
                    'reward_id'       => $reward_id,
                    'status'          => 'active',              // active until validated
                    'validation_code' => $validationCode,
                    'redeemed_at'     => Carbon::now(),
                    // store expiry snapshot on redemption if available (support common names)
                    'expiry_date'     => $reward->valid_to ?? $reward->expiry_date ?? null,
                    'created_at'      => Carbon::now(),
                    'updated_at'      => Carbon::now(),
                ]);

                // Insert point transaction (negative points for redemption)
                DB::table('point_transactions')->insert([
                    'merchant_id'    => $merchant_id,
                    'customer_id'    => $customer_id,
                    'points'         => -abs($cost),   // store negative to indicate deduction
                    'type'           => 'redeem',
                    'reason'          => 'redeem',
                    'source'         => $reward->id,
                    'spending_amount'=> null,
                    'created_at'     => Carbon::now(),
                    'updated_at'     => Carbon::now(),
                ]);

                // Decrement stored balance (safe because we locked the row)
                DB::table('merchant_customer')
                    ->where('merchant_id', $merchant_id)
                    ->where('customer_id', $customer_id)
                    ->decrement('point_balance', $cost);

                return [
                    'redemption_id' => $redemptionId,
                    'validation_code' => $validationCode,
                ];
            }, 5); // 5 attempts for deadlock retry

        } catch (\Throwable $e) {
            Log::error('Redemption failed for merchant '.$merchant_id.' customer '.$customer_id.' reward '.$reward_id.': '.$e->getMessage());
            // specific insufficient points message
            if ($e instanceof \RuntimeException && $e->getMessage() === 'Insufficient points') {
                return back()->withErrors(['redeem' => 'You do not have enough points to redeem this reward.']);
            }
            return back()->withErrors(['redeem' => 'Failed to redeem reward. Please try again later.']);
        }

        // success - redirect to "my rewards" page with the validation code so user can show it to merchant
        return redirect()->route('customer.myrewards')->with([
            'success' => 'Reward redeemed. Show the validation code at the merchant.',
            'validation_code' => $result['validation_code'] ?? null,
        ]);
    }

    /**
     * Show redeemed reward details (redeem page).
     *
     * This returns: redemption (+ reward relation), imgSrc, imgDefault, status, expiry, cost, customerPoints
     */
    public function showRedeem($id)
    {
        $redemption = Redemption::with('reward')->find($id);

        if (!$redemption) {
            return redirect()->route('customer.myrewards')->withErrors('Redemption not found.');
        }

        // check belongs to current customer and merchant if you enforce authorization:
        $customerId = session('customer_id');
        if (!$customerId || $redemption->customer_id != $customerId) {
            return redirect()->route('customer.myrewards')->withErrors('Unauthorized.');
        }

        $reward = $redemption->reward;

        // determine default image by reward type
        $imgDefault = asset('images/default_voucher.png');
        if ($reward && !empty($reward->type) && strtolower($reward->type) === 'gift') {
            $imgDefault = asset('images/default_gift.png');
        }

        // compute imgSrc (prefer reward image if available)
        $imgSrc = $imgDefault;
        if ($reward) {
            if (!empty($reward->image_url)) {
                $imgSrc = filter_var($reward->image_url, FILTER_VALIDATE_URL) ? $reward->image_url : asset(ltrim($reward->image_url,'/'));
            } elseif (!empty($redemption->reward_image_url)) {
                // fallback: if redemption snapshot stored image url
                $imgSrc = filter_var($redemption->reward_image_url, FILTER_VALIDATE_URL) ? $redemption->reward_image_url : asset(ltrim($redemption->reward_image_url,'/'));
            }
        } elseif (!empty($redemption->reward_image_url)) {
            $imgSrc = filter_var($redemption->reward_image_url, FILTER_VALIDATE_URL) ? $redemption->reward_image_url : asset(ltrim($redemption->reward_image_url,'/'));
        }

        // compute status; prioritize status column, then used_at
        $status = strtolower($redemption->status ?? '');
        if (!$status) {
            if (!empty($redemption->used_at)) {
                $status = 'used';
            } else {
                $status = 'active';
            }
        }

        // determine expiry: prefer redemption snapshot columns then reward columns
        $expiry = $redemption->valid_to ?? $redemption->expiry_date ?? null;
        if (empty($expiry) && $reward) {
            $expiry = $reward->valid_to ?? $reward->expiry_date ?? null;
        }

        // cost (points)
        $cost = $reward->cost_in_points ?? $reward->points_to_redeem ?? $reward->points ?? 0;

        // fetch customer points from merchant_customer table (if session contains merchant)
        $customerPoints = 0;
        $merchantId = session('current_merchant_id');
        if ($customerId && $merchantId) {
            $mc = DB::table('merchant_customer')
                ->where('merchant_id', $merchantId)
                ->where('customer_id', $customerId)
                ->first();
            if ($mc && isset($mc->point_balance)) {
                $customerPoints = (int)$mc->point_balance;
            }
        }

        return view('customer.redeem', [
            'redemption' => $redemption,
            'reward' => $reward,
            'imgSrc' => $imgSrc,
            'imgDefault' => $imgDefault,
            'status' => $status,
            'expiry' => $expiry,
            'cost' => (int)$cost,
            'customerPoints' => (int)$customerPoints,
        ]);
    }

    /**
     * Use now action: show code (generate if missing) and set status to pending.
     * Returns JSON for AJAX or redirect+flash for normal requests.
     */
    /**
 * Use now action: generate a validation code (if missing) and return it to the client.
 * IMPORTANT: do NOT update the `status` column in the database (frontend will show "Pending" only).
 */
public function useNow(Request $request, $id)
{
    try {
        $redemption = Redemption::with('reward')->findOrFail($id);

        $customerId = session('customer_id');
        if (!$customerId || $redemption->customer_id != $customerId) {
            return redirect()->route('customer.myrewards')->withErrors('Unauthorized.');
        }

        // If already used, don't let them use again.
        if (strtolower($redemption->status) === 'used' || !empty($redemption->used_at)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'This reward has already been used.'], 400);
            }
            return back()->with('error', 'This reward has already been used.');
        }

        // If expired (check redemption expiry_date first, then reward)
        $now = Carbon::now();
        $expiry = $redemption->expiry_date ?? $redemption->valid_to ?? null;
        if (empty($expiry) && $redemption->reward) {
            $expiry = $redemption->reward->valid_to ?? $redemption->reward->expiry_date ?? null;
        }
        if (!empty($expiry) && Carbon::parse($expiry)->lt($now)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'This reward is expired.'], 400);
            }
            return back()->with('error', 'This reward is expired.');
        }

        // generate validation_code if not exists (unique attempt)
        if (empty($redemption->validation_code)) {
            $attempts = 0;
            $candidate = null;
            do {
                $candidate = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $exists = DB::table('redemptions')->where('validation_code', $candidate)->exists();
                $attempts++;
            } while ($exists && $attempts < 6);

            if ($exists) {
                // fallback to a longer readable code if can't find unique 6-digit
                $candidate = Str::upper(Str::random(10));
            }

            // Save only the validation_code (do NOT touch status)
            $redemption->validation_code = $candidate;
            $redemption->updated_at = Carbon::now();
            $redemption->save(); // only validation_code & updated_at changed
        }

        // Do NOT change $redemption->status here (frontend will display 'Pending')

        // If AJAX request return JSON so frontend can open modal immediately
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'validation_code' => $redemption->validation_code,
                'display_status' => 'pending' // instruct frontend to display pending label
            ]);
        }

        // Normal (non-AJAX) flow: redirect back with flash so blade can show modal
        return back()->with('redeem_code', $redemption->validation_code)
                     ->with('redeem_status', 'pending');

    } catch (\Throwable $e) {
        Log::error('Redeem useNow error: '.$e->getMessage());
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'error' => 'Unable to process redeem request.'], 500);
        }
        return back()->withErrors('Unable to process redeem request.');
    }
}

}
