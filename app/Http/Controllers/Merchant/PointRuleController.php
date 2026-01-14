<?php
namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Merchant;
use App\Models\PointRule;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PointRuleController extends Controller
{
    // Show the edit form
    public function edit(Merchant $merchant, Request $request)
    {
        // --- Authorization / scoping check ---
        // If you have middleware that ensures the current merchant, remove this check.
        $sessionMerchant = session('merchant_id') ?? session('current_merchant_id');
        if (!$sessionMerchant || (int)$sessionMerchant !== (int)$merchant->id) {
            abort(403, 'Unauthorized merchant context.');
        }

        // Load existing rule or default values
        $rule = $merchant->pointRule ?? new PointRule([
            'merchant_id' => $merchant->id,
            'spending_min' => '1.00',
            'points_per_unit' => 1
        ]);

        return view('merchant.point_configuration', compact('merchant','rule'));
    }

    // Update the rule
    public function update(Merchant $merchant, Request $request)
{
    $sessionMerchant = session('merchant_id') ?? session('current_merchant_id');
    if (!$sessionMerchant || (int)$sessionMerchant !== (int)$merchant->id) {
        abort(403, 'Unauthorized merchant context.');
    }

    $data = $request->validate([
        'spending_min' => ['required','numeric','min:0.01'],
        'points_per_unit' => ['required','integer','min:0'],
    ]);

    // Use DB::table()->updateOrInsert to avoid Eloquent primary key assumptions
    DB::transaction(function() use ($merchant, $data) {
        $now = now();
        DB::table('point_rules')->updateOrInsert(
            ['merchant_id' => $merchant->id],
            [
                'spending_min'    => number_format($data['spending_min'], 2, '.', ''),
                'points_per_unit' => (int)$data['points_per_unit'],
                'created_at'      => $now,
                'updated_at'      => $now,
            ]
        );
    });

    return redirect()->route('merchant.pointConfig.edit', $merchant->id)
                     ->with('success', 'Point earning rule saved.');
}

}
