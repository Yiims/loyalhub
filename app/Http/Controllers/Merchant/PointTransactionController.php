<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Merchant;
use App\Models\PointTransaction;
use App\Models\Customer;

class PointTransactionController extends Controller
{
    public function index(Merchant $merchant, Request $request)
    {
        // server-side phone search param
        $q = $request->query('q');

        // base query: transactions for this merchant, newest first
        $query = PointTransaction::with('customer')
                    ->where('merchant_id', $merchant->id)
                    ->orderBy('created_at', 'desc');

        // if q provided, find customers whose phone matches, then filter by those customer_ids
        if ($q) {
            // find matching customers (limit to their IDs)
            $custIds = Customer::where('phone', 'like', "%{$q}%")->pluck('id');
            $query->whereIn('customer_id', $custIds);
        }

        // paginate (adjust per-page as desired)
        $perPage = 20;
        $transactions = $query->paginate($perPage)->withQueryString();

        return view('merchant.point_history', compact('merchant', 'transactions', 'q'));
    }
}
