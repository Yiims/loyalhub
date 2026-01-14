{{-- resources/views/merchant/point_history.blade.php --}}
@extends('merchant.layouts.app')

@section('title','Point History')
@section('page-title','Point History')

@section('content')
<div class="card p-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Point History</h5>

    <form method="get" action="{{ route('merchant.points.history', $merchant->id) }}" class="d-flex align-items-center">
      <input type="search" name="q" value="{{ $q ?? '' }}" class="form-control form-control-sm me-2" placeholder="Search by phone no.">
      <button class="btn btn-outline-primary btn-sm" type="submit">Search</button>
    </form>
  </div>

  <div class="table-responsive">
    <table class="table table-bordered align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th style="width:180px">Date / Time</th>
          <th>Phone No.</th>
          <th style="width:120px">Amount</th>
          <th style="width:120px">Type</th>
          <th>Reward</th>
        </tr>
      </thead>
      <tbody>
        @forelse($transactions as $tx)
          <tr>
            {{-- Date and time --}}
            <td>
              @if($tx->created_at)
                {{ $tx->created_at->format('Y-m-d g:i A') }}
              @else
                -
              @endif
            </td>

            {{-- phone: from relation if present --}}
            <td>{{ optional($tx->customer)->phone ?? '-' }}</td>

            <td>
              @php $type = strtolower($tx->type ?? ''); @endphp

              @if($type === 'earn')
                <span style="color:#138000; font-weight:700;">+{{ number_format($tx->points) }}</span>
              @elseif(in_array($type, ['redeem','redeemed']))
                <span style="color:#c51c14; font-weight:700;">-{{ number_format(abs($tx->points)) }}</span>
              @else
                {{ number_format($tx->points) }}
              @endif
            </td>

            <td>{{ ucfirst($tx->type ?? '-') }}</td>

            <td>
            @if(strtolower($tx->type) === 'redeem' || strtolower($tx->type) === 'redeemed')
              {{-- If relation exists and reward loaded, prefer its title --}}
              @if(isset($tx->reward) && $tx->reward && !empty($tx->reward->title))
                {{ $tx->reward->title }}
              @else
                {{-- fallback: if `source` is plain text (already a title) show it, else show '-' --}}
                {{ $tx->source ?? '-' }}
              @endif
              @else
                    @switch($tx->reason)
                    @case('purchase')           Purchase @break
                    @case('referral_referrer')  Referral (referrer) @break
                    @case('referral_referee')   Referral (new customer) @break
                    @case('feedback_reward')    Feedback reward @break
                    @default                    {{ $tx->reason ?? '-' }}
                    @endswitch
                @endif
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" class="text-center text-muted">No transaction history found.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-3">
    {{ $transactions->links() }}
  </div>
</div>
@endsection

@push('styles')
<style>
/* small visual tune to match screenshot */
.table td, .table th { vertical-align: middle; }
.table tbody tr td { padding: .6rem .75rem; }
</style>
@endpush
