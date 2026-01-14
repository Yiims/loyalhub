<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Merchant;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MerchantReportController extends Controller
{
    /**
     * Show merchant report page (merchant scoped).
     */
    public function index(Merchant $merchant, Request $request)
    {
        // --- Enforce merchant scoping ---
        $sessionMerchant = session('merchant_id') ?? session('current_merchant_id');
        if (!$sessionMerchant || (int)$sessionMerchant !== (int)$merchant->id) {
            abort(403, 'Unauthorized merchant context.');
        }

        // -----------------------------
        // Date range (default last 30 days)
        // -----------------------------
        $start = $request->query('start')
            ? Carbon::parse($request->query('start'))->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();

        $end = $request->query('end')
            ? Carbon::parse($request->query('end'))->endOfDay()
            : Carbon::now()->endOfDay();
        // 🔧 Alias for Blade compatibility
        $startDate = $start;
        $endDate   = $end;

        // -----------------------------
        // Generate daily labels
        // -----------------------------
        $period = new \DatePeriod($start, new \DateInterval('P1D'), $end->copy()->addDay());
        $labels = [];
        foreach ($period as $dt) {
            $labels[] = $dt->format('Y-m-d');
        }

        // -----------------------------
        // Points earned vs redeemed (daily)
        // -----------------------------
        $txs = DB::table('point_transactions')
            ->selectRaw("
                DATE(created_at) as day,
                SUM(CASE WHEN LOWER(type) = 'earn' THEN points ELSE 0 END) as earned,
                SUM(CASE WHEN LOWER(type) IN ('redeem','redeemed') THEN ABS(points) ELSE 0 END) as redeemed
            ")
            ->where('merchant_id', $merchant->id)
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $earnSeries = [];
        $redeemSeries = [];
        foreach ($labels as $d) {
            $row = $txs->get($d);
            $earnSeries[] = $row ? (int)$row->earned : 0;
            $redeemSeries[] = $row ? (int)$row->redeemed : 0;
        }

        // -----------------------------
        // KPI METRICS
        // -----------------------------
        $totalCustomers = (int) DB::table('merchant_customer')
            ->where('merchant_id', $merchant->id)
            ->count();

        $newCustomers = (int) DB::table('merchant_customer')
            ->where('merchant_id', $merchant->id)
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $activeCustomers = (int) DB::table('merchant_customer')
            ->where('merchant_id', $merchant->id)
            ->where('point_balance', '>', 0)
            ->count();

        $feedbackCount = (int) DB::table('feedback_responses')
            ->where('merchant_id', $merchant->id)
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $pointsEarned = (int) DB::table('point_transactions')
            ->where('merchant_id', $merchant->id)
            ->whereBetween('created_at', [$start, $end])
            ->whereRaw("LOWER(type) = 'earn'")
            ->sum('points');

        $pointsRedeemed = (int) DB::table('point_transactions')
            ->where('merchant_id', $merchant->id)
            ->whereBetween('created_at', [$start, $end])
            ->whereRaw("LOWER(type) IN ('redeem','redeemed')")
            ->sum(DB::raw('ABS(points)'));

        // -----------------------------
        // CUSTOMER GROWTH TREND (NEW)
        // -----------------------------
        $customerGrowth = DB::table('merchant_customer')
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->where('merchant_id', $merchant->id)
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $customerGrowthLabels = $labels;
        $customerGrowthSeries = [];
        foreach ($labels as $d) {
            $row = $customerGrowth->get($d);
            $customerGrowthSeries[] = $row ? (int)$row->total : 0;
        }

        // -----------------------------
        // NEW vs RETURNING CUSTOMERS
        // -----------------------------

        // Customers whose FIRST purchase is within range
        $newCustomerIds = DB::table('point_transactions')
            ->select('customer_id')
            ->where('merchant_id', $merchant->id)
            ->where('type', 'earn')
            ->groupBy('customer_id')
            ->havingRaw('MIN(created_at) BETWEEN ? AND ?', [$startDate, $endDate])
            ->pluck('customer_id');

        // Customers who purchased before AND during the range
        $returningCustomers = DB::table('point_transactions')
            ->where('merchant_id', $merchant->id)
            ->where('type', 'earn')
            ->where('created_at', '<', $startDate)
            ->whereIn('customer_id', function ($q) use ($merchant, $startDate, $endDate) {
                $q->select('customer_id')
                ->from('point_transactions')
                ->where('merchant_id', $merchant->id)
                ->where('type', 'earn')
                ->whereBetween('created_at', [$startDate, $endDate]);
            })
            ->distinct('customer_id')
            ->count('customer_id');

        $newCustomersByPurchase = $newCustomerIds->count();
        $newVsReturning = [
            'New Customers' => $newCustomersByPurchase,
            'Returning Customers' => $returningCustomers,
        ];

        // -----------------------------
        // TOP REDEEMED REWARDS (BAR CHART)
        // -----------------------------
        $topRewards = DB::table('redemptions as r')
            ->join('rewards as rw', 'rw.id', '=', 'r.reward_id')
            ->select('rw.title', DB::raw('COUNT(r.id) as total'))
            ->where('r.merchant_id', $merchant->id)
            ->whereBetween('r.created_at', [$start, $end])
            ->groupBy('rw.title')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $rewardLabels = $topRewards->pluck('title')->toArray();
        $rewardRedemptionSeries = $topRewards->pluck('total')->toArray();

        // -----------------------------
        // TOP CUSTOMERS BY SPENDING
        // -----------------------------
        $topSpenders = DB::table('point_transactions as pt')
            ->join('customers as c', 'c.id', '=', 'pt.customer_id')
            ->select(
                'c.name',
                'c.phone',
                DB::raw('SUM(pt.spending_amount) as total_spent')
            )
            ->where('pt.merchant_id', $merchant->id)
            ->where('pt.type', 'earn')
            ->whereBetween('pt.created_at', [$startDate, $endDate])
            ->groupBy('c.id', 'c.name', 'c.phone')
            ->orderByDesc('total_spent')
            ->limit(5)
            ->get();

        $topSpenderLabels = $topSpenders->pluck('name')->toArray();
        $topSpenderSeries = $topSpenders->pluck('total_spent')->toArray();

        // -----------------------------
        // REFERRAL FUNNEL (NEW)
        // -----------------------------
        $referralInvited = (int) DB::table('referrals')
            ->where('merchant_id', $merchant->id)
            ->count();

        $referralJoined = (int) DB::table('referrals')
            ->where('merchant_id', $merchant->id)
            ->whereNotNull('referee_id')
            ->count();

        $referralPurchased = (int) DB::table('point_transactions')
            ->where('merchant_id', $merchant->id)
            ->where('reason', 'purchase')
            ->distinct('customer_id')
            ->count('customer_id');

        $referralCompleted = (int) DB::table('referrals')
            ->where('merchant_id', $merchant->id)
            ->where('status', 'completed')
            ->count();

        $referralPending = (int) DB::table('referrals')
            ->where('merchant_id', $merchant->id)
            ->where('status', 'pending')
            ->count();

        $referralFunnel = [
            'Invited'   => $referralInvited,
            'Joined'    => $referralJoined,
            'Purchased'=> $referralPurchased,
            'Completed'=> $referralCompleted,
        ];

        // -----------------------------
        // RETURN VIEW
        // -----------------------------
        return view('merchant.report', compact(
            'merchant',

            // FIX: match blade variable names
            'startDate',
            'endDate',

            // charts
            'labels',
            'earnSeries',
            'redeemSeries',
            'customerGrowthLabels',
            'customerGrowthSeries',
            'newVsReturning',
            'topSpenders',
            'topSpenderLabels',
            'topSpenderSeries',
            'rewardLabels',
            'rewardRedemptionSeries',
            'referralFunnel',

            // KPIs
            'totalCustomers',
            'newCustomers',
            'activeCustomers',
            'feedbackCount',
            'pointsEarned',
            'pointsRedeemed',
            'referralCompleted',
            'referralPending'
        ));
    }

    /**
     * Export CSV (merchant scoped)
     */
    public function export(Merchant $merchant, Request $request)
    {
        $sessionMerchant = session('merchant_id') ?? session('current_merchant_id');
        if (!$sessionMerchant || (int)$sessionMerchant !== (int)$merchant->id) {
            abort(403, 'Unauthorized merchant context.');
        }

        $start = $request->query('start')
            ? Carbon::parse($request->query('start'))->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();

        $end = $request->query('end')
            ? Carbon::parse($request->query('end'))->endOfDay()
            : Carbon::now()->endOfDay();

        $filename = "merchant_report_{$merchant->id}_{$start->format('Ymd')}_{$end->format('Ymd')}.csv";

        $callback = function () use ($merchant, $start, $end) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Type','Customer','Phone','Points','Source','Created At']);

            $rows = DB::table('point_transactions as pt')
                ->leftJoin('customers as c', 'c.id', '=', 'pt.customer_id')
                ->select('pt.type','c.name','c.phone','pt.points','pt.source','pt.created_at')
                ->where('pt.merchant_id', $merchant->id)
                ->whereBetween('pt.created_at', [$start, $end])
                ->orderByDesc('pt.created_at')
                ->cursor();

            foreach ($rows as $r) {
                fputcsv($handle, [
                    $r->type,
                    $r->name,
                    $r->phone,
                    $r->points,
                    $r->source,
                    $r->created_at,
                ]);
            }

            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }
}
