<?php
namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Announcement;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        // ---------------- determine merchant id ----------------
        // Use the same session key you set when customer selected merchant.
        // I use 'current_merchant_id' because that's what other code referred to.
        $merchantId = session('current_merchant_id') ?? session('merchant_id');

        // If merchant id is provided in request (rare), respect it and optionally store it
        if (!$merchantId && $request->filled('merchant_id')) {
            $merchantId = (int) $request->input('merchant_id');
            // Optionally persist selection:
            session(['current_merchant_id' => $merchantId]);
        }

        // ---------------- load announcements as before ----------------
        if (!$merchantId) {
            $announcements = collect();
        } else {
            $announcements = Announcement::where('merchant_id', $merchantId)
                ->where('is_active', true)
                ->where(function($q) {
                    $q->whereNull('published_at')
                      ->orWhere('published_at', '<=', Carbon::now());
                })
                ->orderBy('sort_order', 'asc')
                ->orderByDesc('published_at')
                ->get();
        }

        // ---------------- load customer profile from DB ----------------
        $customer = null;
        $customerId = session('customer_id');

        if ($customerId) {
            // Try to use Eloquent Customer model if exists
            if (class_exists(\App\Models\Customer::class)) {
                $customerModel = Customer::find($customerId);
                if ($customerModel) {
                    // Build a view-friendly object with required fields
                    $customer = (object)[
                        'id' => $customerModel->id,
                        'name' => $customerModel->name ?? ($customerModel->email ?? 'Customer'),
                        'phone' => $customerModel->phone ?? ($customerModel->mobile ?? ''),
                        'avatar' => $customerModel->avatar ?? null,
                        'gender' => $customerModel->gender ?? null,
                        // member_label: you can store this on merchant_customer or compute default
                        'member_label' => $this->resolveMemberLabel($customerModel->id, $merchantId),
                        // rewards_count: count of redeemed rewards (adjust to your schema)
                        'rewards_count' => $this->getRewardsCount($customerModel->id, $merchantId),
                        // points: read from merchant_customer point_balance (if exists)
                        'points' => $this->getPointBalance($customerModel->id, $merchantId),
                    ];
                }
            } else {
                // If you do not have a Customer model, fallback to raw query
                $row = DB::table('customers')->where('id', $customerId)->first();
                if ($row) {
                    $customer = (object)[
                        'id' => $row->id,
                        'name' => $row->name ?? ($row->email ?? 'Customer'),
                        'phone' => $row->phone ?? '',
                        'avatar' => $row->avatar ?? null,
                        'gender' => $row->gender ?? null,
                        'member_label' => $this->resolveMemberLabel($row->id, $merchantId),
                        'rewards_count' => $this->getRewardsCount($row->id, $merchantId),
                        'points' => $this->getPointBalance($row->id, $merchantId),
                    ];
                }
            }
        }

        // If still no customer (not logged in), you can redirect to login or show default
        if (!$customer) {
            // Option A: redirect to login (recommended)
            return redirect()->route('customer.login');

            // Option B: keep showing page but with placeholders (like before)
            // $customer = (object)[
            //     'name' => 'Guest',
            //     'phone' => '',
            //     'avatar' => null,
            //     'gender' => null,
            //     'member_label' => 'Member',
            //     'rewards_count' => 0,
            //     'points' => 0
            // ];
        }

        return view('customer.home', compact('customer','announcements'));
    }

    /**
     * Helper to get customer's point balance for a merchant.
     */
    protected function getPointBalance($customerId, $merchantId)
    {
        if (!$customerId || !$merchantId) return 0;

        // try common table names/columns
        $table = null;
        if (Schema::hasTable('merchant_customer')) {
            $table = 'merchant_customer';
        } elseif (Schema::hasTable('merchant_customers')) {
            $table = 'merchant_customers';
        }

        if ($table) {
            $row = DB::table($table)
                ->where('merchant_id', $merchantId)
                ->where('customer_id', $customerId)
                ->first();

            if ($row) {
                // prefer point_balance but try other possible column names
                foreach (['point_balance','points_balance','balance','points'] as $col) {
                    if (isset($row->$col)) {
                        return (int) $row->$col;
                    }
                }
            }
        }

        return 0;
    }

    /**
     * Helper to compute how many rewards the customer has (redeemed).
     * Adjust query to your redemption table/column names.
     */
    protected function getRewardsCount($customerId, $merchantId)
{
    if (!$customerId || !$merchantId) return 0;
    if (!\Illuminate\Support\Facades\Schema::hasTable('redemptions')) return 0;

    $hasStatus     = \Illuminate\Support\Facades\Schema::hasColumn('redemptions', 'status');
    $hasUsedAt     = \Illuminate\Support\Facades\Schema::hasColumn('redemptions', 'used_at');
    $hasRedeemedAt = \Illuminate\Support\Facades\Schema::hasColumn('redemptions', 'redeemed_at');
    $hasExpiryDate = \Illuminate\Support\Facades\Schema::hasColumn('redemptions', 'expiry_date');

    // 1) If a status column exists, trust it
    if ($hasStatus) {
        return (int) \Illuminate\Support\Facades\DB::table('redemptions')
            ->where('merchant_id', $merchantId)
            ->where('customer_id', $customerId)
            ->where('status', 'active')
            ->count();
    }

    // 2) If we can infer activity from timestamps + expiry
    $q = \Illuminate\Support\Facades\DB::table('redemptions')
        ->where('merchant_id', $merchantId)
        ->where('customer_id', $customerId);

    // unused = no used_at/redeemed_at
    if ($hasUsedAt) {
        $q->whereNull('used_at');
    } elseif ($hasRedeemedAt) {
        $q->whereNull('redeemed_at');
    }

    // not expired = expiry_date null OR >= today
    if ($hasExpiryDate) {
        $q->where(function($qq){
            $qq->whereNull('expiry_date')
               ->orWhere('expiry_date', '>=', \Carbon\Carbon::today());
        });
        return (int) $q->count();
    }

    // 3) If redemptions has no expiry_date but rewards table has valid_to, join to check validity
    if (\Illuminate\Support\Facades\Schema::hasTable('rewards') &&
        \Illuminate\Support\Facades\Schema::hasColumn('rewards','valid_to')) {

        $q = \Illuminate\Support\Facades\DB::table('redemptions as r')
            ->join('rewards as rw', 'rw.id', '=', 'r.reward_id')
            ->where('r.merchant_id', $merchantId)
            ->where('r.customer_id', $customerId);

        if ($hasUsedAt) {
            $q->whereNull('r.used_at');
        } elseif ($hasRedeemedAt) {
            $q->whereNull('r.redeemed_at');
        }

        $q->where(function($qq){
            $qq->whereNull('rw.valid_to')
               ->orWhere('rw.valid_to', '>=', \Carbon\Carbon::today());
        });

        return (int) $q->count();
    }

    // 4) Fallback: we can't infer "active" reliably -> 0
    return 0;
}

    /**
     * Resolve member label (one-liner: could read from merchant_customer or default)
     */
    protected function resolveMemberLabel($customerId, $merchantId)
    {
        if (!$customerId || !$merchantId) return 'Member';

        $table = Schema::hasTable('merchant_customer') ? 'merchant_customer' : ( Schema::hasTable('merchant_customers') ? 'merchant_customers' : null );

        if ($table) {
            $row = DB::table($table)
                ->where('merchant_id', $merchantId)
                ->where('customer_id', $customerId)
                ->first();

            if ($row) {
                // if you have a column such as membership_tier or label, use it
                foreach (['member_label','membership_tier','tier','label'] as $col) {
                    if (isset($row->$col) && !empty($row->$col)) {
                        return $row->$col;
                    }
                }
            }
        }

        return 'Member';
    }
}
