<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class SendAutomatedEmails extends Command
{
    protected $signature = 'emails:automate';
    protected $description = 'Send automated emails: expiring rewards & birthdays.';

    public function handle(): int
    {
        $today = Carbon::today();

        // For each merchant with settings
        $merchants = DB::table('email_settings')->pluck('merchant_id');
        foreach ($merchants as $merchantId) {
            $settings = DB::table('email_settings')->where('merchant_id',$merchantId)->first();

            // 1) Expiring rewards
            if ($settings && $settings->enable_expiring_reminder) {
                $days = (int)($settings->remind_days_before ?? 3);
                $target = $today->copy()->addDays($days)->toDateString();

                // rewards that expire on target date
                // join redemptions->reward to get title, and customer email
                $rows = DB::table('redemptions as r')
                    ->join('rewards as rw','rw.id','=','r.reward_id')
                    ->join('customers as c','c.id','=','r.customer_id')
                    ->join('merchant_customer as mc', function($j){
                        $j->on('mc.customer_id','=','r.customer_id')
                          ->on('mc.merchant_id','=','r.merchant_id');
                    })
                    ->where('r.merchant_id',$merchantId)
                    ->whereDate('rw.valid_to','=',$target)
                    ->where('r.status','active')
                    ->select('c.email','c.name','rw.title as reward_title','rw.valid_to')
                    ->get();

                foreach ($rows as $row) {
                    if (!$row->email) continue;
                    $body = $this->render($settings->expiring_template ?? "Dear {{name}}, your reward '{{reward_title}}' is expiring on {{expiry_date}}. Don't forget to use your reward before it expires!", [
                        'name' => $row->name ?? 'Valued Customer',
                        'reward_title' => $row->reward_title ?? 'Reward',
                        'expiry_date' => Carbon::parse($row->valid_to)->format('Y-m-d'),
                    ]);
                    Mail::raw($body, function($m) use ($row) {
                        $m->to($row->email)->subject('Your reward is expiring soon');
                    });
                }
            }

            // 2) Birthdays
            if ($settings && $settings->enable_birthday) {
                $customers = DB::table('merchant_customer as mc')
                    ->join('customers as c','c.id','=','mc.customer_id')
                    ->where('mc.merchant_id',$merchantId)
                    ->whereNotNull('c.birthdate')
                    ->whereRaw("DATE_FORMAT(c.birthdate, '%m-%d') = ?", [$today->format('m-d')])
                    ->select('c.email','c.name')
                    ->get();

                foreach ($customers as $c) {
                    if (!$c->email) continue;
                    $body = $this->render($settings->birthday_template ?? "Happy Birthday, {{name}}! Here's a little something from us. Enjoy your day!", [
                        'name' => $c->name ?? 'there',
                    ]);
                    Mail::raw($body, function($m) use ($c) {
                        $m->to($c->email)->subject('Happy Birthday from us!');
                    });
                }
            }
        }

        // 3) Fire any due promotional campaigns
        $due = DB::table('email_campaigns')
            ->where('status','scheduled')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at','<=', now())
            ->get();

        foreach ($due as $campaign) {
            $customers = DB::table('merchant_customer as mc')
                ->join('customers as c','c.id','=','mc.customer_id')
                ->where('mc.merchant_id',$campaign->merchant_id)
                ->select('c.email','c.name')
                ->get();

            foreach ($customers as $cust) {
                if (!$cust->email) continue;
                Mail::raw($this->render($campaign->body, [
                    'name' => $cust->name ?? 'Valued Customer',
                ]), function($m) use ($cust, $campaign) {
                    $m->to($cust->email)->subject($campaign->subject);
                });
            }

            DB::table('email_campaigns')->where('id',$campaign->id)->update([
                'status'=>'sent','updated_at'=>now()
            ]);
        }

        $this->info('Automated emails processed.');
        return self::SUCCESS;
    }

    protected function render(string $tpl, array $vars): string
    {
        foreach ($vars as $k=>$v) $tpl = str_replace('{{'.$k.'}}', $v, $tpl);
        return $tpl;
    }
}
