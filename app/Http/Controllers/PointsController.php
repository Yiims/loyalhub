<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Customer;

class PointsController extends Controller
{
    // Show the Add Points form
    public function showAddPoints()
    {
        $merchant_id = session('merchant_id');
        if (!$merchant_id) {
            return redirect('/merchant/login');
        }

        // optionally fetch point rule to show on page
        $pointRule = DB::table('point_rules')->where('merchant_id', $merchant_id)->first();

        return view('merchant.add_points', compact('pointRule'));
    }

    // AJAX endpoint: fetch customer info by phone (scoped to merchant)
    // returns the stored point_balance from merchant_customer
    public function fetchCustomer(Request $request)
    {
        $merchant_id = session('merchant_id');
        if (!$merchant_id) {
            return response()->json(['error' => 'Not authenticated as merchant'], 401);
        }

        $request->validate(['phone' => 'required|string']);

        $phone = $request->phone;

        // find customer by phone
        $customer = Customer::where('phone', $phone)->first();

        if (!$customer) {
            return response()->json(['found' => false], 404);
        }

        // check merchant_customer link and fetch stored balance
        $link = DB::table('merchant_customer')
            ->where('merchant_id', $merchant_id)
            ->where('customer_id', $customer->id)
            ->first();

        if (!$link) {
            return response()->json(['found' => false, 'message' => 'Customer not joined this merchant'], 403);
        }

        // use stored balance (fallback to 0)
        $balance = isset($link->point_balance) ? (int)$link->point_balance : 0;

        return response()->json([
            'found' => true,
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
            ],
            'balance' => $balance
        ]);
    }

    // Handle add points form submit — atomic insert + update of merchant_customer.point_balance
    public function store(Request $request)
    {
        $merchant_id = session('merchant_id');
        if (!$merchant_id) {
            return redirect('/merchant/login');
        }

        $request->validate([
            'phone' => 'required|string',
            'spending_amount' => 'required|numeric|min:0'
        ]);

        $phone = $request->phone;
        $spending = (float) $request->spending_amount;

        // find customer
        $customer = Customer::where('phone', $phone)->first();
        if (!$customer) {
            return back()->withErrors(['phone' => 'Customer not found. Please ask customer to sign up first.'])->withInput();
        }

        // ensure merchant_customer exists (do not create automatically)
        $link = DB::table('merchant_customer')
            ->where('merchant_id', $merchant_id)
            ->where('customer_id', $customer->id)
            ->first();

        if (!$link) {
            return back()->withErrors(['phone' => 'Customer has not joined this merchant. Ask them to register or join first.'])->withInput();
        }

        // get point rule
        $rule = DB::table('point_rules')->where('merchant_id', $merchant_id)->first();
        if (!$rule) {
            // default fallback
            $spending_min = 1.0;
            $points_per_unit = 1;
        } else {
            $spending_min = (float) $rule->spending_min;
            $points_per_unit = (int) $rule->points_per_unit;
        }

        // ---------- FIXED CALCULATION ----------
        // Desired behavior:
        // - points_per_unit = points per RM (per 1.00)
        // - spending_min = minimum spending threshold required before any points are awarded
        // If spending >= spending_min => points = floor(spending) * points_per_unit
        // Otherwise points = 0
        $points = 0;
        if ($spending >= $spending_min && $points_per_unit > 0) {
            $points = (int) floor($spending) * $points_per_unit;
        } else {
            $points = 0;
        }
        // ---------------------------------------

        // Do DB transaction: insert point_transactions and update merchant_customer.point_balance
        try {
            DB::transaction(function () use ($merchant_id, $customer, $spending, $points) {
                // insert transaction
                DB::table('point_transactions')->insert([
                    'merchant_id'     => $merchant_id,
                    'customer_id'     => $customer->id,
                    'points'          => $points,
                    'type'            => 'earn',
                    'reason'          => 'purchase',   // <-- NEW
                    'source'          => null,         // <-- keep BIGINT clean for IDs only
                    'spending_amount' => $spending,
                    'expiry_date'     => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);


                // update stored balance (increment by points)
                if ($points !== 0) {
                    DB::table('merchant_customer')
                        ->where('merchant_id', $merchant_id)
                        ->where('customer_id', $customer->id)
                        ->increment('point_balance', $points);
                }
            }, 5); // 5 attempts on deadlock
        } catch (\Exception $e) {
            Log::error('Error assigning points: '.$e->getMessage());
            return back()->withErrors(['general' => 'Failed to assign points: ' . $e->getMessage()])->withInput();
        }

        $message = $points > 0
            ? "Assigned {$points} points to {$customer->name}."
            : "No points earned for RM {$spending}.";
        // After inserting the earn transaction and before redirect:
try {
    $settings = DB::table('referral_settings')->where('merchant_id',$merchant_id)->first();
    if (($settings->trigger ?? null) === 'on_first_purchase') {
        // Is this the first earn transaction for this customer?
        $earnCount = DB::table('point_transactions')
            ->where('merchant_id',$merchant_id)
            ->where('customer_id',$customer->id)
            ->where('type','earn')
            ->count();

        if ($earnCount === 1) {
            $ref = DB::table('referrals')
                ->where('merchant_id',$merchant_id)
                ->where('referee_id',$customer->id)
                ->first();

            // Only proceed if exists, not self-referral, and referrer not yet awarded
            if ($ref && $ref->referrer_id && !$ref->referrer_awarded_at) {
                // Award REFERRER only (not referee) on first purchase
                if (($settings->referrer_reward_type ?? 'points') === 'points' && ($settings->referrer_points ?? 0) > 0) {
                    DB::table('point_transactions')->insert([
                        'merchant_id'     => $merchant_id,
                        'customer_id'     => $ref->referrer_id,
                        'points'          => (int)$settings->referrer_points,
                        'type'            => 'earn',
                        'reason'          => 'referral_referrer',
                        'source'          => null,
                        'spending_amount' => 0,
                        'expiry_date'     => null,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                    DB::table('merchant_customer')
                        ->where('merchant_id',$merchant_id)
                        ->where('customer_id',$ref->referrer_id)
                        ->increment('point_balance',(int)$settings->referrer_points);
                } elseif (($settings->referrer_reward_type ?? 'points') === 'reward' && $settings->referrer_reward_id) {
                    DB::table('redemptions')->insert([
                        'merchant_id' => $merchant_id,
                        'customer_id' => $ref->referrer_id,
                        'reward_id'   => $settings->referrer_reward_id,
                        'status'      => 'active',
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }

                // Mark referrer awarded; set completed if referee already awarded (or if policy says so)
                DB::table('referrals')->where('id',$ref->id)->update([
                    'referrer_awarded_at' => now(),
                    'status'              => 'completed',
                    'completed_at'        => now(),
                    'updated_at'          => now(),
                ]);
            }
        }
    }
} catch (\Exception $e) {
    Log::warning('Referral first-purchase award error: '.$e->getMessage());
}



        return redirect()->route('merchant.addpoints')->with('success', $message);
    }

}
