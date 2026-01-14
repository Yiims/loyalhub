<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MerchantAdminController extends Controller
{
    public function index(Request $request)
    {
        // Simple search by name/email/phone/industry
        $q = trim((string)$request->get('q', ''));

        $merchants = DB::table('merchants')
            ->when($q !== '', function($query) use ($q) {
                $query->where(function($x) use ($q){
                    $x->where('name', 'like', "%{$q}%")
                      ->orWhere('email', 'like', "%{$q}%")
                      ->orWhere('phone', 'like', "%{$q}%")
                      ->orWhere('industry', 'like', "%{$q}%");
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.merchants.index', compact('merchants', 'q'));
    }

    public function show($merchantId)
    {
        $merchant = DB::table('merchants')->where('id', $merchantId)->first();
        if (!$merchant) abort(404);

        // Optional: basic stats
        $customersCount = DB::table('merchant_customer')->where('merchant_id', $merchantId)->count();
        $rewardsCount   = DB::table('rewards')->where('merchant_id', $merchantId)->count();

        return view('admin.merchants.show', compact('merchant', 'customersCount', 'rewardsCount'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required','string','max:255'],
            'email'    => ['required','email','max:255', Rule::unique('merchants','email')],
            'phone'    => ['nullable','string','max:50'],
            'industry' => ['nullable','string','max:120'],
            'user_role'=> ['required','in:merchant,admin'], // allow creating admin or merchant accounts
        ]);

        $now = now();
        DB::table('merchants')->insert([
            'name'       => $data['name'],
            'email'      => $data['email'],
            'industry'   => $data['industry'] ?? null,
            'user_role'  => $data['user_role'], // 'merchant' or 'admin'
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return redirect()->route('admin.merchants.index')->with('success', 'Merchant created.');
    }

    public function destroy($merchantId)
    {
        // Consider cascading deletes if you have FKs.
        // Basic hard delete:
        DB::table('merchants')->where('id', $merchantId)->delete();

        // Optionally clean related join rows:
        DB::table('merchant_customer')->where('merchant_id', $merchantId)->delete();
        DB::table('rewards')->where('merchant_id', $merchantId)->delete();
        DB::table('point_transactions')->where('merchant_id', $merchantId)->delete();
        DB::table('referral_settings')->where('merchant_id', $merchantId)->delete();
        DB::table('referrals')->where('merchant_id', $merchantId)->delete();
        DB::table('portal_settings')->where('merchant_id', $merchantId)->delete();
        DB::table('point_rules')->where('merchant_id', $merchantId)->delete();
        DB::table('announcements')->where('merchant_id', $merchantId)->delete();

        return redirect()->route('admin.merchants.index')->with('success', 'Merchant deleted.');
    }
}
