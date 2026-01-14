<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Merchant;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class MerchantAuthController extends Controller
{
    public function showRegisterForm()
    {
        return view('merchant.register');
    }

    public function register(Request $r)
    {
        $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:merchants,email',
            'password' => 'required|string|min:6|confirmed',
            'business_address' => 'nullable|string',
            'industry' => 'nullable|string|max:50',
        ]);

        try {
            $merchant = Merchant::create([
                'name' => $r->input('name'),
                'email' => $r->input('email'),
                'password' => Hash::make($r->input('password')),
                'user_role' => 'merchant', // default role
                'business_address' => $r->input('business_address'),
                'industry' => $r->input('industry'),
            ]);

            return redirect()->route('merchant.login.form')
                ->with('success', 'Account created. Please log in.');
        } catch (\Exception $e) {
            Log::error('Merchant registration error: ' . $e->getMessage());
            return back()->withErrors(['registration' => 'Unable to register merchant: ' . $e->getMessage()]);
        }
    }

    public function showLoginForm()
    {
        return view('merchant.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $merchant = Merchant::where('email', $request->email)->first();

        if (!$merchant || !Hash::check($request->password, $merchant->password)) {
            return back()->withErrors(['email' => 'Invalid credentials.']);
        }

        // Store login session
        session([
            'merchant_id' => $merchant->id,
            'merchant_role' => $merchant->user_role,
        ]);

        // Redirect based on user_role
        if ($merchant->user_role === 'admin') {
            session(['is_admin' => true]);
            return redirect()->route('admin.merchants.index'); 
        }

        // Default merchant
        return redirect()->route('merchant.addpoints'); 
    }

    public function dashboard()
    {
        $merchantId = session('merchant_id');

        if (!$merchantId) {
            return redirect()->route('merchant.login.form');
        }

        $merchant = Merchant::find($merchantId);

        if (!$merchant) {
            session()->forget('merchant_id');
            return redirect()->route('merchant.login.form')->withErrors(['error' => 'Merchant not found.']);
        }

        return view('merchant.dashboard', compact('merchant'));
    }

    public function logout()
    {
        session()->forget(['merchant_id', 'merchant_role', 'is_admin']);
        return redirect()->route('merchant.login.form');
    }
}
