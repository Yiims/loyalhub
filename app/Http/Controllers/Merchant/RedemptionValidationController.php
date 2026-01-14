<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Redemption;
use App\Models\Customer;
use App\Models\Reward;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;

class RedemptionValidationController extends Controller
{
    // Show the merchant validate page
    public function showValidateForm()
    {
        return view('merchant.validate'); // create this blade
    }

    /**
     * AJAX: find redemption by validation code.
     * Expects: validation_code (string)
     * Returns JSON with found: true/false and data
     */
    public function findByCode(Request $req): JsonResponse
    {
        $req->validate([
            'validation_code' => 'required|string|max:64'
        ]);

        $merchantId = session('merchant_id') ?? null; // or Auth::id() depending on your auth setup
        if (!$merchantId) {
            return response()->json(['success' => false, 'message' => 'Merchant not authenticated'], 403);
        }

        $code = $req->input('validation_code');

        // Find redemption that belongs to this merchant with this code and not already used
        $redemption = Redemption::with(['reward', 'customer'])
            ->where('merchant_id', $merchantId)
            ->where('validation_code', $code)
            ->first();

        if (!$redemption) {
            return response()->json(['success' => false, 'message' => 'Code not found'], 404);
        }

        // If already used, return info but mark as used
        $isUsed = strtolower($redemption->status ?? '') === 'used' || !empty($redemption->used_at);

        // build payload (we show pending on UI even if database has other status — but we still inform)
        $payload = [
            'redemption_id' => $redemption->id,
            'reward_id' => $redemption->reward_id,
            'reward_title' => $redemption->reward ? $redemption->reward->title : null,
            'reward_image_url' => $redemption->reward && !empty($redemption->reward->image_url) ? asset(ltrim($redemption->reward->image_url, '/')) : null,
            'customer_id' => $redemption->customer_id,
            'customer_name' => $redemption->customer?->name ?? null,
            'customer_phone' => $redemption->customer?->phone ?? null,
            'status' => $isUsed ? 'used' : 'pending',
            'is_used' => $isUsed,
            'validation_code' => $redemption->validation_code,
            'used_at' => $redemption->used_at ? $redemption->used_at->toDateTimeString() : null,
        ];


        return response()->json(['success' => true, 'data' => $payload]);
    }

    /**
     * Approve validation: set status = 'used', used_at = now.
     * Expects: redemption_id
     */
    public function approve(Request $req): JsonResponse
    {
        $req->validate([
            'redemption_id' => 'required|integer'
        ]);

        $merchantId = session('merchant_id') ?? null;
        if (!$merchantId) {
            return response()->json(['success' => false, 'message' => 'Merchant not authenticated'], 403);
        }

        $redemptionId = (int)$req->input('redemption_id');

        // Use transaction to avoid race condition
        try {
            $result = DB::transaction(function() use ($redemptionId, $merchantId) {

                $redemption = Redemption::where('id', $redemptionId)
                    ->where('merchant_id', $merchantId)
                    ->lockForUpdate()
                    ->first();

                if (!$redemption) {
                    return ['success' => false, 'message' => 'Redemption not found'];
                }

                // If already used, return info
                if (strtolower($redemption->status ?? '') === 'used' || !empty($redemption->used_at)) {
                    return ['success' => false, 'message' => 'This reward has already been validated'];
                }

                // Mark used
                $redemption->status = 'used';
                $redemption->used_at = Carbon::now();
                $redemption->save();

                return ['success' => true, 'message' => 'Reward validated successfully', 'redemption' => $redemption];
            }, 5); // 5 attempts

            if ($result['success']) {
                return response()->json(['success' => true, 'message' => $result['message']]);
            } else {
                return response()->json(['success' => false, 'message' => $result['message']], 400);
            }
        } catch (\Exception $e) {
            Log::error('Validate approve error: '.$e->getMessage());
            return response()->json(['success' => false, 'message' => 'Unable to approve: '.$e->getMessage()], 500);
        }
    }
}
