<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\PortalSetting;
use App\Models\Merchant;

class PortalSettingsController extends Controller
{
    // Show design page
    public function edit(Merchant $merchant)
    {
        $sessionMerchant = session('merchant_id') ?? session('current_merchant_id');
        if (!$sessionMerchant || (int)$sessionMerchant !== (int)$merchant->id) {
            abort(403, 'Unauthorized merchant context.');
        }

        $settings = PortalSetting::firstOrCreate(['merchant_id' => $merchant->id]);
        return view('merchant.portal.design', compact('merchant','settings'));
    }

    // Save settings + uploads
    public function update(Request $request, Merchant $merchant)
    {
        $sessionMerchant = session('merchant_id') ?? session('current_merchant_id');
        if (!$sessionMerchant || (int)$sessionMerchant !== (int)$merchant->id) {
            abort(403, 'Unauthorized merchant context.');
        }

        $request->validate([
            'home_cover' => ['nullable','image','max:3072'], // 3MB
            'banner'     => ['nullable','image','max:3072'],
        ]);

        $settings = PortalSetting::firstOrCreate(['merchant_id' => $merchant->id]);

        // store files (public disk)
        if ($request->hasFile('home_cover')) {
            $path = $request->file('home_cover')->store("portal/{$merchant->id}", 'public');
            $settings->home_cover_image_url = "storage/{$path}";
        }

        if ($request->hasFile('banner')) {
            $path = $request->file('banner')->store("portal/{$merchant->id}", 'public');
            $settings->banner_image_url = "storage/{$path}";
        }

        $settings->save();

        return redirect()->route('merchant.portal.design.edit', $merchant->id)
                         ->with('success','Portal design updated.');
    }
}
