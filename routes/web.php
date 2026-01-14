<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\MerchantAuthController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\RewardController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PointsController;
use App\Http\Controllers\RedemptionController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\CusRewardController;
use App\Http\Controllers\Merchant\AnnouncementController;
use App\Http\Controllers\Customer\MyRewardController;
use App\Http\Controllers\Merchant\RedemptionValidationController;
use App\Http\Controllers\Merchant\PointTransactionController;
use App\Http\Controllers\Customer\CustomerPointController;
use App\Http\Controllers\Merchant\PointRuleController;
use App\Http\Controllers\Merchant\PortalSettingsController;
use App\Http\Controllers\Merchant\FeedbackController;
use App\Http\Controllers\Customer\FeedbackController as CustomerFeedbackController;
use App\Http\Controllers\Merchant\ReferralController as MerchantReferralController;
use App\Http\Controllers\Customer\ReferralController as CustomerReferralController;
use App\Http\Controllers\Merchant\EmailController;
use App\Http\Controllers\Merchant\MerchantReportController;
use App\Http\Controllers\Admin\MerchantAdminController;



Route::get('/', function () {
    return redirect()->route('merchant.login.form');
});


//Merchant auth
Route::get('/merchant/login', [MerchantAuthController::class, 'showLoginForm'])->name('merchant.login.form');
Route::post('/merchant/login', [MerchantAuthController::class, 'login'])->name('merchant.login.submit');
Route::get('/merchant/register', [MerchantAuthController::class, 'showRegisterForm'])->name('merchant.register.form');
Route::post('/merchant/register', [MerchantAuthController::class, 'register'])->name('merchant.register.submit');
Route::get('/merchant/logout', [MerchantAuthController::class,'logout'])->name('merchant.logout');

//Merchant dashboard & rewards
Route::get('/merchant/dashboard', [MerchantAuthController::class, 'dashboard'])->name('merchant.dashboard');

Route::get('/merchant/rewards', [RewardController::class,'index']);
Route::get('/merchant/rewards/create', [RewardController::class,'create']);
Route::post('/merchant/rewards', [RewardController::class,'store']);
Route::get('/merchant/rewards/{id}/edit', [RewardController::class,'edit'])->name('merchant.rewards.edit');
Route::post('/merchant/rewards/{id}', [RewardController::class,'update'])->name('merchant.rewards.update');
Route::delete('/merchant/rewards/{id}', [RewardController::class, 'destroy'])->name('merchant.rewards.destroy');

// show form
Route::get('/merchant/add-points', [PointsController::class, 'showAddPoints'])->name('merchant.addpoints');

// AJAX endpoint to fetch customer by phone
Route::get('/merchant/fetch-customer', [PointsController::class, 'fetchCustomer'])->name('merchant.fetchCustomer');

// submit form
Route::post('/merchant/add-points', [PointsController::class, 'store'])->name('merchant.addpoints.submit');

// show validate form
Route::get('/merchant/validate-reward', [RedemptionValidationController::class,'showValidateForm'])
    ->name('merchant.validate.form');

// ajax search by code (POST or GET)
Route::post('/merchant/validate-reward/find', [RedemptionValidationController::class,'findByCode'])
    ->name('merchant.validate.find');

// approve validation (POST)
Route::post('/merchant/validate-reward/approve', [RedemptionValidationController::class,'approve'])
    ->name('merchant.validate.approve');

Route::get('/merchant/{merchant}/customers', [CustomerController::class, 'index'])->name('merchant.customers.index');
    Route::post('/merchant/{merchant}/customers', [CustomerController::class, 'store'])->name('merchant.customers.store');
    Route::get('/merchant/{merchant}/customers/{customer}', [CustomerController::class, 'show'])->name('merchant.customers.show'); // optional, not used by blade
    Route::delete('/merchant/{merchant}/customers/{customer}', [CustomerController::class, 'destroy'])->name('merchant.customers.destroy');

Route::prefix('merchant/{merchant}')
    ->name('merchant.')
    ->group(function () {
        Route::get('/points-history', [PointTransactionController::class, 'index'])->name('points.history');
});
Route::prefix('merchant/{merchant}')
    ->name('merchant.')
    ->group(function () {
        Route::get('point-configuration', [PointRuleController::class, 'edit'])
            ->name('pointConfig.edit');

        Route::put('point-configuration', [PointRuleController::class, 'update'])
            ->name('pointConfig.update');
    });

    Route::prefix('merchant/{merchant}')->name('merchant.')->group(function() {
    Route::get('feedback', [FeedbackController::class, 'index'])->name('feedback.index');
    Route::get('feedback/{id}', [FeedbackController::class, 'show'])->name('feedback.show');
    Route::delete('feedback/{id}', [FeedbackController::class, 'destroy'])->name('feedback.destroy');

    // settings (update/put)
    Route::post('feedback/settings', [FeedbackController::class, 'updateSettings'])->name('feedback.settings.update');
});
    Route::get('/merchant/{merchant}/portal/design',
        [PortalSettingsController::class, 'edit'])->name('merchant.portal.design.edit');

    Route::post('/merchant/{merchant}/portal/design',
        [PortalSettingsController::class, 'update'])->name('merchant.portal.design.update');
    // Merchant portal (scoped)
    Route::prefix('merchant/{merchant}')->name('merchant.')->group(function () {
        // Settings + list/tracking
        Route::get('referral',                [MerchantReferralController::class, 'index'])->name('referral.index');
        Route::post('referral/settings',      [MerchantReferralController::class, 'saveSettings'])->name('referral.settings.save');
        Route::post('referral/mark-complete', [MerchantReferralController::class, 'markComplete'])->name('referral.markComplete'); // optional admin action
    });

    Route::prefix('merchant/{merchant}')->name('merchant.')->group(function () {
        Route::get('/email', [EmailController::class,'edit'])->name('email.edit');
        Route::post('/email', [EmailController::class,'update'])->name('email.update');

        // campaigns
        Route::post('/email/campaigns', [EmailController::class,'storeCampaign'])->name('email.campaigns.store');
        Route::post('/email/campaigns/{campaign}/send-now', [EmailController::class,'sendNow'])->name('email.campaigns.sendnow');
    });
    Route::prefix('merchant')->name('merchant.')->group(function () {
    // Merchant-scoped reports
    Route::get('{merchant}/reports', [MerchantReportController::class, 'index'])->name('reports.index');
    Route::get('{merchant}/reports/export', [MerchantReportController::class, 'export'])->name('reports.export');
});
        // Route::get('{merchant}/reports', [MerchantReportController::class, 'index'])->name('reports.index');
        // Route::get('{merchant}/reports/export', [MerchantReportController::class, 'export'])->name('reports.export');


Route::prefix('merchant')->group(function() {
    Route::get('/announcements', [AnnouncementController::class,'index'])->name('merchant.announcements.index');
    Route::get('/announcements/create', [AnnouncementController::class,'create'])->name('merchant.announcements.create');
    Route::post('/announcements', [AnnouncementController::class,'store'])->name('merchant.announcements.store');
    Route::post('/announcements/reorder', [AnnouncementController::class, 'reorder'])->name('merchant.announcements.reorder');
    Route::get('/announcements/{id}/edit', [AnnouncementController::class,'edit'])->name('merchant.announcements.edit');
    Route::post('/announcements/{id}', [AnnouncementController::class,'update'])->name('merchant.announcements.update');
    Route::delete('/announcements/{id}', [AnnouncementController::class,'destroy'])->name('merchant.announcements.destroy');
    
});
Route::prefix('admin')
    ->group(function () {
        Route::get('/merchants',        [MerchantAdminController::class, 'index'])->name('admin.merchants.index');
        Route::get('/merchants/{id}',   [MerchantAdminController::class, 'show'])->name('admin.merchants.show');
        Route::post('/merchants',       [MerchantAdminController::class, 'store'])->name('admin.merchants.store');
        Route::delete('/merchants/{id}',[MerchantAdminController::class, 'destroy'])->name('admin.merchants.destroy');
    });

//Customer auth
Route::get('/customer/login', [CustomerAuthController::class,'showSendOtp'])->name('customer.login');
Route::post('/customer/send-otp', [CustomerAuthController::class,'sendOtp'])->name('customer.sendOtp');
Route::get('/customer/verify', [CustomerAuthController::class,'showVerifyForm'])->name('customer.verify.form');
Route::post('/customer/verify', [CustomerAuthController::class,'verify'])->name('customer.verify');
Route::get('/customer/logout', [CustomerAuthController::class, 'logout'])->name('customer.logout');
Route::post('/customer/register-and-select', [CustomerController::class, 'registerAndSelectMerchant'])
     ->name('customer.registerAndSelectMerchant');
// Customer merchant selection
Route::get('/customer/select-merchant', [CustomerController::class, 'showSelectMerchant'])->name('customer.selectMerchant.form');
Route::post('/customer/select-merchant', [CustomerController::class, 'selectMerchant'])->name('customer.selectMerchant');
//points view
Route::get('merchant/{merchant}/customer/points', [CustomerPointController::class, 'index'])
    ->name('customer.points');

//Customer rewards view
Route::get('/customer/rewards', [CusRewardController::class,'index'])->name('customer.rewards');
// show single reward
Route::get('/customer/rewards/{id}', [CusRewardController::class, 'show'])->name('customer.rewards.show');


// Customer redeem route (POST)
Route::post('/customer/redeem', [RedemptionController::class, 'redeem'])->name('customer.redeem');
// show redeem page for a specific redemption (claimed reward)
Route::get('/customer/redeem/{id}', [App\Http\Controllers\RedemptionController::class, 'showRedeem'])
    ->name('customer.redeem.show');

// perform "use now" action (mark pending -> return code modal OR mark used depending on flow)
Route::post('/customer/redeem/{id}/use', [RedemptionController::class, 'useNow'])
     ->name('customer.redeem.use');

// Route::get('/customer/my-rewards', function() {
//     $customer_id = session('customer_id');
//     $merchant_id = session('current_merchant_id');
//     if (!$customer_id || !$merchant_id) {
//         return redirect('/customer/login');
//     }

//     $redemptions = DB::table('redemptions')
//         ->where('merchant_id', $merchant_id)
//         ->where('customer_id', $customer_id)
//         ->orderBy('created_at', 'desc')
//         ->get();

//     return view('customer.my_rewards', compact('redemptions'));
// })->name('customer.myrewards');
Route::get('/customer/my-rewards', [MyRewardController::class, 'index'])->name('customer.myrewards');

// show the feedback form (customer)
Route::get('/customer/feedback', [CustomerFeedbackController::class, 'show'])->name('customer.feedback.form');

// submit feedback
Route::post('/customer/feedback', [CustomerFeedbackController::class, 'submit'])->name('customer.feedback.submit');
//customer portal home

Route::get('/customer/home', [HomeController::class, 'index'])->name('customer.home');
Route::get('/customer/profile', [CustomerController::class, 'showProfile'])->name('customer.profile');
Route::put('/customer/profile', [CustomerController::class, 'updateProfile'])->name('customer.updateProfile');

// small helpers (already used above)
//Route::get('/customer/refer', [CustomerController::class, 'refer'])->name('customer.refer');
Route::get('/customer/referral',   [CustomerReferralController::class, 'index'])->name('customer.referral.index');