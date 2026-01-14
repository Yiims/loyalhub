{{-- resources/views/customer/points.blade.php --}}
@extends('customer.layouts.app')

@section('title','My Points')

@section('content')
<div class="phone-screen">
  <div class="phone-body auth-phone-body">
    <div class="auth-wrap">

      {{-- Sticky top bar --}}
      <div class="sticky-topbar">
        <div class="top-inner">
          <a href="{{ url('/customer/profile') }}" class="back-btn" aria-label="Back">
            <i class="bi bi-arrow-left"></i>
          </a>
          <div class="top-title">Point History</div>
          <div class="top-spacer"></div>
        </div>
      </div>

      <div class="page-body">

        {{-- Points summary card --}}
        <div class="card points-card mb-3">
          <div class="points-inner d-flex align-items-center">
            <div class="points-avatar">
              <div class="coin-icon"><i class="bi bi-coin"></i></div>
            </div>
            <div class="points-info ms-3">
              <small class="muted">My Points — <strong>{{ $merchant->name }}</strong></small>
  <div class="points-number">{{ number_format($pointBalance ?? 0) }} point(s)</div>
              @if(!empty($nextExpiry))
                <div class="points-expiry">0 points will expire by {{ \Carbon\Carbon::parse($nextExpiry)->format('d M, Y') }}</div>
              @else
                <div class="points-expiry">&nbsp;</div>
              @endif
            </div>
          </div>
        </div>

        {{-- History list --}}
        <div class="history-list">
  @forelse($transactions as $tx)
    @php
      $type     = strtolower($tx->type ?? '');
      $reason   = strtolower($tx->reason ?? '');   // <-- use reason, not source
      $isRedeem = in_array($type, ['redeem','redeemed']);
      $isEarn   = ($type === 'earn');

      // Title + sublabel for the left side
      $title = '';
      $sub   = '';

      if ($isRedeem) {
          $title = 'Reward Redeem';
          // prefer joined reward title if your query provides it (reward relation or reward_title alias)
          $rewardTitle = optional($tx->reward)->title ?? ($tx->reward_title ?? null);
          $sub = 'Reward: ' . ($rewardTitle ?: ($tx->source ?? '-'));
      } else {
          // EARN cases — show friendly labels based on reason
          switch ($reason) {
              case 'referral_referrer':
                  $title = 'Referral Bonus (Referrer)';
                  $sub   = 'You earned points for referring a friend.';
                  break;
              case 'referral_referee':
                  $title = 'Referral Bonus (New Customer)';
                  $sub   = 'You earned points from a referral welcome bonus.';
                  break;
              case 'feedback_reward':
                  $title = 'Feedback Reward';
                  $sub   = 'Thanks for your feedback!';
                  break;
              case 'purchase':
                  $title = 'Points Earned';
                  $sub   = $tx->spending_amount ? ('Purchase: RM ' . number_format($tx->spending_amount, 2)) : '';
                  break;
              default:
                  $title = 'Points Earned';
                  $sub   = $tx->reason ?? ''; // fallback to whatever was stored
          }
      }

      $amountPrefix = $isRedeem ? '-' : '+';
      $amountAbs    = number_format(abs((int)($tx->points ?? 0)));
      $badgeClass   = $isRedeem ? 'red' : 'green';
    @endphp

    <div class="history-card card mb-3">
      <div class="card-body d-flex align-items-start justify-content-between">
        <div class="history-left">
          <div class="history-time muted small">
            {{ $tx->created_at ? $tx->created_at->format('d M Y, H:i') : '-' }}
          </div>

          <div class="history-title fw-bold mt-1">{{ $title }}</div>

          @if(!empty($sub))
            <div class="history-sub muted mt-1">{{ $sub }}</div>
          @endif
        </div>

        <div class="history-amount text-end">
          <div class="amount-badge {{ $badgeClass }}">
            {{ $amountPrefix }}{{ $amountAbs }} pts
          </div>
        </div>
      </div>
    </div>
  @empty
    <div class="text-center muted py-4">No point history available.</div>
  @endforelse

  <div class="mt-2">
    {{ $transactions->links() }}
  </div>
</div>

      </div>
    </div>
  </div>
</div>
@endsection

@push('styles')
<style>
/* Sticky top bar */
.sticky-topbar { position: sticky; top: 0; z-index: 20; background: #fff; border-bottom: 1px solid #eee; }
.top-inner { display:flex; align-items:center; gap:8px; padding:12px 16px; }
.back-btn { color:#111; font-size:18px; display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:8px; }
.top-title { flex:1; text-align:center; font-weight:700; font-size:16px; }
.top-spacer { width:36px; }

/* Points card */
.points-card { border-radius:12px; padding:14px; box-shadow:0 6px 18px rgba(0,0,0,0.06); }
.points-inner { display:flex; align-items:center; gap:12px; }
.points-avatar .coin-icon { width:68px; height:68px; border-radius:50%; background:#e8f0ff; display:flex; align-items:center; justify-content:center; font-size:26px; color:#0b5cff; }
.points-number { font-size:26px; font-weight:700; margin-top:4px; }
.points-expiry { font-size:13px; color:#6b7280; margin-top:4px; }

/* History card */
.history-card { border-radius:12px; overflow:hidden; border:1px solid rgba(0,0,0,0.03); }
.history-title { font-size:15px; }
.history-sub { font-size:13px; color:#6b7280; text-transform:none; }

/* amount badge */
.amount-badge { padding:8px 12px; border-radius:10px; font-weight:700; font-size:13px; }
.amount-badge.red { background:#fff0f0; color:#c51c14; }
.amount-badge.green { background:#f0fff6; color:#138000; }

/* small */
.muted { color:#6b7280; font-size:13px; }
</style>
@endpush
