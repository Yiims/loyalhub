<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Customer;

class FeedbackController extends Controller
{
    // List responses (merchant scoped)
    public function index(Request $request, $merchant)
    {
        $merchantId = (int)$merchant;
        $sessionMerchant = session('merchant_id') ?? session('current_merchant_id');
        if (!$sessionMerchant || (int)$sessionMerchant !== $merchantId) {
            abort(403, 'Unauthorized merchant context.');
        }

        $q = $request->query('q', '');

        // fetch feedback form settings
        $form = DB::table('feedback_forms')->where('merchant_id', $merchantId)->first();

        // fetch responses (joins to customers optional)
        $query = DB::table('feedback_responses')
            ->where('merchant_id', $merchantId)
            ->orderBy('created_at', 'desc');

        if (!empty($q)) {
            // search by phone number (customer phone stored in customers table)
            $query->leftJoin('customers', 'feedback_responses.customer_id', '=', 'customers.id')
                  ->where('customers.phone', 'like', '%' . $q . '%')
                  ->select('feedback_responses.*', 'customers.phone as customer_phone');
        } else {
            $query->leftJoin('customers', 'feedback_responses.customer_id', '=', 'customers.id')
                  ->select('feedback_responses.*', 'customers.phone as customer_phone');
        }

        $responses = $query->paginate(20)->withQueryString();

        return view('merchant.feedback.index', compact('merchantId','responses','form','q'));
    }

    // Show single response (returns JSON for modal or full view)
    public function show(Request $request, $merchant, $id)
    {
        $merchantId = (int)$merchant;
        $sessionMerchant = session('merchant_id') ?? session('current_merchant_id');
        if (!$sessionMerchant || (int)$sessionMerchant !== $merchantId) {
            abort(403, 'Unauthorized merchant context.');
        }

        $row = DB::table('feedback_responses')
            ->where('merchant_id', $merchantId)
            ->where('id', $id)
            ->first();

        if (!$row) return abort(404);

        // fetch customer info
        $customer = null;
        if ($row->customer_id) {
            $customer = DB::table('customers')->where('id', $row->customer_id)->first();
        }

        // normalize created_at to ISO string for client-side Date parsing
        $rowArray = (array)$row;
        if (isset($rowArray['created_at'])) {
            $rowArray['created_at_iso'] = \Carbon\Carbon::parse($rowArray['created_at'])->toIso8601String();
        }

        return response()->json([
            'response' => $rowArray,
            'customer' => $customer
        ]);
    }

    // Delete response
    public function destroy(Request $request, $merchant, $id)
    {
        $merchantId = (int)$merchant;
        $sessionMerchant = session('merchant_id') ?? session('current_merchant_id');
        if (!$sessionMerchant || (int)$sessionMerchant !== $merchantId) {
            abort(403, 'Unauthorized merchant context.');
        }

        $row = DB::table('feedback_responses')->where('merchant_id', $merchantId)->where('id', $id)->first();
        if (!$row) return back()->withErrors(['notfound'=>'Feedback not found.']);

        DB::table('feedback_responses')->where('merchant_id', $merchantId)->where('id', $id)->delete();

        return back()->with('success','Feedback deleted.');
    }

    // Update feedback question / reward points
    public function updateSettings(Request $request, $merchant)
    {
        $merchantId = (int)$merchant;
        $sessionMerchant = session('merchant_id') ?? session('current_merchant_id');
        if (!$sessionMerchant || (int)$sessionMerchant !== $merchantId) {
            abort(403, 'Unauthorized merchant context.');
        }

        $data = $request->validate([
            'title' => 'nullable|string|max:1000',
            'reward_point' => 'nullable|integer|min:0'
        ]);

        DB::table('feedback_forms')->updateOrInsert(
            ['merchant_id' => $merchantId],
            [
                'title' => $data['title'] ?? null,
                'reward_point' => $data['reward_point'] ?? 0,
                'updated_at' => now(),
                'created_at' => now() // will be ignored if update
            ]
        );

        return back()->with('success','Feedback settings updated.');
    }
}
