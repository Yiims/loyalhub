<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Merchant;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log; // <-- added
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    // Show the Select Merchant Page
    public function showSelectMerchant()
{
    $customer_id = session('customer_id');
    // if (!$customer_id) return redirect()->route('customer.login');

    // Only list merchants where user_role = 'merchant'
    $merchants = Merchant::where('user_role', 'merchant')
        ->orderBy('name')
        ->get();

    // Consume flag from OTP verification
    $isNewCustomer = session()->pull('after_verification', false);

    // (optional) banner from previously selected merchant
    $currentMerchantId = session('current_merchant_id') ?? session('merchant_id');
    $bannerUrl = $this->getBannerUrl($currentMerchantId);
    
    // Capture referral context from session (preferred) or URL fallback
    if (session()->has('referral')) {
        // already captured during sendOtp
    } elseif (request()->has('m') && request()->has('ref')) {
        session()->put('referral', [
            'merchant_id'     => (int) request('m'),
            'referrer_phone'  => request('ref'),
        ]);
    }


    return view('customer.select_merchant', compact('merchants', 'isNewCustomer', 'bannerUrl'));
}


    // Store selected merchant & link customer to merchant
    public function selectMerchant(Request $request)
{
    $request->validate([
        'merchant_id' => 'required|integer|exists:merchants,id'
    ]);

    $merchant_id = (int) $request->merchant_id;
    $customer_id = session('customer_id');
    if (!$customer_id) {
           return redirect()->route('customer.login');
         }
    // 1) Detect FIRST-TIME join BEFORE upsert
    $alreadyLinked = DB::table('merchant_customer')
        ->where('merchant_id', $merchant_id)
        ->where('customer_id', $customer_id)
        ->exists();

    // 2) Link (create or update)
    DB::table('merchant_customer')->updateOrInsert(
        ['merchant_id' => $merchant_id, 'customer_id' => $customer_id],
        [
            'join_date'  => now()->toDateString(),
            'status'     => 'active',
            'updated_at' => now(),
            'created_at' => now()
        ]
    );

    // 3) Set session current merchant
    session()->put('current_merchant_id', $merchant_id);

    // 4) Referral handling — ONLY for first time joining THIS merchant
    if (!$alreadyLinked) {
    $this->handleReferralOnJoin($merchant_id, $customer_id);
}
    return redirect()->route('customer.home');
    // Referral is single-use — clear it
session()->forget('referral');

}

    /**
     * Handle new-customer modal submission
     */
    public function registerAndSelectMerchant(Request $request)
    {
        $data = $request->validate([
            'email'      => 'nullable|email',
            'name'       => 'required|string|max:255',
            'phone'      => 'required|string|max:40',
            'gender'     => 'nullable|string|in:male,female,other',
            'birthdate'  => 'nullable|date',
            'merchant_id'=> 'nullable|integer|exists:merchants,id',
        ]);

        $email = $data['email'] ?? session('email');
        if (! $email) {
            return back()->withErrors(['email' => 'Email is required.']);
        }

        $customer = Customer::updateOrCreate(
            ['email' => $email],
            [
                'name'       => $data['name'],
                'phone'      => $data['phone'],
                'gender'     => $data['gender'] ?? null,
                'birthdate'  => $data['birthdate'] ?? null,
                'is_verified'=> true,
            ]
        );

        session()->put('customer_id', $customer->id);

        // Clear flags so modal doesn't reappear
        session()->forget('pre_existing_customer');
        session()->forget('after_verification');
        session()->forget('email');

        $merchantId = $data['merchant_id'] ?? null;
        if ($merchantId) {
            DB::table('merchant_customer')->updateOrInsert(
                [
                    'merchant_id' => $merchantId,
                    'customer_id' => $customer->id
                ],
                [
                    'join_date'  => now()->toDateString(),
                    'status'     => 'active',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            session()->put('current_merchant_id', $merchantId);

            // ✅ HANDLE REFERRAL HERE (FIX)
            $this->handleReferralOnJoin($merchantId, $customer->id);

            return redirect()->route('customer.home');
        }


        return redirect()->route('customer.selectMerchant');
    }

    // show profile
    public function showProfile()
    {
        $customerId = session('customer_id');
        if (! $customerId) return redirect()->route('customer.login');

        $customer = Customer::findOrFail($customerId);

        // pull points from merchant_customer (scoped)
        $merchantId = session('current_merchant_id') ?? session('merchant_id');
        $customerPoints = 0;
        if ($merchantId) {
            try {
                $link = DB::table('merchant_customer')
                    ->where('merchant_id', $merchantId)
                    ->where('customer_id', $customerId)
                    ->first();
                if ($link && isset($link->point_balance)) {
                    $customerPoints = (int)$link->point_balance;
                }
            } catch (\Exception $e) {
                Log::warning('Failed to fetch point_balance: '.$e->getMessage());
            }
        }

        // banner from portal_settings (scoped) with fallback
        $bannerUrl = $this->getBannerUrl($merchantId);

        return view('customer.profile', compact('customer','customerPoints','bannerUrl'));
    }

    // update profile
    public function updateProfile(Request $r)
    {
        $customerId = session('customer_id');
        if (! $customerId) return redirect()->route('customer.login');

        $r->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:40',
            'gender' => 'nullable|in:male,female,other',
            'birthdate' => 'nullable|date',
        ]);

        $customer = Customer::findOrFail($customerId);

        // do not allow changing birthdate if already set
        if (!empty($customer->birthdate)) {
            $r->merge(['birthdate' => $customer->birthdate]);
        }

        $customer->name = $r->name;
        $customer->phone = $r->phone;
        $customer->gender = $r->gender;
        if (empty($customer->birthdate) && $r->birthdate) {
            $customer->birthdate = $r->birthdate;
        }
        $customer->save();

        return redirect()->route('customer.profile')->with('success','Profile updated.');
    }

    // Show list (paginated) - merchant customers
    public function index(Merchant $merchant, Request $request)
    {
        $perPage = 20;
        $q = $request->query('q');

        $query = $merchant->customers()->orderBy('created_at','desc');

        if ($q) {
            $query->where('phone', 'like', "%{$q}%");
        }

        $customers = $query->paginate($perPage)->withQueryString();

        return view('merchant.customers.index', compact('merchant','customers'));
    }

    public function store(Request $request, Merchant $merchant)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:40',
            'email' => 'required|email',
            'gender' => ['nullable', Rule::in(['male','female','other'])],
            'birthdate' => 'nullable|date',
        ]);

        $customer = Customer::firstOrCreate(
            ['email' => $data['email']],
            [
                'name' => $data['name'],
                'phone' => $data['phone'],
                'gender' => $data['gender'] ?? null,
                'birthdate' => $data['birthdate'] ?? null,
                'is_verified' => true,
            ]
        );

        $customer->fill([
            'name' => $data['name'],
            'phone' => $data['phone']
        ]);
        if (!empty($data['gender'])) $customer->gender = $data['gender'];
        if (!empty($data['birthdate']) && empty($customer->birthdate)) {
            $customer->birthdate = $data['birthdate'];
        }
        $customer->save();

        if (! $merchant->customers()->where('customers.id', $customer->id)->exists()) {
            $merchant->customers()->attach($customer->id, [
                'join_date' => now()->toDateString(),
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

        return redirect()->route('merchant.customers.index', $merchant->id)
                         ->with('success','Customer added.');
    }

    public function show(Merchant $merchant, Customer $customer)
    {
        $belongs = $merchant->customers()->where('customers.id', $customer->id)->exists();
        if (! $belongs) abort(404);

        return view('merchant.customers.show', compact('merchant','customer'));
    }

    public function destroy(Merchant $merchant, Customer $customer)
    {
        $belongs = $merchant->customers()->where('customers.id', $customer->id)->exists();
        if (! $belongs) abort(404);

        $merchant->customers()->detach($customer->id);

        return redirect()->route('merchant.customers.index', $merchant->id)
                         ->with('success','Customer removed from this merchant.');
    }

    /* -----------------------------
       Helpers
    ------------------------------*/
    private function getBannerUrl($merchantId): string
    {
        try {
            if ($merchantId) {
                $raw = DB::table('portal_settings')
                    ->where('merchant_id', $merchantId)
                    ->value('banner_image_url'); // e.g. storage/portal/5/banner.jpg or full URL

                if ($raw) {
                    return $this->resolveImageUrl($raw) ?? asset('images/default_banner.jpg');
                }
            }
        } catch (\Exception $e) {
            Log::warning('getBannerUrl error: '.$e->getMessage());
        }
        return asset('images/default_banner.jpg');
    }

    private function resolveImageUrl(?string $path): ?string
    {
        if (!$path) return null;
        if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
            return $path; // already absolute url
        }
        return asset(ltrim($path, '/')); // local path
    }
    private function awardReferral(int $merchantId, int $referrerId, int $refereeId, $settings): void
{
    // Award REFERRER
    if (($settings->referrer_reward_type ?? 'points') === 'points' && ($settings->referrer_points ?? 0) > 0) {
        // increment points & log transaction
        DB::table('point_transactions')->insert([
            'merchant_id'     => $merchantId,
            'customer_id'     => $referrerId,             // or $refereeId
            'points'          => (int)$settings->referrer_points, // or referee_points
            'type'            => 'earn',
            'reason'          => 'referral_referrer',     // or 'referral_referee'
            'source'          => null,                    // BIGINT stays null for earn
            'spending_amount' => 0,
            'expiry_date'     => null,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        DB::table('merchant_customer')
            ->where('merchant_id',$merchantId)->where('customer_id',$referrerId)
            ->increment('point_balance', (int)$settings->referrer_points);
    } elseif (($settings->referrer_reward_type ?? 'points') === 'reward' && $settings->referrer_reward_id) {
        // issue reward (create redemption)
        DB::table('redemptions')->insert([
            'merchant_id' => $merchantId,
            'customer_id' => $referrerId,
            'reward_id'   => $settings->referrer_reward_id,
            'status'      => 'active',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    // Award REFEREE
    if (($settings->referee_reward_type ?? 'points') === 'points' && ($settings->referee_points ?? 0) > 0) {
        DB::table('point_transactions')->insert([
            'merchant_id'     => $merchantId,
            'customer_id'     => $refereeId,             // or $refereeId
            'points'          => (int)$settings->referee_points, // or referee_points
            'type'            => 'earn',
            'reason'          => 'referral_referee',     // or 'referral_referee'
            'source'          => null,                    // BIGINT stays null for earn
            'spending_amount' => 0,
            'expiry_date'     => null,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        DB::table('merchant_customer')
            ->where('merchant_id',$merchantId)->where('customer_id',$refereeId)
            ->increment('point_balance', (int)$settings->referee_points);
    } elseif (($settings->referee_reward_type ?? 'points') === 'reward' && $settings->referee_reward_id) {
        DB::table('redemptions')->insert([
            'merchant_id' => $merchantId,
            'customer_id' => $refereeId,
            'reward_id'   => $settings->referee_reward_id,
            'status'      => 'active',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    // mark referral completed if not already
    DB::table('referrals')
        ->where('merchant_id',$merchantId)
        ->where('referee_id',$refereeId)
        ->update(['status'=>'completed','completed_at'=>now(),'updated_at'=>now()]);
}
/**
 * Award the REFEREE immediately on join for trigger=on_first_purchase.
 * - For points: insert point_transaction (type=earn, reason=referral_referee) and increment pivot balance.
 * - For reward: insert a redemption.
 * - Mark referee_awarded_at; keep status pending for referrer award on first purchase.
 */
private function awardRefereeOnJoin(int $merchantId, int $refereeId, $settings, $refRow): void
{
    DB::transaction(function () use ($merchantId, $refereeId, $settings, $refRow) {
        // Lock referral row to avoid double-award if multiple requests
        $locked = DB::table('referrals')->where('id', $refRow->id)->lockForUpdate()->first();
        if (!$locked || $locked->referee_awarded_at) {
            return; // already awarded
        }

        $type = $settings->referee_reward_type ?? 'points';

        if ($type === 'points' && (int)($settings->referee_points ?? 0) > 0) {
            DB::table('point_transactions')->insert([
                'merchant_id'     => $merchantId,
                'customer_id'     => $refereeId,
                'points'          => (int) $settings->referee_points,
                'type'            => 'earn',
                'reason'          => 'referral_referee', // keep source BIGINT-friendly (set to null)
                'source'          => null,
                'spending_amount' => 0,
                'expiry_date'     => null,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            DB::table('merchant_customer')
                ->where('merchant_id', $merchantId)
                ->where('customer_id', $refereeId)
                ->increment('point_balance', (int) $settings->referee_points);

        } elseif ($type === 'reward' && !empty($settings->referee_reward_id)) {
            DB::table('redemptions')->insert([
                'merchant_id' => $merchantId,
                'customer_id' => $refereeId,
                'reward_id'   => (int) $settings->referee_reward_id,
                'status'      => 'active',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        // Mark referee as awarded; keep status pending for referrer first-purchase award
        DB::table('referrals')->where('id', $refRow->id)->update([
            'referee_awarded_at' => now(),
            'updated_at'         => now(),
        ]);
    });
}
/**
 * Handle referral creation & awards when a customer joins a merchant.
 */
private function handleReferralOnJoin(int $merchantId, int $customerId): void
{
    if (!session()->has('referral')) return;

    $referral = session('referral');

    // Ensure merchant matches referral
    if ((int)$referral['merchant_id'] !== (int)$merchantId) {
        session()->forget('referral');
        return;
    }

    $referrerPhone = $referral['referrer_phone'] ?? null;
    if (!$referrerPhone) {
        session()->forget('referral');
        return;
    }

    $referrer = DB::table('customers')->where('phone', $referrerPhone)->first();

    // prevent self-referral
    if (!$referrer || (int)$referrer->id === (int)$customerId) {
        session()->forget('referral');
        return;
    }

    // referrer must have joined merchant
    $refJoined = DB::table('merchant_customer')
        ->where('merchant_id', $merchantId)
        ->where('customer_id', $referrer->id)
        ->exists();

    if (!$refJoined) {
        session()->forget('referral');
        return;
    }

    $settings = DB::table('referral_settings')->where('merchant_id', $merchantId)->first();
    $trigger  = $settings->trigger ?? 'on_join';

    // create or update referral
    DB::table('referrals')->updateOrInsert(
        [
            'merchant_id' => $merchantId,
            'referee_id'  => $customerId,
        ],
        [
            'referrer_id'  => $referrer->id,
            'status'       => $trigger === 'on_join' ? 'completed' : 'pending',
            'trigger'      => $trigger,
            'completed_at' => $trigger === 'on_join' ? now() : null,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]
    );

    $refRow = DB::table('referrals')
        ->where('merchant_id', $merchantId)
        ->where('referee_id', $customerId)
        ->first();

    if ($trigger === 'on_join') {
        $this->awardReferral($merchantId, $referrer->id, $customerId, $settings);
    } elseif ($trigger === 'on_first_purchase') {
        $this->awardRefereeOnJoin($merchantId, $customerId, $settings, $refRow);
    }

    // clear referral after use
    session()->forget('referral');
}

}
