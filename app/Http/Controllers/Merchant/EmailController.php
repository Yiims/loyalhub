<?php
// app/Http/Controllers/Merchant/EmailController.php
namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Models\Merchant;
use Carbon\Carbon;

class EmailController extends Controller
{
    public function edit(Merchant $merchant, Request $request)
    {
        // scope guard
        $sessionMerchant = session('merchant_id');
        abort_if((int)$sessionMerchant !== (int)$merchant->id, 403);

        $settings = DB::table('email_settings')->where('merchant_id',$merchant->id)->first();
        if (!$settings) {
            $settings = (object)[
                'enable_expiring_reminder' => false,
                'remind_days_before' => 3,
                'expiring_template' => "Dear {{name}}, your reward '{{reward_title}}' is expiring on {{expiry_date}}. Don't forget to use it before it expires!",
                'enable_birthday' => false,
                'birthday_template' => "Happy Birthday, {{name}}! Here's a little something from us. Enjoy your day!",
            ];
        }

        $campaigns = DB::table('email_campaigns')
            ->where('merchant_id',$merchant->id)
            ->orderByDesc('created_at')
            ->get();

        return view('merchant.email', compact('merchant','settings','campaigns'));
    }

    public function update(Merchant $merchant, Request $request)
    {
        $sessionMerchant = session('merchant_id');
        abort_if((int)$sessionMerchant !== (int)$merchant->id, 403);

        $data = $request->validate([
            'enable_expiring_reminder' => ['nullable','boolean'],
            'remind_days_before'       => ['required','integer','min:1','max:60'],
            'expiring_template'        => ['required','string','max:5000'],
            'enable_birthday'          => ['nullable','boolean'],
            'birthday_template'        => ['required','string','max:5000'],
        ]);

        DB::table('email_settings')->updateOrInsert(
            ['merchant_id'=>$merchant->id],
            [
                'enable_expiring_reminder' => (bool)($data['enable_expiring_reminder'] ?? false),
                'remind_days_before'       => (int)$data['remind_days_before'],
                'expiring_template'        => $data['expiring_template'],
                'enable_birthday'          => (bool)($data['enable_birthday'] ?? false),
                'birthday_template'        => $data['birthday_template'],
                'updated_at'               => now(),
                'created_at'               => now(),
            ]
        );

        return back()->with('success','Email settings saved.');
    }

    public function storeCampaign(Merchant $merchant, Request $request)
    {
        $sessionMerchant = session('merchant_id');
        abort_if((int)$sessionMerchant !== (int)$merchant->id, 403);

        $data = $request->validate([
            'subject'      => ['required','string','max:255'],
            'body'         => ['required','string','max:10000'],
            'scheduled_at' => ['nullable','date'],
        ]);

        DB::table('email_campaigns')->insert([
            'merchant_id'  => $merchant->id,
            'subject'      => $data['subject'],
            'body'         => $data['body'],
            'scheduled_at' => $data['scheduled_at'] ? Carbon::parse($data['scheduled_at']) : null,
            'status'       => 'scheduled',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return back()->with('success','Campaign Created.');
    }

    public function sendNow(Merchant $merchant, Request $request, $campaignId)
    {
        $sessionMerchant = session('merchant_id');
        abort_if((int)$sessionMerchant !== (int)$merchant->id, 403);

        $campaign = DB::table('email_campaigns')
            ->where('merchant_id',$merchant->id)
            ->where('id',$campaignId)
            ->first();

        abort_unless($campaign, 404);

        // fetch recipients = all customers joined this merchant
        $customers = DB::table('merchant_customer as mc')
            ->join('customers as c','c.id','=','mc.customer_id')
            ->where('mc.merchant_id',$merchant->id)
            ->select('c.email','c.name')
            ->get();

        foreach ($customers as $cust) {
            if (!$cust->email) continue;
            Mail::raw($this->renderTemplate($campaign->body, [
                'name' => $cust->name ?? 'Valued Customer',
            ]), function($m) use ($cust, $campaign) {
                $m->to($cust->email)->subject($campaign->subject);
            });
        }

        DB::table('email_campaigns')->where('id',$campaign->id)->update([
            'status'=>'sent','updated_at'=>now()
        ]);

        return back()->with('success','Email Sent.');
    }

    // Simple variable replacement
    protected function renderTemplate(string $tpl, array $vars): string
    {
        foreach ($vars as $k=>$v) {
            $tpl = str_replace('{{'.$k.'}}', $v, $tpl);
        }
        return $tpl;
    }
}
