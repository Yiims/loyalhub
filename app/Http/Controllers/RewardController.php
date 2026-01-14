<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Reward;
use App\Models\Merchant;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use HTMLPurifier;
use HTMLPurifier_Config;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;



class RewardController extends Controller
{
    // merchant views - CRUD
    public function index()
{
    $merchant_id = session('merchant_id') ?: 0;

    $rewards = \App\Models\Reward::where('merchant_id', $merchant_id)
        // order by creation or by sort_order if implemented
        ->orderByDesc('created_at')
        ->get();

    return view('merchant.rewards.index', compact('rewards'));
}

    // show create form
    public function create()
    {
        $merchant_id = session('merchant_id');
        if (!$merchant_id) return redirect('/merchant/login');

        return view('merchant.rewards.create');
    }
    // store reward
    public function store(Request $r)
{
    $merchant_id = session('merchant_id');
    if (!$merchant_id) {
        return redirect('/merchant/login');
    }

    // Validation (accept HTML date format from <input type="date">)
    $r->validate([
        'title' => 'required|string|max:150',
        'description' => 'nullable|string',
        'terms' => 'nullable|string',
        'cost_in_points' => 'required|integer|min:0',
        'expiration_date' => 'nullable|date',
        'image' => 'nullable|image|max:2048'
    ]);

    // single redemption checkbox
    $singleRedemption = $r->has('single_redemption') ? 1 : 0;

    // handle image upload (store in public/uploads/rewards)
    $imagePath = null;
    if ($r->hasFile('image')) {
        $file = $r->file('image');
        $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/rewards'), $filename);
        $imagePath = 'uploads/rewards/' . $filename;
    }

    // parse expiration_date (HTML date returns YYYY-MM-DD) — store as Y-m-d
    $valid_to = null;
    if ($r->filled('expiration_date')) {
        try {
            $valid_to = Carbon::parse($r->expiration_date)->format('Y-m-d');
        } catch (\Exception $e) {
            return back()->withErrors(['expiration_date' => 'Invalid expiration date'])->withInput();
        }
    }

    // ---------------------------
    // SANITIZE TERMS WITH HTMLPURIFIER
    // ---------------------------
    $rawTerms = $r->input('terms', '');

    // Configure HTMLPurifier
    $config = HTMLPurifier_Config::createDefault();

    // Optional: allow only a small set of safe HTML elements and attributes
    // Adjust allowed tags/attributes as you wish
    $config->set('HTML.Allowed', 'b,strong,i,em,u,ul,ol,li,p,br,a[href|title|target],strong,span');
    // Disallow any javascript URIs
    $config->set('URI.SafeIframeRegexp', null);
    // Remove any unknown or dangerous attributes
    $config->set('Attr.AllowedFrameTargets', ['_blank', '_self']);
    // You can also configure caching to speed up purifier (optional)
    $config->set('Cache.SerializerPath', storage_path('app/purifier'));

    $purifier = new HTMLPurifier($config);
    $termsSanitized = $purifier->purify($rawTerms);
    $termsSanitized = trim($termsSanitized);

    // create reward
    $reward = \App\Models\Reward::create([
        'merchant_id' => $merchant_id,
        'title' => $r->title,
        'description' => $r->description,
        'terms' => $termsSanitized,
        'cost_in_points' => $r->cost_in_points,
        'type' => $r->type ?? 'voucher',
        'valid_from' => now()->toDateString(),
        'valid_to' => $valid_to,
        'image_url' => $imagePath,
        'single_redemption' => $singleRedemption
    ]);

    return redirect('/merchant/rewards')->with('success','Reward created successfully.');
}

    // show edit form (prefill)
public function edit($id)
{
    $merchant_id = session('merchant_id');
    if (!$merchant_id) {
        return redirect('/merchant/login');
    }

    $reward = \App\Models\Reward::where('id', $id)
        ->where('merchant_id', $merchant_id)
        ->firstOrFail();

    // convert valid_to to YYYY-MM-DD for date input if exists
    $valid_to = $reward->valid_to ? Carbon::parse($reward->valid_to)->format('Y-m-d') : null;

    return view('merchant.rewards.edit', compact('reward', 'valid_to'));
}

// handle update
public function update(Request $r, $id)
{
    $merchant_id = session('merchant_id');
    if (!$merchant_id) {
        return redirect('/merchant/login');
    }

    // ensure reward belongs to merchant
    $reward = \App\Models\Reward::where('id', $id)
        ->where('merchant_id', $merchant_id)
        ->firstOrFail();

    // Validation
    $r->validate([
        'title' => 'required|string|max:150',
        'description' => 'nullable|string',
        'terms' => 'nullable|string',
        'cost_in_points' => 'required|integer|min:0',
        'expiration_date' => 'nullable|date',
        'image' => 'nullable|image|max:4096' // allow larger if desired
    ]);

    // single redemption flag
    $singleRedemption = $r->has('single_redemption') ? 1 : 0;

    // handle new image upload: store new file and remove old if exists
    $imagePath = $reward->image_url; // keep existing by default
    if ($r->hasFile('image')) {
        $file = $r->file('image');
        $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/rewards'), $filename);
        $newPath = 'uploads/rewards/' . $filename;

        // delete old file if exists and is in uploads/rewards
        if ($imagePath && File::exists(public_path($imagePath))) {
            try { File::delete(public_path($imagePath)); } catch (\Exception $e) { Log::warning('Failed to delete old reward image: '.$e->getMessage()); }
        }

        $imagePath = $newPath;
    }

    // parse expiration date (YYYY-MM-DD) if provided
    $valid_to = null;
    if ($r->filled('expiration_date')) {
        try {
            $valid_to = Carbon::parse($r->expiration_date)->format('Y-m-d');
        } catch (\Exception $e) {
            return back()->withErrors(['expiration_date' => 'Invalid expiration date'])->withInput();
        }
    }

    // SANITIZE TERMS WITH HTMLPURIFIER (same config as store)
    $rawTerms = $r->input('terms', '');
    $config = HTMLPurifier_Config::createDefault();
    $config->set('HTML.Allowed', 'b,strong,i,em,u,ul,ol,li,p,br,a[href|title|target],strong,span');
    $config->set('URI.SafeIframeRegexp', null);
    $config->set('Attr.AllowedFrameTargets', ['_blank', '_self']);
    $config->set('Cache.SerializerPath', storage_path('app/purifier'));
    $purifier = new HTMLPurifier($config);
    $termsSanitized = $purifier->purify($rawTerms);
    $termsSanitized = trim($termsSanitized);

    // update reward
    $reward->title = $r->title;
    $reward->description = $r->description;
    $reward->terms = $termsSanitized;
    $reward->cost_in_points = $r->cost_in_points;
    $reward->type = $r->type ?? $reward->type;
    $reward->valid_to = $valid_to;
    $reward->image_url = $imagePath;
    $reward->single_redemption = $singleRedemption;
    $reward->updated_at = now();
    $reward->save();

    return redirect('/merchant/rewards')->with('success', 'Reward updated successfully.');
}

    public function destroy($id)
    {
        $merchant_id = session('merchant_id');
        if (!$merchant_id) {
            return redirect('/merchant/login');
        }

        $reward = \App\Models\Reward::where('id', $id)
            ->where('merchant_id', $merchant_id)
            ->firstOrFail();

        // delete image if exists
        if ($reward->image_url && file_exists(public_path($reward->image_url))) {
            try {
                unlink(public_path($reward->image_url));
            } catch (\Exception $e) { /* ignore */ }
        }

        $reward->delete();

        return redirect()->back()->with('success', 'Reward deleted.');
    }


    public function customerList(Request $request)
    {
        $merchant_id = session('current_merchant_id');
        if (!$merchant_id) {
            return redirect()->route('customer.selectMerchant.form')->withErrors(['Please select a merchant to view rewards.']);
        }

        $customer_id = session('customer_id') ?? null;

        // base query: all rewards for merchant
        $query = \App\Models\Reward::where('merchant_id', $merchant_id);

        if ($customer_id) {
            // Subquery: rewards this customer has redeemed (any status that counts)
            $sub = DB::table('redemptions')
                ->select('reward_id')
                ->where('merchant_id', $merchant_id)
                ->where('customer_id', $customer_id);

            // Exclude rewards where single_redemption = 1 and reward_id in sub
            $query->where(function($q) use ($sub) {
                $q->where('single_redemption', 0)
                ->orWhereNotIn('id', $sub);
            });
        }

        $rewards = $query->get();

        return view('customer.rewards.index', compact('rewards'));
    }


}
