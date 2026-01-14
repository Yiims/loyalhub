<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FeedbackController extends Controller
{
    // Show the customer feedback page (merchant-scoped via session)
    public function show(Request $request)
    {
        $merchantId = session('current_merchant_id') ?? session('merchant_id') ?? null;
        $customerId = session('customer_id') ?? null;

        if (!$merchantId) {
            return redirect()->route('customer.selectMerchant.form')->withErrors(['Please select a merchant first.']);
        }
        if (!$customerId) {
            return redirect()->route('customer.login')->withErrors(['Please login first.']);
        }

        // load banner URL if you have one stored for merchant (optional)
        // $banner = DB::table('announcements')
        //     ->where('merchant_id', $merchantId)
        //     ->where('action_type','banner')
        //     ->orderBy('id','desc')
        //     ->value('image_url');
        $bannerUrl = $this->getBannerUrl($merchantId);
        // load feedback form settings
        $form = DB::table('feedback_forms')->where('merchant_id', $merchantId)->first();

        // show the page
        return view('customer.feedback', [
            'merchantId' => $merchantId,
            'customerId' => $customerId,
            'bannerUrl'  => $bannerUrl,
            'form'       => $form,
        ]);
    }

    // Handle submission
    public function submit(Request $request)
    {
        $merchantId = session('current_merchant_id') ?? session('merchant_id') ?? null;
        $customerId = session('customer_id') ?? null;

        if (!$merchantId) {
            return redirect()->route('customer.selectMerchant.form')->withErrors(['Please select a merchant first.']);
        }
        if (!$customerId) {
            return redirect()->route('customer.login')->withErrors(['Please login first.']);
        }

        // rating required, answers optional
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'answers' => 'nullable|string|max:2000'
        ]);

        // ensure merchant_customer exists (customer joined merchant)
        $link = DB::table('merchant_customer')
            ->where('merchant_id', $merchantId)
            ->where('customer_id', $customerId)
            ->first();

        if (!$link) {
            return redirect()->back()->withErrors(['You must join this merchant before submitting feedback.']);
        }

        try {
            DB::transaction(function() use ($merchantId, $customerId, $data, $link) {
                // insert feedback response
                $id = DB::table('feedback_responses')->insertGetId([
                    'merchant_id' => $merchantId,
                    'customer_id' => $customerId,
                    'answers'     => $data['answers'] ?? null,
                    'rating'      => $data['rating'],
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);

                // check if this is the customer's first feedback for this merchant
                $count = DB::table('feedback_responses')
                    ->where('merchant_id', $merchantId)
                    ->where('customer_id', $customerId)
                    ->count();

                // fetch configured reward points (if set)
                $form = DB::table('feedback_forms')->where('merchant_id', $merchantId)->first();
                $rewardPoints = ($form->reward_point ?? 0);

                // award only if this is the first feedback (count == 1) and rewardPoints > 0
                if ($count === 1 && $rewardPoints > 0) {
                    // create point transaction (source NULL so it fits bigint schema)
                    DB::table('point_transactions')->insert([
                        'merchant_id'    => $merchantId,
                        'customer_id'    => $customerId,
                        'points'         => (int)$rewardPoints,
                        'type'           => 'earn',
                        'reason'         => 'feedback_reward',
                        'source'         => null,
                        'spending_amount'=> null,
                        'expiry_date'    => null,
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);

                    // increment stored merchant_customer.point_balance
                    DB::table('merchant_customer')
                        ->where('merchant_id', $merchantId)
                        ->where('customer_id', $customerId)
                        ->increment('point_balance', (int)$rewardPoints);
                }
            }, 5);
        } catch (\Exception $e) {
            Log::error('Feedback submit error: '.$e->getMessage());
            return back()->withErrors(['general' => 'Failed to submit feedback. Please try again later.'])->withInput();
        }

        return redirect()->route('customer.feedback.form')->with('success', 'Thank you for your feedback!');
    }
    private function getBannerUrl($merchantId): string
    {
        try {
            if ($merchantId) {
                $raw = DB::table('portal_settings')
                    ->where('merchant_id', $merchantId)
                    ->value('banner_image_url'); // e.g. storage/portal/5/banner.jpg or full URL

                if ($raw) {
                    return $this->resolveImageUrl($raw) ?? asset('images/default_banner.jpg');
                }
            }
        } catch (\Exception $e) {
            Log::warning('getBannerUrl error: '.$e->getMessage());
        }
        return asset('images/default_banner.jpg');
    }

    private function resolveImageUrl(?string $path): ?string
    {
        if (!$path) return null;
        if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
            return $path; // already absolute url
        }
        return asset(ltrim($path, '/')); // local path
    }
}
