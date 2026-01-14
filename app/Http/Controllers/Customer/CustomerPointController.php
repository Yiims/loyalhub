<?php
namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\PointTransaction;
use App\Models\Customer;
use App\Models\Merchant;

use Carbon\Carbon;

class CustomerPointController extends Controller
{
    public function index(Merchant $merchant, Request $request)
    {
        // Ensure customer is logged in (you use session('customer_id') elsewhere)
        $customerId = session('customer_id');

        if (!$customerId) {
            return redirect()->route('customer.login'); // adjust if your route name differs
        }

        // Check that this customer belongs to this merchant (pivot row exists)
        $pivot = DB::table('merchant_customer')
            ->where('merchant_id', $merchant->id)
            ->where('customer_id', $customerId)
            ->first();

        if (!$pivot) {
            // Customer hasn't joined this merchant — redirect to merchant selection page
            // or show a friendly message. Adjust route name as needed.
            return redirect()->route('customer.selectMerchant.form')
                ->withErrors(['Please select or join the merchant first.']);
        }

        // 1) point balance from pivot merchant_customer.point_balance
        $pointBalance = $pivot->point_balance ?? 0;

        // 2) next expiry for this customer (merchant-scoped if expiry stored in transactions)
        $nextExpiry = PointTransaction::where('merchant_id', $merchant->id)
                        ->where('customer_id', $customerId)
                        ->whereNotNull('expiry_date')
                        ->where('expiry_date', '>=', now()->toDateString())
                        ->orderBy('expiry_date', 'asc')
                        ->value('expiry_date');

        // 3) transactions scoped to merchant + customer
        $perPage = 20;
        $transactions = PointTransaction::with('reward')
                        ->where('merchant_id', $merchant->id)
                        ->where('customer_id', $customerId)
                        ->orderBy('created_at', 'desc')
                        ->paginate($perPage)
                        ->withQueryString();

        // customer model (optional)
        $customer = Customer::find($customerId);

        // pass merchant so view can construct merchant scoped links
        return view('customer.points', compact('merchant','customer','pointBalance','nextExpiry','transactions'));
    }
}
